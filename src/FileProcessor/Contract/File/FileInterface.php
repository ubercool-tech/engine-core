<?php

namespace Engine\FileProcessor\Contract\File;

interface FileInterface
{
    /**
     * @return string
     */
    public function getPath(): string;

    /**
     * @return bool
     */
    public function isFileExists(): bool;

    /**
     * @param bool $isSaved
     *
     * @return self
     */
    public function setIsSaved(bool $isSaved): self;

    /**
     * @return bool
     */
    public function isSaved(): bool;

    /**
     * @return mixed
     */
    public function getContents(): mixed;

    /**
     * @param mixed $contents
     *
     * @return FileInterface
     */
    public function setContents(mixed $contents): FileInterface;
}
