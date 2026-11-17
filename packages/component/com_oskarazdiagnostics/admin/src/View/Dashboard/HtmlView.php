<?php
declare(strict_types=1);
namespace Oskaraz\Component\OskarazDiagnostics\Administrator\View\Dashboard;
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\MetadataRepository;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\SitemapInspector;

final class HtmlView extends BaseHtmlView
{
    public array $data = [];

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();
        $user = $app->getIdentity();
        if (!$user->authorise('core.manage', 'com_oskarazdiagnostics')) {
            throw new \RuntimeException('Neturite prieigos.', 403);
        }
        ToolbarHelper::title('oDiagnostic', 'search');
        if ($user->authorise('core.admin', 'com_oskarazdiagnostics')) {
            ToolbarHelper::preferences('com_oskarazdiagnostics');
        }
        $app->getDocument()->getWebAssetManager()
            ->registerAndUseStyle('odiagnostic.admin', 'media/com_oskarazdiagnostics/css/admin.css', ['version' => 'auto'])
            ->registerAndUseScript('odiagnostic.admin', 'media/com_oskarazdiagnostics/js/admin.js', ['version' => 'auto'], ['defer' => true], ['core']);
        $app->getDocument()->addScriptOptions('odiagnostic', ['token' => Session::getFormToken()]);
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $repository = new MetadataRepository($db);
        $tab = $app->getInput()->getCmd('tab', 'audit');
        $source = $app->getInput()->getCmd('source') === 'menu' ? 'menu' : 'article';
        $search = $app->getInput()->getString('search');
        $page = max(0, $app->getInput()->getInt('page'));
        $robots = is_readable(JPATH_ROOT . '/robots.txt') ? file_get_contents(JPATH_ROOT . '/robots.txt', false, null, 0, 262144) : '';
        $this->data = [
            'tab' => $tab, 'source' => $source, 'search' => $search, 'page' => $page,
            'root' => Uri::root(), 'robots' => $robots,
            'candidates' => SitemapInspector::discover($robots ?: '', Uri::root()),
            'report' => $app->getUserState('com_oskarazdiagnostics.report', []),
            'sitemap' => $app->getUserState('com_oskarazdiagnostics.sitemap', []),
            'listing' => $tab === 'metadata' ? $repository->listing($source, $search, $page) : ['rows' => [], 'more' => false],
            'edit' => $tab === 'metadata' && $app->getInput()->getInt('edit_id') ? $repository->get($source, $app->getInput()->getInt('edit_id')) : null,
            'history' => $tab === 'history' ? $repository->history() : [],
            'reports' => $tab === 'history' ? $db->setQuery('SELECT id, url, created_at, report_json FROM #__oskarazdiagnostics_reports WHERE user_id = ' . (int) $user->id . ' ORDER BY id DESC', 0, 20)->loadAssocList() : [],
            'environment' => ['Joomla' => defined('JVERSION') ? JVERSION : '—', 'PHP' => PHP_VERSION,
                'cURL' => extension_loaded('curl') ? 'Yra' : 'Trūksta', 'DOM' => class_exists(\DOMDocument::class) ? 'Yra' : 'Trūksta',
                'SimpleXML' => function_exists('simplexml_load_string') ? 'Yra' : 'Trūksta', 'mbstring' => extension_loaded('mbstring') ? 'Yra' : 'Trūksta',
                'Atminties riba' => ini_get('memory_limit')],
        ];
        parent::display($tpl);
    }
}
