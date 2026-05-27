<?php

namespace Engine\FileProcessor\Service\Processor;

use Engine\Core\App\Exception\CoreException;
use Engine\Core\Collection\StringCollection;
use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Contract\File\WritableFileInterface;
use Engine\FileProcessor\Contract\Processor\FileProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileReadProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileWriteProcessorInterface;
use Engine\FileProcessor\Exception\CoreFileProcessorException;
use Engine\FileProcessor\Struct\AbstractFile;
use Engine\FileProcessor\Struct\LogFile;

class LogFileProcessor implements FileWriteProcessorInterface, FileReadProcessorInterface, FileProcessorInterface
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

    /**
     * @param ReadableFileInterface $file
     *
     * @return AbstractFile
     */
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
     * @throws CoreException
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
            throw new CoreFileProcessorException(
                message: 'Unable to save log file: ' . $file->path,
                sourceClass: self::class,
                context: [
                    'file' => $file->path,
                ]
            );
        }

        $file->isSaved = true;

        return $file;
    }
}
