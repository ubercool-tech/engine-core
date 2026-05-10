<?php

namespace Engine\Logger;

use Engine\Core\App\Exception\CoreException;
use Engine\FileProcessor\Entity\LogFile;
use Engine\FileProcessor\Exception\FileProcessorNotFoundException;
use Engine\FileProcessor\Service\FileProcessorService;
use Engine\Logger\Contract\LoggerInterface;
use Engine\Logger\Structure\LogMessage;
use Engine\Logger\Enum\LogLevelEnum;

class FileLogger implements LoggerInterface
{
    /**
     * @throws CoreException
     */
    public function __construct(
        public string $logPath,
        public string $logLevel,
        public FileProcessorService $processor,
    ) {
        $this->ensureDir();
    }

    /**
     * @param LogMessage $message
     * @return void
     *
     * @throws FileProcessorNotFoundException
     */
    public function log(LogMessage $message): void
    {
        if ($message->messageLevel->value > LogLevelEnum::{$this->logLevel}->value) {
            return;
        }

        $path = $this->logPath
            . DIRECTORY_SEPARATOR
            . $message->messageLevel->name . '_'
            . $message->class . '_'
            . $message->date->format('Y-m-d') . '.log';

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
            throw new CoreException('Empty log path directory');
        }
        if (!is_dir($this->logPath)) {
            if (!mkdir($this->logPath, 0750, true)) {
                throw new CoreException('Could not create directory for logs: ' . $this->logPath);
            }
        }
    }
}
