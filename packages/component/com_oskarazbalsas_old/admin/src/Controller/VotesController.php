<?php
namespace Oskaraz\Component\OskarazEbalsas\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;

final class VotesController extends AdminController
{
    public function getModel($name = 'Vote', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
