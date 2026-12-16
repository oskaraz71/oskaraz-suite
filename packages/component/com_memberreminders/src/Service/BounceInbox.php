<?php
namespace Oskaras\Component\Memberreminders\Administrator\Service;

defined('_JEXEC') or die;

// IMAPS, read-only. Only the Joomla-configured SMTP host receives the credentials.
final class BounceInbox
{
    private $socket;
    private int $tag=0;
    private float $deadline;

    private function command(string $command, string $step): array
    {
        $tag='A'.(++$this->tag);
        $request="$tag $command\r\n";
        if (@fwrite($this->socket,$request)!==strlen($request)) throw new \RuntimeException('IMAP ryšys nutrūko.');
        $lines=$body='';
        while (microtime(true)<$this->deadline && ($line=@fgets($this->socket,262144))!==false) {
            if (str_starts_with($line,$tag.' ')) {
                if (!str_starts_with($line,$tag.' OK')) throw new \RuntimeException("IMAP klaida – $step.");
                return [$lines,$body];
            }
            $lines.=$line;
            if (strlen($lines)>524288) break;
            if (preg_match('/\{(\d+)\}\r\n$/D',$line,$m)) {
                $length=(int)$m[1];
                if ($length>262144 || $body!=='') break;
                $body=stream_get_contents($this->socket,$length);
                if (strlen($body)!==$length) break;
            }
        }
        throw new \RuntimeException("IMAP atsakymo nepavyko perskaityti – $step.");
    }

    private function quote(string $s): string
    {
        if ($s==='' || preg_match('/[\r\n\x00]/',$s)) throw new \RuntimeException('Patikrinkite SMTP prisijungimo duomenis.');
        return '"'.addcslashes($s,'"\\').'"';
    }

    public function scan($config, string $cursor, callable $apply): array
    {
        $host=trim((string)$config->get('smtphost'));
        $user=(string)$config->get('smtpuser');
        if ($config->get('mailer')!=='smtp' || !$config->get('smtpauth')
            || !filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)) {
            throw new \RuntimeException('Reikia SMTP su autentifikavimu ir pašto serverio vardu.');
        }
        $this->deadline=microtime(true)+12;
        $context=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host]]);
        $this->socket=@stream_socket_client("ssl://$host:993",$errno,$error,4,STREAM_CLIENT_CONNECT,$context);
        if (!$this->socket) throw new \RuntimeException('Nepavyko prisijungti prie SMTP serverio per IMAP TLS (993). Patikrinkite IMAP prieigą ir sertifikatą.');
        try {
            stream_set_timeout($this->socket,4);
            if (!str_starts_with((string)fgets($this->socket,8192),'* OK')) throw new \RuntimeException('IMAP serveris nepasirengęs.');
            $this->command('LOGIN '.$this->quote($user).' '.$this->quote((string)$config->get('smtppass')),'prisijungimas');
            [$info]=$this->command('EXAMINE INBOX','INBOX');
            if (!preg_match('/\[UIDVALIDITY (\d+)\]/i',$info,$v)) throw new \RuntimeException('Trūksta IMAP UIDVALIDITY.');
            $key=hash('sha256',$host.'|'.$user.'|'.$v[1]).':';
            $last=str_starts_with($cursor,$key)?(int)substr($cursor,strlen($key)):0;
            $range=$last?'UID '.($last+1).':*':'SINCE '.gmdate('d-M-Y',time()-30*86400);
            [$list]=$this->command('UID SEARCH '.$range.' OR HEADER Content-Type "multipart/report" FROM "mailer-daemon"','paieška');
            if (!preg_match('/^\* SEARCH([ 0-9]*)\r?$/mi',$list,$found)) throw new \RuntimeException('Neatpažintas IMAP paieškos atsakymas.');
            $uids=array_map('intval',explode(' ',trim($found[1])));
            sort($uids,SORT_NUMERIC);
            $count=$processed=$unparsed=0;
            foreach ($uids as $uid) {
                if ($uid<=$last) continue;
                if ($processed>=25 || microtime(true)>$this->deadline-2) break;
                [, $raw]=$this->command("UID FETCH $uid (BODY.PEEK[]<0.262144>)",'laiško peržiūra');
                if ($raw!=='' && Delivery::parse($raw)) {
                    $count+=$apply($raw);
                } else {
                    $unparsed++;
                }
                $last=$uid;
                $processed++;
            }
            return [$key.$last,"Patikrinta laiškų: $processed. Atnaujinta įrašų: $count. Neatpažinta: $unparsed."];
        } finally {
            fclose($this->socket);
        }
    }
}
