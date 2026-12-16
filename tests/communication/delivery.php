<?php
namespace Oskaras\Component\Memberreminders\Administrator\Service;
define('_JEXEC',1);
require $argv[1].'/libraries/vendor/autoload.php';
require __DIR__.'/../../packages/component/com_memberreminders/src/Service/Delivery.php';
require __DIR__.'/../../packages/component/com_memberreminders/src/Service/BounceInbox.php';
function verify($ok,$label){if(!$ok)throw new \Exception($label);echo "PASS $label\n";}
$config=new class {
    function get($key){return ['smtphost'=>'smtp.example.org','smtpuser'=>'info@example.org','smtppass'=>'secret','smtpauth'=>1,'mailfrom'=>'news@example.org','mailer'=>'smtp'][$key];}
};
$mail=new class {
    public $ErrorInfo='', $Sender, $MessageID;
    function Send(){return !$this->ErrorInfo;}
};
$r=new \stdClass;
Delivery::send($mail,$r,$config);
$id=$r->delivery_id;
verify($mail->Sender==='info@example.org' && $mail->MessageID==="<".$id.">",'SMTP envelope and ID');
$mail->ErrorInfo='550 rejected secret';
try {Delivery::send($mail,$r,$config);throw new \Exception('expected rejection');}
catch (\RuntimeException $e){verify($e->getMessage()==='550 rejected ***','SMTP rejection and redaction');}
$testMail=new class {
    public $ErrorInfo='rejected', $Sender, $MessageID, $smtp, $code=451;
    public function setSMTPInstance($smtp){$this->smtp=$smtp;}
    public function Send(){$this->smtp->rejection=$this->code;return false;}
};
foreach ([451=>true,550=>false,0=>false] as $code=>$expected) {
    $testMail->code=$code;
    try {Delivery::send($testMail,$r,$config);} catch (\RuntimeException $e) {}
    verify($r->temporary_rejection===$expected,'SMTP classification '.$code);
}
$db=(new \Joomla\Database\DatabaseFactory)->getDriver('sqlite',['database'=>':memory:','prefix'=>'t_']);
$db->setQuery('CREATE TABLE #__memberreminders_log (delivery_id TEXT, email TEXT, status TEXT, message TEXT)')->execute();
$db->setQuery("INSERT INTO #__memberreminders_log VALUES ('$id','a@example.org','sent',''),(NULL,'a@example.org','sent','')")->execute();
$raw="Content-Type: multipart/report;\r\n boundary=\"abc\"\r\n\r\n--abc\r\nContent-Type: message/delivery-status\r\n\r\nReporting-MTA: dns; mail.example.org\r\n\r\nFinal-Recipient: rfc822; a@example.org\r\nAction: failed\r\nStatus: 5.1.1\r\nDiagnostic-Code: smtp; 550 unknown\r\n user\r\n\r\n--abc\r\nContent-Type: text/rfc822-headers\r\n\r\nMessage-ID: <$id>\r\n\r\n--abc--\r\n";
$delay=str_replace(['failed','5.1.1'],['delayed','4.2.2'],$raw);
verify(!Delivery::apply($db,str_replace('a@example.org','b@example.org',$raw)) && !Delivery::apply($db,str_replace($id,'other',$raw)),'ignore mismatched recipient or ID');
verify(Delivery::apply($db,$delay)===1,'delayed');
function stream_socket_client(...$args){
    global $raw,$peer;
    [$peer,$socket]=stream_socket_pair(STREAM_PF_INET,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP);
    fwrite($peer,"* OK ready\r\nA1 OK login\r\n* OK [UIDVALIDITY 13]\r\nA2 OK examine\r\n* SEARCH 42\r\nA3 OK search\r\n* 7 FETCH (UID 42 BODY[]<0> {".strlen($raw)."}\r\n".$raw.")\r\nA4 OK fetch\r\n");
    return $socket;
}
[$cursor,$note]=(new BounceInbox)->scan($config,'',fn($s)=>Delivery::apply($db,$s));
$commands=stream_get_contents($peer);
verify(str_ends_with($cursor,':42') && str_contains($commands,'EXAMINE INBOX') && str_contains($commands,'BODY.PEEK[]'),'read-only IMAP and cursor');
verify($db->setQuery("SELECT message FROM #__memberreminders_log WHERE status='bounced'")->loadResult()==='Gavėjo adresas nerastas (5.1.1) smtp; 550 unknown user','DSN matched with reason');
verify(!Delivery::apply($db,$raw) && !Delivery::apply($db,$delay),'no duplicate or downgrade');
verify($db->setQuery("SELECT status FROM #__memberreminders_log WHERE delivery_id IS NULL")->loadResult()==='sent','legacy unchanged');
