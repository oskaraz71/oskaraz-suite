<?php
namespace Oskaras\Component\Memberreminders\Administrator\View\Templates;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;

class HtmlView extends BaseHtmlView
{
    public array $items = [];
    public ?object $editItem = null;

    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $this->items = $model->getTemplates();
        $this->editItem = $model->getTemplate(Factory::getApplication()->input->getInt('id'));
        ToolbarHelper::title(Text::_('COM_MEMBERREMINDERS_TEMPLATES'), 'file-alt');
        parent::display($tpl);
    }
}
