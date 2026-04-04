<?php

namespace Engine\Component\FileProcessor\Entity;

use Engine\Component\FileProcessor\Interface\File\FileInterface;
use Engine\Component\FileProcessor\Interface\File\MovableFileInterface;

class CommonFile extends AbstractFile implements MovableFileInterface
{
    /**
     * @param string $path
     */
    public function __construct(
        public string $path,
    ) {
        parent::__construct(
            path: $path,
        );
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
