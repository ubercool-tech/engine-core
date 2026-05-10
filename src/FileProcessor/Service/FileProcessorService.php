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
use Engine\FileProcessor\Entity\AbstractFile;
use Engine\FileProcessor\Exception\FileProcessorNotFoundException;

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
