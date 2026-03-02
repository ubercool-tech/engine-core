<?php

namespace Engine\Component\FileProcessor\Entity;

abstract class AbstractFile
{
    public function __construct(
        public string $path,
        public bool $isNew = true,
        public bool $isSaved = false,
        public bool $isFileExists = false,
    ) {
        $this->isFileExists = is_file($this->path);
    }
}
