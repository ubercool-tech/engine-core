<?php

namespace Engine\Component\FileProcessor\Service\Processor;

use Engine\Component\Engine\Exception\File\EngineFileException;
use Engine\Component\Engine\Object\StringCollection;
use Engine\Component\FileProcessor\entity\AbstractFile;
use Engine\Component\FileProcessor\Entity\XlsxFile;
use Engine\Component\FileProcessor\Interface\File\ReadableFileInterface;
use Engine\Component\FileProcessor\Interface\File\WritableFileInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileReadProcessorInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileWriteProcessorInterface;

class XlsxFileProcessor implements FileWriteProcessorInterface, FileReadProcessorInterface
{
    public function __construct()
    {
        if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new EngineFileException('Extension PhpOffice\PhpSpreadsheet is required to work with xlsx files');
        }
    }

    /**
     * @return StringCollection
     */
    public function getSupportedFileClassCollection(): StringCollection
    {
        return new StringCollection(
            XlsxFile::class,
        );
    }

    /**
     * @param ReadableFileInterface $file
     *
     * @return AbstractFile
     */
    public function read(ReadableFileInterface $file): AbstractFile
    {
        return new XlsxFile(
            path: $file->path,
            contents: PhpOffice\PhpSpreadsheet\IOFactory::load($file->path),
            isNew: false,
        );
    }

    /**
     * @param XlsxFile $file
     *
     * @return AbstractFile
     */
    public function write(WritableFileInterface $file): AbstractFile
    {
        $writer = PhpOffice\PhpSpreadsheet\IOFactory::createWriter($file->getContents(), "Xlsx");
        $writer->save($file->path);
        $file->isSaved = true;

        return $file;
    }
}
