<?php

namespace Engine\Component\Logger\Dto;

use DateTimeImmutable;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Throwable;

class LogMessage
{
    /**
     * @param string $message
     * @param string $class
     * @param LogLevelEnum|null $messageLevel
     * @param Throwable|null $throwable
     * @param DateTimeImmutable|null $date
     * @param mixed|null $extraData
     */
    public function __construct(
        public string $message,
        public string $class,
        public ?LogLevelEnum $messageLevel = LogLevelEnum::INFO,
        public ?Throwable $throwable = null,
        readonly public ?DateTimeImmutable $date = new DateTimeImmutable(),
        public ?array $extraData = null,
    ) {}

    public function __toString(): string
    {
        return '[' . $this->date->format('Y-m-d H:i:s') . ']'
            . ' ' . ($this->class ?? '')
            . ($this->throwable ? (':' .  ($this->throwable?->getLine() ?? '??')) : '') . "\r\n"
            . $this->message . "\r\n"
            . ($this->throwable ? $this->throwable->getTraceAsString() . "\r\n" : '')
            . ($this->extraData ? json_encode($this->extraData, JSON_UNESCAPED_UNICODE) . "\r\n" : '')
            . "---\r\n";
    }
}
