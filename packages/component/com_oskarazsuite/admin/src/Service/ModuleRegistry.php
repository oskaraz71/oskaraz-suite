<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class ModuleRegistry
{
    public static function getModules(): array
    {
        $modules = [
            [
                'id'          => 'notifications',
                'title'       => 'oPranešimai',
                'type'        => 'component',
                'element'     => 'com_opranesimai',
                'iconType'    => 'image',
                'icon'        => 'notifications.svg',
                'iconClass'   => 'osk-icon-communication',
                'description' => 'Pranešimai, kvietimai ir narių atsakymai.',
                'lines'       => ['Dėžutė' => 'PWA', 'Atsakymai' => 'Taip / Ne'],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'opengraph',
                'title'       => 'Open Graph',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazopengraph',
                'iconType'    => 'image',
                'icon'        => 'opengraph.svg',
                'iconClass'   => 'osk-icon-og',
                'description' => 'Open Graph, Twitter Cards ir Canonical URL.',
                'lines'       => [
                    'Facebook' => 'Ready',
                    'Twitter'  => 'Ready',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'security',
                'title'       => 'oSecurity',
                'type'        => 'component',
                'element'     => 'com_osecurity',
                'iconType'    => 'image',
                'icon'        => 'security.svg',
                'iconClass'   => 'osk-icon-security',
                'description' => 'Svetainės auditas, vientisumas ir incidentų prevencija.',
                'lines'       => [
                    'Failų auditas'     => '—',
                    'Kopijų priminimas' => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'seo',
                'title'       => 'SEO',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazseo',
                'iconType'    => 'image',
                'icon'        => 'seo.svg',
                'iconClass'   => 'osk-icon-seo',
                'description' => 'SEO analizė ir optimizavimas.',
                'lines'       => [
                    'Meta'   => '—',
                    'Schema' => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'communication',
                'title'       => 'oKomunikacija',
                'type'        => 'component',
                'element'     => 'com_memberreminders',
                'iconType'    => 'image',
                'icon'        => 'communication.svg',
                'iconClass'   => 'osk-icon-communication',
                'description' => 'Narių komunikacija, šablonai ir kampanijos.',
                'lines'       => [
                    'Šablonai'   => '—',
                    'Kampanijos' => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'events',
                'title'       => 'Events',
                'type'        => 'component',
                'element'     => 'com_jevents',
                'iconType'    => 'image',
                'icon'        => 'events.svg',
                'iconClass'   => 'osk-icon-events',
                'description' => 'JEvents renginių ir kalendoriaus integracija.',
                'lines'       => [
                    'JEvents' => '—',
                    'iCal'    => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'diagnostics',
                'title'       => 'oDiagnostic',
                'type'        => 'component',
                'element'     => 'com_oskarazdiagnostics',
                'iconType'    => 'image',
                'icon'        => 'diagnostics.svg',
                'iconClass'   => 'osk-icon-diagnostics',
                'description' => 'Svetainės diagnostika ir metaduomenų redagavimas.',
                'lines'       => [
                    'Paskutinis' => '—',
                    'Rezultatas' => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'obalsas',
                'title'       => 'oBalsas',
                'type'        => 'component',
                'element'     => 'com_oskarazbalsas',
                'iconType'    => 'image',
                'icon'        => 'obalsas.svg',
                'iconClass'   => 'osk-icon-obalsas',
                'description' => 'Elektroninių balsavimų, apklausų ir rinkimų sistema.',
                'lines'       => [
                    'Balsavimai' => 'Ready',
                    'Apklausos'  => 'Ready',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'updates',
                'title'       => 'Updates',
                'type'        => 'component',
                'element'     => 'com_joomlaupdate',
                'iconType'    => 'image',
                'icon'        => 'updates.svg',
                'iconClass'   => 'osk-icon-updates',
                'description' => 'Atnaujinimų ir pranešimų būsena.',
                'lines'       => [
                    'Patikrinimas' => '—',
                    'Pranešimai'   => '—',
                ],
                'button'      => 'Tikrinti',
            ],

        ];

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $visibleModules = [];

        foreach ($modules as $module) {
            $query = $db->getQuery(true)
                ->select([
                    $db->quoteName('extension_id'),
                    $db->quoteName('enabled'),
                ])
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = :type')
                ->where($db->quoteName('element') . ' = :element')
                ->bind(':type', $module['type'])
                ->bind(':element', $module['element']);

            if ($module['type'] === 'plugin') {
                $query
                    ->where($db->quoteName('folder') . ' = :folder')
                    ->bind(':folder', $module['folder']);
            }

            $db->setQuery($query);
            $extension = $db->loadObject();

            // Neįdiegtų programų kortelių nerodome.
            if (!$extension) {
                continue;
            }

            $module['installed'] = true;
            $module['enabled']   = (bool) $extension->enabled;
            $module['active']    = (bool) $extension->enabled;
            $module['status']    = $extension->enabled ? 'active' : 'inactive';

            $visibleModules[] = $module;
        }

        return $visibleModules;
    }
}
