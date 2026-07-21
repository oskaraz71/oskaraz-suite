<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Oskaraz\Component\OskarazSuite\Administrator\Helper\DashboardHelper;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;

$app = Factory::getApplication();

if (!$app->isClient('administrator')) {
    return;
}

$document = Factory::getDocument();

$document->addStyleSheet(
    Uri::root()
    . 'administrator/components/com_oskarazsuite/media/css/dashboard.css'
);

/*
 * Sistemos informacija.
 */
$environment = DashboardHelper::getEnvironment();

/*
 * Oskaraz Suite versiją gauname iš Joomla plėtinio įrašo,
 * o ne iš kietai įrašytos DashboardHelper reikšmės.
 */
$componentExtension = DashboardHelper::getComponent('com_oskarazsuite');
$componentVersion   = DashboardHelper::getVersion($componentExtension);

$environment['component_version'] = $componentVersion !== ''
    ? $componentVersion
    : ($environment['component_version'] ?? '0.0.0');

$modules = ModuleRegistry::getModules();

require __DIR__ . '/tmpl/dashboard/default.php';