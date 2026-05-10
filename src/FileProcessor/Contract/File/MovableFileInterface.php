<?php

namespace Engine\FileProcessor\Contract\File;

interface MovableFileInterface extends FileInterface
{
    public function setPath(string $targetPath): MovableFileInterface;
}
