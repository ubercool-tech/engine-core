<?php

namespace Engine\Component\FileProcessor\Interface\File;

interface ReadableFileInterface extends FileInterface
{
    public function getContents(): mixed;
}
