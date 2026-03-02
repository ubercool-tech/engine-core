<?php

namespace Engine\Component\FileProcessor\Interface\Processor;

use Engine\Component\FileProcessor\Entity\AbstractFile;
use Engine\Component\FileProcessor\Interface\File\MovableFileInterface;

interface FileMoveProcessorInterface extends FileProcessorInterface
{
    public function move(MovableFileInterface $file, string $targetPath): AbstractFile;
}
