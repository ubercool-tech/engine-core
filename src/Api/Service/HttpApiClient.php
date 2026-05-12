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

class HttpApiClient implements HttpApiClientInterface
{
    private ?CoreApiException $lastError = null;

    /**
     * @param int|null $requestTimeout Timeout in seconts
     */
    public function __construct(
        private ?int $requestTimeout = 20,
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
        }

        $this->lastError = new CoreApiException(
            message: 'Internal error occurred while performing a request to resource',
            sourceClass: self::class,
            context: [
                'request' => $request,
                'duration' => round((microtime(true) - $timeStart), 2),
                'response' => http_get_last_response_headers(),
            ],
        );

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
