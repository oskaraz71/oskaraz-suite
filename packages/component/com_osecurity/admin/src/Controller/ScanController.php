<?php
namespace Oskaraz\Component\OSecurity\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use Oskaraz\Component\OSecurity\Administrator\Service\ScanRepository;
use Oskaraz\Component\OSecurity\Administrator\Service\SecurityScanner;

final class ScanController extends BaseController
{
    private const BATCH_SIZE = 80;

    public function start(): void
    {
        $this->authorise();
        [$scanner, $repository, $userId] = $this->services();
        $initial = $scanner->begin();
        $state = $repository->start($userId, $initial['queue'], $initial['report']);
        $this->respond($repository->publicState($state));
    }

    public function step(): void
    {
        $this->authorise();
        [$scanner, $repository, $userId] = $this->services();
        $state = $repository->latest($userId);

        if (!$state || $state['status'] !== 'running') {
            $this->respond($repository->publicState($state));
        }

        $offset = (int) $state['filesProcessed'];
        $batchPaths = array_slice($state['queue'], $offset, self::BATCH_SIZE);
        $batch = $scanner->scanBatch($batchPaths);
        $state['filesProcessed'] = $offset + count($batchPaths);
        $findings = array_merge($state['report']['findings'] ?? [], $batch['findings']);
        $completed = $state['filesProcessed'] >= $state['filesTotal'];
        $state['status'] = $completed ? 'completed' : 'running';
        $state['report'] = $scanner->finalize($findings, $state['filesProcessed'], !empty($state['report']['limited']));
        $state = $repository->save($state);
        $this->respond($repository->publicState($state));
    }

    public function stop(): void
    {
        $this->authorise();
        [, $repository, $userId] = $this->services();
        $this->respond($repository->publicState($repository->stop($userId)));
    }

    public function status(): void
    {
        $this->authorise();
        [, $repository, $userId] = $this->services();
        $this->respond($repository->publicState($repository->latest($userId)));
    }

    private function authorise(): void
    {
        if (!Session::checkToken('request')) {
            throw new \RuntimeException(Text::_('COM_OSECURITY_ERROR_INVALID_TOKEN'), 403);
        }
        if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_osecurity')) {
            throw new \RuntimeException(Text::_('COM_OSECURITY_ERROR_NOT_AUTHORISED'), 403);
        }
    }

    private function services(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        return [new SecurityScanner($db), new ScanRepository($db), (int) Factory::getApplication()->getIdentity()->id];
    }

    private function respond(array $data): never
    {
        echo new JsonResponse($data);
        Factory::getApplication()->close();
    }
}
