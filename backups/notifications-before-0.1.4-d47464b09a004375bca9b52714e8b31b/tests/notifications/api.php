<?php
namespace Joomla\CMS\MVC\Controller {class BaseController {public function __construct(protected $app,protected $input){}}}
namespace Joomla\CMS {class Factory {public static function getContainer(){return new class {public function get($type){return $GLOBALS['db'];}};}}}
namespace Joomla\CMS\Session {class Session {public static bool $valid=true;public static function checkToken($method){return self::$valid;}public static function getFormToken(){return 'test-token';}}}
namespace Joomla\CMS\Uri {class Uri {public static string $scheme='https';public static function getInstance(){return new self;}public function getScheme(){return self::$scheme;}public function getHost(){return 'example.com';}}}
namespace {
ob_start();
ob_start();require __DIR__.'/services.php';ob_end_clean();
require dirname(__DIR__,2).'/packages/component/com_opranesimai/site/src/Controller/ApiController.php';
class RequestInput {
 public $post;public function __construct(public array $values,public string $method='GET'){$this->post=$this;}
 public function get($k,$d=null,$filter=null){return $this->values[$k]??$d;}
 public function getCmd($k,$d=''){return (string)$this->get($k,$d);}
 public function getString($k,$d=''){return (string)$this->get($k,$d);}
 public function getInt($k,$d=0){return (int)$this->get($k,$d);}
 public function getBool($k,$d=false){return (bool)$this->get($k,$d);}
 public function getMethod(){return $this->method;}
}
class TestAccount {public string $name='Tester';public function __construct(public int $id,public bool $manager=false,public bool $super=false){}public function authorise($a,$c=null){return $a==='core.manage'?$this->manager:$this->super;}}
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
foreach(['publish','respond','read','subscribe','unsubscribe','setup','logout','preview'] as $action){
 [, $code]=request($manager,['action'=>$action],'GET');check($code===403,'GET cannot mutate: '.$action);
 [, $code]=request($manager,['action'=>$action],'POST',false);check($code===403,'CSRF required: '.$action);
}
[, $code]=request($user,['action'=>'sent']);check($code===403,'Member cannot access administrator results');
[, $code]=request(new TestAccount(0),['action'=>'bootstrap']);check($code===401,'Guest API denied');
[, $code]=request(new TestAccount(4),['action'=>'bootstrap']);check($code===401,'Blocked account API denied');
[, $code]=request($user,['action'=>'setup'],'POST');check($code===403,'Only authorised administrator can create key');
Joomla\CMS\Uri\Uri::$scheme='http';[, $code]=request($manager,['action'=>'bootstrap']);check($code===403,'Insecure production HTTP denied');
echo "All API boundary checks passed.\n";
ob_end_flush();
}
