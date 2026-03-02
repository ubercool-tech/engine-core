<?php

namespace Engine\Component\FileProcessor\Interface\File;

interface FileInterface
{
    public function setIsSaved(bool $isSaved): self;
}
