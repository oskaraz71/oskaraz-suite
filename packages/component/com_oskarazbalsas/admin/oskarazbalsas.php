<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

$app = Factory::getApplication();
$input = $app->getInput();
$controller = $app->bootComponent('com_oskarazbalsas')
    ->getMVCFactory()
    ->createController('Display', 'Administrator', [], $app, $input);

$controller->execute($input->get('task'));
$controller->redirect();
