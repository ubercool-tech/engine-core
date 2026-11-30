<?php

namespace Engine\Logger\Structure;

use DateTimeImmutable;
use Engine\Helper\ObjectHelper;
use Engine\Logger\Contract\LogMessageInterface;
use Engine\Logger\Contract\LogMessageLevelInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Throwable;

class LogMessage implements LogMessageInterface
{
    /**
     * @param string $message
     * @param string|null $sourceClass
     * @param LogMessageLevelInterface|null $level
     * @param Throwable|null $throwable
     * @param DateTimeImmutable|null $date
     * @param array|null $dataBag
     */
    public function __construct(
        public string $message,
        public ?string $sourceClass = null,
        public ?LogMessageLevelInterface $level = LogLevelEnum::INFO,
        public ?Throwable $throwable = null,
        readonly public ?DateTimeImmutable $date = new DateTimeImmutable(),
        public ?array $dataBag = null,
    ) {}

    /**
     * @return LogMessageLevelInterface
     */
    public function getLevel(): LogMessageLevelInterface
    {
        return $this->level;
    }

    /**
     * @return string|null
     */
    public function getSourceClass(): ?string
    {
        return $this->sourceClass;
    }

    /**
     * @return array|null
     */
    public function getDataBag(): ?array
    {
        return $this->dataBag;
    }

    /**
     * @return DateTimeImmutable
     */
    public function getDate(): DateTimeImmutable
    {
        return $this->date;
    }

    /**
     * @return Throwable|null
     */
    public function getThrowable(): ?Throwable
    {
        return $this->throwable;
    }

    /**
     * @return string
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return '[' . $this->getDate()->format('Y-m-d H:i:s') . ']'
            . ' ' . ($this->getSourceClass() ?? '')
            . ($this->getThrowable() ? (':' .  ($this->getThrowable()->getLine() ?? '??')) : '') . "\r\n"
            . $this->getMessage() . "\r\n"
            . (!is_null($this->getThrowable()) ? ($this->getThrowable()->getTraceAsString() . "\r\n") : '')
            . (!empty($this->getDataBag()) ? (json_encode(ObjectHelper::getAsArray($this->getDataBag()), JSON_UNESCAPED_UNICODE) . "\r\n") : '')
            . "---\r\n";
    }
}
