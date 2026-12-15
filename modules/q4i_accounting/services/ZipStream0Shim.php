<?php

namespace PhpOffice\PhpSpreadsheet\Writer;

use ZipStream\ZipStream;

/**
 * Namespace-scoped ZipStream0 bridge loaded only when ZipStream v3 OperationMode
 * and orphaned v2 Option\Archive coexist in surveys/vendor.
 */
class ZipStream0
{
    /**
     * @param resource $fileHandle
     */
    public static function newZipStream($fileHandle): ZipStream
    {
        return class_exists(\ZipStream\OperationMode::class)
            ? ZipStream3::newZipStream($fileHandle)
            : ZipStream2::newZipStream($fileHandle);
    }
}
