<?php
/**
 * @package     Oskaraz eBalsas
 * @subpackage  com_oskarazebalsas
 */

namespace Oskaraz\Component\OskarazEbalsas\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

final class HtmlView extends BaseHtmlView
{
    public function display($tpl = null): void
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()
            ->registerAndUseStyle(
                'com_oskarazebalsas.admin',
                'media/com_oskarazebalsas/css/admin.css'
            );

        ToolbarHelper::title('Oskaraz eBalsas', 'check-circle');

        parent::display($tpl);
    }
}
