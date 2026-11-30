<?php

namespace Engine\Logger;

use Engine\Core\App\Exception\CoreException;
use Engine\FileProcessor\Exception\CoreFileProcessorNotFoundException;
use Engine\FileProcessor\Service\FileProcessorService;
use Engine\FileProcessor\Struct\LogFile;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Contract\LogMessageInterface;
use Engine\Logger\Contract\LogMessageLevelInterface;
use Engine\Logger\Enum\LogLevelEnum;
use Engine\Logger\Exception\CoreLoggerException;

class FileLogger implements LoggerInterface
{
    /**
     * @throws CoreException
     */
    public function __construct(
        public string $logPath,
        public FileProcessorService $processor,
        public LogMessageLevelInterface $logLevel = LogLevelEnum::ERROR,
    ) {
    }

    /**
     * @param LogMessageInterface $message
     *
     * @return void
     *
     * @throws CoreFileProcessorNotFoundException|CoreException
     */
    public function log(LogMessageInterface $message): void
    {
        $this->ensureDir();
        if ($message->getLevel()->value() > $this->logLevel->value()) {
            return;
        }

        $path = $this->logPath
            . DIRECTORY_SEPARATOR
            . $message->getLevel()->name() . '_'
            . preg_replace('/[^A-Za-z0-9_.-]+/', '_', $message->getSourceClass() ?? '') . '_'
            . $message->getDate()->format('Y-m-d') . '.log';

        $this
            ->processor
            ->writeFile(
                new LogFile(
                    path: $path,
                    contents: ((string) ($message)) . "\r\n",
                    isNew: true,
                    isSaved: true,
                )
            );
    }

    /**
     * @return void
     *
     * @throws CoreException
     */
    private function ensureDir(): void
    {
        if ($this->logPath === '') {
            throw new CoreLoggerException(
                'Empty log path directory'
            );
        }

        if (!is_dir($this->logPath)) {
            if (!mkdir($this->logPath, 0750, true)) {
                throw new CoreLoggerException(
                    'Could not create directory for logs: ' . $this->logPath
                );
            }
        }
    }
}
