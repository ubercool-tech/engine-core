<?php

namespace Engine\Component\Api\Service;

use DateTimeImmutable;
use Engine\Component\Api\Exception\ApiEngineException;
use Engine\Component\Api\Interface\HttpApiClientInterface;
use Engine\Component\Api\Object\HttpApiClientRequest;
use Engine\Component\Api\Object\HttpApiClientResponse;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Engine\Dto\NameValueDto;
use Engine\Component\Engine\Dto\NameValueDtoCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;

class HttpApiClient implements HttpApiClientInterface
{
    private ?LogMessage $lastError = null;

    /**
     * @param LoggerInterface $logger
     * @param int|null $requestTimeout Timeout in seconts
     */
    public function __construct(
        private LoggerInterface $logger,
        private ?int $requestTimeout = 20,
    ) {}

    /**
     * @param HttpApiClientRequest $request
     * @return HttpApiClientResponse|null
     * @throws CollectionIntegrityException
     */
    public function sendRequest(HttpApiClientRequest $request): ?HttpApiClientResponse
    {
        $content = match($request->contentType) {
            ContentTypeEnum::form => http_build_query($request->body),
            ContentTypeEnum::json => !empty($request->body) ? json_encode($request->body) : '',
            default => '',
        };

        $opts = [
            'http' =>	[
                'ignore_errors' => true,
                'timeout'=> $request->timeoutSeconds ?? $this->requestTimeout,
                'method' => $request->requestMethod->name,
                'header' => "Content-Type: " . $request->contentType->value . ";charset=UTF-8\r\n"
                    . "Content-Length: " . strlen($content) . "\r\n"
                    . (
                    $request->headers
                        ? implode(
                            array_map(
                                static fn (NameValueDto $item) => ucfirst($item->name) . ': ' . $item->value . "\r\n",
                                $request->headers->getElements()
                            )
                        )
                        : ''
                    ),
                'content' => $content,
            ]
        ];
        $context = stream_context_create($opts);
        $timeStart = microtime(true);
        if ($response = @file_get_contents($request->url, false, $context)) {

            $headers = http_get_last_response_headers();

            return new HttpApiClientResponse(
                httpCode: $this->parseResponseCode($headers),
                rawResponse: $response,
                contentType: ContentTypeEnum::tryFrom($this->parseContentType($headers)) ?? ContentTypeEnum::undefined,
                duration: (microtime(true) - $timeStart),
                headers: new NameValueDtoCollection(
                    ...array_map(
                        static fn ($item) => new NameValueDto(
                            name: explode(': ', $item)[0],
                            value: explode(': ', $item)[1] ?? ''
                        ),
                        $headers,
                    )
                ),
            );
        } else {
            $error = new LogMessage(
                message: 'Internal error occurred while performing a request to resource',
                class: get_class($this),
                messageLevel: LogLevelEnum::ERROR,
                date: new DateTimeImmutable(),
                extraData: [
                    'request' => $request,
                    'response' =>
                        [
                            'headers' => http_get_last_response_headers(),
                        ]
                ],
            );

            $this->lastError = $error;
            $this->logger->log($error);
        }

        return null;
    }

    /**
     * @return LogMessage|null
     */
    public function getLastError(): ?LogMessage
    {
        return $this->lastError;
    }

    /**
     * @param array $headers
     *
     * @return int
     *
     * @throws ApiEngineException
     */
    private function parseResponseCode(array $headers): int
    {
        foreach ($headers as $header) {
            if (preg_match('#HTTP/\d(?:\.\d)?\s+(\d{3})#', $header, $m)) {
                return (int) $m[1];
            }
        }

        throw new ApiEngineException('Header Response code parsing error');
    }

    /**
     * @param array $headers
     *
     * @return string
     */
    private function parseContentType(array $headers): string
    {
        foreach ($headers as $header) {
            if (stripos($header, 'Content-Type:') === 0) {
                return explode(';', trim(substr($header, 13)))[0];
            }
        }
    }
}
