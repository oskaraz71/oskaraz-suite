<?php
namespace Oskaraz\Component\Opranesimai\Site\Controller;
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Oskaraz\Component\Opranesimai\Administrator\Service\Notices;
use Oskaraz\Component\Opranesimai\Administrator\Service\WebPush;
final class ApiController extends BaseController {
 public function request(): void {
  $this->app->setHeader('Content-Type','application/json; charset=utf-8',true);
  $this->app->setHeader('Cache-Control','private, no-store',true);
  $this->app->setHeader('X-Content-Type-Options','nosniff',true);
  $this->app->sendHeaders();
  $stage='session';$action='bootstrap';$user=null;
  try {
   $uri=Uri::getInstance();
   if($uri->getScheme()!=='https' && !in_array($uri->getHost(),['localhost','127.0.0.1','[::1]'],true)){throw new \RuntimeException('Naudokite saugų HTTPS adresą.',403);}
   $user=$this->app->getIdentity();
   if(!(int)($user->id??0)){throw new \RuntimeException('Prisijunkite prie svetainės.',401);}
   $action=$this->input->getCmd('action','bootstrap');$stage='database';
   $db=Factory::getContainer()->get(DatabaseInterface::class);
   $stage='permissions';
   $manager=$user->authorise('opranesimai.send','com_opranesimai');
   $service=new Notices($db,(int)$user->id,$manager,$user->authorise('core.admin'));
   $stage='unread';$unread=$service->unread(); // Validate account on every request, including subscriptions.
   $push=new WebPush($db);$action=$this->input->getCmd('action','bootstrap');
   $reads=['bootstrap','inbox','notice','sent','results','groups','badge','health'];
   if(!in_array($action,$reads,true)){
    if($this->input->getMethod()!=='POST' || !Session::checkToken('post')){throw new \RuntimeException('Sesija pasibaigė. Atnaujinkite puslapį.',403);}
    $session=$this->app->getSession();$window=$session->get('opranesimai.rate',['start'=>time(),'count'=>0]);
    if(time()-$window['start']>=60){$window=['start'=>time(),'count'=>0];}
    if($window['count']>=120){throw new \RuntimeException('Per daug veiksmų. Palaukite minutę.',429);}
    $window['count']++;$session->set('opranesimai.rate',$window);
   }
   $post=$this->input->post;$id=$this->input->getInt('id',0);
   $stage=$action;
   $data=match($action){
    'bootstrap'=>['user'=>['id'=>(int)$user->id,'name'=>$user->name],'manager'=>$manager,'canManageAll'=>$user->authorise('core.admin'),'canSetup'=>$user->authorise('core.admin','com_opranesimai'),'csrf'=>Session::getFormToken(),'unread'=>$unread,'publicKey'=>$push->publicKey(),'pushAvailable'=>WebPush::available()],
    'badge'=>['unread'=>$unread],
    'health'=>$this->health($db,$user),
    'inbox'=>$service->inbox($this->input->getInt('before',0),$this->input->getCmd('filter','all')),
    'notice'=>$service->notice($id),
    'sent'=>$service->sent($this->input->getBool('trashed',false),$this->input->getBool('personal',false)),
    'hide'=>$this->done(fn()=>$service->hide($post->getInt('id',0))),
    'unhide'=>$this->done(fn()=>$service->hide($post->getInt('id',0),true)),
    'trash'=>$this->done(fn()=>$service->trash($post->getInt('id',0))),
    'restore'=>$this->done(fn()=>$service->restore($post->getInt('id',0))),
    'purge'=>$this->done(fn()=>$service->purge($post->getInt('id',0))),
    'results'=>$service->results($id),
    'groups'=>$service->groups(),
    'preview'=>['count'=>count($service->audience($post->get('groups',[],'array')))],
    'publish'=>['id'=>$service->publish($post->getString('title',''),$post->get('body','','raw'),$post->getBool('requires_response',false),$post->get('groups',[],'array'),$post->getString('nonce',''))],
    'read'=>$this->done(fn()=>$service->read($post->getInt('id',0))),
    'respond'=>$service->respond($post->getInt('id',0),$post->getCmd('answer','')),
    'subscribe'=>$this->done(fn()=>$push->subscribe((int)$user->id,$post->getString('endpoint',''))),
    'resetdevices'=>$this->done(fn()=>$push->resetDevices((int)$user->id)),
    'unsubscribe'=>$this->done(fn()=>$push->unsubscribe((int)$user->id,$post->getString('endpoint',''))),
    'setup'=>$this->setup($push,$user),
    'logout'=>$this->done(function() use($user){if(!$this->app->logout((int)$user->id)){throw new \RuntimeException('Nepavyko atsijungti.',500);}}),
    default=>throw new \RuntimeException('Veiksmas nerastas.',404)
   };
   $stage='json';
   echo json_encode(['ok'=>true,'data'=>$data],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
  } catch(\Throwable $e){
   $code=in_array($e->getCode(),[401,403,404,422,429],true)?$e->getCode():500;
   http_response_code($code);
   $message=$e->getMessage();
   if($code===500){
    $message='Serverio klaida. Patikros vieta: '.$stage.'.';
    try {
     Log::addLogger(['text_file'=>'opranesimai-errors.php','text_entry_format'=>'{DATETIME} {PRIORITY} {MESSAGE}'],Log::ALL,['opranesimai']);
     // No request body, cookies, credentials or message contents are logged.
     Log::add('stage='.$stage.' action='.$action.' exception='.get_class($e).' code='.$e->getCode().' file='.basename($e->getFile()).':'.$e->getLine(),Log::ERROR,'opranesimai');
    }catch(\Throwable $ignored){}
    try {
     if($user && $user->authorise('core.admin') && in_array($action,['bootstrap','inbox'],true)){
      // Read-only startup diagnostics are shown only to the site super administrator.
      $message.=' '.get_class($e).': '.mb_substr($e->getMessage(),0,700);
     }
    }catch(\Throwable $ignored){}
   }
   echo json_encode(['ok'=>false,'message'=>$message],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
  }
  $this->app->close();
 }
 private function health(DatabaseInterface $db,$user): array {
  if(!$user->authorise('core.admin','com_opranesimai')){throw new \RuntimeException('Neturite nustatymų teisės.',403);}
  $enabled=function(string $folder,string $element)use($db):bool{return (bool)$db->setQuery('SELECT enabled FROM #__extensions WHERE type='.$db->quote('plugin').' AND folder='.$db->quote($folder).' AND element='.$db->quote($element))->loadResult();};
  $tasks=$db->setQuery('SELECT id,state,last_execution,next_execution,last_exit_code FROM #__scheduler_tasks WHERE type='.$db->quote('opranesimai.push').' AND state>=0')->loadObjectList()?:[];
  $queue=$db->setQuery('SELECT status,COUNT(*) AS total FROM #__opranesimai_push_queue GROUP BY status')->loadObjectList()?:[];
  return ['remember'=>$enabled('system','remember')&&$enabled('authentication','cookie'),'taskPlugin'=>$enabled('task','opranesimai'),'tasks'=>$tasks,'queue'=>$queue];
 }
 private function done(callable $fn): array {$fn();return ['saved'=>true];}
 private function setup(WebPush $push,$user): array {
  if(!$user->authorise('core.admin','com_opranesimai')){throw new \RuntimeException('Neturite nustatymų teisės.',403);}
  if(!filter_var($this->app->get('mailfrom'),FILTER_VALIDATE_EMAIL)){throw new \RuntimeException('Nustatykite Joomla siuntėjo el. paštą.',422);}
  return ['publicKey'=>$push->setup()];
 }
}
