<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

final class VotesController extends AdminController
{
    public function getModel($name = 'Vote', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }

    public function delete(): void
    {
        $this->assertAuthorised('core.delete');
        parent::delete();
    }

    public function publish(): void
    {
        $this->assertAuthorised('core.edit.state');
        parent::publish();
    }

    private function assertAuthorised(string $action): void
    {
        if (!Factory::getApplication()->getIdentity()->authorise($action, 'com_oskarazbalsas')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
