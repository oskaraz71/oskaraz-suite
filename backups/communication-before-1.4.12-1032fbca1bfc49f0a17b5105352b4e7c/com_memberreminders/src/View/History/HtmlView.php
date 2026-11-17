<?php
namespace Oskaras\Component\Memberreminders\Administrator\View\History;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Language\Text;

class HtmlView extends BaseHtmlView
{
    public array $items = [];

    public function display($tpl = null): void
    {
        $this->items = $this->getModel()->getItems();
        ToolbarHelper::title(Text::_('COM_MEMBERREMINDERS_HISTORY'), 'clock');
        parent::display($tpl);
    }
}
