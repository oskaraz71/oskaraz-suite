<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  lib_oskarazsuite
 */

namespace Oskaraz\Suite\Core;

defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

final class Environment
{
    /**
     * Grąžina informaciją apie aplinką.
     */
    public static function get(): array
    {
        return [
            'framework' => Application::name(),
            'frameworkVersion' => Application::version(),
            'joomlaVersion' => defined('JVERSION') ? JVERSION : 'Unknown',
            'phpVersion' => PHP_VERSION,
            'siteUrl' => rtrim(Uri::root(), '/'),
            'serverOs' => PHP_OS_FAMILY,
        ];
    }
}