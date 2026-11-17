<?php
ob_start();require __DIR__.'/services.php';ob_end_clean();
$db->setQuery('DELETE FROM #__opranesimai_push_queue')->execute();
$db->setQuery('DELETE FROM #__opranesimai_subscriptions')->execute();
for($i=0;$i<5;$i++)$push->subscribe(2,'https://fcm.googleapis.com/reset-test-'.$i);
$push->subscribe(3,'https://fcm.googleapis.com/other-user');
reject(fn()=>$push->subscribe(2,'https://fcm.googleapis.com/new-phone'),422,'Five-registration limit reproduced');
$before=$db->setQuery('SELECT * FROM #__opranesimai_recipients ORDER BY id')->loadAssocList();
$push->resetDevices(2);
check((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_subscriptions WHERE user_id=2')->loadResult()===0,'Own registrations removed');
check((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_subscriptions WHERE user_id=3')->loadResult()===1,'Other user preserved');
check($before===$db->setQuery('SELECT * FROM #__opranesimai_recipients ORDER BY id')->loadAssocList(),'Messages and responses unchanged');
$push->subscribe(2,'https://fcm.googleapis.com/new-phone');
check((int)$db->setQuery('SELECT COUNT(*) FROM #__opranesimai_subscriptions WHERE user_id=2')->loadResult()===1,'Phone can register again');
