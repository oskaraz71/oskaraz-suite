<?php
namespace Oskaraz\Component\OskarazEbalsas\Administrator\View\Votes;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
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

        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('com_oskarazebalsas.admin', 'media/com_oskarazebalsas/css/admin.css');

        ToolbarHelper::title('COM_OSKARAZEBALSAS_VOTES', 'list');
        ToolbarHelper::addNew('vote.add');
        ToolbarHelper::editList('vote.edit');
        ToolbarHelper::publish('votes.publish', 'JTOOLBAR_PUBLISH', true);
        ToolbarHelper::unpublish('votes.unpublish', 'JTOOLBAR_UNPUBLISH', true);
        ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'votes.delete');

        parent::display($tpl);
    }
}
