<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\Service;

defined('_JEXEC') or die;

final class ModuleRegistry
{
    public static function getModules(): array
    {
        return [
            [
                'id'          => 'opengraph',
                'title'       => 'Open Graph',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazopengraph',
                'icon'        => 'osk',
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
                'title'       => 'Security',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazsecurity',
                'icon'        => '🛡',
                'iconClass'   => 'osk-icon-security',
                'description' => 'Svetainės saugumo stebėsena.',
                'lines'       => [
                    'File Integrity' => '—',
                    'Malware Scan'   => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'seo',
                'title'       => 'SEO',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazseo',
                'icon'        => 'SEO',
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
    'title'       => 'Komunikacija',
    'type'        => 'component',
    'element'     => 'com_memberreminders',
    'iconType'    => 'class',
    'icon'        => 'icon-envelope',
    'iconClass'   => 'osk-icon-communication',
    'description' => 'Narių komunikacija, šablonai ir kampanijos.',
    'lines'       => [
        'Šablonai'  => '—',
        'Kampanijos' => '—',
    ],
    'button'      => 'Valdyti',
],

            [
                'id'          => 'events',
                'title'       => 'Events',
                'type'        => 'component',
                'element'     => 'com_jevents',
                'icon'        => '📅',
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
                'title'       => 'Diagnostics',
                'type'        => 'component',
                'element'     => 'com_oskarazdiagnostics',
                'icon'        => '🔧',
                'iconClass'   => 'osk-icon-diagnostics',
                'description' => 'Sistemos diagnostika.',
                'lines'       => [
                    'Paskutinis' => '—',
                    'Rezultatas' => '—',
                ],
                'button'      => 'Valdyti',
            ],

            [
                'id'          => 'updates',
                'title'       => 'Updates',
                'type'        => 'component',
                'element'     => 'com_joomlaupdate',
                'icon'        => '↻',
                'iconClass'   => 'osk-icon-updates',
                'description' => 'Atnaujinimų ir pranešimų būsena.',
                'lines'       => [
                    'Patikrinimas' => '—',
                    'Pranešimai'   => '—',
                ],
                'button'      => 'Tikrinti',
            ],
        ];
    }
}