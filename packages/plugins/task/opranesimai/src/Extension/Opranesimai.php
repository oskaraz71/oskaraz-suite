<?php
namespace Oskaraz\Plugin\Task\Opranesimai\Extension;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseInterface;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;
use Oskaraz\Component\Opranesimai\Administrator\Service\WebPush;
final class Opranesimai extends CMSPlugin implements SubscriberInterface {
 use TaskPluginTrait;
 protected $autoloadLanguage=true;
 protected const TASKS_MAP=['opranesimai.push'=>['langConstPrefix'=>'PLG_TASK_OPRANESIMAI_PUSH','method'=>'dispatchPush']];
 public static function getSubscribedEvents(): array{return ['onTaskOptionsList'=>'advertiseRoutines','onExecuteTask'=>'standardRoutineHandler'];}
 protected function dispatchPush(ExecuteTaskEvent $event): int {
  try{
   $this->getApplication()->bootComponent('com_opranesimai');
   $worker=new WebPush(Factory::getContainer()->get(DatabaseInterface::class));
   $result=$worker->run('mailto:'.$this->getApplication()->get('mailfrom'));
   $this->logTask('oPranesimai: accepted='.$result['sent'].', unsuccessful='.$result['failed']);
   return Status::OK;
  }catch(\Throwable $e){$this->logTask('oPranesimai: push configuration or processing error.','error');return Status::KNOCKOUT;}
 }
}
