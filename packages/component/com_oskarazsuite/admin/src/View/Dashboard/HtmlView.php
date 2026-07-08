<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 *
 * @copyright   (C) Oskaraz.lt
 * @license     GNU General Public License version 2 or later
 */

namespace Oskaraz\Component\OskarazSuite\Administrator\View\Dashboard;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Oskaraz\Component\OskarazSuite\Administrator\Helper\DashboardHelper;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;

class HtmlView extends BaseHtmlView
{
    /**
     * Dashboard aplinkos informacija.
     *
     * @var array
     */
    protected array $environment = [];

    /**
     * Registruoti moduliai.
     *
     * @var array
     */
    protected array $modules = [];

    /**
     * Atvaizduoja Dashboard.
     */
    public function display($tpl = null): void
    {
        $this->environment = DashboardHelper::getEnvironment();
        $this->modules = ModuleRegistry::getModules();

        parent::display($tpl);
    }
}