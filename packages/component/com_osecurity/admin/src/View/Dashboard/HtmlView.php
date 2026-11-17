<?php
namespace Oskaraz\Component\OSecurity\Administrator\View\Dashboard;

defined('_JEXEC') or die;

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Oskaraz\Component\OSecurity\Administrator\Service\ScanRepository;

final class HtmlView extends BaseHtmlView
{
    public array $environment = [];
    public array $scanState = [];
    public array $report = [];

    public function display($tpl = null): void
    {
        $document = Factory::getApplication()->getDocument();
        $document->setTitle(Text::_('COM_OSECURITY_DASHBOARD_TITLE'));
        $document->getWebAssetManager()
            ->registerAndUseStyle(
                'com_osecurity.admin',
                'media/com_osecurity/css/admin.css',
                ['version' => 'auto']
            )
            ->registerAndUseScript(
                'com_osecurity.scan',
                'media/com_osecurity/js/scan.js',
                ['version' => 'auto'],
                ['defer' => true],
                ['core']
            );
        $document->addScriptOptions('com_osecurity.scan', [
            'token' => Session::getFormToken(),
            'labels' => [
                'idle' => Text::_('COM_OSECURITY_SCAN_IDLE'),
                'running' => Text::_('COM_OSECURITY_SCAN_RUNNING'),
                'stopped' => Text::_('COM_OSECURITY_SCAN_STOPPED'),
                'completed' => Text::_('COM_OSECURITY_SCAN_COMPLETED'),
            ],
        ]);

        ToolbarHelper::title(Text::_('COM_OSECURITY_DASHBOARD_TITLE'), 'shield');
        $user = Factory::getApplication()->getIdentity();
        if ($user->authorise('core.admin', 'com_osecurity') || $user->authorise('core.options', 'com_osecurity')) {
            ToolbarHelper::preferences('com_osecurity');
        }

        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $repository = new ScanRepository($db);
        $this->scanState = $repository->publicState($repository->latest((int) $user->id));
        $this->report = $this->scanState['report'] ?? $this->emptyReport();

        $extension = ExtensionHelper::getExtensionRecord('com_osecurity', 'component');
        $manifest = $extension ? json_decode((string) $extension->manifest_cache, true) : [];
        try {
            $databaseVersion = (string) $db->getVersion();
        } catch (\Throwable) {
            $databaseVersion = '—';
        }
        $this->environment = [
            'componentVersion' => (string) ($manifest['version'] ?? '0.2.3'),
            'joomlaVersion' => defined('JVERSION') ? JVERSION : '—',
            'phpVersion' => PHP_VERSION,
            'databaseVersion' => $databaseVersion,
            'siteName' => (string) Factory::getApplication()->get('sitename', ''),
            'siteUrl' => rtrim(Uri::root(), '/'),
            'serverTime' => Factory::getDate()->format('Y-m-d H:i'),
        ];

        parent::display($tpl);
    }

    private function emptyReport(): array
    {
        return [
            'generatedAt' => null,
            'score' => 0,
            'filesScanned' => 0,
            'limited' => false,
            'counts' => ['critical' => 0, 'high' => 0, 'medium' => 0, 'low' => 0, 'info' => 0],
            'findings' => [],
        ];
    }
}
