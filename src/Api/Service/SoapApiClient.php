<?php

namespace Engine\Api\Service;

use DateTimeImmutable;
use Engine\Api\Enum\ContentTypeEnum;
use Engine\Api\Enum\ResponseCodeEnum;
use Engine\Api\Contract\SoapApiClientInterface;
use Engine\Api\Contract\SoapApiClientResponseInterface;
use Engine\Api\Exception\CoreApiException;
use Engine\Api\Structure\SoapApiClientRequest;
use Engine\Api\Structure\SoapApiClientResponse;
use Engine\Core\Dto\NameValueDto;
use Engine\Core\Dto\NameValueDtoCollection;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Structure\LogMessage;
use SoapClient;
use SoapFault;

class SoapApiClient implements SoapApiClientInterface
{
    private array $clients = [];
    private ?CoreApiException $lastError = null;

    public function __construct(
        private LoggerInterface $logger,
        private readonly NameValueDtoCollection $defaultOptions = new NameValueDtoCollection(),
        private ?bool $logRequests = false,
    ) {}

    /**
     * @param SoapApiClientRequest $request
     *
     * @return SoapApiClientResponse|null
     * @throws CoreApiException
     */
    public function sendRequest(
        SoapApiClientRequest $request,
    ): ?SoapApiClientResponseInterface {
        $client = null;
        $start = microtime(true);
        try {
            $client = $this->getClient($request);

            $result = $client->__soapCall(
                $request->operation,
                [$request->params],
                !$request->soapOptions->isEmpty()
                    ? array_reduce(
                        $request->soapOptions->getElements(),
                        static fn(array $carry, NameValueDto $item) => [
                            ...$carry,
                            $item->name => $item->value,
                        ],
                        [],
                    )
                    : null,
                !$request->inputHeaders->isEmpty()
                    ? array_map(
                        static fn(NameValueDto $option) => [
                            $option->name => $option->value,
                        ],
                    $request->inputHeaders->getElements(),
                )
                    : null,
                $outputHeaders,
            );

            $duration = (int) ((microtime(true) - $start) * 1000);

            if ($this->logRequests) {
                $this->logger->log(
                    new LogMessage(
                        message: 'SOAP request',
                        dataBag: [
                            'operation' => $request->operation,
                            'wsdl' => $request->url,
                            'durationMs' => $duration,
                            'requestHeaders' => $request->inputHeaders,
                            'soapOptions' => $request->soapOptions,

                            'soapRequest' => mb_strlen(
                                (string) $client->__getLastRequest(),
                            ) > 4096
                                ? mb_substr(
                                    (string) $client->__getLastRequest(),
                                    0,
                                    4096,
                                ) . '...'
                                : (string) $client->__getLastRequest(),

                            'soapResponse' => mb_strlen(
                                (string) $client->__getLastResponse(),
                            ) > 4096
                                ? mb_substr(
                                    (string) $client->__getLastResponse(),
                                    0,
                                    4096,
                                ) . '...'
                                : (string) $client->__getLastResponse(),
                        ],
                    ),
                );
            }

            return new SoapApiClientResponse(
                httpCode: ResponseCodeEnum::OK,
                rawRequest: (string) $client->__getLastRequest(),
                rawResponse: (string) $client->__getLastResponse(),
                contentType: ContentTypeEnum::xml,
                duration: new DateTimeImmutable('@0')
                    ->modify("+{$duration} milliseconds"),
                parsedBody: $result,
                outputHeaders: $outputHeaders
                    ? NameValueDtoCollection::fromArray($outputHeaders)
                    : new NameValueDtoCollection(),
            );
        } catch (SoapFault $e) {
            $duration = (int) ((microtime(true) - $start) * 1000);

            if ($this->logRequests) {
                $this->logger->log(
                    new LogMessage(
                        message: 'SOAP request failed',
                        dataBag: [
                            'operation' => $request->operation,
                            'wsdl' => $request->url,
                            'durationMs' => $duration,
                            'soapRequest' => $client?->__getLastRequest(),
                            'soapResponse' => $client?->__getLastResponse(),
                            'exceptionMessage' => $e->getMessage(),
                        ],
                    ),
                );
            }

            $this->lastError = new CoreApiException(
                message: 'Soap client request failed',
                sourceClass: self::class,
                previous: $e,
                context: [
                    'operation' => $request->operation,
                    'soapRequest' => $client?->__getLastRequest(),
                    'soapResponse' => $client?->__getLastResponse(),
                ],
            );

            throw $this->lastError;
        }
    }

    /**
     * @return CoreApiException|null
     */
    public function getLastError(): ?CoreApiException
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
