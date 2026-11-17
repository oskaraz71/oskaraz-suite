<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\View\Candidates;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public $items;
    public $pagination;

    public function display($tpl = null): void
    {
        $this->items = $this->get('Items');
        $this->pagination = $this->get('Pagination');

        Factory::getDocument()->setTitle(Text::_('COM_OSKARAZBALSAS_CANDIDATES'));

        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('com_oskarazbalsas.admin', 'media/com_oskarazbalsas/css/admin.css');

        ToolbarHelper::title(Text::_('COM_OSKARAZBALSAS_CANDIDATES'), 'users');
        $user = Factory::getApplication()->getIdentity();

        if ($user->authorise('core.create', 'com_oskarazbalsas')) {
            ToolbarHelper::addNew('candidate.add');
        }

        if ($user->authorise('core.edit', 'com_oskarazbalsas')) {
            ToolbarHelper::editList('candidate.edit');
        }

        if ($user->authorise('core.delete', 'com_oskarazbalsas')) {
            ToolbarHelper::deleteList('JGLOBAL_CONFIRM_DELETE', 'candidates.delete');
        }

        parent::display($tpl);
    }
}
