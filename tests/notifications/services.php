<?php
// Isolated in-memory database. No production configuration and no network sends.
define('_JEXEC',1);
$joomla=$argv[1]??'';
if(!is_file($joomla.'/libraries/vendor/autoload.php')){throw new RuntimeException('Pass a Joomla root as the first argument.');}
require $joomla.'/libraries/vendor/autoload.php';
$base=dirname(__DIR__,2).'/packages/component/com_opranesimai/admin/src/Service/';
require $base.'Notices.php';require $base.'WebPush.php';
use Oskaraz\Component\Opranesimai\Administrator\Service\Notices;
use Oskaraz\Component\Opranesimai\Administrator\Service\WebPush;
$db=(new Joomla\Database\DatabaseFactory)->getDriver('sqlite',['database'=>':memory:','prefix'=>'t_']);
function check($v,$message){if(!$v)throw new RuntimeException('FAIL: '.$message);echo 'PASS: '.$message.PHP_EOL;}
function reject(callable $fn,int $code,string $message){try{$fn();}catch(RuntimeException $e){check($e->getCode()===$code,$message);return;}throw new RuntimeException('Not rejected: '.$message);}
foreach([
 'opranesimai_hidden (notice_id INTEGER,user_id INTEGER,PRIMARY KEY(notice_id,user_id))',
 'opranesimai_trash (notice_id INTEGER PRIMARY KEY,trashed_at TEXT,trashed_by INTEGER)',
 'users (id INTEGER PRIMARY KEY,name TEXT,block INTEGER)',
 'usergroups (id INTEGER PRIMARY KEY,title TEXT,lft INTEGER)',
 'user_usergroup_map (user_id INTEGER,group_id INTEGER)',
 'opranesimai_notices (id INTEGER PRIMARY KEY AUTOINCREMENT,created_by INTEGER,request_key TEXT,title TEXT,body TEXT,requires_response INTEGER,created_at TEXT,UNIQUE(created_by,request_key))',
 'opranesimai_recipients (id INTEGER PRIMARY KEY AUTOINCREMENT,notice_id INTEGER,user_id INTEGER,read_at TEXT,answer TEXT,answered_at TEXT,UNIQUE(notice_id,user_id))',
 'opranesimai_subscriptions (id INTEGER PRIMARY KEY AUTOINCREMENT,user_id INTEGER,endpoint TEXT,endpoint_hash TEXT UNIQUE,created_at TEXT)',
 'opranesimai_keys (id INTEGER PRIMARY KEY,public_key TEXT,private_key TEXT)',
 "opranesimai_push_queue (id INTEGER PRIMARY KEY AUTOINCREMENT,subscription_id INTEGER,notice_id INTEGER,status TEXT DEFAULT 'pending',attempts INTEGER DEFAULT 0,available_at TEXT,last_error TEXT DEFAULT '',UNIQUE(subscription_id,notice_id))"
] as $sql){$db->setQuery('CREATE TABLE #__'.$sql)->execute();}
$db->setQuery("INSERT INTO #__users VALUES (1,'Admin',0),(2,'Narys',0),(3,'Kitas',0),(4,'Blokuotas',1),(5,'Admin2',0)")->execute();
$db->setQuery("INSERT INTO #__usergroups VALUES (2,'Nariai',1),(3,'Valdyba',2)")->execute();
$db->setQuery('INSERT INTO #__user_usergroup_map VALUES (2,2),(2,3),(3,3),(4,2)')->execute();
$admin=new Notices($db,1,true);$member=new Notices($db,2);$other=new Notices($db,3);
reject(fn()=>(new Notices($db,0))->inbox(),401,'Guest rejected');
reject(fn()=>(new Notices($db,4))->inbox(),401,'Blocked account rejected');
reject(fn()=>$member->publish('Title','Body',true,[2],str_repeat('0',32)),403,'Members cannot send');
reject(fn()=>$member->groups(),403,'Members cannot enumerate groups');
check(count($admin->audience([2,3,2]))===2,'Audience deduplicated and blocked users excluded');
$id=$admin->publish('Kvietimas','<script>alert(1)</script>',true,[2,3],str_repeat('a',32));
check($admin->publish('Retry','Body',true,[2],str_repeat('a',32))===$id,'Idempotent submission');
check(count($member->inbox())===1&&count($other->inbox())===1,'One inbox item per member');
reject(fn()=>(new Notices($db,5,true))->notice($id),404,'Non-recipient cannot read');
reject(fn()=>(new Notices($db,5,true))->results($id),404,'Other manager cannot export results');
check(count((new Notices($db,5,true,true))->results($id)['recipients'])===2,'Super administrator can inspect results');
$member->read($id);check($member->notice($id)->answer===null,'Reading does not imply acceptance');
$member->respond($id,'yes');$other->respond($id,'no');
check((int)$admin->sent()[0]->yes_count===1&&(int)$admin->sent()[0]->no_count===1,'Answers counted separately');
$member->respond($id,'no');check((int)$admin->sent()[0]->yes_count===0,'Changed answer updates existing row');
reject(fn()=>$member->respond($id,'maybe'),422,'Invalid answer rejected');
$plain=$admin->publish('Naujiena','Tekstas',false,[2],str_repeat('b',32));
reject(fn()=>$member->respond($plain,'yes'),422,'No answer accepted on plain notices');
reject(fn()=>$other->respond($plain,'yes'),404,'Non-recipient cannot answer');
reject(fn()=>$admin->publish('','Body',true,[2],str_repeat('c',32)),422,'Empty title rejected');
check($member->notice($id)->body==='<script>alert(1)</script>','Content stored as plain text, rendered with textContent');
$before=(int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_notices')->loadResult();
$db->setQuery("CREATE TRIGGER fail_recipient BEFORE INSERT ON t_opranesimai_recipients WHEN NEW.user_id=3 BEGIN SELECT RAISE(ABORT,'test'); END")->execute();
try{$admin->publish('Rollback','Body',true,[2,3],str_repeat('c',32));throw new LogicException('Missing rollback');}catch(Joomla\Database\Exception\ExecutionFailureException $e){}
check((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_notices')->loadResult()===$before,'Partial publication rolled back');$db->setQuery('DROP TRIGGER fail_recipient')->execute();
foreach(['http://fcm.googleapis.com/a','https://127.0.0.1/a','https://fcm.googleapis.com.evil.test/a','https://user:pass@fcm.googleapis.com/a','https://fcm.googleapis.com:444/a','https://fcm.googleapis.com/a#b'] as $url){reject(fn()=>WebPush::endpoint($url),422,'Unsafe push URL rejected');}
check(WebPush::endpoint('https://web.push.apple.com/test')!==''&&WebPush::endpoint('https://updates.push.services.mozilla.com/test')!=='','Supported push providers accepted');
$push=new WebPush($db);$public=$push->setup();check(strlen($public)===87&&$push->setup()===$public,'Stable P-256 VAPID key');
$keys=$db->setQuery('SELECT * FROM #__opranesimai_keys')->loadObject();
$auth=WebPush::authorization('https://fcm.googleapis.com/test',$public,$keys->private_key,'mailto:admin@example.com');
preg_match('/^vapid t=([^,]+), k=/',$auth,$matches);
$config=Lcobucci\JWT\Configuration::forAsymmetricSigner(new Lcobucci\JWT\Signer\Ecdsa\Sha256(),Lcobucci\JWT\Signer\Key\InMemory::plainText($keys->private_key),Lcobucci\JWT\Signer\Key\InMemory::plainText(openssl_pkey_get_details(openssl_pkey_get_private($keys->private_key))['key']));
$token=$config->parser()->parse($matches[1]);
check($config->validator()->validate($token,new Lcobucci\JWT\Validation\Constraint\SignedWith($config->signer(),$config->verificationKey())),'VAPID signature verified');
check($token->claims()->get('aud')===['https://fcm.googleapis.com'],'VAPID audience matches push origin');
$push->subscribe(2,'https://fcm.googleapis.com/one');$push->subscribe(3,'https://fcm.googleapis.com/two');
$queued=$admin->publish('Push','Body',true,[2,3],str_repeat('d',32));
$calls=[];$stats=$push->run('mailto:admin@example.com',function($url,$auth)use(&$calls){$calls[]=$url;return 201;});
check($stats['sent']===2&&count($calls)===2,'Mock transport sends one generic push per device');
$push->run('mailto:admin@example.com',function()use(&$calls){$calls[]='duplicate';return 201;});check(count($calls)===2,'Completed jobs not sent again');
$admin->publish('Retry push','Body',false,[2],str_repeat('e',32));$stats=$push->run('mailto:admin@example.com',fn()=>503);check($stats['failed']===1,'Transient push failure recorded');
$stats=$push->run('mailto:admin@example.com',fn()=>201);check($stats['sent']===0,'Retry respects backoff');
$db->setQuery("UPDATE #__opranesimai_push_queue SET available_at='2000-01-01 00:00:00' WHERE status='pending'")->execute();
$push->run('mailto:admin@example.com',fn()=>410);check((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_subscriptions WHERE user_id=2')->loadResult()===0,'Expired subscriptions removed');
$push->subscribe(2,'https://fcm.googleapis.com/three');$last=$admin->publish('Account switch','Body',false,[2],str_repeat('f',32));
$push->subscribe(3,'https://fcm.googleapis.com/three');check((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_push_queue WHERE notice_id='.$last)->loadResult()===0,'Account switch clears previous device jobs');
$push->unsubscribe(2,'https://fcm.googleapis.com/three');check((int)$db->setQuery("SELECT COUNT(*) FROM #__opranesimai_subscriptions WHERE endpoint='https://fcm.googleapis.com/three'")->loadResult()===1,'Cannot unsubscribe another account');
echo "All service checks passed; no external messages were sent.\n";
