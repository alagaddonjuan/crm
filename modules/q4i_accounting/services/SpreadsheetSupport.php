<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Loads PhpSpreadsheet safely across clean ZipStream v2/v3 or hybrid overwritten vendor folders
 * without modifying external modules/surveys/vendor files.
 */
class SpreadsheetSupport
{
    /** @var bool */
    protected static $loaded = false;

    /**
     * @return bool
     */
    public static function load()
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $enumFile = FCPATH . 'modules/surveys/vendor/myclabs/php-enum/src/Enum.php';
            if (!class_exists('MyCLabs\\Enum\\Enum', false) && file_exists($enumFile)) {
                require_once $enumFile;
            }
            $autoload = FCPATH . 'modules/surveys/vendor/autoload.php';
            if (file_exists($autoload)) {
                require_once $autoload;
            }

            // Guard against hybrid ZipStream v2+v3 vendor directory where Option\Archive lingers beside OperationMode
            if (!class_exists('PhpOffice\\PhpSpreadsheet\\Writer\\ZipStream0', false)
                && class_exists('ZipStream\\OperationMode')
                && class_exists('ZipStream\\Option\\Archive')) {
                require_once __DIR__ . '/ZipStream0Shim.php';
            }
        }

        return class_exists('\\PhpOffice\\PhpSpreadsheet\\IOFactory', false);
    }
}
