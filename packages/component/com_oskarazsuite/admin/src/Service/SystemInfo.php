<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ExtensionHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Throwable;

final class SystemInfo
{
    /**
     * Grąžina pagrindinę Oskaraz Suite ir serverio informaciją.
     *
     * @return array<string, string|bool>
     */
    public static function getInfo(): array
    {
        $extension = ExtensionHelper::getExtensionRecord(
            'com_oskarazsuite',
            'component'
        );

        $manifest = [];

        if ($extension && !empty($extension->manifest_cache)) {
            $decodedManifest = json_decode(
                (string) $extension->manifest_cache,
                true
            );

            if (is_array($decodedManifest)) {
                $manifest = $decodedManifest;
            }
        }

        return [
            'product'          => 'Oskaraz Suite',
            'componentVersion' => (string) ($manifest['version'] ?? '—'),
            'creationDate'     => (string) ($manifest['creationDate'] ?? '—'),
            'author'           => (string) (
                $manifest['author']
                ?? 'Oskaras Jankauskas | Oskaraz'
            ),
            'license'          => (string) (
                $manifest['license']
                ?? 'GNU General Public License version 2 or later'
            ),
            'joomlaVersion'    => defined('JVERSION') ? JVERSION : '—',
            'phpVersion'       => PHP_VERSION,
            'databaseVersion'  => self::getDatabaseVersion(),
            'webServer'        => self::getWebServer(),
            'httpsEnabled'     => Uri::getInstance()->isSsl(),
        ];
    }

    private static function getDatabaseVersion(): string
    {
        try {
            $database = Factory::getContainer()->get(DatabaseInterface::class);

            return (string) $database->getVersion();
        } catch (Throwable) {
            return '—';
        }
    }

    private static function getWebServer(): string
    {
        $serverSoftware = $_SERVER['SERVER_SOFTWARE'] ?? '';

        return $serverSoftware !== ''
            ? (string) $serverSoftware
            : '—';
    }
}