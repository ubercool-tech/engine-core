<?php

namespace Engine\Component\FileProcessor\Service\Processor;

use Engine\Component\FileProcessor\Entity\AbstractFile;
use Engine\Component\FileProcessor\Entity\CommonFile;
use Engine\Component\FileProcessor\Interface\File\MovableFileInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileMoveProcessorInterface;
use Module\Common\Component\StringCollection;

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
