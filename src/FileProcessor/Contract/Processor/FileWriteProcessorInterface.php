<?php

namespace Engine\FileProcessor\Contract\Processor;

use Engine\FileProcessor\Contract\File\WritableFileInterface;
use Engine\FileProcessor\Struct\AbstractFile;

interface FileWriteProcessorInterface
{
    public function write(WritableFileInterface $file): AbstractFile;
}
