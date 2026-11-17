<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\View\Votes;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public $items;
    public $pagination;
    public $state;

    public function display($tpl = null): void
    {
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');
        $this->state = $this->get('State');

        Factory::getDocument()->setTitle(Text::_('COM_OSKARAZBALSAS_VOTES'));

        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('com_oskarazbalsas.admin', 'media/com_oskarazbalsas/css/admin.css');

        ToolbarHelper::title(Text::_('COM_OSKARAZBALSAS_VOTES'), 'list');
        $user = Factory::getApplication()->getIdentity();

        if ($user->authorise('core.create', 'com_oskarazbalsas')) {
            ToolbarHelper::addNew('vote.add');
        }

        if ($user->authorise('core.edit', 'com_oskarazbalsas')) {
            ToolbarHelper::editList('vote.edit');
        }

        if ($user->authorise('core.edit.state', 'com_oskarazbalsas')) {
            ToolbarHelper::publish('votes.publish', 'JTOOLBAR_PUBLISH', true);
            ToolbarHelper::unpublish('votes.unpublish', 'JTOOLBAR_UNPUBLISH', true);
        }

        if ($user->authorise('core.delete', 'com_oskarazbalsas')) {
            ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'votes.delete');
        }

        if ($user->authorise('core.admin', 'com_oskarazbalsas')
            || $user->authorise('core.options', 'com_oskarazbalsas')) {
            ToolbarHelper::preferences('com_oskarazbalsas');
        }

        parent::display($tpl);
    }
}
