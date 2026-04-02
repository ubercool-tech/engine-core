<?php

namespace Engine\Component\FileProcessor\Service\Processor;

use Engine\Component\Engine\Exception\Common\EngineException;
use Engine\Component\Engine\Object\StringCollection;
use Engine\Component\FileProcessor\Entity\AbstractFile;
use Engine\Component\FileProcessor\Entity\LogFile;
use Engine\Component\FileProcessor\Interface\File\ReadableFileInterface;
use Engine\Component\FileProcessor\Interface\File\WritableFileInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileReadProcessorInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileWriteProcessorInterface;

class LogFileProcessor implements FileWriteProcessorInterface, FileReadProcessorInterface
{
    /**
     * @return StringCollection
     */
    public function getSupportedFileClassCollection(): StringCollection
    {
        return new StringCollection(
            LogFile::class,
        );
    }

    public function read(ReadableFileInterface $file): AbstractFile
    {
        return new LogFile(
            path: $file->path,
            contents: file_get_contents($file->path),
            isNew: false
        );
    }

    /**
     * @param WritableFileInterface $file
     *
     * @return AbstractFile
     *
     * @throws EngineException
     */
    public function write(WritableFileInterface $file): AbstractFile
    {
        /**
         * @var LogFile $file
         */
        $result = file_put_contents(
            $file->path,
            $file->getContents(),
            FILE_APPEND
        );

        if (!$result) {
            throw new EngineException('Unable to save log file: ' . $file->path);
        }

        $file->isSaved = true;

        return $file;
    }
}
