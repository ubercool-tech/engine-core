<?php

namespace Engine\Component\Logger;

use Engine\Component\FileProcessor\Entity\LogFile;
use Engine\Component\FileProcessor\Exception\FileProcessorNotFoundException;
use Engine\Component\FileProcessor\Service\FileProcessorService;
use Engine\Component\Logger\Dto\LogMessage;
use Engine\Component\Logger\Enum\LogLevelEnum;
use Engine\Component\Logger\Interface\LoggerInterface;

class FileLogger implements LoggerInterface
{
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
     */
    private function ensureDir(): void
    {
        if (!is_dir($this->logPath)) {
            mkdir($this->logPath, 0750, true);
        }
    }
}
