<?php

namespace Engine\Component\FileProcessor\Interface\Processor;

use Engine\Component\FileProcessor\Entity\AbstractFile;
use Engine\Component\FileProcessor\Interface\File\WritableFileInterface;

interface FileWriteProcessorInterface extends FileProcessorInterface
{
    public function write(WritableFileInterface $file): AbstractFile;
}
