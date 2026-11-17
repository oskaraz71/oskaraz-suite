<?php
namespace Joomla\CMS\MVC\Controller {class BaseController {public function __construct(protected $app,protected $input){}}}
namespace Joomla\CMS {class Factory {public static function getContainer(){return new class {public function get($type){return $GLOBALS['db'];}};}}}
namespace Joomla\CMS\Session {class Session {public static bool $valid=true;public static function checkToken($method){return self::$valid;}public static function getFormToken(){return 'test-token';}}}
namespace Joomla\CMS\Uri {class Uri {public static string $scheme='https';public static function getInstance(){return new self;}public static string $root='';public static function root($path=false){return self::$root;}public function getScheme(){return self::$scheme;}public function getHost(){return 'example.com';}}}
namespace {
ob_start();
ob_start();require __DIR__.'/services.php';ob_end_clean();
require dirname(__DIR__,2).'/packages/component/com_opranesimai/site/src/Controller/ApiController.php';
// Use Joomla's actual input filtering, including null for absent values without defaults.
class RequestInput extends Joomla\Input\Input {
 public $post;private string $requestMethod;
 public function __construct(array $values,string $method='GET'){
  parent::__construct($values);$this->post=new Joomla\Input\Input($values);$this->requestMethod=$method;
 }
 public function getMethod(){return $this->requestMethod;}
}
class TestAccount {public string $name='Tester';public function __construct(public int $id,public bool $manager=false,public bool $super=false,public bool $sender=false){}public function authorise($a,$c=null){return $a==='core.manage'?$this->manager:($a==='opranesimai.send'?($this->sender||$this->super):$this->super);}}
class EndResponse extends RuntimeException {}
class TestApp {
 public array $headers=[];public bool $sent=false;public array $storage=[];
 public function __construct(public $user){}
 public function getIdentity(){return $this->user;}
 public function setHeader($key,$value,$replace){$this->headers[$key]=$value;}
 public function sendHeaders(){$this->sent=true;}
 public function close(){throw new EndResponse;}
 public function getSession(){return $this;}
 public function get($key,$default=null){return $key==='mailfrom'?'test@example.com':($this->storage[$key]??$default);}
 public function set($key,$value){$this->storage[$key]=$value;}
 public function logout($id){return true;}
}
function request($actor,$values,$method='GET',$token=true){
 Joomla\CMS\Session\Session::$valid=$token;$app=new TestApp($actor);$controller=new Oskaraz\Component\Opranesimai\Site\Controller\ApiController($app,new RequestInput($values,$method));http_response_code(200);ob_start();try{$controller->request();}catch(EndResponse $e){}$result=json_decode(ob_get_clean(),true,512,JSON_THROW_ON_ERROR);return [$result,http_response_code(),$app];
}
$user=new TestAccount(2);$manager=new TestAccount(1,true,true);
[$result,$code,$app]=request($user,['action'=>'bootstrap']);check($code===200&&$result['data']['csrf']==='test-token','Bootstrap returns CSRF token to signed-in member');check($app->sent&&$app->headers['Cache-Control']==='private, no-store','Private API headers sent before exit');check(!str_contains(json_encode($result),'private_key'),'Private VAPID key never in bootstrap');
check((new RequestInput([]))->getInt('before')===null,'Joomla returns null for missing integer without default');
[$result,$code]=request($user,['action'=>'inbox']);check($code===200&&$result['ok'],'Inbox without before uses first page');
[$first,$code]=request($user,['action'=>'inbox','before'=>0]);check($first['data']===$result['data'],'Missing before and explicit zero return identical results');
[$older,$code]=request($user,['action'=>'inbox','before'=>3]);check($code===200&&count(array_filter($older['data'],fn($row)=>$row['id']>=3))===0,'Pagination boundary is respected');
foreach(['notice','results'] as $action){[, $code]=request($manager,['action'=>$action]);check($code===404,'Missing id returns not found, not TypeError: '.$action);}
[, $code]=request($user,['action'=>'read'],'POST');check($code===404,'Missing POST id returns not found');
[, $code]=request($manager,['action'=>'publish','groups'=>[2]],'POST');check($code===422,'Missing text fields produce validation error');
foreach(['publish','respond','read','subscribe','unsubscribe','setup','logout','preview','trash','restore','purge'] as $action){
 [, $code]=request($manager,['action'=>$action],'GET');check($code===403,'GET cannot mutate: '.$action);
 [, $code]=request($manager,['action'=>$action],'POST',false);check($code===403,'CSRF required: '.$action);
}
[, $code]=request($user,['action'=>'sent']);check($code===403,'Member cannot access administrator results');
[, $code]=request(new TestAccount(0),['action'=>'bootstrap']);check($code===401,'Guest API denied');
[, $code]=request(new TestAccount(4),['action'=>'bootstrap']);check($code===401,'Blocked account API denied');
[, $code]=request($user,['action'=>'setup'],'POST');check($code===403,'Only authorised administrator can create key');
[$badge,$code]=request($user,['action'=>'badge']);check($code===200&&array_keys($badge['data'])===['unread']&&is_int($badge['data']['unread']),'Badge exposes only own unread count');
[, $code]=request(new TestAccount(0),['action'=>'badge']);check($code===401,'Guest cannot access badge');
[, $code]=request($user,['action'=>'health']);check($code===403,'Health diagnostics restricted to administrators');
$db->setQuery('CREATE TABLE #__extensions (type TEXT,folder TEXT,element TEXT,enabled INTEGER)')->execute();
$db->setQuery('CREATE TABLE #__scheduler_tasks (id INTEGER,type TEXT,state INTEGER,last_execution TEXT,next_execution TEXT,last_exit_code INTEGER)')->execute();
$db->setQuery("INSERT INTO #__extensions VALUES ('plugin','system','remember',1),('plugin','authentication','cookie',1),('plugin','task','opranesimai',1)")->execute();
$db->setQuery("INSERT INTO #__scheduler_tasks VALUES (1,'opranesimai.push',1,'2026-11-06 10:00:00','2026-11-06 10:01:00',0)")->execute();
[$health,$code]=request($manager,['action'=>'health']);check($code===200&&$health['data']['remember']&&$health['data']['taskPlugin']&&count($health['data']['tasks'])===1,'Administrator sees real plugin and scheduler state');
foreach([new TestAccount(2),new TestAccount(2,true)] as $notSender){
 [$boot,$code]=request($notSender,['action'=>'bootstrap']);check(!$boot['data']['manager'],'Member and core.manage alone cannot send');
 foreach(['publish','preview','trash','restore','purge'] as $action){[, $code]=request($notSender,['action'=>$action,'groups'=>[2]],'POST');check($code===403,'Non-sender POST rejected: '.$action);}
 foreach(['groups','sent','results'] as $action){[, $code]=request($notSender,['action'=>$action,'id'=>1]);check($code===403,'Non-sender read rejected: '.$action);}
}
[$boot,$code]=request(new TestAccount(2,false,false,true),['action'=>'bootstrap']);check($boot['data']['manager'],'Explicit sending permission grants sender UI');
[, $code]=request(new TestAccount(2,false,false,true),['action'=>'preview','groups'=>[2]],'POST');check($code===200,'Designated sender may select recipients');
[$sent,$code]=request(new TestAccount(2,false,false,true),['action'=>'publish','title'=>'Sender permission regression','body'=>'Local test only','groups'=>[2],'nonce'=>str_repeat('e',32)],'POST');check($code===200 && (int)($sent['data']['id']??0)>0,'Non-super user with send permission can publish');
Joomla\CMS\Uri\Uri::$scheme='http';[, $code]=request($manager,['action'=>'bootstrap']);check($code===403,'Insecure production HTTP denied');
echo "All API boundary checks passed.\n";
ob_end_flush();
}
