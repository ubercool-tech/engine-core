<?php

namespace Engine\FileProcessor\Contract\Processor;

use Engine\FileProcessor\Contract\File\WritableFileInterface;
use Engine\FileProcessor\Entity\AbstractFile;

interface FileWriteProcessorInterface extends FileProcessorInterface
{
    public function write(WritableFileInterface $file): AbstractFile;
}
