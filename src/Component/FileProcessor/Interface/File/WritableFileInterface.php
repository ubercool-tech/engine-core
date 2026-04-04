<?php

namespace Engine\Component\FileProcessor\Interface\File;

interface WritableFileInterface extends FileInterface
{
    public function setContents(mixed $contents): FileInterface;
}
