<?php

namespace Engine\FileProcessor\Contract\File;

interface ReadableFileInterface extends FileInterface
{
    public function getContents(): mixed;
}
