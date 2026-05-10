<?php

namespace Engine\FileProcessor\Entity;


use Engine\FileProcessor\Contract\File\FileInterface;
use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Contract\File\WritableFileInterface;

class LogFile extends AbstractFile implements ReadableFileInterface, WritableFileInterface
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
            isSaved: $isSaved,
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
     * @return FileInterface
     */
    public function setContents(mixed $contents): FileInterface
    {
        $this->contents = $contents;

        return $this;
    }

    /**
     * @param bool $isSaved
     *
     * @return FileInterface
     */
    public function setIsSaved(bool $isSaved): FileInterface
    {
        $this->isSaved = $isSaved;

        return $this;
    }
}
