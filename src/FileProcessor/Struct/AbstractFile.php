<?php

namespace Engine\FileProcessor\Struct;

use Engine\FileProcessor\Contract\File\FileInterface;
use Engine\FileProcessor\Contract\File\MovableFileInterface;

abstract class AbstractFile implements MovableFileInterface
{
    private bool $isFileExists = false;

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
        $this->isFileExists = is_file($this->path);
    }

    /**
     * @return bool
     */
    public function isFileExists(): bool
    {
        return $this->isFileExists;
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
     * @return bool
     */
    public function isSaved(): bool
    {
        return $this->isSaved;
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

    /**
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }

    /**
     * @param string $targetPath
     *
     * @return MovableFileInterface
     */
    public function setPath(string $targetPath): MovableFileInterface
    {
        $this->path = $targetPath;

        return $this;
    }
}
