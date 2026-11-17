<?php

namespace Oskaraz\Component\OskarazBalsas\Administrator\View\Vote;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public $form;
    public $item;
    public $voters = [];
    public $questions = [];
    public $candidates = [];
    public $organizations = [];
    public $emailTemplates = [];

    /** @var object */
    public $statistics;

    public function display($tpl = null): void
    {
        $this->form       = $this->get('Form');
        $this->item       = $this->get('Item');
        $this->voters     = $this->get('Voters');
        $this->questions  = $this->get('Questions');
        $this->candidates = $this->get('Candidates');
        $this->organizations = $this->get('Organizations');
        $this->emailTemplates = $this->get('EmailTemplates');

        $this->statistics = $this->get('Statistics');

        Factory::getApplication()
            ->getDocument()
            ->getWebAssetManager()
            ->registerAndUseStyle(
                'com_oskarazbalsas.admin',
                'media/com_oskarazbalsas/css/admin.css'
            );

        $pageTitle = $this->item->id
            ? Text::_('COM_OSKARAZBALSAS_EDIT_VOTE')
            : Text::_('COM_OSKARAZBALSAS_NEW_VOTE');

        Factory::getDocument()->setTitle($pageTitle);

        ToolbarHelper::title($pageTitle, 'check-circle');

        $user = Factory::getApplication()->getIdentity();
        $canSave = $this->item->id
            ? $user->authorise('core.edit', 'com_oskarazbalsas')
            : $user->authorise('core.create', 'com_oskarazbalsas');

        if ($canSave) {
            ToolbarHelper::apply('vote.apply');
            ToolbarHelper::save('vote.save');
        }

        if ($user->authorise('core.create', 'com_oskarazbalsas')) {
            ToolbarHelper::save2new('vote.save2new');
        }

        ToolbarHelper::cancel('vote.cancel');

        parent::display($tpl);
    }
}
