<?php
declare(strict_types=1);
defined('_JEXEC') or die;

use Joomla\CMS\Factory;

class Com_OskarazdiagnosticsInstallerScript
{
    public function preflight(string $type, $adapter): bool
    {
        if ($type === 'uninstall') {
            return true;
        }
        if (version_compare(PHP_VERSION, '8.3.0', '<') || (defined('JVERSION') && version_compare(JVERSION, '6.0.0', '<'))) {
            Factory::getApplication()->enqueueMessage('oDiagnostic reikia Joomla 6 ir PHP 8.3 arba naujesnės versijos.', 'error');
            return false;
        }
        foreach (['curl', 'dom', 'simplexml', 'mbstring'] as $module) {
            if (!extension_loaded($module)) {
                Factory::getApplication()->enqueueMessage('oDiagnostic: trūksta PHP modulio ' . $module . '.', 'error');
                return false;
            }
        }
        return true;
    }
}
