<?php

namespace Engine\FileProcessor\Contract\File;

interface FileInterface
{
    public function setIsSaved(bool $isSaved): self;
}
