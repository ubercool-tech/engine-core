<?php

namespace Engine\FileProcessor\Service\Processor;

use Engine\Core\Collection\StringCollection;
use Engine\FileProcessor\Contract\File\ReadableFileInterface;
use Engine\FileProcessor\Contract\File\WritableFileInterface;
use Engine\FileProcessor\Contract\Processor\FileReadProcessorInterface;
use Engine\FileProcessor\Contract\Processor\FileWriteProcessorInterface;
use Engine\FileProcessor\Entity\AbstractFile;
use Engine\FileProcessor\Entity\XlsxFile;
use Engine\FileProcessor\Exception\CoreFileException;

class XlsxFileProcessor implements FileWriteProcessorInterface, FileReadProcessorInterface
{
    public function __construct()
    {
        if (class_exists('PhpOffice\PhpSpreadsheet\IOFactory')) {
            throw new CoreFileException('Extension PhpOffice\PhpSpreadsheet is required to work with xlsx files');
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
