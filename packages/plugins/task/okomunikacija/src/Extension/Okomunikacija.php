<?php
namespace Oskaras\Plugin\Task\Okomunikacija\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

final class Okomunikacija extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;
    protected $autoloadLanguage = true;
    protected const TASKS_MAP = [
        'okomunikacija.send' => ['langConstPrefix' => 'PLG_TASK_OKOMUNIKACIJA_SEND', 'method' => 'sendQueued'],
    ];
    public static function getSubscribedEvents(): array
    {
        return ['onTaskOptionsList' => 'advertiseRoutines', 'onExecuteTask' => 'standardRoutineHandler'];
    }
    protected function sendQueued(ExecuteTaskEvent $event): int
    {
        try {
            $model = $this->getApplication()->bootComponent('com_memberreminders')->getMVCFactory()->createModel('Reminders', 'Administrator', ['ignore_request' => true]);
            $result = $model->processScheduled();
        } catch (\Throwable $e) {
            $this->logTask('oKomunikacija queue processing failed: ' . $e->getMessage(), 'error');
            return Status::KNOCKOUT;
        }
        $this->logTask('oKomunikacija: sent=' . $result['sent'] . ', failed=' . $result['failed']);
        return $result['failed'] ? Status::KNOCKOUT : Status::OK;
    }
}
