<?php

namespace Engine\Component\FileProcessor\Entity;

use Engine\Component\FileProcessor\Interface\File\ReadableFileInterface;
use Engine\Component\FileProcessor\Interface\File\WritableFileInterface;

class XlsxFile extends AbstractFile implements ReadableFileInterface, WritableFileInterface
{
    /**
     * @param string $path
     * @param mixed $contents
     * @param bool $isNew
     * @param bool $isSaved
     */
    public function __construct(
        public string $path,
        private mixed $contents,
        public bool $isNew = true,
        public bool $isSaved = false
    ) {
        parent::__construct(
            path: $path,
            isNew: $isNew,
            isSaved: $isSaved
        );
    }

    /**
     * @return mixed
     */
    public function getContents(): mixed
    {
        return $this->contents;
    }

    /**
     * @param mixed $contents
     *
     * @return void
     */
    public function setContents(mixed $contents)
    {
        $this->contents = $contents;
    }
}
