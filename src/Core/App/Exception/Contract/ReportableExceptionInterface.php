<?php

namespace Engine\Core\App\Exception\Contract;

use Engine\Logger\Contract\LogMessageLevelInterface;

interface ReportableExceptionInterface
{
    /**
     * @return array|null
     */
    public function getContext(): ?array;

    /**
     * @return bool
     */
    public function isReportable(): bool;

    /**
     * @return LogMessageLevelInterface
     */
    public function getLogLevel(): LogMessageLevelInterface;

    /**
     * @return string|null
     */
    public function getSourceClass(): ?string;
}
