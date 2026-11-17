<?php
declare(strict_types=1);
namespace Oskaraz\Component\OskarazDiagnostics\Administrator\Controller;
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\MetadataAnalyzer;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\PublicFetcher;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\SitemapInspector;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\MetadataRepository;

final class AuditController extends BaseController
{
    private function authorize(bool $edit = false): void
    {
        $user = Factory::getApplication()->getIdentity();
        if (!Session::checkToken('post') || !$user->authorise('core.manage', 'com_oskarazdiagnostics')
            || ($edit && !$user->authorise('core.edit', 'com_oskarazdiagnostics'))) {
            throw new \RuntimeException('Neleistina užklausa arba pasibaigusi sesija.', 403);
        }
    }

    public function inspect(): void
    {
        $app = Factory::getApplication();
        try {
            $this->authorize();
            $fetcher = new PublicFetcher(Uri::root());
            $response = $fetcher->get($app->getInput()->post->getString('url'));
            $mime = strtolower($response['headers']['content-type'][0] ?? '');
            if (!str_contains($mime, 'text/html') && !str_contains($mime, 'application/xhtml+xml')) {
                throw new \RuntimeException('URL negrąžino HTML puslapio.');
            }
            $report = (new MetadataAnalyzer())->analyze($response['body'], $response['url'], $response['headers'], $response['status']);
            $report['redirects'] = $response['chain'];
            $app->setUserState('com_oskarazdiagnostics.report', $report);
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $record = (object) ['user_id' => (int) $app->getIdentity()->id, 'created_at' => gmdate('Y-m-d H:i:s'), 'url' => mb_substr($response['url'], 0, 2048), 'report_json' => json_encode($report, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)];
            $db->insertObject('#__oskarazdiagnostics_reports', $record);
            // Keep the newest 100 reports per administrator, bounded even during batch audits.
            $ids = $db->setQuery('SELECT id FROM #__oskarazdiagnostics_reports WHERE user_id = ' . (int) $app->getIdentity()->id . ' ORDER BY id DESC', 100, 1000)->loadColumn();
            if ($ids) {
                $db->setQuery('DELETE FROM #__oskarazdiagnostics_reports WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')')->execute();
            }
            if ($app->getInput()->getCmd('format') === 'json') {
                echo new JsonResponse($report);
                $app->close();
                return;
            }
        } catch (\Throwable $e) {
            if ($app->getInput()->getCmd('format') === 'json') {
                echo new JsonResponse(null, $e->getMessage(), true);
                $app->close();
                return;
            }
            $app->enqueueMessage($e->getMessage(), 'error');
        }
        $this->setRedirect('index.php?option=com_oskarazdiagnostics&tab=audit');
    }

    public function sitemap(): void
    {
        $app = Factory::getApplication();
        try {
            $this->authorize();
            $response = (new PublicFetcher(Uri::root()))->get($app->getInput()->post->getString('url'));
            if ($response['status'] !== 200) {
                throw new \RuntimeException('Sitemap HTTP būsena: ' . $response['status']);
            }
            $map = SitemapInspector::parse($response['body']);
            $map['source'] = $response['url'];
            $map['checked_at'] = gmdate('c');
            $map['urls'] = array_slice($map['urls'], 0, 500);
            $app->setUserState('com_oskarazdiagnostics.sitemap', $map);
        } catch (\Throwable $e) {
            $app->setUserState('com_oskarazdiagnostics.sitemap', null);
            $app->enqueueMessage($e->getMessage(), 'error');
        }
        $this->setRedirect('index.php?option=com_oskarazdiagnostics&tab=audit');
    }

    public function save(): void
    {
        $app = Factory::getApplication();
        $post = $app->getInput()->post;
        try {
            $this->authorize(true);
            (new MetadataRepository(Factory::getContainer()->get(DatabaseInterface::class)))->save(
                $post->getCmd('source'), $post->getInt('id'), $post->getString('title'),
                $post->getString('description'), $post->getString('version')
            );
            $app->enqueueMessage('Metaduomenys išsaugoti. Patikrinkite galutinį viešo puslapio HTML skiltyje „URL ir sitemap“. Išorinę CDN talpyklą išvalykite, jei ji naudojama.');
        } catch (\Throwable $e) {
            $app->enqueueMessage($e->getMessage(), 'error');
        }
        $this->setRedirect('index.php?option=com_oskarazdiagnostics&tab=metadata&source=' . ($post->getCmd('source') === 'menu' ? 'menu' : 'article'));
    }

    public function restore(): void
    {
        try {
            $this->authorize(true);
            (new MetadataRepository(Factory::getContainer()->get(DatabaseInterface::class)))->restore($this->input->post->getInt('id'));
            Factory::getApplication()->enqueueMessage('Ankstesnės reikšmės grąžintos. Patikrinkite viešą puslapį.');
        } catch (\Throwable $e) {
            Factory::getApplication()->enqueueMessage($e->getMessage(), 'error');
        }
        $this->setRedirect('index.php?option=com_oskarazdiagnostics&tab=history');
    }

    public function export(): void
    {
        $this->authorize();
        $app = Factory::getApplication();
        $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $app->setHeader('Content-Disposition', 'attachment; filename="odiagnostic-report.json"', true);
        $app->sendHeaders();
        echo json_encode($app->getUserState('com_oskarazdiagnostics.report', []), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $app->close();
    }
}
