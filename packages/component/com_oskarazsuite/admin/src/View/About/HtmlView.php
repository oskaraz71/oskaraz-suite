<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\View\About;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Uri\Uri;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;
use Oskaraz\Component\OskarazSuite\Administrator\Service\SystemInfo;

final class HtmlView extends BaseHtmlView
{
    /**
     * Sistemos informacija.
     *
     * @var array<string, string|bool>
     */
    public array $systemInfo = [];

    /**
     * Oskaraz produktų registras.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $modules = [];

    /**
     * Komponento logotipo adresas.
     */
    public string $logo = '';

    public function display($tpl = null): void
    {
        $document = Factory::getApplication()->getDocument();

        $document->getWebAssetManager()->registerAndUseStyle(
            'com_oskarazsuite.admin',
            'media/com_oskarazsuite/css/dashboard.css'
        );

        $this->systemInfo = SystemInfo::getInfo();
        $this->modules    = ModuleRegistry::getModules();
        $this->logo       = Uri::root()
            . 'media/com_oskarazsuite/images/logo.svg';

        parent::display($tpl);
    }
}