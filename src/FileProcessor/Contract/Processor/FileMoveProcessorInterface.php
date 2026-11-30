<?php

namespace Engine\FileProcessor\Contract\Processor;

use Engine\FileProcessor\Contract\File\MovableFileInterface;
use Engine\FileProcessor\Struct\AbstractFile;

interface FileMoveProcessorInterface extends FileProcessorInterface
{
    public function move(MovableFileInterface $file, string $targetPath): AbstractFile;
}
