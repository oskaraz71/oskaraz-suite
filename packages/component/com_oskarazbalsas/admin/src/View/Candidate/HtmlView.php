<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\View\Candidate;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public $form;
    public $item;

    public function display($tpl = null): void
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');

        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('com_oskarazbalsas.admin', 'media/com_oskarazbalsas/css/admin.css');

        $pageTitle = Text::_($this->item->id ? 'COM_OSKARAZBALSAS_EDIT_CANDIDATE' : 'COM_OSKARAZBALSAS_NEW_CANDIDATE');
        Factory::getDocument()->setTitle($pageTitle);
        ToolbarHelper::title($pageTitle, 'user');

        $user = Factory::getApplication()->getIdentity();
        $canSave = $this->item->id
            ? $user->authorise('core.edit', 'com_oskarazbalsas')
            : $user->authorise('core.create', 'com_oskarazbalsas');

        if ($canSave) {
            ToolbarHelper::apply('candidate.apply');
            ToolbarHelper::save('candidate.save');
        }

        if ($user->authorise('core.create', 'com_oskarazbalsas')) {
            ToolbarHelper::save2new('candidate.save2new');
        }

        ToolbarHelper::cancel('candidate.cancel');

        parent::display($tpl);
    }
}
