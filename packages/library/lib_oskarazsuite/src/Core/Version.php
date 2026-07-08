<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  lib_oskarazsuite
 */

namespace Oskaraz\Suite\Core;

defined('_JEXEC') or die;

final class Version
{
    /**
     * Framework versija.
     */
    public const VERSION = '0.1.0';

    /**
     * Framework pavadinimas.
     */
    public const NAME = 'Oskaraz Suite';

    public static function get(): string
    {
        return self::VERSION;
    }

    public static function name(): string
    {
        return self::NAME;
    }
}