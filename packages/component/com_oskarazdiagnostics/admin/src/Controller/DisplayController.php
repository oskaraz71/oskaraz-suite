<?php
declare(strict_types=1);
namespace Oskaraz\Component\OskarazDiagnostics\Administrator\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;

final class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    public function display($cachable = false, $urlparams = []): BaseController
    {
        if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_oskarazdiagnostics')) {
            throw new \RuntimeException('Neturite prieigos prie oDiagnostic.', 403);
        }
        return parent::display($cachable, $urlparams);
    }
}
