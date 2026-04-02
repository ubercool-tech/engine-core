<?php

namespace Engine\Component\FileProcessor\Service\Processor;

use Engine\Component\Engine\Object\StringCollection;
use Engine\Component\FileProcessor\entity\AbstractFile;
use Engine\Component\FileProcessor\Entity\XlsxFile;
use Engine\Component\FileProcessor\Interface\File\ReadableFileInterface;
use Engine\Component\FileProcessor\Interface\File\WritableFileInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileReadProcessorInterface;
use Engine\Component\FileProcessor\Interface\Processor\FileWriteProcessorInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;

class XlsxFileProcessor implements FileWriteProcessorInterface, FileReadProcessorInterface
{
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
            contents: IOFactory::load($file->path),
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
        $writer = IOFactory::createWriter($file->getContents(), "Xlsx");
        $writer->save($file->path);
        $file->isSaved = true;

        return $file;
    }
}
