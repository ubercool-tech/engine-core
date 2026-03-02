<?php

namespace Engine\Component\FileProcessor\Service;

use Engine\Component\FileProcessor\Entity\AbstractFile;
use Engine\Component\FileProcessor\Exception\FileProcessorNotFoundException;
use Engine\Component\FileProcessor\Interface\File\FileInterface;
use Engine\Component\FileProcessor\Interface\File\MovableFileInterface;
use Engine\Component\FileProcessor\Interface\File\ReadableFileInterface;
use Engine\Component\FileProcessor\Interface\File\WritableFileInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileMoveProcessorInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileProcessorInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileReadProcessorInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileWriteProcessorInterface;

final class FileProcessorService
{
    /**
     * @var FileProcessorInterface[]
     */
    private $fileProcessorMapping = [];

    public function __construct(
        FileProcessorInterface ...$fileProcessor,
    ) {
        foreach ($fileProcessor as $fileProcessorItem) {
            foreach ($fileProcessorItem->getSupportedFileClassCollection() as $fileClassCollection) {
                foreach ($fileClassCollection as $fileClassName) {
                    $this->fileProcessorMapping[$fileClassName] = $fileProcessorItem;
                }
            }
        }
    }

    /**
     * @param WritableFileInterface $file
     *
     * @return AbstractFile
     *
     * @throws FileProcessorNotFoundException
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
     * @throws FileProcessorNotFoundException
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
     * @throws FileProcessorNotFoundException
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
     * @throws FileProcessorNotFoundException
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

        throw new FileProcessorNotFoundException();
    }
}
