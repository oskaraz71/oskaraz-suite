<?php
namespace Oskaraz\Component\Opranesimai\Administrator\Service;
defined('_JEXEC') or die;

use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Ecdsa\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;

/** Empty-payload Web Push: only a generic notification is sent, never message content. */
final class WebPush
{
    public function __construct(private $db) {}
    public static function available(): bool
    {
        return extension_loaded('openssl') && extension_loaded('curl') && extension_loaded('mbstring') && class_exists(Configuration::class);
    }
    public static function endpoint(string $url): string
    {
        $p=parse_url($url);$host=strtolower($p['host']??'');
        $allowed=$host==='fcm.googleapis.com' || $host==='updates.push.services.mozilla.com'
            || preg_match('/^[a-z0-9-]+\.push\.services\.mozilla\.com$/D',$host)
            || preg_match('/^[a-z0-9-]+\.push\.apple\.com$/D',$host)
            || preg_match('/^[a-z0-9.-]+\.notify\.windows\.com$/D',$host);
        if (strlen($url)>2048 || !$allowed || ($p['scheme']??'')!=='https' || isset($p['user']) || isset($p['pass'])
            || isset($p['fragment']) || (isset($p['port']) && $p['port']!==443) || preg_match('/[\x00-\x20]/',$url)) {
            throw new \RuntimeException('Šios naršyklės pranešimų adresas nepalaikomas.',422);
        }
        return $url;
    }
    private static function b64(string $value): string { return rtrim(strtr(base64_encode($value),'+/','-_'),'='); }
    public function publicKey(): string
    {
        return (string)$this->db->setQuery('SELECT public_key FROM #__opranesimai_keys WHERE id=1')->loadResult();
    }
    public function setup(): string
    {
        if (!self::available()) { throw new \RuntimeException('Serveriui reikia OpenSSL, cURL, mbstring ir Joomla JWT bibliotekos.',422); }
        if ($key=$this->publicKey()) { return $key; }
        $resource=openssl_pkey_new(['private_key_type'=>OPENSSL_KEYTYPE_EC,'curve_name'=>'prime256v1']);
        if (!$resource || !openssl_pkey_export($resource,$private)) { throw new \RuntimeException('Nepavyko sukurti pranešimų rakto. Patikrinkite OpenSSL.',500); }
        $details=openssl_pkey_get_details($resource);
        $public=self::b64("\x04".str_pad($details['ec']['x'],32,"\0",STR_PAD_LEFT).str_pad($details['ec']['y'],32,"\0",STR_PAD_LEFT));
        $row=(object)['id'=>1,'public_key'=>$public,'private_key'=>$private];
        try { $this->db->insertObject('#__opranesimai_keys',$row); }
        catch (\Throwable $e) { if ($key=$this->publicKey()) { return $key; } throw $e; }
        return $public;
    }
    public static function authorization(string $endpoint, string $public, string $private, string $subject): string
    {
        self::endpoint($endpoint);
        if (!filter_var(substr($subject,7),FILTER_VALIDATE_EMAIL) || !str_starts_with($subject,'mailto:')) { throw new \RuntimeException('Nustatykite galiojantį Joomla siuntėjo el. paštą.',422); }
        $signer=new Sha256();$key=InMemory::plainText($private);
        $config=Configuration::forAsymmetricSigner($signer,$key,$key);
        $audience='https://'.strtolower(parse_url($endpoint,PHP_URL_HOST));
        $token=$config->builder()->permittedFor($audience)->expiresAt(new \DateTimeImmutable('+12 hours'))
            ->relatedTo($subject)->getToken($signer,$key)->toString();
        return 'vapid t='.$token.', k='.$public;
    }
    public function subscribe(int $user, string $endpoint): void
    {
        if (!$this->publicKey()) { throw new \RuntimeException('Pranešimus dar turi parengti administratorius.',422); }
        self::endpoint($endpoint);$db=$this->db;$hash=hash('sha256',$endpoint);
        $old=$db->setQuery('SELECT * FROM #__opranesimai_subscriptions WHERE endpoint_hash='.$db->quote($hash))->loadObject();
        if ($old && (int)$old->user_id===$user) { return; }
        if ((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_subscriptions WHERE user_id='.$user)->loadResult()>=5) { throw new \RuntimeException('Galima prijungti iki 5 įrenginių. Paspauskite „Atstatyti telefono pranešimus“, kad pašalintumėte senas savo registracijas.',422); }
        $db->transactionStart();
        try {
            if ($old) {
                $db->setQuery('DELETE FROM #__opranesimai_push_queue WHERE subscription_id='.(int)$old->id)->execute();
                $db->setQuery('UPDATE #__opranesimai_subscriptions SET user_id='.$user.',created_at='.$db->quote(gmdate('Y-m-d H:i:s')).' WHERE id='.(int)$old->id)->execute();
            } else {
                $row=(object)['user_id'=>$user,'endpoint'=>$endpoint,'endpoint_hash'=>$hash,'created_at'=>gmdate('Y-m-d H:i:s')];$db->insertObject('#__opranesimai_subscriptions',$row);
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {$db->transactionRollback();throw $e;}
    }
    public function resetDevices(int $user): void
    {
        if ($user < 1) {throw new \RuntimeException('Prisijunkite.',401);}
        $db=$this->db;$db->transactionStart();
        try {
            $db->setQuery('DELETE FROM #__opranesimai_push_queue WHERE subscription_id IN (SELECT id FROM #__opranesimai_subscriptions WHERE user_id='.$user.')')->execute();
            $db->setQuery('DELETE FROM #__opranesimai_subscriptions WHERE user_id='.$user)->execute();
            $db->transactionCommit();
        } catch (\Throwable $e) {$db->transactionRollback();throw $e;}
    }
    public function unsubscribe(int $user, string $endpoint): void
    {
        $hash=hash('sha256',$endpoint);$db=$this->db;
        $id=(int)$db->setQuery('SELECT id FROM #__opranesimai_subscriptions WHERE user_id='.$user.' AND endpoint_hash='.$db->quote($hash))->loadResult();
        if ($id) {
            $db->setQuery('DELETE FROM #__opranesimai_push_queue WHERE subscription_id='.$id)->execute();
            $db->setQuery('DELETE FROM #__opranesimai_subscriptions WHERE id='.$id.' AND user_id='.$user)->execute();
        }
    }
    public function run(string $subject, ?callable $transport=null): array
    {
        $db=$this->db;$keys=$db->setQuery('SELECT * FROM #__opranesimai_keys WHERE id=1')->loadObject();
        if (!$keys) {return ['sent'=>0,'failed'=>0];}
        if (!self::available() && !$transport) {throw new \RuntimeException('Web Push PHP extensions are unavailable.');}
        $db->setQuery("DELETE FROM #__opranesimai_push_queue WHERE subscription_id NOT IN (SELECT id FROM #__opranesimai_subscriptions)")->execute();
        $db->setQuery("UPDATE #__opranesimai_push_queue SET status='pending' WHERE status='sending' AND attempts<4 AND available_at<".$db->quote(gmdate('Y-m-d H:i:s',time()-300)))->execute();
        $db->setQuery("UPDATE #__opranesimai_push_queue SET status='failed' WHERE status='sending' AND attempts>=4 AND available_at<".$db->quote(gmdate('Y-m-d H:i:s',time()-300)))->execute();
        $rows=$db->setQuery("SELECT q.*,s.endpoint,s.user_id,r.read_at FROM #__opranesimai_push_queue q JOIN #__opranesimai_subscriptions s ON s.id=q.subscription_id"
            . ' JOIN #__opranesimai_recipients r ON r.notice_id=q.notice_id AND r.user_id=s.user_id JOIN #__users u ON u.id=s.user_id'
            . " WHERE q.status='pending' AND NOT EXISTS (SELECT 1 FROM #__opranesimai_trash t WHERE t.notice_id=q.notice_id) AND u.block=0 AND q.available_at<=".$db->quote(gmdate('Y-m-d H:i:s')).' ORDER BY q.id',0,25)->loadObjectList() ?: [];
        $stats=['sent'=>0,'failed'=>0];$start=microtime(true);
        foreach ($rows as $row) {
            if (microtime(true)-$start>20) {break;}
            $now=$db->quote(gmdate('Y-m-d H:i:s'));
            $db->setQuery("UPDATE #__opranesimai_push_queue SET status='sending',attempts=attempts+1,available_at=$now WHERE status='pending' AND id=".(int)$row->id)->execute();
            if ($db->getAffectedRows()!==1) {continue;}
            if ($row->read_at!==null) {$db->setQuery("UPDATE #__opranesimai_push_queue SET status='skipped' WHERE id=".(int)$row->id)->execute();continue;}
            $code=0;
            if ((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_trash WHERE notice_id='.(int)$row->notice_id)->loadResult()) {continue;}
            try {
                $auth=self::authorization($row->endpoint,$keys->public_key,$keys->private_key,$subject);
                if ($transport) {$code=(int)$transport($row->endpoint,$auth);}
                else {
                    $curl=curl_init($row->endpoint);
                    curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>'',CURLOPT_HTTPHEADER=>['Authorization: '.$auth,'TTL: 86400','Urgency: normal','Content-Length: 0'],CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>3,CURLOPT_TIMEOUT=>5,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
                    curl_exec($curl);$code=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
                }
            } catch (\Throwable $e) {$code=0;}
            if (in_array($code,[404,410],true)) {
                $db->setQuery('DELETE FROM #__opranesimai_subscriptions WHERE id='.(int)$row->subscription_id)->execute();
            }
            $success=$code>=200&&$code<300;
            $retry=!$success&&((int)$row->attempts<3)&&($code===0||$code===429||$code>=500);
            $status=$success?'sent':($retry?'pending':'failed');
            $db->setQuery('UPDATE #__opranesimai_push_queue SET status='.$db->quote($status).',last_error='.$db->quote($success?'':'HTTP '.$code)
                . ',available_at='.$db->quote(gmdate('Y-m-d H:i:s',time()+60*(2**(int)$row->attempts))).' WHERE id='.(int)$row->id)->execute();
            $stats[$success?'sent':'failed']++;
        }
        return $stats;
    }
}
