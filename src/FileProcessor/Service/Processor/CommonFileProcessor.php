<?php

namespace Engine\FileProcessor\Service\Processor;

use Engine\Core\Collection\StringCollection;
use Engine\FileProcessor\Contract\File\MovableFileInterface;
use Engine\FileProcessor\Contract\Processor\FileMoveProcessorInterface;
use Engine\FileProcessor\Struct\AbstractFile;
use Engine\FileProcessor\Struct\CommonFile;

class CommonFileProcessor implements FileMoveProcessorInterface
{
    /**
     * @return StringCollection
     */
    public function getSupportedFileClassCollection(): StringCollection
    {
        return new StringCollection(
            CommonFile::class,
        );
    }

    /**
     * @param MovableFileInterface $file
     *
     * @param string $targetPath
     *
     * @return AbstractFile
     */
    public function move(MovableFileInterface $file, string $targetPath): AbstractFile
    {
        rename($file->path, $targetPath);

        return $file
            ->setIsSaved(true)
            ->setPath($targetPath);
    }
}
