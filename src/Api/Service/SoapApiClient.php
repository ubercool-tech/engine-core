<?php

namespace Engine\Api\Service;

use DateTimeImmutable;
use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\ResponseCodeEnum;
use Engine\Api\Contract\SoapApiClientInterface;
use Engine\Api\Contract\SoapApiClientResponseInterface;
use Engine\Api\Structure\SoapApiClientRequest;
use Engine\Api\Structure\SoapApiClientResponse;
use Engine\Core\Dto\NameValueDto;
use Engine\Core\Dto\NameValueDtoCollection;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Structure\LogMessage;
use Engine\Logger\Enum\LogLevelEnum;
use SoapClient;
use SoapFault;
use Throwable;

class SoapApiClient implements SoapApiClientInterface
{
    private array $clients = [];
    private ?LogMessage $lastError = null;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly NameValueDtoCollection $defaultOptions = new NameValueDtoCollection(),
    ) {}

    /**
     * @param SoapApiClientRequest $request
     *
     * @return SoapApiClientResponse|null
     */
    public function sendRequest(SoapApiClientRequest $request): ?SoapApiClientResponseInterface
    {
        try {
            $client = $this->getClient($request);

            $start = microtime(true);

            $result = $client->__soapCall(
                $request->operation,
                [$request->params],
                !$request->soapOptions->isEmpty()
                    ? array_reduce(
                        $request->soapOptions->getElements(),
                        static fn($carry, NameValueDto $item) => $carry + [$item->name => $item->value],
                        []
                    )
                    : null,
                !$request->inputHeaders->isEmpty()
                    ? array_map(
                        static fn(NameValueDto $option) => [$option->name => $option->value],
                        $request->inputHeaders->getElements()
                    )
                    : null,
                $outputHeaders
            );

            $duration = (int) ((microtime(true) - $start) * 1000);

            return new SoapApiClientResponse(
                httpCode: ResponseCodeEnum::OK,
                rawRequest: (string) $client->__getLastRequest(),
                rawResponse: (string) $client->__getLastResponse(),
                contentType: ContentTypeEnum::xml,
                duration: new DateTimeImmutable('@0')->modify("+{$duration} milliseconds"),
                parsedBody: $result,
                outputHeaders: $outputHeaders
                    ? NameValueDtoCollection::fromArray($outputHeaders)
                    : new NameValueDtoCollection(),
            );
        } catch (Throwable $e) {
            $this->lastError = new LogMessage(
                message: $e->getMessage(),
                class: self::class,
                messageLevel: LogLevelEnum::ERROR,
                throwable: $e,
                extraData: [
                    'soapRequest' => $client?->__getLastRequest(),
                    'soapResponse' => $client?->__getLastResponse(),
                ]
            );

            $this->logger->log($this->lastError);

            return null;
        }
    }

    /**
     * @return LogMessage|null
     */
    public function getLastError(): ?LogMessage
    {
        return $this->lastError;
    }

    /**
     * @param SoapApiClientRequest $request
     *
     * @return SoapClient
     *
     * @throws SoapFault
     */
    private function getClient(SoapApiClientRequest $request): SoapClient
    {
        if (!isset($this->clients[$request->operation])) {
            $options = array_merge(
                !$this->defaultOptions->isEmpty()
                ? array_map(
                    static fn(NameValueDto $valueDto) => [$valueDto->name => $valueDto->value],
                    $this->defaultOptions->getElements()
                )
                : [],
                $request->soapOptions && !$request->soapOptions->isEmpty()
                ? array_map(
                    static fn(NameValueDto $valueDto) => [$valueDto->name => $valueDto->value],
                    $request->soapOptions->getElements()
                )
                : [],
                [
                    'connection_timeout' => $request->timeoutSeconds ?? 30,
                    'trace' => true,
                    'exceptions' => true,
                ],
            );

            $this->clients[$request->url] = new SoapClient($request->url, $options);
        }

        return $this->clients[$request->url];
    }
}
