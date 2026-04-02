<?php

namespace Engine\Component\FileProcessor\Interface\Processor;

use Engine\Component\Engine\Object\StringCollection;

interface FileProcessorInterface
{
    /**
     * @return StringCollection
     */
    public function getSupportedFileClassCollection(): StringCollection;
}
