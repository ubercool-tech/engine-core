<?php

namespace Engine\Component\FileProcessor\Interface\Processor;

use Engine\Component\FileProcessor\Entity\AbstractFile;
use Engine\Component\FileProcessor\Interface\File\ReadableFileInterface;

interface FileReadProcessorInterface extends FileProcessorInterface
{
    public function read(ReadableFileInterface $file): AbstractFile;
}
