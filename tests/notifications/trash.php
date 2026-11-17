<?php
ob_start();require __DIR__.'/services.php';ob_end_clean();
use Oskaraz\Component\Opranesimai\Administrator\Service\Notices;
use Oskaraz\Component\Opranesimai\Administrator\Service\WebPush;
$id=$admin->publish('Trash test','Preserve answers',true,[2,3],md5('trash-tests'));
$member->respond($id,'yes');
$before=$other->unread();
reject(fn()=>$member->trash($id),403,'Member cannot trash global notices');
reject(fn()=>(new Notices($db,5,true))->trash($id),404,'Sender cannot trash another sender notice');
reject(fn()=>$admin->purge($id),422,'Permanent delete requires trash first');
$admin->trash($id);$admin->trash($id);
check($other->unread()===$before-1,'Trashed notice excluded from unread badge');
check(!in_array($id,array_map(fn($r)=>(int)$r->id,$other->inbox())),'Trashed notice absent from recipient inbox');
reject(fn()=>$member->notice($id),404,'Recipient cannot access trashed notice by direct ID');
reject(fn()=>$member->respond($id,'no'),404,'Recipient cannot answer trashed notice');
check(in_array($id,array_map(fn($r)=>(int)$r->id,$admin->sent(true))),'Trash list contains notice');
check(!in_array($id,array_map(fn($r)=>(int)$r->id,$admin->sent())),'Active sent list excludes trash');
check($admin->results($id)['notice']->trashed,'Administrator can inspect trash and preserved responses');
check(!(int)$db->setQuery("SELECT COUNT(*) FROM #__opranesimai_push_queue WHERE notice_id=$id AND status IN ('pending','sending')")->loadResult(),'Pending push cancelled');
$admin->restore($id);
check($member->notice($id)->answer==='yes','Restore preserves answer');
check($other->unread()===$before,'Restore preserves unread state');
check(!(int)$db->setQuery("SELECT COUNT(*) FROM #__opranesimai_push_queue WHERE notice_id=$id AND status='pending'")->loadResult(),'Restore does not resend push');
$admin->trash($id);(new Notices($db,5,true,true))->purge($id);
foreach(['opranesimai_recipients','opranesimai_push_queue','opranesimai_trash'] as $table){check(!(int)$db->setQuery('SELECT COUNT(*) FROM #__'.$table.' WHERE notice_id='.$id)->loadResult(),'Permanent delete cleans '.$table);}
reject(fn()=>$admin->results($id),404,'Deleted notice no longer accessible');
echo "Trash lifecycle passed.\n";
