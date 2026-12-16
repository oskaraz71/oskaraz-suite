<?php
namespace Oskaras\Component\Memberreminders\Administrator\Service;

defined('_JEXEC') or die;

final class Delivery
{
    public const LABELS = ['retry'=>'Laukia kartojimo','sent'=>'Išsiųstas', 'failed'=>'Siuntimo klaida', 'delayed'=>'Atidėtas', 'bounced'=>'Nepristatytas'];

    public static function send($mail, object $recipient, $config): bool
    {
        $from = (string)$config->get('mailfrom');
        $domain = substr(strrchr($from, '@') ?: '', 1);
        if (!filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            throw new \RuntimeException('Neteisingas siuntėjo domenas.');
        }
        $recipient->delivery_id = 'ok.' . bin2hex(random_bytes(16)) . '@' . $domain;
        $mail->MessageID = '<' . $recipient->delivery_id . '>';
        if ($config->get('mailer') === 'smtp') {
            if (method_exists($mail,'setSMTPInstance')) {
                $smtp = new class extends \PHPMailer\PHPMailer\SMTP {
                    public int $rejection=0;
                    protected function sendCommand($command,$commandstring,$expect): bool
                    {
                        $ok=parent::sendCommand($command,$commandstring,$expect);
                        if (!$ok && in_array($command,['MAIL FROM','RCPT TO','DATA','DATA END'],true)) {
                            $this->rejection=(int)($this->getError()['smtp_code'] ?? 0);
                        }
                        return $ok;
                    }
                };
                $mail->setSMTPInstance($smtp);
            }
            $account = (string)$config->get('smtpuser');
            $mail->Sender = filter_var($account, FILTER_VALIDATE_EMAIL) ? $account : $from;
        }
        try {
            if ($mail->Send() === true) return true;
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
        $code=$smtp->rejection ?? 0;
        $recipient->temporary_rejection=$code>=400 && $code<500;
        $reason = strip_tags(($mail->ErrorInfo ?? '') ?: ($error ?? 'Pašto sistema nepatvirtino siuntimo.'));
        $pass = (string)$config->get('smtppass');
        if ($pass !== '') $reason = str_replace($pass, '***', $reason);
        throw new \RuntimeException(mb_substr($reason, 0, 600));
    }

    private static function field(string $block, string $key): string
    {
        return preg_match('/^'.preg_quote($key,'/').':[ \t]*(.*)$/mi', $block, $m) ? trim($m[1]) : '';
    }

    public static function parse(string $raw): array
    {
        $raw = preg_replace("/\n[ \t]+/", ' ', str_replace("\r", '', $raw));
        $head = explode("\n\n", $raw, 2)[0];
        $type = self::field($head, 'Content-Type');
        if (!preg_match('~^multipart/(report|mixed)\b~i', $type)
            || !preg_match('/\bboundary="?([^";\s]+)/i', $type, $b)) return [];
        $id = '';
        $reports = [];
        foreach (explode("\n--".$b[1], $raw) as $i=>$part) {
            if (!$i) continue;
            [$headers,$body] = array_pad(explode("\n\n", ltrim($part,"\n"), 2),2,'');
            $mime = strtolower(trim(explode(';', self::field($headers,'Content-Type'))[0]));
            if (!in_array($mime,['message/delivery-status','message/global-delivery-status','message/rfc822','text/rfc822-headers','message/global-headers'],true)) continue;
            $body = match (strtolower(self::field($headers,'Content-Transfer-Encoding'))) {
                'base64' => base64_decode($body,true) ?: '',
                'quoted-printable' => quoted_printable_decode($body),
                default => $body
            };
            $blocks = preg_split("/\n\n+/", trim(str_replace("\r",'',$body)));
            if (str_ends_with($mime,'delivery-status')) {
                foreach ($blocks as $block) {
                    if (self::field($block,'Final-Recipient') !== '') $reports[]=$block;
                }
            } else {
                $candidate = trim(self::field($blocks[0],'Message-ID'), '<> ');
                if ($id !== '' && $candidate !== $id) return [];
                $id = $candidate;
            }
        }
        if (!preg_match('/^ok\.[a-f0-9]{32}@[a-z0-9.-]+$/iD',$id)) return [];
        $out=[];
        foreach ($reports as $block) {
            $action = strtolower(self::field($block,'Action'));
            $code = self::field($block,'Status');
            if (!in_array($action,['failed','delayed'],true) || !preg_match('/^[45]\.\d{1,3}\.\d{1,3}$/D',$code)) continue;
            $address = self::field($block,'Original-Recipient') ?: self::field($block,'Final-Recipient');
            $email = trim(explode(';',$address,2)[1] ?? '', " <>");
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) continue;
            $reason = match(substr($code,2)) {
                '1.1'=>'Gavėjo adresas nerastas', '2.2'=>'Pašto dėžutė pilna',
                '7.1'=>'Atmesta pagal serverio taisykles', '4.7'=>'Baigėsi pristatymo laikas',
                default=>$action==='failed'?'Pristatymas nepavyko':'Serveris dar bandys pristatyti'
            };
            $diag = mb_scrub(self::field($block,'Diagnostic-Code'),'UTF-8');
            $out[]=[$id,$email,$action==='failed'?'bounced':'delayed',mb_substr(trim("$reason ($code) $diag"),0,600)];
        }
        return $out;
    }

    public static function apply($db, string $raw): int
    {
        $total=0;
        foreach (self::parse($raw) as [$id,$email,$state,$reason]) {
            $prior = $state==='bounced' ? "('sent','delayed')" : "('sent')";
            $db->setQuery('UPDATE #__memberreminders_log SET status='.$db->quote($state)
                .', message='.$db->quote($reason).' WHERE delivery_id='.$db->quote($id)
                .' AND LOWER(email)=LOWER('.$db->quote($email).') AND status IN '.$prior)->execute();
            $total += $db->getAffectedRows();
        }
        return $total;
    }
}
