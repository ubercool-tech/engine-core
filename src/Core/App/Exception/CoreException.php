<?php

namespace Engine\Core\App\Exception;

use Engine\Core\App\Exception\Contract\ReportableExceptionInterface;
use Engine\Logger\Contract\LogMessageLevelInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Exception;
use Throwable;

class CoreException extends Exception implements ReportableExceptionInterface
{
    /**
     * @param $message
     * @param string|null $sourceClass
     * @param Throwable|null $previous
     * @param array|null $context
     * @param LogMessageLevelInterface $logLevel
     */
    public function __construct(
        public $message = '',
        public ?string $sourceClass = null,
        public ?Throwable $previous = null,
        public ?array $context = null,
        public LogMessageLevelInterface $logLevel = LogLevelEnum::ERROR,
    ) {
        parent::__construct(
            message: $this->message,
            previous: $this->previous,
        );
    }

    /**
     * @return array|null
     */
    public function getContext(): ?array
    {
       return $this->getContext();
    }

    /**
     * @return bool
     */
    public function isReportable(): bool
    {
        return true;
    }

    /**
     * @return LogMessageLevelInterface
     */
    public function getLogLevel(): LogMessageLevelInterface
    {
        return $this->logLevel;
    }

    /**
     * @return string|null
     */
    public function getSourceClass(): ?string
    {
        return $this->sourceClass;
    }
}
