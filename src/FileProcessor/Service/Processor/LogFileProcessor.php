<?php

namespace Engine\FileProcessor\Service\Processor;

use Engine\Core\App\Exception\CoreException;
use Engine\Core\Collection\StringCollection;
use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Contract\File\WritableFileInterface;
use Engine\FileProcessor\Contract\Processor\FileReadProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileWriteProcessorInterface;
use Engine\FileProcessor\Entity\AbstractFile;
use Engine\FileProcessor\Entity\LogFile;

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
            throw new CoreException('Unable to save log file: ' . $file->path);
        }

        $file->isSaved = true;

        return $file;
    }
}
