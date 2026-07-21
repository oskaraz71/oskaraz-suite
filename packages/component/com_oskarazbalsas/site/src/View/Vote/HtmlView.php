<?php
namespace Oskaraz\Component\OskarazBalsas\Site\View\Vote;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

final class HtmlView extends BaseHtmlView
{
    public $item;
    public $options = [];
    public bool $eligible = false;

    public function display($tpl = null): void
    {
        $this->item = $this->get('Item');
        $this->options = $this->get('Options');
        $this->eligible = $this->get('Eligible');
        parent::display($tpl);
    }
}
