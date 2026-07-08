<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\Service;

defined('_JEXEC') or die;

final class ModuleRegistry
{
    /**
     * Registruoti Oskaraz Suite moduliai.
     */
    public static function getModules(): array
    {
        return [

            [
                'id'          => 'opengraph',
                'title'       => 'Open Graph',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazopengraph',
                'icon'        => 'share-alt',
                'description' => 'Open Graph, Twitter Cards ir Canonical URL.'
            ],

            [
                'id'          => 'communication',
                'title'       => 'Komunikacija',
                'type'        => 'component',
                'element'     => 'com_memberreminders',
                'icon'        => 'envelope',
                'description' => 'Narių komunikacijos ir priminimų sistema.'
            ],

            [
                'id'          => 'security',
                'title'       => 'Security',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazsecurity',
                'icon'        => 'shield-alt',
                'description' => 'Svetainės saugumo stebėsena.'
            ],

            [
                'id'          => 'diagnostics',
                'title'       => 'Diagnostics',
                'type'        => 'component',
                'element'     => 'com_oskarazdiagnostics',
                'icon'        => 'stethoscope',
                'description' => 'Sistemos diagnostika.'
            ],

            [
                'id'          => 'seo',
                'title'       => 'SEO',
                'type'        => 'plugin',
                'folder'      => 'system',
                'element'     => 'oskarazseo',
                'icon'        => 'search',
                'description' => 'SEO analizė ir optimizavimas.'
            ]

        ];
    }
}