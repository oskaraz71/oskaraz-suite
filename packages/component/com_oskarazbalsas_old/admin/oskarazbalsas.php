<?php
/**
 * @package     Oskaraz eBalsas
 * @subpackage  com_oskarazebalsas
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;

$app = Factory::getApplication();
$input = $app->getInput();
$controller = $app->bootComponent('com_oskarazebalsas')
    ->getMVCFactory()
    ->createController('Display', 'Administrator', [], $app, $input);

$controller->execute($input->get('task'));
$controller->redirect();
