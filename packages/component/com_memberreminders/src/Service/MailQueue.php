<?php
namespace Oskaras\Component\Memberreminders\Administrator\Service;

defined('_JEXEC') or die;

/** Durable outbox. A claimed message is never automatically retried after an uncertain SMTP outcome. */
final class MailQueue
{
    private $db;
    public function __construct($db) { $this->db = $db; }

    public static function parseTime(string $value, string $timezone, ?\DateTimeImmutable $now = null): string
    {
        $zone = new \DateTimeZone($timezone);
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $zone);
        if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
            throw new \InvalidArgumentException('Įrašykite galiojančią siuntimo datą ir laiką.');
        }
        $now = $now ?? new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($date <= $now) { throw new \InvalidArgumentException('Siuntimo laikas turi būti ateityje.'); }
        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    public function enqueue(array $messages, string $dueUtc, string $key, int $creator, array $original = []): int
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new \InvalidArgumentException('Atnaujinkite formą ir pakartokite planavimą.'); }
        if (!$messages) { throw new \InvalidArgumentException('Nėra gavėjų. Pirmiausia patikrinkite gavėjų peržiūrą.'); }
        $db = $this->db;
        $existing = $db->setQuery('SELECT COUNT(*) FROM #__memberreminders_queue WHERE batch_key=' . $db->quote($key))->loadResult();
        if ($existing) {
            $owner=$db->setQuery('SELECT created_by FROM #__memberreminders_queue WHERE batch_key='.$db->quote($key))->loadResult();
            if ((int)$owner !== $creator) throw new \InvalidArgumentException('Netinkamas kampanijos kodas.');
            return (int)$existing;
        }
        $db->transactionStart();
        try {
            if ($original) {
                $meta=(object)($original+['batch_key'=>$key,'due_at'=>$dueUtc]);
                $db->insertObject('#__memberreminders_campaigns',$meta);
            }
            $seen = [];
            foreach ($messages as $message) {
                $email = strtolower(trim($message['email']));
                if (isset($seen[$email])) { continue; }
                $seen[$email] = true;
                $row = (object) array_merge($message, [
                    'batch_key' => $key, 'email_key' => hash('sha256', $email),
                    'send_at' => $dueUtc, 'created_by' => $creator,
                    'created_at' => gmdate('Y-m-d H:i:s'), 'status' => 'pending', 'message' => '',
                ]);
                $db->insertObject('#__memberreminders_queue', $row);
            }
            $db->transactionCommit();
            return count($seen);
        } catch (\Throwable $e) { $db->transactionRollback(); throw $e; }
    }

    public const DEFAULTS = [
        'per_minute'=>25, 'per_hour'=>500, 'retry_count'=>2, 'retry_minutes'=>15,
        'window_from'=>'00:00', 'window_to'=>'00:00',
    ];

    public static function inWindow(string $time, string $from, string $to): bool
    {
        if ($from === $to) return true;
        return $from < $to ? ($time >= $from && $time < $to) : ($time >= $from || $time < $to);
    }

    public function run(callable $deliver, callable $log, int $limit = 25, array $options=[]): array
    {
        $db=$this->db;
        $cfg=$options+self::DEFAULTS;
        $zone=new \DateTimeZone($cfg['zone'] ?? 'UTC');
        $stats=['sent'=>0,'failed'=>0,'retry'=>0];
        $start=microtime(true);
        $now=$db->quote(gmdate('Y-m-d H:i:s'));
        $budget=min(500,$limit);
        foreach ([60=>'per_minute',3600=>'per_hour'] as $seconds=>$key) {
            $cutoff=$db->quote(gmdate('Y-m-d H:i:s',time()-$seconds));
            $used=(int)$db->setQuery("SELECT COUNT(*) FROM #__memberreminders_attempts WHERE attempted_at > $cutoff")->loadResult();
            $budget=min($budget,(int)$cfg[$key]-$used);
        }
        if ($budget<=0) return $stats;
        $rows=$db->setQuery("SELECT id FROM #__memberreminders_queue WHERE status='pending' AND send_at <= $now ORDER BY send_at,id",0,$budget)->loadColumn();
        foreach ($rows as $id) {
            $id=(int)$id;
            $local=(new \DateTimeImmutable('now',$zone))->format('H:i');
            if (microtime(true)-$start>20 || !self::inWindow($local,$cfg['window_from'],$cfg['window_to'])) break;
            $stamp=gmdate('Y-m-d H:i:s');
            $now=$db->quote($stamp);
            $db->transactionStart();
            try {
                $db->setQuery("UPDATE #__memberreminders_queue SET status='sending', started_at=$now WHERE id=$id AND status='pending' AND send_at <= $now")->execute();
                if ($db->getAffectedRows()!==1) { $db->transactionRollback(); continue; }
                $row=$db->setQuery("SELECT * FROM #__memberreminders_queue WHERE id=$id")->loadObject();
                $attempt=(object)['queue_id'=>$id,'attempted_at'=>$stamp];
                $db->insertObject('#__memberreminders_attempts',$attempt,'id');
                $db->transactionCommit();
            } catch (\Throwable $e) { $db->transactionRollback(); throw $e; }
            $status='sent'; $message=''; $retry=false;
            try {
                if ($deliver($row)!==true) throw new \RuntimeException('Siuntimas nepatvirtintas.');
            } catch (\Throwable $e) {
                $status='failed';
                $message=$e->getMessage();
                if (!empty($row->temporary_rejection)) {
                    $count=(int)$db->setQuery("SELECT COUNT(*) FROM #__memberreminders_attempts WHERE queue_id=$id")->loadResult();
                    $retry=$count<=(int)$cfg['retry_count'];
                }
            }
            $next=$retry ? gmdate('Y-m-d H:i:s',time()+60*(int)$cfg['retry_minutes']) : $row->send_at;
            $db->transactionStart();
            try {
                if (!empty($row->delivery_id)) {
                    $db->setQuery('UPDATE #__memberreminders_attempts SET delivery_id='.$db->quote($row->delivery_id).' WHERE id='.(int)$attempt->id)->execute();
                }
                $db->setQuery('UPDATE #__memberreminders_queue SET status='.$db->quote($retry?'pending':$status)
                    .', message='.$db->quote($message).', send_at='.$db->quote($next)
                    .', finished_at='.($retry?'NULL':$db->quote(gmdate('Y-m-d H:i:s')))
                    ." WHERE id=$id AND status='sending'")->execute();
                $log($row,$retry?'retry':$status,$message);
                $db->transactionCommit();
            } catch (\Throwable $e) { $db->transactionRollback(); throw $e; }
            $stats[$retry?'retry':$status]++;
        }
        return $stats;
    }

    public function cancel(string $key, int $creator, bool $superUser): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new \InvalidArgumentException('Netinkamas siuntimo numeris.'); }
        $sql = "UPDATE #__memberreminders_queue SET status='cancelled' WHERE status IN ('pending','paused') AND batch_key=" . $this->db->quote($key);
        if (!$superUser) { $sql .= ' AND created_by=' . $creator; }
        $this->db->setQuery($sql)->execute();
    }

    public function overview(int $creator, bool $superUser): array
    {
        $sql = "SELECT batch_key, MIN(subject) AS subject, MIN(send_at) AS send_at, COUNT(*) AS total,"
            . " SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending,"
            . " SUM(CASE WHEN status='sent' THEN 1 ELSE 0 END) AS sent,"
            . " SUM(CASE WHEN status='failed' THEN 1 ELSE 0 END) AS failed,"
            . " SUM(CASE WHEN status='sending' THEN 1 ELSE 0 END) AS sending,"
            . " SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS cancelled"
            . ' FROM #__memberreminders_queue';
        if (!$superUser) { $sql .= ' WHERE created_by=' . $creator; }
        return $this->db->setQuery($sql . ' GROUP BY batch_key ORDER BY MIN(created_at) DESC', 0, 100)->loadObjectList() ?: [];
    }
}
