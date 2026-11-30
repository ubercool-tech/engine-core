<?php

namespace Engine\FileProcessor\Service;

use Engine\FileProcessor\Contract\File\FileInterface;
use Engine\FileProcessor\Contract\File\MovableFileInterface;
use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Contract\File\WritableFileInterface;
use Engine\FileProcessor\Contract\Processor\FileMoveProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileReadProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileWriteProcessorInterface;
use Engine\FileProcessor\Struct\AbstractFile;
use Engine\FileProcessor\Exception\CoreFileProcessorNotFoundException;

final class FileProcessorService
{
    /**
     * @var FileProcessorInterface[]
     */
    private array $fileProcessorMapping = [];

    public function __construct(
        FileProcessorInterface ...$fileProcessor,
    ) {
        foreach ($fileProcessor as $fileProcessorItem) {
            foreach ($fileProcessorItem->getSupportedFileClassCollection() as $fileClassCollection) {
                $this->fileProcessorMapping[$fileClassCollection] = $fileProcessorItem;
            }
        }
    }

    /**
     * @param WritableFileInterface $file
     *
     * @return AbstractFile
     *
     * @throws CoreFileProcessorNotFoundException
     */
    public function writeFile(WritableFileInterface $file): AbstractFile
    {
        return $this
            ->resolveProcessorForFile($file, FileWriteProcessorInterface::class)
            ->write($file);
    }

    /**
     * @param ReadableFileInterface $file
     *
     * @return AbstractFile
     *
     * @throws CoreFileProcessorNotFoundException
     */
    public function readFile(ReadableFileInterface $file): AbstractFile
    {
        return $this
            ->resolveProcessorForFile($file, FileReadProcessorInterface::class)
            ->read($file);
    }

    /**
     * @param MovableFileInterface $file
     * @param $targetPath
     *
     * @return AbstractFile
     *
     * @throws CoreFileProcessorNotFoundException
     */
    public function moveFile(MovableFileInterface $file, $targetPath): AbstractFile
    {
        return $this
            ->resolveProcessorForFile($file, FileMoveProcessorInterface::class)
            ->move($file, $targetPath);
    }

    /**
     * @param FileInterface $file
     * @param string $fileProcessorInterfaceClass
     *
     * @return FileProcessorInterface
     *
     * @throws CoreFileProcessorNotFoundException
     */
    private function resolveProcessorForFile(
        FileInterface $file,
        string $fileProcessorInterfaceClass
    ): FileProcessorInterface
    {
        $class = $file::class;

        while ($class) {
            if (isset($this->fileProcessorMapping[$class])) {
                $processor = $this->fileProcessorMapping[$class];

                if ($processor instanceof $fileProcessorInterfaceClass) {
                    return $processor;
                }
            }

            $class = get_parent_class($class);
        }

        throw new CoreFileProcessorNotFoundException(
            message: 'FileProcessor is not mapped for file',
            sourceClass: self::class,
            context: [
                'fileClass' => $file::class,
                'registeredProcessors' => array_keys($this->fileProcessorMapping)
            ]
        );
    }
}
