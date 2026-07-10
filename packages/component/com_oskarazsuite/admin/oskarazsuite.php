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
$document->addStyleSheet(Uri::root() . 'administrator/components/com_oskarazsuite/media/css/dashboard.css');

$environment = DashboardHelper::getEnvironment();
$modules     = ModuleRegistry::getModules();

require __DIR__ . '/tmpl/dashboard/default.php';