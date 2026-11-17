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
        $db = Factory::getDbo();
        $application = Factory::getApplication();

        try {
            $databaseVersion = (string) $db->getVersion();
        } catch (\Throwable $exception) {
            $databaseVersion = '—';
        }

        $https = Uri::getInstance()->isSsl();
        $robotsPath = JPATH_ROOT . '/robots.txt';
        $sitemapCandidates = [
            JPATH_ROOT . '/sitemap.xml',
            JPATH_ROOT . '/sitemap_index.xml',
        ];

        $sitemapFound = false;

        foreach ($sitemapCandidates as $candidate) {
            if (is_file($candidate)) {
                $sitemapFound = true;
                break;
            }
        }

        // A dynamic sitemap is a declared address, not necessarily a physical file.
        // Do not issue network requests while rendering the Suite dashboard.
        $sitemapDeclared = false;
        if (is_readable($robotsPath)) {
            $robotsText = file_get_contents($robotsPath, false, null, 0, 262144);
            $sitemapDeclared = (bool) preg_match('/^\s*Sitemap\s*:\s*https?:\/\/[^\s#]+/mi', $robotsText ?: '');
        }

        $component = self::getComponent('com_oskarazsuite');

        return [
            'joomla'           => defined('JVERSION') ? JVERSION : '—',
            'php'              => PHP_VERSION,
            'database'         => $databaseVersion,
            'site'             => rtrim(Uri::root(), '/'),
            'site_name'        => (string) $application->get('sitename', ''),
            'component_version'=> self::getVersion($component) !== '—'
                ? self::getVersion($component)
                : '0.4.6',
            'https'            => $https,
            'robots'           => is_file($robotsPath),
            'sitemap'          => $sitemapFound || $sitemapDeclared,
            'sitemap_declared' => $sitemapDeclared,
            'server_time'      => Factory::getDate()->format('Y-m-d H:i'),
        ];
    }

    public static function getExtension(string $type, string $folder, string $element): ?object
    {
        $db = Factory::getDbo();

        $query = $db->getQuery(true)
            ->select($db->quoteName([
                'extension_id',
                'name',
                'type',
                'folder',
                'element',
                'enabled',
                'manifest_cache',
                'params',
            ]))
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
            ->select($db->quoteName([
                'extension_id',
                'name',
                'type',
                'element',
                'enabled',
                'manifest_cache',
                'params',
            ]))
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
