<?php

namespace Engine\FileProcessor\Contract\Processor;

use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Struct\AbstractFile;

interface FileReadProcessorInterface
{
    public function read(ReadableFileInterface $file): AbstractFile;
}
