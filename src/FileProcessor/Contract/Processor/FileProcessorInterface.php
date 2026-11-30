<?php

namespace Engine\FileProcessor\Contract\Processor;

use Engine\Core\Collection\StringCollection;

interface FileProcessorInterface
{
    /**
     * @return StringCollection
     */
    public function getSupportedFileClassCollection(): StringCollection;
}
