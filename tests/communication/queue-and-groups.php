<?php
namespace Joomla\CMS\MVC\Model { class BaseDatabaseModel { public function getDatabase(){return $GLOBALS['db'];} } }
namespace Joomla\CMS\Mail { class MailHelper { static function isEmailAddress($s){return (bool)filter_var($s,FILTER_VALIDATE_EMAIL);} } }
namespace Joomla\CMS\Uri {class Uri {static function root(){return 'https://example.com/';}}}
namespace Joomla\CMS { class Factory {
 static function getConfig(){return new class {function get($k,$d=null){if ($k==='offset') return $GLOBALS['siteZone'] ?? $d; return $k==='sitename'?'Test site':$d;}};}
 static function getDate(){return new class {function format($f){return '2026-11-05';}};}
 static function getUser(){return new class {public $id=4;function getAuthorisedGroups(){return [8];}};}
} }
namespace {
define('_JEXEC',1);
if (empty($argv[1])) { throw new \RuntimeException('Pass the path to a Joomla installation for its database libraries.'); }
require rtrim($argv[1], '/\\') . '/libraries/vendor/autoload.php';
require dirname(__DIR__, 2).'/packages/component/com_memberreminders/src/Service/MailQueue.php';
require dirname(__DIR__, 2).'/packages/component/com_memberreminders/src/Model/RemindersModel.php';
use Oskaras\Component\Memberreminders\Administrator\Service\MailQueue;
$db=(new \Joomla\Database\DatabaseFactory)->getDriver('sqlite',['database'=>':memory:','prefix'=>'t_']);
function check($v,$msg){if(!$v)throw new \RuntimeException($msg);echo "PASS: $msg\n";}
function rejected($fn,$msg){try{$fn();}catch(\InvalidArgumentException $e){check(true,$msg);return;}throw new \RuntimeException($msg);}
$db->setQuery('CREATE TABLE #__memberreminders_queue (id INTEGER PRIMARY KEY AUTOINCREMENT,batch_key TEXT,email_key TEXT,user_id INTEGER,name TEXT,username TEXT,email TEXT,subject TEXT,body TEXT,template_key TEXT,send_at TEXT,created_by INTEGER,created_at TEXT,started_at TEXT,finished_at TEXT,status TEXT,message TEXT,UNIQUE(batch_key,email_key))')->execute();
$q=new MailQueue($db);
$now=new \DateTimeImmutable('2026-11-05T10:00:00Z');
check(MailQueue::parseTime('2026-11-06T14:30','Europe/Vilnius',$now)==='2026-11-06 12:30:00','Vilnius local time converted to UTC');
rejected(fn()=>MailQueue::parseTime('2026-11-05T11:00','Europe/Vilnius',$now),'past date rejected');
rejected(fn()=>MailQueue::parseTime('2027-03-28T03:30','Europe/Vilnius',$now),'nonexistent DST local time rejected');
rejected(fn()=>MailQueue::parseTime('2027-02-30T12:00','Europe/Vilnius',$now),'invalid calendar date rejected');
$message=['user_id'=>0,'name'=>'Test','username'=>'','email'=>'one@example.com','subject'=>'Snapshot','body'=>'<p>Original body</p>','template_key'=>'test'];
$key=str_repeat('a',32);$future='2099-01-01 00:00:00';$past='2000-01-01 00:00:00';
check($q->enqueue([$message,array_merge($message,['email'=>'ONE@example.com'])],$future,$key,4)===1,'enqueue deduplicates by email');
check($q->enqueue([$message],$future,$key,4)===1 && (int)$db->setQuery('SELECT COUNT(*) FROM #__memberreminders_queue')->loadResult()===1,'repeat submission does not enqueue twice');
$deliveries=[];$logs=[];
$deliver=function($r)use(&$deliveries){$deliveries[]=$r->email;return true;};
$log=function($r,$s,$m)use(&$logs){$logs[]=[$r->email,$s];};
$q->run($deliver,$log);check(!$deliveries,'future mail not sent early');
$q->enqueue([array_merge($message,['email'=>'two@example.com'])],$past,str_repeat('b',32),4);
$stats=$q->run($deliver,$log);check($stats['sent']===1 && count($logs)===1,'due mail delivered and logged');
$q->run($deliver,$log);check(count($deliveries)===1,'second execution does not resend');
$q->cancel($key,99,false);check((int)$q->overview(4,false)[0]->total>=1,'different user cannot cancel batch');
check($db->setQuery("SELECT status FROM #__memberreminders_queue WHERE batch_key='$key'")->loadResult()==='pending','ownership enforced');
$q->cancel($key,4,false);check($db->setQuery("SELECT status FROM #__memberreminders_queue WHERE batch_key='$key'")->loadResult()==='cancelled','owner cancels pending mail');
$q->enqueue([array_merge($message,['email'=>'fail@example.com'])],$past,str_repeat('c',32),4);
$stats=$q->run(static function(){throw new \RuntimeException('SMTP test failure');},$log);
check($stats['failed']===1,'SMTP error persists failed status');
$q->run($deliver,$log);check(count($deliveries)===1,'failed email is not automatically retried');
$q->enqueue([array_merge($message,['email'=>'interrupted@example.com'])],$past,str_repeat('d',32),4);
$db->setQuery("UPDATE #__memberreminders_queue SET status='sending' WHERE batch_key='".str_repeat('d',32)."'")->execute();
$q->run($deliver,$log);check(count($deliveries)===1,'uncertain claimed delivery is not retried');
// Reentrant second worker selects the same due list while the first worker owns one row.
$q->enqueue([array_merge($message,['email'=>'race1@example.com']),array_merge($message,['email'=>'race2@example.com'])],$past,str_repeat('e',32),4);
$entered=false;
$q->run(function($row)use(&$entered,$q,$deliver,$log){if(!$entered){$entered=true;$q->run($deliver,$log);}return $deliver($row);},$log);
check(count($deliveries)===3 && count(array_unique($deliveries))===3,'overlapping workers deliver each recipient once');
check($db->setQuery("SELECT body FROM #__memberreminders_queue WHERE email='race1@example.com'")->loadResult()===$message['body'],'queued content snapshot retained');
$countBefore=(int)$db->setQuery('SELECT COUNT(*) FROM #__memberreminders_queue')->loadResult();
$db->setQuery("CREATE TRIGGER reject_test_row BEFORE INSERT ON t_memberreminders_queue WHEN NEW.email='invalid@example.com' BEGIN SELECT RAISE(ABORT, 'test database failure'); END")->execute();
try {
 $q->enqueue([$message,array_merge($message,['email'=>'invalid@example.com'])],$past,str_repeat('f',32),4);
 throw new \RuntimeException('Missing rollback');
} catch (\Joomla\Database\Exception\ExecutionFailureException $e) {}
check((int)$db->setQuery('SELECT COUNT(*) FROM #__memberreminders_queue')->loadResult()===$countBefore,'partial enqueue rolled back on database error');
$batch=[];for($i=0;$i<30;$i++)$batch[]=array_merge($message,['email'=>'batch'.$i.'@example.com']);
$q->enqueue($batch,$past,str_repeat('1',32),4);
$sentBefore=count($deliveries);$q->run($deliver,$log);
check(count($deliveries)-$sentBefore===25,'worker batch size bounded');
$q->run($deliver,$log);check(count($deliveries)-$sentBefore===30,'next run completes remaining batch without repeats');
$q->enqueue([array_merge($message,['email'=>'cancel1@example.com']),array_merge($message,['email'=>'cancel2@example.com'])],$past,str_repeat('2',32),4);
$sentBefore=count($deliveries);
$q->run(function($row)use($q,$deliver){$q->cancel(str_repeat('2',32),4,false);return $deliver($row);},$log);
check(count($deliveries)-$sentBefore===1,'cancellation skips pending mail while preserving already claimed delivery');

// Actual model and Joomla SQL builder against an isolated SQLite database.
class Model extends \Oskaras\Component\Memberreminders\Administrator\Model\RemindersModel {
 function getSettings():array{return ['default_limit'=>'all','login_url'=>'LOGIN','reset_url'=>'RESET','default_password'=>'SECRET'];}
 function getSelectedTemplate(array $i):array{return ['alias'=>'test'];}
}
$db->setQuery('CREATE TABLE #__users (id INTEGER,name TEXT,username TEXT,email TEXT,password TEXT,registerDate TEXT,lastvisitDate TEXT,block INTEGER)')->execute();
$db->setQuery('CREATE TABLE #__user_usergroup_map (user_id INTEGER,group_id INTEGER)')->execute();
$db->setQuery('CREATE TABLE #__memberreminders_log (user_id INTEGER,email TEXT,template_key TEXT,status TEXT)')->execute();
for($i=1;$i<=14;$i++){
 $u=(object)['id'=>$i,'name'=>sprintf('%02d',$i),'username'=>'u'.$i,'email'=>($i===2?'USER1':'user'.$i).'@example.com','password'=>'','registerDate'=>'','lastvisitDate'=>'','block'=>0];
 $db->insertObject('#__users',$u);
 foreach(($i===1?[2,3]:[($i<=7?2:3)]) as $g){$o=(object)['user_id'=>$i,'group_id'=>$g];$db->insertObject('#__user_usergroup_map',$o);}
}
$m=new Model;
$db->setQuery('ALTER TABLE #__memberreminders_log ADD COLUMN sent_at TEXT')->execute();
$GLOBALS['siteZone']='America/New_York';
foreach (['2026-03-08 04:59:59','2026-03-08 05:00:00','2026-03-09 03:59:59','2026-03-09 04:00:00'] as $stamp) {
    $db->setQuery('INSERT INTO #__memberreminders_log (sent_at) VALUES ('.$db->quote($stamp).')')->execute();
}
$filterDay=['h_date_from'=>'2026-03-08','h_date_to'=>'2026-03-08'];
check(array_column($m->getHistory($filterDay),'sent_at')===['2026-03-09 03:59:59','2026-03-08 05:00:00'],'history uses site DST day');
$GLOBALS['siteZone']='America/St_Johns';
check(count($m->getHistory($filterDay))===2,'history handles fractional time zone');
$GLOBALS['siteZone']='Asia/Kolkata';
check(MailQueue::parseTime('2099-01-01T12:00',$GLOBALS['siteZone'])==='2099-01-01 06:30:00','half-hour scheduling');
unset($GLOBALS['siteZone']);
check(count($m->getHistory($filterDay))===2 && $m->getHistory($filterDay)[0]->sent_at==='2026-03-08 05:00:00','history follows changed site timezone');
$db->setQuery('DELETE FROM #__memberreminders_log WHERE sent_at IS NOT NULL')->execute();
$rows=$m->getPreview(['group_ids'=>[2,3],'limit'=>'all']);
check(count($rows)===13,'two groups form a union with case-insensitive email deduplication');
check(count($m->getPreview(['group_ids'=>[2],'limit'=>'all']))===6,'single group selection remains compatible');
check(count($m->getPreview(['group_ids'=>[99],'limit'=>'all']))===0,'unmatched group returns no members');
check(count($m->getPreview(['group_ids'=>[2,3],'limit'=>'10']))===10,'deduplication precedes recipient limit');
check(count($m->getPreview(['group_ids'=>[2,3],'limit'=>'all','additional_emails'=>'USER1@example.com;outside@example.com']))===14,'manual email deduplicates against both groups');
check(count($m->getPreview(['group_ids'=>[],'limit'=>'all']))===13,'empty group choice selects all eligible users');
class SchedulingModel extends Model {
 public bool $ready=true;
 function schedulerReady():bool{return $this->ready;}
 function canUseComponent():bool{return true;}
 function getEventVars(array $i):array{return [];}
 function getDatabase(){return new class($GLOBALS['db']) {
  private $db;function __construct($db){$this->db=$db;}
  function setQuery($sql,$offset=0,$limit=0){
   // MySQL schema is separately inspected; this fixture already has its SQLite equivalent.
   if(is_string($sql)&&str_starts_with($sql,'CREATE TABLE IF NOT EXISTS'))$sql='SELECT 1';
   return $this->db->setQuery($sql,$offset,$limit);
  }
  function __call($name,$args){return $this->db->$name(...$args);}
 };}
}
$sm=new SchedulingModel;
$input=['filter'=>'external_only','additional_emails'=>'snapshot@example.com','schedule_at'=>'2099-01-01T12:00','schedule_key'=>str_repeat('3',32),'subject'=>'For {name}','body'=>'<p>{email}|{default_password}</p>'];
check($sm->scheduleReminders($input)===1,'model schedules without sending');
$saved=$db->setQuery("SELECT * FROM #__memberreminders_queue WHERE batch_key='".str_repeat('3',32)."'")->loadObject();
check($saved->subject==='For snapshot@example.com' && $saved->body==='<p>snapshot@example.com|</p>','model saves rendered snapshot without external account credentials');
check((int)$saved->created_by===4 && $saved->send_at==='2099-01-01 12:00:00','model records creator and UTC due time');
$sm->ready=false;rejected(fn()=>$sm->scheduleReminders($input),'scheduling blocked when task is not configured');
echo "All queue and group tests passed. No real email was sent.\n";
}
