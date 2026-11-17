<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

$app = Factory::getApplication();

if (!$app->getIdentity()->authorise('core.manage', 'com_oskarazbalsas')) {
    throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
}

$input = $app->getInput();
$controller = $app->bootComponent('com_oskarazbalsas')
    ->getMVCFactory()
    ->createController('Display', 'Administrator', [], $app, $input);

$controller->execute($input->get('task'));
$controller->redirect();
