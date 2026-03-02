<?php

namespace Engine\Component\FileProcessor\Interface\File;

interface MovableFileInterface extends FileInterface
{
    public function setPath(string $targetPath): MovableFileInterface;
}
