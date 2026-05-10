<?php

namespace Engine\FileProcessor\Contract\Processor;

use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Entity\AbstractFile;

interface FileReadProcessorInterface extends FileProcessorInterface
{
    public function read(ReadableFileInterface $file): AbstractFile;
}
