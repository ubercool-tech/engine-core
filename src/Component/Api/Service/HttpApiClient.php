<?php

namespace Engine\Component\Api\Service;

use DateTimeImmutable;
use Engine\Component\Api\Object\HttpApiClientRequest;
use Engine\Component\Api\Object\HttpApiClientResponse;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Interface\ApiClientInterface;
use Engine\Component\Api\Interface\ApiClientRequestInterface;
use Engine\Component\Api\Interface\ApiClientResponseInterface;
use Engine\Component\Engine\Dto\NameValueDto;
use Engine\Component\Engine\Dto\NameValueDtoCollection;
use Engine\Component\Engine\Exception\Collection\CollectionIntegrityException;
use Engine\Component\Engine\Exception\Common\EngineException;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;

class HttpApiClient implements ApiClientInterface
{
    private ?LogMessage $lastError = null;

    /**
     * @param LoggerInterface $logger
     * @param int|null $requestTimeout Таймаут в секундах
     */
    public function __construct(
        private LoggerInterface $logger,
        private ?int $requestTimeout = 20,
    ) {}

    /**
     * @param HttpApiClientRequest $request
     * @return HttpApiClientResponse|null
     * @throws CollectionIntegrityException|EngineException
     */
    public function sendRequest(ApiClientRequestInterface $request): ?ApiClientResponseInterface
    {
        if (!$request instanceof HttpApiClientRequest) {
            throw new EngineException('Request must be instance of HttpApiClientRequest');
        }

        $content = match($request->contentType) {
            ContentTypeEnum::form => http_build_query($request->body),
            ContentTypeEnum::json => json_encode($request->body),
            default => '',
        };

        $opts = [
            'http' =>	[
                'ignore_errors' => true,
                'timeout'=> $request->timeoutSeconds ?? $this->requestTimeout,
                'method' => $request->requestMethod->name,
                'header' => "Content-type: " . $request->contentType->value . "\r\n".
                    "Content-Length: " . strlen($content) . "\r\n"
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
        $timeStart = microtime();
        if ($response = @file_get_contents($request->url, false, $context)) {
            @preg_match('/\s(\d{3})\s/', $http_response_header[0], $matches);
            return new HttpApiClientResponse(
                httpCode: $matches[1] ?? null,
                rawResponse: $response,
                contentType: ContentTypeEnum::from(
                    str_replace('Content-Type: ', '', $http_response_header[8])
                    // cookie SEARCH!
                ),
                duration: new DateTimeImmutable()->setTimestamp((microtime() - $timeStart) * 1000),
                headers: new NameValueDtoCollection( // cookie SEARCH!
                    ...array_map(
                        static fn ($item) => new NameValueDto(
                            name: explode(': ', $item)[0],
                            value: explode(': ', $item)[1]
                        ),
                        $http_response_header,
                    )
                ),
            );
        } else {
            $error = new LogMessage(
                message: 'Возникла ошибка при выполнении API запроса',
                class: get_class($this),
                messageLevel: LogLevelEnum::INFO,
                date: new DateTimeImmutable(),
                extraData: [
                    'request' => $request,
                    'response' =>
                        [
                            'headers' => $http_response_header,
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
}
