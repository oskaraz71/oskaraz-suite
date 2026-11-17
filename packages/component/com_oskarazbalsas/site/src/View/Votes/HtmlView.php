<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Site\View\Votes;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

final class HtmlView extends BaseHtmlView
{
    public array $items = [];

    public function display($tpl = null): void
    {
        Factory::getDocument()->addStyleSheet(Uri::root() . 'media/com_oskarazbalsas/css/site.css');
        $this->items = $this->get('Items') ?: [];
        Factory::getDocument()->setTitle(Text::_('COM_OSKARAZBALSAS_MY_VOTES'));

        parent::display($tpl);
    }
}
