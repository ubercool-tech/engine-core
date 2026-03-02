<?php

namespace Engine\Component\Api\Service;

use DateTimeImmutable;
use Engine\Component\Api\Dto\ApiRequestDto;
use Engine\Component\Api\Dto\ApiResponseDto;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Exception\ApiEngineException;
use Engine\Component\Engine\Dto\NameValueDto;
use Engine\Component\Engine\Dto\NameValueDtoCollection;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;

class HttpApiService extends AbstractApiService
{
    /**
     * @param LoggerInterface $logger
     * @param int|null $requestTimeout Таймаут в секундах
     */
    public function __construct(
        private LoggerInterface $logger,
        private ?int $requestTimeout = 20,
    ) {}
    public function sendRequest(ApiRequestDto $requestDto): ?ApiResponseDto
    {
        $content = match($requestDto->contentType) {
            ContentTypeEnum::form => http_build_query($requestDto->body),
            ContentTypeEnum::json => json_encode($requestDto->body),
            default => '',
        };

        $opts = [
            'http' =>	[
                'ignore_errors' => true,
                'timeout'=> $requestDto->timeoutSeconds ?? $this->requestTimeout,
                'method' => $requestDto->requestMethod->name,
                'header' => "Content-type: " . $requestDto->contentType->value . "\r\n".
                    "Content-Length: " . strlen($content) . "\r\n"
                     . (
                         $requestDto->headers
                            ? implode(
                                array_map(
                                    static fn (NameValueDto $item) => ucfirst($item->name) . ': ' . $item->value . "\r\n",
                                    $requestDto->headers->getElements()
                                )
                            )
                        : ''
                    ),
                'content' => $content,
            ]
        ];
        $context = stream_context_create($opts);
        $timeStart = microtime();
        if ($response = @file_get_contents($requestDto->url, false, $context)) {
            return new ApiResponseDto(
                httpCode: preg_match('/([0-9])\d+/',$http_response_header[0],$matches),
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
            $this->logger->log(
                new LogMessage(
                    message: 'Возникла ошибка при выполнении API запроса',
                    class: get_class($this),
                    messageLevel: LogLevelEnum::INFO,
                    date: new DateTimeImmutable(),
                    extraData: [
                        'request' => $requestDto,
                        'response' =>
                            [
                                'headers' => $http_response_header,
                            ]
                    ],
                )
            );
        }

        return null;
    }
}
