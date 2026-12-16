<?php
namespace Oskaras\Component\Memberreminders\Administrator\Service;
defined('_JEXEC') or die;

final class Campaigns
{
    public const STATES=['pending'=>'Laukia','paused'=>'Pristabdyta','sending'=>'Pradėta / tikrinti',
        'sent'=>'Išsiųsta','failed'=>'Klaida','bounced'=>'Nepristatyta','delayed'=>'Atidėta','cancelled'=>'Atšaukta'];

    public function __construct(private $db, private int $owner, private bool $all) {}

    private function scope(string $key): string
    {
        if (!preg_match('/^[a-f0-9]{32}$/D',$key)) throw new \InvalidArgumentException('Netinkama kampanija.');
        return 'batch_key='.$this->db->quote($key).($this->all?'':' AND created_by='.$this->owner);
    }

    private function source(?string $key): string
    {
        $scope=$key!==null ? $this->scope($key) : ($this->all?'1=1':'created_by='.$this->owner);
        // Keep only the most recent attempt for the current queue item.
        return " FROM (SELECT * FROM #__memberreminders_queue WHERE $scope) q
            LEFT JOIN #__memberreminders_attempts a ON a.id=(SELECT MAX(t.id) FROM #__memberreminders_attempts t WHERE t.queue_id=q.id)
            LEFT JOIN #__memberreminders_log l ON l.delivery_id=a.delivery_id";
    }

    private const STATE="CASE WHEN q.status='sent' AND l.status IN ('bounced','delayed') THEN l.status ELSE q.status END";

    public function summary(?string $key=null,int $page=0): array
    {
        $sql='SELECT q.batch_key, MIN(q.created_at) AS created_at, MIN(q.subject) AS subject, COUNT(*) AS total';
        foreach (self::STATES as $state=>$label) {
            $sql.=', SUM(CASE WHEN ('.self::STATE.")='$state' THEN 1 ELSE 0 END) AS ".$this->db->quoteName($state);
        }
        $sql.=$this->source($key).' GROUP BY q.batch_key ORDER BY MIN(q.created_at) DESC, q.batch_key DESC';
        return $this->db->setQuery($sql, max(0,$page)*25,26)->loadObjectList() ?: [];
    }

    public function detail(string $key): array
    {
        $db=$this->db;
        $summary=$this->summary($key)[0] ?? null;
        if (!$summary) throw new \RuntimeException('Kampanija nepasiekiama.',403);
        $meta=$db->setQuery('SELECT * FROM #__memberreminders_campaigns WHERE batch_key='.$db->quote($key))->loadObject();
        $rows=$db->setQuery('SELECT q.id,q.user_id,q.name,q.email,q.username,q.subject,q.send_at,q.finished_at,'
            .self::STATE.' AS state, COALESCE(l.message,q.message) AS reason, a.delivery_id,
            (SELECT COUNT(*) FROM #__memberreminders_attempts x WHERE x.queue_id=q.id) AS attempts'
            .$this->source($key).' ORDER BY q.id')->loadObjectList();
        return [$summary,$meta,$rows];
    }

    public function change(string $key,string $action): int
    {
        $where=$this->scope($key);
        [$from,$to]=match($action) {
            'pause'=>["'pending'",'paused'], 'resume'=>["'paused'",'pending'],
            'cancel'=>["'pending','paused'",'cancelled'],
            default=>throw new \InvalidArgumentException('Nežinomas veiksmas.')
        };
        $this->db->setQuery("UPDATE #__memberreminders_queue SET status='$to' WHERE $where AND status IN ($from)")->execute();
        return $this->db->getAffectedRows();
    }

    public function repeat(string $key,array $ids,string $newKey): int
    {
        $ids=array_unique(array_filter(array_map('intval',$ids)));
        if (!$ids) throw new \InvalidArgumentException('Pasirinkite gavėjus.');
        $where=$this->scope($key);
        [,,$current]=$this->detail($key);
        foreach ($current as $item) {
            if (in_array((int)$item->id,$ids,true) && $item->state==='delayed') {
                throw new \InvalidArgumentException('Gavėjo serveris dar bando pristatyti laišką.');
            }
        }
        $db=$this->db;
        $rows=$db->setQuery("SELECT user_id,name,username,email,subject,body,template_key FROM #__memberreminders_queue queued
            WHERE $where AND id IN (".implode(',',$ids).") AND status IN ('failed','sent','cancelled')
            AND (user_id=0 OR EXISTS (SELECT 1 FROM #__users u WHERE u.id=queued.user_id
            AND u.block=0 AND LOWER(u.email)=LOWER(queued.email)))")->loadAssocList();
        if (count($rows)!==count($ids)) throw new \InvalidArgumentException('Gavėjo būsena arba adresas pasikeitė. Atnaujinkite kampaniją.');
        $meta=$db->setQuery('SELECT original_subject,original_body,template_id,event_id FROM #__memberreminders_campaigns WHERE batch_key='.$db->quote($key))->loadAssoc();
        return (new MailQueue($db))->enqueue($rows,gmdate('Y-m-d H:i:s'),$newKey,$this->owner,$meta ?: []);
    }
}
