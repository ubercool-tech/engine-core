<?php

namespace Engine\FileProcessor\Struct;


use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Contract\File\WritableFileInterface;

class LogFile extends AbstractFile implements ReadableFileInterface, WritableFileInterface
{

}
