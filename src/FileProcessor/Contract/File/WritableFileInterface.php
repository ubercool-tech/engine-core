<?php

namespace Engine\FileProcessor\Contract\File;

interface WritableFileInterface extends FileInterface
{
    public function setContents(mixed $contents): FileInterface;
}
