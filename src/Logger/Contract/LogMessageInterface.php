<?php

namespace Engine\Logger\Contract;

use DateTimeImmutable;
use Throwable;

interface LogMessageInterface
{
    /**
     * @return string
     */
    public function getMessage(): string;

    /**
     * @return LogMessageLevelInterface
     */
    public function getLevel(): LogMessageLevelInterface;

    /**
     * @return string|null
     */
    public function getSourceClass(): ?string;

    /**
     * @return array|null
     */
    public function getDataBag(): ?array;

    /**
     * @return DateTimeImmutable
     */
    public function getDate(): DateTimeImmutable;

    /**
     * @return Throwable|null
     */
    public function getThrowable(): ?Throwable;

    /**
     * @return string
     */
    public function __toString(): string;
}
