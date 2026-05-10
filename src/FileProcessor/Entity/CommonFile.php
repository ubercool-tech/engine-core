<?php

namespace Engine\FileProcessor\Entity;

use Engine\FileProcessor\Contract\File\FileInterface;
use Engine\FileProcessor\Contract\File\MovableFileInterface;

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
