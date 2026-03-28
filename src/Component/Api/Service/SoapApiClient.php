<?php

namespace Engine\Component\Api\Service;

use DateTimeImmutable;
use Engine\Component\Api\Object\SoapApiClientRequest;
use Engine\Component\Api\Object\SoapApiClientResponse;
use Engine\Component\Api\Enum\ContentTypeEnum;
use Engine\Component\Api\Interface\ApiClientInterface;
use Engine\Component\Api\Interface\ApiClientRequestInterface;
use Engine\Component\Api\Interface\ApiClientResponseInterface;
use Engine\Component\Engine\Dto\NameValueDto;
use Engine\Component\Engine\Exception\Common\EngineException;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;
use SoapClient;
use SoapFault;
use Throwable;

class SoapApiClient implements ApiClientInterface
{
    private array $clients = [];
    private ?LogMessage $lastError = null;

    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly array $defaultOptions = [],
    ) {}

    /**
     * @param SoapApiClientRequest $request
     *
     * @return SoapApiClientResponse|null
     */
    public function sendRequest(ApiClientRequestInterface $request): ?ApiClientResponseInterface
    {
        try {
            if (!$request instanceof SoapApiClientRequest) {
                throw new EngineException('Request must be instance of SoapApiClientRequest');
            }

            $client = $this->getClient($request);

            $start = microtime(true);

            $result = $client->__soapCall(
                $request->operation,
                [$request->body],
                !empty($request->soapOptions)
                    ? array_map(
                        static fn(NameValueDto $option) => [$option->name => $option->value],
                    $request->soapOptions
                    )
                    : [],
                !empty($request->outputHeaders)
                    ? array_map(
                    static fn(NameValueDto $option) => [$option->name => $option->value],
                    $request->outputHeaders
                    )
                    : null
            );

            $duration = (int) ((microtime(true) - $start) * 1000);

            return new SoapApiClientResponse(
                httpCode: 200,
                rawResponse: (string) $client->__getLastResponse(),
                contentType: ContentTypeEnum::xml,
                duration: new DateTimeImmutable('@0')->modify("+{$duration} milliseconds"),
                headers: null,
                parsedBody: $result,
                outputHeaders: $outputHeaders ?? null,
            );
        } catch (Throwable $e) {
            $this->lastError = new LogMessage(
                message: $e->getMessage(),
                class: self::class,
                messageLevel: LogLevelEnum::ERROR,
                throwable: $e,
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
        if (!isset($this->clients[$request->url])) {
            $options = array_merge(
                $this->defaultOptions,
                $request->wsdlOptions ?? [],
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
