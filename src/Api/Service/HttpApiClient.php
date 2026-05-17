<?php

namespace Engine\Api\Service;

use Engine\Api\Contract\HttpApiClientInterface;
use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Exception\CoreApiException;
use Engine\Api\Structure\HttpApiClientRequest;
use Engine\Api\Structure\HttpApiClientResponse;
use Engine\Core\Collection\Exception\CollectionIntegrityException;
use Engine\Core\Dto\NameValueDto;
use Engine\Core\Dto\NameValueDtoCollection;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Structure\LogMessage;
use Throwable;

class HttpApiClient implements HttpApiClientInterface
{
    private ?CoreApiException $lastError = null;

    /**
     * @param int|null $requestTimeout Timeout in seconts
     */
    public function __construct(
        private LoggerInterface $logger,
        private ?int $requestTimeout = 10,
        private ?bool $logRequests = false,
    ) {}

    /**
     * @param HttpApiClientRequest $request
     * @return HttpApiClientResponse|null
     * @throws CollectionIntegrityException
     * @throws CoreApiException
     */
    public function sendRequest(HttpApiClientRequest $request): ?HttpApiClientResponse
    {
        $content = match($request->contentType) {
            ContentTypeEnum::form => !empty($request->body) ? http_build_query($request->body) : '',
            ContentTypeEnum::json => !empty($request->body) ? json_encode($request->body) : '',
            default => '',
        };

        $url = $request->url;
        $headers = [];

        if ($request->contentType && $request->contentType !== ContentTypeEnum::undefined) {
            $headers = [
                'Content-Type: ' . $request->contentType->value . ';charset=UTF-8',
            ];
        } else {
            if ($request->body) {
                $url = $url . '?' . http_build_query($request->body);
                $content = '';
            }
        }

        if ($request->headers) {
            $headers = [
                ...$headers,
                ...array_map(
                    static fn (NameValueDto $item) => ucfirst($item->name) . ': ' . $item->value,
                    $request->headers->getElements(),
                ),
            ];
        }

        $opts = [
            'http' => [
                'ignore_errors' => true,
                'timeout' => $request->timeoutSeconds ?? $this->requestTimeout,
                'method' => $request->requestMethod->name,
                'header' => isset($headers) ? implode("\r\n", $headers) : null,
                'content' => $content,
            ],
        ];

        $context = stream_context_create($opts);
        $timeStart = microtime(true);

        try {
            $response = file_get_contents($url, false, $context);
            $responseHeaders = http_get_last_response_headers();

            if ($this->logRequests) {
                $this->logger->log(
                    new LogMessage(
                        message: 'Http request',
                        dataBag: [
                            'requestUrl' => $url,
                            'duration' => (microtime(true) - $timeStart),
                            'timeout' => $request->timeoutSeconds ?? $this->requestTimeout,
                            'requestHeaders' => $headers,
                            'requestBody' => $content,
                            'responseHeaders' => $responseHeaders,
                            'responseBody' => mb_strlen($response) > 256
                                ? mb_substr($response, 0, 256) . '...'
                                : $response,
                        ]
                    )
                );
            }

            if ($this->parseResponseCode($responseHeaders) !== 200) {
                throw new CoreApiException();
            }
            return new HttpApiClientResponse(
                httpCode: $this->parseResponseCode($responseHeaders),
                rawResponse: $response,
                contentType: ContentTypeEnum::tryFrom($this->parseContentType($responseHeaders)) ?? ContentTypeEnum::undefined,
                duration: (microtime(true) - $timeStart),
                headers: new NameValueDtoCollection(
                    ...array_map(
                        static fn($item) => new NameValueDto(
                            name: explode(': ', $item)[0],
                            value: explode(': ', $item)[1] ?? ''
                        ),
                        $responseHeaders,
                    )
                ),
            );
        } catch (Throwable $e) {
            $this->lastError = new CoreApiException(
                message: 'HTTP client request failed',
                sourceClass: self::class,
                previous: $e,
                context: [
                    'url' => $url,
                    'requestHeaders' => $headers,
                    'request' => $request,
                    'duration' => round((microtime(true) - $timeStart), 2),
                    'response' => http_get_last_response_headers(),
                ],
            );
        }

        throw $this->lastError;
    }

    /**
     * @param array $headers
     *
     * @return int
     *
     * @throws CoreApiException
     */
    private function parseResponseCode(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('#HTTP/\d(?:\.\d)?\s+(\d{3})#', $header, $m)) {
                return (int) $m[1];
            }
        }

        throw new CoreApiException('Header Response code parsing error');
    }

    /**
     * @param array $headers
     *
     * @return string
     *
     * @throws CoreApiException
     */
    private function parseContentType(array $headers): string
    {
        foreach ($headers as $header) {
            if (stripos($header, 'Content-Type:') === 0) {
                return explode(';', trim(substr($header, 13)))[0];
            }
        }

        throw new CoreApiException('Content-type not resolved');
    }

    /**
     * @return CoreApiException|null
     */
    public function getLastError(): ?CoreApiException
    {
        return $this->lastError;
    }
}
