<?php
namespace Joomla\CMS\HTML {class HTMLHelper {static function _($key){return '<input name="csrf">';}}}
namespace Joomla\CMS\Router {class Route {static function _($link){return $link;}}}
namespace Joomla\CMS\MVC\Model { class BaseDatabaseModel { public function getDatabase(){return $GLOBALS['db'];} } }
namespace Joomla\CMS\Mail { class MailHelper { static function isEmailAddress($s){return (bool)filter_var($s,FILTER_VALIDATE_EMAIL);} } }
namespace Joomla\CMS\Uri {class Uri {static function root(){return 'https://example.com/';}}}
namespace Joomla\CMS { class Factory {
 static function getConfig(){return new class {function get($k,$d=null){if ($k==='offset') return $GLOBALS['siteZone'] ?? $d; return $k==='sitename'?'Test site':$d;}};}
 static function getDate(){return new class {function format($f){return '2026-11-05';} function toSql(){return '2026-08-01 00:00:00';}};}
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
$db->setQuery('CREATE TABLE #__memberreminders_campaigns (batch_key TEXT PRIMARY KEY,original_subject TEXT,original_body TEXT,template_id INTEGER,event_id INTEGER,due_at TEXT)')->execute();
$db->setQuery('CREATE TABLE #__memberreminders_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT,queue_id INTEGER,attempted_at TEXT,delivery_id TEXT)')->execute();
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
$db->setQuery('DELETE FROM #__memberreminders_attempts')->execute();
$sentBefore=count($deliveries);$q->run($deliver,$log);
check(count($deliveries)-$sentBefore===25,'worker batch size bounded');
$db->setQuery("UPDATE #__memberreminders_attempts SET attempted_at='2000-01-01 00:00:00'")->execute();
$q->run($deliver,$log);check(count($deliveries)-$sentBefore===30,'next run completes remaining batch without repeats');
$q->enqueue([array_merge($message,['email'=>'cancel1@example.com']),array_merge($message,['email'=>'cancel2@example.com'])],$past,str_repeat('2',32),4);
$db->setQuery('DELETE FROM #__memberreminders_attempts')->execute();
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
// Extra memberships must not veto an explicitly selected registered group.
$db->setQuery('INSERT INTO #__user_usergroup_map (user_id,group_id) VALUES (3,7),(4,8),(5,7),(5,8)')->execute();
$registered=['group_ids'=>[2],'limit'=>'all'];
check(array_column($m->getPreview($registered),'id')===[1,3,4,5,6,7],'registered members with extra groups 7 and 8 appear exactly once');
$db->setQuery('UPDATE #__users SET block=1 WHERE id=5')->execute();
check(!in_array(5,array_column($m->getPreview($registered),'id'),true),'blocked member stays excluded');
$db->setQuery('UPDATE #__users SET block=0 WHERE id=5')->execute();
$cases=[$registered,['filter'=>'old_login'], ['filter'=>'username','username'=>'u3'], ['filter'=>'username','username'=>''], ['limit'=>10], ['filter'=>'external_only','additional_emails'=>'user5@example.com'],['filter'=>'never_logged']];
foreach ($cases as $case) {
    $excluded=[];
    $preview=$m->getPreview($case,$excluded);
    check($preview==$m->getPreview($case),'diagnostic preview matches send selection');
}
$db->setQuery("UPDATE #__users SET block=1 WHERE id=5")->execute();
$db->setQuery("UPDATE #__users SET email='' WHERE id=6")->execute();
$db->setQuery("UPDATE #__users SET email='bad' WHERE id=7")->execute();
$db->setQuery("INSERT INTO #__memberreminders_log(user_id,template_key,status) VALUES (4,'test','sent')")->execute();
$excluded=[];
$case=$registered+['only_not_sent'=>1,'additional_emails'=>'user8@example.com'];
$list=$m->getPreview($case,$excluded);
$byId=array_column($excluded,null,'id');
check($list==$m->getPreview($case) && array_column($list,'id')===[1,3,0],'diagnostics keep selected registered members and manual additions');
foreach ([2=>'duplicate',4=>'sent',5=>'blocked',6=>'empty',7=>'invalid',8=>'group'] as $id=>$why) {
    check(isset($byId[$id]->reasons[$why]),'exclusion: '.$why);
}
check(str_contains($byId[8]->coverage,'rankiniu') && str_contains($byId[2]->coverage,'#1'),'existing address coverage');
$db->setQuery("UPDATE #__users SET block=0,email='user'||id||'@example.com' WHERE id IN (5,6,7)")->execute();
$m->getPreview(['limit'=>10],$excluded);
check(isset(array_column($excluded,null,'id')[14]->reasons['limit']),'limit reported');
function mrH($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
$view=new class {
    public array $excluded;
    function render(){
        ob_start();
        require dirname(__DIR__,2).'/packages/component/com_memberreminders/tmpl/reminders/diagnostics.php';
        return ob_get_clean();
    }
};
$view->excluded=$excluded;
$view->excluded[0]->name='<unsafe>';
$html=$view->render();
check(str_contains($html,'&lt;unsafe&gt;') && str_contains($html,'ok-find') && str_contains($html,'ok-reason'),'diagnostics renders escaped names and filters');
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
require dirname(__DIR__,2).'/packages/component/com_memberreminders/src/Service/Campaigns.php';
require dirname(__DIR__,2).'/packages/component/com_memberreminders/src/Service/CampaignReport.php';
$db->setQuery('ALTER TABLE #__memberreminders_log ADD COLUMN delivery_id TEXT')->execute();
$db->setQuery('ALTER TABLE #__memberreminders_log ADD COLUMN message TEXT')->execute();
$campaigns=new \Oskaras\Component\Memberreminders\Administrator\Service\Campaigns($db,4,false);
$other=new \Oskaras\Component\Memberreminders\Administrator\Service\Campaigns($db,99,false);
$k=str_repeat('4',32);
$input['send_mode']='now';
$input['schedule_key']=$k;
$input['additional_emails']='a@example.com;b@example.com';
check($sm->scheduleReminders($input)===2,'immediate mode enters the durable queue');
check(!$other->summary($k) && !$other->change($k,'pause'),'other owner cannot view or pause');
check($campaigns->change($k,'pause')===2 && $campaigns->change($k,'resume')===2,'pause/resume');
check(MailQueue::inWindow('01:00','23:00','06:00') && !MailQueue::inWindow('06:00','23:00','06:00') && MailQueue::inWindow('12:00','00:00','00:00'),'overnight window and full day');
$db->setQuery('DELETE FROM #__memberreminders_attempts')->execute();
$temporary=function($r){$r->temporary_rejection=true;throw new \RuntimeException('451 try later');};
$cfg=['per_minute'=>1,'per_hour'=>1,'retry_count'=>1,'retry_minutes'=>15];
$res=$q->run($temporary,$log,25,$cfg);
check($res['retry']===1 && !$res['failed'],'confirmed rejection deferred');
[$sum,$meta,$members]=$campaigns->detail($k);
check($sum->pending==2 && $members[0]->attempts==1 && strtotime($members[0]->send_at.' UTC')>=time()+895,'retry due time and count');
check($meta->original_subject==='For {name}' && str_contains($meta->original_body,'{email}'),'original template retained');
check(!$q->run($deliver,$log,25,['per_minute'=>1])['sent'],'minute cap across runs');
$db->setQuery("UPDATE #__memberreminders_attempts SET attempted_at='".gmdate('Y-m-d H:i:s',time()-65)."'")->execute();
check(!$q->run($deliver,$log,25,$cfg)['sent'],'hour cap across runs');
$accepted=function($r){$r->delivery_id='ok.test@example.com';return true;};
check($q->run($accepted,$log)['sent']===1,'deferred mail not sent early');
$db->setQuery("UPDATE #__memberreminders_queue SET send_at='2001-01-01 01:01:01' WHERE batch_key='$k' AND status='pending'")->execute();
check($q->run($temporary,$log,25,['retry_count'=>1])['failed']===1,'retry exhaustion');
$db->setQuery("INSERT INTO #__memberreminders_log(delivery_id,status,message) VALUES ('ok.test@example.com','bounced','550 mailbox')")->execute();
[$sum,$meta,$members]=$campaigns->detail($k);
check($sum->failed==1 && $sum->bounced==1 && $members[1]->reason==='550 mailbox','grouped status reflects subsequent bounce');
$members[1]->name='=1+1';
$bytes=\Oskaras\Component\Memberreminders\Administrator\Service\CampaignReport::xlsx($members,'Europe/Vilnius');
$tmp=tempnam(sys_get_temp_dir(),'xlsx');
try {
 file_put_contents($tmp,$bytes);
 $zip=new \ZipArchive;
 check($zip->open($tmp)===true,'Excel ZIP readable');
 for ($i=0;$i<$zip->numFiles;$i++) if (simplexml_load_string($zip->getFromIndex($i))===false) throw new \Exception('invalid XML');
 $sheet=$zip->getFromName('xl/worksheets/sheet1.xml');
 check(str_contains($sheet,'550 mailbox') && str_contains($sheet,'=1+1') && !str_contains($sheet,'<f>'),'Excel exports literal strings and error detail');
 $zip->close();
} finally {unlink($tmp);}
$new=str_repeat('5',32);
check($campaigns->repeat($k,[$members[0]->id],$new)===1 && $campaigns->repeat($k,[$members[0]->id],$new)===1,'selected repeat idempotent');
check($campaigns->summary($new)[0]->total==1 && $campaigns->summary($k)[0]->failed==1,'repeat isolated from original');
$screen=new class {
    public $schedulerReady=true,$page=0,$campaign=[],$scheduled=[];
    function render(){
        $siteTimezone='Europe/Vilnius';
        ob_start();
        require dirname(__DIR__,2).'/packages/component/com_memberreminders/tmpl/reminders/scheduled.php';
        return ob_get_clean();
    }
};
$screen->scheduled=$campaigns->summary();
check(str_contains($screen->render(),'batch='.$k),'campaign list renders');
$screen->campaign=$campaigns->detail($k);
$markup=$screen->render();
check(str_contains($markup,'550 mailbox') && str_contains($markup,'exportCampaign') && str_contains($markup,'recipients[]'),'detail renders bounce, export and repeat');
$sm->ready=false;rejected(fn()=>$sm->scheduleReminders($input),'scheduling blocked when task is not configured');
echo "All queue and group tests passed. No real email was sent.\n";
}
