<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\View\Vote;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public $form;
    public $item;
    public $voters = [];
    public $questions = [];
    public $candidates = [];

    public function display($tpl = null): void
    {
        $this->form = $this->get('Form');
        $this->item = $this->get('Item');
        $this->voters = $this->get('Voters');
        $this->questions = $this->get('Questions');
        $this->candidates = $this->get('Candidates');

        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('com_oskarazbalsas.admin', 'media/com_oskarazbalsas/css/admin.css');

        ToolbarHelper::title($this->item->id ? 'COM_OSKARAZBALSAS_EDIT_VOTE' : 'COM_OSKARAZBALSAS_NEW_VOTE', 'check-circle');
        ToolbarHelper::apply('vote.apply');
        ToolbarHelper::save('vote.save');
        ToolbarHelper::save2new('vote.save2new');
        ToolbarHelper::cancel('vote.cancel');

        parent::display($tpl);
    }
}
