<?php

namespace Engine\Component\FileProcessor\Interface\Processor;

use Module\Common\Component\StringCollection;

interface FileProcessorInterface
{
    /**
     * @return StringCollection
     */
    public function getSupportedFileClassCollection(): StringCollection;
}
