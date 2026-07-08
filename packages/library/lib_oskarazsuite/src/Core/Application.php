<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  lib_oskarazsuite
 */

namespace Oskaraz\Suite\Core;

defined('_JEXEC') or die;

final class Application
{
    public static function version(): string
    {
        return Version::get();
    }

    public static function name(): string
    {
        return Version::name();
    }

    public static function environment(): array
    {
        return Environment::get();
    }
}