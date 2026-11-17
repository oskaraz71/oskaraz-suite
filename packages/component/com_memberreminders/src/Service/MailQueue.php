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

    public function enqueue(array $messages, string $dueUtc, string $key, int $creator): int
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new \InvalidArgumentException('Atnaujinkite formą ir pakartokite planavimą.'); }
        if (!$messages) { throw new \InvalidArgumentException('Nėra gavėjų. Pirmiausia patikrinkite gavėjų peržiūrą.'); }
        $db = $this->db;
        $existing = $db->setQuery('SELECT COUNT(*) FROM #__memberreminders_queue WHERE batch_key=' . $db->quote($key) . ' AND created_by=' . $creator)->loadResult();
        if ($existing) { return (int) $existing; }
        $db->transactionStart();
        try {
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

    public function run(callable $deliver, callable $log, int $limit = 25): array
    {
        $db = $this->db; $start = microtime(true);
        $now = $db->quote(gmdate('Y-m-d H:i:s'));
        $rows = $db->setQuery("SELECT * FROM #__memberreminders_queue WHERE status='pending' AND send_at <= $now ORDER BY send_at,id", 0, max(1, min(100, $limit)))->loadObjectList() ?: [];
        $stats = ['sent' => 0, 'failed' => 0];
        foreach ($rows as $row) {
            if (microtime(true) - $start > 20) { break; }
            // Atomic compare-and-set protects against concurrent task/cron invocations and cancellation.
            $db->setQuery("UPDATE #__memberreminders_queue SET status='sending', started_at=$now WHERE id=" . (int)$row->id . " AND status='pending'")->execute();
            if ($db->getAffectedRows() !== 1) { continue; }
            $status = 'sent'; $message = '';
            try {
                if ($deliver($row) !== true) { throw new \RuntimeException('Pašto serveris nepatvirtino siuntimo.'); }
            } catch (\Throwable $e) { $status = 'failed'; $message = $e->getMessage(); }
            // If persistence fails here, retain 'sending': never risk a duplicate automatic delivery.
            $db->setQuery('UPDATE #__memberreminders_queue SET status=' . $db->quote($status)
                . ', message=' . $db->quote($message) . ', finished_at=' . $db->quote(gmdate('Y-m-d H:i:s'))
                . ' WHERE id=' . (int)$row->id . " AND status='sending'")->execute();
            $stats[$status]++;
            $log($row, $status, $message);
        }
        return $stats;
    }

    public function cancel(string $key, int $creator, bool $superUser): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) { throw new \InvalidArgumentException('Netinkamas siuntimo numeris.'); }
        $sql = "UPDATE #__memberreminders_queue SET status='cancelled' WHERE status='pending' AND batch_key=" . $this->db->quote($key);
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
