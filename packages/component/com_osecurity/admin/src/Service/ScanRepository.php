<?php
namespace Oskaraz\Component\OSecurity\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class ScanRepository
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function start(int $userId, array $queue, array $report): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $row = (object) [
            'user_id' => $userId,
            'status' => 'running',
            'files_total' => count($queue),
            'files_processed' => 0,
            'queue' => json_encode(array_values($queue), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'report' => json_encode($report, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $this->db->insertObject('#__osecurity_scans', $row, 'id');
        return $this->get((int) $row->id) ?? [];
    }

    public function latest(int $userId): ?array
    {
        $query = $this->db->getQuery(true)
            ->select('*')->from($this->db->quoteName('#__osecurity_scans'))
            ->where($this->db->quoteName('user_id') . ' = :userId')
            ->bind(':userId', $userId, \Joomla\Database\ParameterType::INTEGER)
            ->order($this->db->quoteName('id') . ' DESC');
        $row = $this->db->setQuery($query, 0, 1)->loadAssoc();
        return $row ? $this->decode($row) : null;
    }

    public function get(int $id): ?array
    {
        $query = $this->db->getQuery(true)->select('*')->from($this->db->quoteName('#__osecurity_scans'))
            ->where($this->db->quoteName('id') . ' = :id')
            ->bind(':id', $id, \Joomla\Database\ParameterType::INTEGER);
        $row = $this->db->setQuery($query)->loadAssoc();
        return $row ? $this->decode($row) : null;
    }

    public function save(array $state): array
    {
        $row = (object) [
            'id' => (int) $state['id'],
            'status' => (string) $state['status'],
            'files_processed' => (int) $state['filesProcessed'],
            'report' => json_encode($state['report'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ];
        $this->db->updateObject('#__osecurity_scans', $row, 'id');
        return $this->get((int) $state['id']) ?? [];
    }

    public function stop(int $userId): ?array
    {
        $state = $this->latest($userId);
        if (!$state || $state['status'] !== 'running') {
            return $state;
        }
        $state['status'] = 'stopped';
        return $this->save($state);
    }

    public function publicState(?array $state): array
    {
        if (!$state) {
            return ['status' => 'idle', 'filesTotal' => 0, 'filesProcessed' => 0, 'progress' => 0, 'report' => null];
        }
        $total = max(0, (int) $state['filesTotal']);
        $processed = max(0, (int) $state['filesProcessed']);
        return [
            'id' => (int) $state['id'],
            'status' => $state['status'],
            'filesTotal' => $total,
            'filesProcessed' => $processed,
            'progress' => $total > 0 ? min(100, (int) floor($processed * 100 / $total)) : ($state['status'] === 'completed' ? 100 : 0),
            'updatedAt' => $state['updatedAt'],
            'report' => $state['report'],
        ];
    }

    private function decode(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'userId' => (int) $row['user_id'],
            'status' => (string) $row['status'],
            'filesTotal' => (int) $row['files_total'],
            'filesProcessed' => (int) $row['files_processed'],
            'queue' => json_decode((string) $row['queue'], true) ?: [],
            'report' => json_decode((string) $row['report'], true) ?: [],
            'createdAt' => (string) $row['created_at'],
            'updatedAt' => (string) $row['updated_at'],
        ];
    }
}
