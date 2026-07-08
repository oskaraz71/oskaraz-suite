<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\Helper;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

final class DashboardHelper
{
    public static function getEnvironment(): array
    {
        return [
            'joomla' => defined('JVERSION') ? JVERSION : '—',
            'php' => PHP_VERSION,
            'site' => rtrim(Uri::root(), '/'),
            'component_version' => '0.4.0',
        ];
    }

    public static function getExtension(string $type, string $folder, string $element): ?object
    {
        $db = Factory::getDbo();

        $query = $db->getQuery(true)
            ->select($db->quoteName(['extension_id', 'name', 'type', 'folder', 'element', 'enabled', 'manifest_cache', 'params']))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote($type))
            ->where($db->quoteName('folder') . ' = ' . $db->quote($folder))
            ->where($db->quoteName('element') . ' = ' . $db->quote($element));

        try {
            $db->setQuery($query);
            $extension = $db->loadObject();
        } catch (\Throwable $exception) {
            return null;
        }

        return $extension ?: null;
    }

    public static function getComponent(string $element): ?object
    {
        $db = Factory::getDbo();

        $query = $db->getQuery(true)
            ->select($db->quoteName(['extension_id', 'name', 'type', 'element', 'enabled', 'manifest_cache', 'params']))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('element') . ' = ' . $db->quote($element));

        try {
            $db->setQuery($query);
            $extension = $db->loadObject();
        } catch (\Throwable $exception) {
            return null;
        }

        return $extension ?: null;
    }

    public static function getVersion(?object $extension): string
    {
        if (!$extension || empty($extension->manifest_cache)) {
            return '—';
        }

        $manifest = json_decode((string) $extension->manifest_cache, true);

        return is_array($manifest) && !empty($manifest['version'])
            ? (string) $manifest['version']
            : '—';
    }

    public static function isEnabled(?object $extension): bool
    {
        return $extension !== null && (int) ($extension->enabled ?? 0) === 1;
    }
}