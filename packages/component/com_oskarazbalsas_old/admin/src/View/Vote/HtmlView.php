<?php
namespace Oskaraz\Component\OskarazEbalsas\Administrator\View\Vote;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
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
            ->registerAndUseStyle('com_oskarazebalsas.admin', 'media/com_oskarazebalsas/css/admin.css');

        ToolbarHelper::title($this->item->id ? 'COM_OSKARAZEBALSAS_EDIT_VOTE' : 'COM_OSKARAZEBALSAS_NEW_VOTE', 'check-circle');
        ToolbarHelper::apply('vote.apply');
        ToolbarHelper::save('vote.save');
        ToolbarHelper::save2new('vote.save2new');
        ToolbarHelper::cancel('vote.cancel');

        parent::display($tpl);
    }
}
