<?php
namespace Oskaraz\Component\Opranesimai\Administrator\Service;
defined('_JEXEC') or die;

/** Access is enforced in every query, independently from UI visibility. */
final class Notices
{
    public function __construct(private $db, private int $actor, private bool $manager = false, private bool $super = false) {}
    private function auth(): void
    {
        if ($this->actor < 1 || !(int)$this->db->setQuery('SELECT COUNT(*) FROM #__users WHERE id=' . $this->actor . ' AND block=0')->loadResult()) {
            throw new \RuntimeException('Prisijunkite prie svetainės.', 401);
        }
    }
    private function manage(): void
    {
        $this->auth(); if (!$this->manager) { throw new \RuntimeException('Neturite teisės siųsti pranešimų.', 403); }
    }
    public function inbox(int $before = 0, string $filter = 'all'): array
    {
        $this->auth();
        $sql = 'SELECT n.id,n.created_by,n.title,n.body,n.created_at,n.requires_response,u.name AS sender,r.read_at,r.answer,r.answered_at'
            . ' FROM #__opranesimai_notices n JOIN #__opranesimai_recipients r ON r.notice_id=n.id'
            . ' LEFT JOIN #__users u ON u.id=n.created_by WHERE NOT EXISTS (SELECT 1 FROM #__opranesimai_trash t WHERE t.notice_id=n.id) AND r.user_id=' . $this->actor;
        $sql .= ' AND '.($filter==='trash'?'':'NOT ').'EXISTS (SELECT 1 FROM #__opranesimai_hidden h WHERE h.notice_id=n.id AND h.user_id='.$this->actor.')';
        if ($before>0) { $sql .= ' AND n.id<' . $before; }
        if ($filter==='unread') { $sql .= ' AND r.read_at IS NULL'; }
        if ($filter==='invites') { $sql .= ' AND n.requires_response=1'; }
        return $this->db->setQuery($sql . ' ORDER BY n.id DESC',0,30)->loadObjectList() ?: [];
    }
    public function unread(): int
    {
        $this->auth();
        return (int)$this->db->setQuery('SELECT COUNT(*) FROM #__opranesimai_recipients r WHERE NOT EXISTS (SELECT 1 FROM #__opranesimai_trash t WHERE t.notice_id=r.notice_id) AND NOT EXISTS (SELECT 1 FROM #__opranesimai_hidden h WHERE h.notice_id=r.notice_id AND h.user_id='.$this->actor.') AND user_id=' . $this->actor . ' AND read_at IS NULL')->loadResult();
    }
    public function notice(int $id): object
    {
        $this->auth();
        $row = $this->db->setQuery('SELECT n.*,r.read_at,r.answer,r.answered_at,u.name AS sender FROM #__opranesimai_notices n'
            . ' JOIN #__opranesimai_recipients r ON r.notice_id=n.id LEFT JOIN #__users u ON u.id=n.created_by'
            . ' WHERE NOT EXISTS (SELECT 1 FROM #__opranesimai_trash t WHERE t.notice_id=n.id) AND n.id=' . $id . ' AND r.user_id=' . $this->actor)->loadObject();
        if (!$row) { throw new \RuntimeException('Pranešimas nerastas.',404); }
        unset($row->request_key); return $row;
    }
    public function read(int $id): void
    {
        $this->notice($id);
        $this->db->setQuery('UPDATE #__opranesimai_recipients SET read_at=' . $this->db->quote(gmdate('Y-m-d H:i:s'))
            . ' WHERE notice_id=' . $id . ' AND user_id=' . $this->actor . ' AND read_at IS NULL')->execute();
    }
    public function respond(int $id, string $answer): object
    {
        $notice = $this->notice($id);
        if (!(int)$notice->requires_response || !in_array($answer,['yes','no'],true)) { throw new \RuntimeException('Netinkamas atsakymas.',422); }
        $now = $this->db->quote(gmdate('Y-m-d H:i:s'));
        $this->db->setQuery('UPDATE #__opranesimai_recipients SET answer=' . $this->db->quote($answer)
            . ',answered_at=' . $now . ',read_at=COALESCE(read_at,' . $now . ') WHERE notice_id=' . $id . ' AND user_id=' . $this->actor)->execute();
        return $this->notice($id);
    }
    public function groups(): array
    {
        $this->manage(); return $this->db->setQuery('SELECT id,title FROM #__usergroups ORDER BY lft')->loadObjectList() ?: [];
    }
    public function audience(array $groups): array
    {
        $this->manage();
        $ids = array_values(array_unique(array_filter(array_map('intval',$groups),static fn($id)=>$id>0)));
        if (!$ids) { throw new \RuntimeException('Pasirinkite gavėjų grupę.',422); }
        $rows = $this->db->setQuery('SELECT id,name FROM #__users WHERE block=0 AND id IN'
            . ' (SELECT user_id FROM #__user_usergroup_map WHERE group_id IN (' . implode(',',$ids) . ')) ORDER BY id',0,5001)->loadObjectList() ?: [];
        if (count($rows)>5000) { throw new \RuntimeException('Vienu kartu pasirinkite iki 5000 narių.',422); }
        return $rows;
    }
    public function publish(string $title, string $body, bool $response, array $groups, string $nonce): int
    {
        $this->manage(); $title=trim($title);$body=trim($body);
        if ($title==='' || mb_strlen($title,'UTF-8')>200 || $body==='' || mb_strlen($body,'UTF-8')>8000 || strlen($body)>32000) {
            throw new \RuntimeException('Įrašykite temą (iki 200 simbolių) ir tekstą (iki 8000 simbolių).',422);
        }
        if (!preg_match('/^[a-f0-9]{32}$/D',$nonce)) { throw new \RuntimeException('Atnaujinkite pranešimo formą.',422); }
        $db=$this->db;
        $check='SELECT id FROM #__opranesimai_notices WHERE created_by=' . $this->actor . ' AND request_key=' . $db->quote($nonce);
        if ($id=(int)$db->setQuery($check)->loadResult()) { return $id; }
        if ((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_notices WHERE created_by=' . $this->actor
            . ' AND created_at>=' . $db->quote(gmdate('Y-m-d H:i:s',time()-60)))->loadResult()>=10) { throw new \RuntimeException('Palaukite minutę prieš kitą siuntimą.',429); }
        $audience=$this->audience($groups);
        if (!$audience) { throw new \RuntimeException('Pasirinktose grupėse nėra aktyvių narių.',422); }
        $db->transactionStart();
        try {
            $row=(object)['created_by'=>$this->actor,'request_key'=>$nonce,'title'=>$title,'body'=>$body,'requires_response'=>(int)$response,'created_at'=>gmdate('Y-m-d H:i:s')];
            $db->insertObject('#__opranesimai_notices',$row,'id');
            foreach ($audience as $recipient) {
                $r=(object)['notice_id'=>(int)$row->id,'user_id'=>(int)$recipient->id];
                $db->insertObject('#__opranesimai_recipients',$r);
            }
            $db->setQuery("INSERT INTO #__opranesimai_push_queue (subscription_id,notice_id,status,attempts,available_at,last_error)"
                . " SELECT s.id,".(int)$row->id.",'pending',0,".$db->quote($row->created_at).",'' FROM #__opranesimai_subscriptions s"
                . ' JOIN #__opranesimai_recipients r ON r.user_id=s.user_id WHERE r.notice_id='.(int)$row->id)->execute();
            $db->transactionCommit();return (int)$row->id;
        } catch (\Throwable $e) {
            $db->transactionRollback();
            if ($id=(int)$db->setQuery($check)->loadResult()) { return $id; }
            throw $e;
        }
    }
    private function own(int $id): object
    {
        $this->manage();
        $row=$this->db->setQuery('SELECT * FROM #__opranesimai_notices WHERE id='.$id.($this->super?'':' AND created_by='.$this->actor))->loadObject();
        if (!$row) { throw new \RuntimeException('Pranešimas nerastas.',404); } return $row;
    }
    public function sent(bool $trashed = false, bool $personal = false): array
    {
        $this->manage();
        $where=' WHERE '.($trashed?'':'NOT ').'EXISTS (SELECT 1 FROM #__opranesimai_trash t WHERE t.notice_id=n.id)'.($this->super?'':' AND n.created_by='.$this->actor);
        if (!$trashed) {$where.=' AND '.($personal?'':'NOT ').'EXISTS (SELECT 1 FROM #__opranesimai_hidden h WHERE h.notice_id=n.id AND h.user_id='.$this->actor.')';}
        return $this->db->setQuery("SELECT n.id,n.title,n.created_at,n.requires_response,COUNT(r.id) AS total,"
            . " SUM(CASE WHEN r.read_at IS NOT NULL THEN 1 ELSE 0 END) AS seen,"
            . " SUM(CASE WHEN r.answer='yes' THEN 1 ELSE 0 END) AS yes_count,"
            . " SUM(CASE WHEN r.answer='no' THEN 1 ELSE 0 END) AS no_count"
            . ' FROM #__opranesimai_notices n LEFT JOIN #__opranesimai_recipients r ON r.notice_id=n.id'.$where
            . ' GROUP BY n.id,n.title,n.created_at,n.requires_response ORDER BY n.id DESC',0,100)->loadObjectList() ?: [];
    }
    public function hide(int $id, bool $restore = false): void
    {
        $this->auth();
        $allowed=(int)$this->db->setQuery('SELECT COUNT(*) FROM #__opranesimai_recipients WHERE notice_id='.$id.' AND user_id='.$this->actor)->loadResult();
        if (!$allowed) {$this->own($id);}
        $db=$this->db;$db->transactionStart();
        try {
            $db->setQuery('UPDATE #__opranesimai_notices SET id=id WHERE id='.$id)->execute();
            $db->setQuery('DELETE FROM #__opranesimai_hidden WHERE notice_id='.$id.' AND user_id='.$this->actor)->execute();
            if (!$restore) {$row=(object)['notice_id'=>$id,'user_id'=>$this->actor];$db->insertObject('#__opranesimai_hidden',$row);}
            $db->transactionCommit();
        } catch (\Throwable $e) {$db->transactionRollback();throw $e;}
    }
    public function trash(int $id): void
    {
        $this->own($id);$db=$this->db;$db->transactionStart();
        try {
            // Serialize trash/restore/purge on this notice (also supported by test SQLite).
            $db->setQuery('UPDATE #__opranesimai_notices SET id=id WHERE id='.$id)->execute();
            if (!(int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_trash WHERE notice_id='.$id)->loadResult()) {
                $row=(object)['notice_id'=>$id,'trashed_at'=>gmdate('Y-m-d H:i:s'),'trashed_by'=>$this->actor];
                $db->insertObject('#__opranesimai_trash',$row);
            }
            $db->setQuery("UPDATE #__opranesimai_push_queue SET status='skipped' WHERE notice_id=".$id." AND status IN ('pending','sending')")->execute();
            $db->transactionCommit();
        } catch (\Throwable $e) {$db->transactionRollback();throw $e;}
    }
    public function restore(int $id): void
    {
        $this->own($id);
        // Keep original responses and read state; do not resend old push notifications.
        $this->db->setQuery('DELETE FROM #__opranesimai_trash WHERE notice_id='.$id)->execute();
    }
    public function purge(int $id): void
    {
        $this->own($id);$db=$this->db;$db->transactionStart();
        try {
            $db->setQuery('UPDATE #__opranesimai_notices SET id=id WHERE id='.$id)->execute();
            if (!(int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_trash WHERE notice_id='.$id)->loadResult()) {
                throw new \RuntimeException('Pirmiausia perkelkite pranešimą į šiukšlinę.',422);
            }
            foreach (['opranesimai_push_queue','opranesimai_recipients','opranesimai_trash','opranesimai_hidden'] as $table) {
                $db->setQuery('DELETE FROM #__'.$table.' WHERE notice_id='.$id)->execute();
            }
            $db->setQuery('DELETE FROM #__opranesimai_notices WHERE id='.$id)->execute();
            $db->transactionCommit();
        } catch (\Throwable $e) {$db->transactionRollback();throw $e;}
    }
    public function results(int $id): array
    {
        $notice=$this->own($id);unset($notice->request_key);
        $notice->trashed=(bool)$this->db->setQuery('SELECT COUNT(*) FROM #__opranesimai_trash WHERE notice_id='.$id)->loadResult();
        $rows=$this->db->setQuery('SELECT r.user_id,u.name,r.answer,r.read_at,r.answered_at FROM #__opranesimai_recipients r'
            . ' LEFT JOIN #__users u ON u.id=r.user_id WHERE r.notice_id='.$id.' ORDER BY u.name,r.user_id')->loadObjectList() ?: [];
        return ['notice'=>$notice,'recipients'=>$rows];
    }
}
