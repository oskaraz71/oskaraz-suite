<?php
ob_start();require __DIR__.'/services.php';ob_end_clean();
$member->hide($id);
check(!in_array($id,array_map(fn($r)=>(int)$r->id,$member->inbox())),'Hidden only from own inbox');
check(in_array($id,array_map(fn($r)=>(int)$r->id,$member->inbox(0,'trash'))),'Personal trash contains notice');
check(in_array($id,array_map(fn($r)=>(int)$r->id,$other->inbox())),'Other recipient unaffected');
check(count($admin->results($id)['recipients'])===2,'Answers retained');
$member->hide($id,true);
check(in_array($id,array_map(fn($r)=>(int)$r->id,$member->inbox())),'Personal restore works');
$admin->hide($id);
check(!in_array($id,array_map(fn($r)=>(int)$r->id,$admin->sent())),'Sender list hidden');
check(in_array($id,array_map(fn($r)=>(int)$r->id,$admin->sent(false,true))),'Sender can restore hidden list');
check(in_array($id,array_map(fn($r)=>(int)$r->id,$member->inbox())),'Sender hide leaves recipient untouched');
reject(fn()=>$other->hide($plain),403,'Cannot hide another recipient notice');
