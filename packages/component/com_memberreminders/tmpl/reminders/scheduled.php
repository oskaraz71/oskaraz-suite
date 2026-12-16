<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Oskaras\Component\Memberreminders\Administrator\Service\Campaigns;

$base='index.php?option=com_memberreminders&tab=scheduled';
$zone=new DateTimeZone($siteTimezone);
$local=static fn($time)=>$time ? (new DateTimeImmutable($time,new DateTimeZone('UTC')))->setTimezone($zone)->format('Y-m-d H:i:s') : '—';
$progress=static function ($s) {
    $done=$s->total-$s->paused-$s->sending-$s->pending;
    $pct=(int)floor(100*$done/max(1,$s->total));
    return '<progress style="width:100%;accent-color:#2454bf" max="100" value="'.$pct.'"></progress><small>'.$done.' iš '.(int)$s->total.' · '.$pct.' %</small>';
};
?>
<section class="card"><div class="card-body">
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
<h2 class="me-auto mb-0">Kampanijos</h2>
<a class="btn btn-outline-primary" href="<?= Route::_( $base ) ?>">Visos kampanijos</a>
<a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_memberreminders&tab=history') ?>">Laiškų istorija</a>
</div>
<?php if (!$this->schedulerReady): ?><div class="alert alert-warning">Planuoklio užduotis neaktyvi. Eilė laukia paleidimo.</div><?php endif; ?>
<p class="form-text"><?= mrH($siteTimezone) ?> · Eiga apima visus užbaigtus įrašus, įskaitant klaidas ir atšaukimus. „Išsiųsta“ negarantuoja pristatymo. <span id="ok-sync" role="status"></span></p>
<?php if (!$this->campaign): ?>
<p>Iki eilės įdiegimo išsiųstus pavienius laiškus rasite laiškų istorijoje.</p>
<div id="ok-live" class="ok-table-scroll"><table class="table table-striped align-middle">
<thead><tr><th>Sukurta</th><th>Tema</th><th>Gavėjai</th><th style="min-width:9rem">Eiga</th><th>Laukia</th><th>Pristabdyta</th><th>Išsiųsta</th><th>Atidėta</th><th>Klaidos</th><th>Atšaukta</th></tr></thead>
<tbody><?php foreach (array_slice($this->scheduled,0,25) as $s): ?>
<tr><td><?= $local($s->created_at) ?></td><td><a href="<?= Route::_($base.'&batch='.$s->batch_key) ?>"><?= mrH($s->subject) ?></a></td><td><?= (int)$s->total ?></td><td><?= $progress($s) ?></td>
<td><?= $s->pending+$s->sending ?></td><td><?= (int)$s->paused ?></td><td><?= (int)$s->sent ?></td><td><?= (int)$s->delayed ?></td><td><?= $s->failed+$s->bounced ?></td><td><?= (int)$s->cancelled ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php if (!$this->scheduled): ?>Kampanijų nėra.<?php endif; ?>
<?php if ($this->page): ?><a href="<?= Route::_($base.'&page='.($this->page-1)) ?>">← Naujesnės</a><?php endif; ?>
<?php if (count($this->scheduled)>25): ?><a class="ms-3" href="<?= Route::_($base.'&page='.($this->page+1)) ?>">Senesnės →</a><?php endif; ?>
</div>
<?php else:
[$s,$meta,$rows]=$this->campaign;
$key=$s->batch_key;
$fields=HTMLHelper::_('form.token').'<input type="hidden" name="batch" value="'.mrH($key).'">';
$action=Route::_('index.php?option=com_memberreminders&task=campaignAction');
?>
<h3><?= mrH($meta->original_subject ?? $s->subject) ?></h3>
<p>Sukurta <?= $local($s->created_at) ?> · Pradžia <?= $local($meta->due_at ?? $rows[0]->send_at) ?></p>
<?php if ($meta): ?>
<details class="mb-3"><summary>Originalus laiškas prieš suasmeninimą</summary>
<?php $plain=preg_replace('~<br\s*/?>|</(?:p|li|div|tr)>~i',"\n",$meta->original_body); ?>
<div class="p-3 bg-light" style="white-space:pre-wrap;overflow-wrap:anywhere"><?= mrH(html_entity_decode(strip_tags($plain),ENT_QUOTES|ENT_HTML5,'UTF-8')) ?></div>
<details><summary>Pradinis tekstas su HTML žymomis</summary><pre style="white-space:pre-wrap"><?= mrH($meta->original_body) ?></pre></details>
</details>
<?php endif; ?>
<div class="d-flex gap-2 flex-wrap mb-3">
<?php if ($meta): ?><a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_memberreminders&tab=send&copy_batch='.$key) ?>">Kurti pagal šią kampaniją</a><?php endif; ?>
<form method="post" action="<?= Route::_('index.php?option=com_memberreminders&task=exportCampaign') ?>"><?= $fields ?><button class="btn btn-outline-primary">Eksportuoti į „Excel“</button></form>
</div>
<div id="ok-live">
<div class="mb-3"><?= $progress($s) ?></div>
<div class="d-flex flex-wrap gap-2 mb-3"><?php foreach(Campaigns::STATES as $state=>$label): ?>
<span class="border rounded p-2 <?= in_array($state,['failed','bounced'])?'text-danger':'' ?>"><?= mrH($label) ?> <strong><?= (int)$s->$state ?></strong></span>
<?php endforeach; ?></div>
<form method="post" action="<?= $action ?>" class="d-flex gap-2 mb-3"><?= $fields ?>
<?php if ($s->pending): ?><button class="btn btn-secondary" name="operation" value="pause">Pristabdyti</button><?php endif; ?>
<?php if ($s->paused): ?><button class="btn btn-primary" name="operation" value="resume">Tęsti</button><?php endif; ?>
<?php if ($s->pending || $s->paused): ?><button class="btn btn-outline-danger" name="operation" value="cancel" onclick="return confirm('Atšaukti nepradėtus laiškus?')">Atšaukti laukiančius</button><?php endif; ?>
</form>
<p class="form-text">Pradėto laiško sustabdyti negalima. Nutrūkus ryšiui neaiškios baigties laiškai automatiškai nekartojami. Pakartojus bus sukurta atskira kampanija su tais pačiais suasmenintais laiškais.</p>
<form method="post" action="<?= $action ?>" onsubmit="return confirm('Pakartotinai siųsti pažymėtiems gavėjams?')">
<?= $fields ?><input type="hidden" name="new_key" value="<?= bin2hex(random_bytes(16)) ?>">
<div class="ok-table-scroll"><table class="table table-striped"><thead><tr><th>Kartoti</th><th>Gavėjas</th><th>Būsena</th><th>Bandymai</th><th>Kitas bandymas / pabaiga</th><th>Priežastis</th></tr></thead>
<tbody><?php foreach ($rows as $r): ?>
<tr><td><?php if (in_array($r->state,['sent','failed','bounced','cancelled'],true)): ?><input type="checkbox" name="recipients[]" value="<?= (int)$r->id ?>" aria-label="<?= mrH($r->email) ?>"><?php endif; ?></td>
<td><?= mrH($r->name) ?><br><?= mrH($r->email) ?></td><td><?= mrH(Campaigns::STATES[$r->state] ?? $r->state) ?></td><td><?= !$r->attempts && !$meta ? '—' : (int)$r->attempts ?></td>
<td><?= $local(in_array($r->state,['pending','paused'])?$r->send_at:$r->finished_at) ?></td>
<td style="white-space:normal;overflow-wrap:anywhere;min-width:12rem"><?= mrH($r->reason) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<button name="operation" value="repeat" class="btn btn-primary mt-3">Pakartoti pažymėtiems</button>
</form>
</div>
<?php endif; ?>
</div></section>
<script>
(() => {
 const box=document.getElementById('ok-live'), note=document.getElementById('ok-sync');
 let busy=false;
 const editing=()=>document.hidden || box.querySelector(':checked') || box.contains(document.activeElement);
 setInterval(async()=>{
   if(busy || document.hidden) return;
   if(editing()){note.textContent='Pažymėjus gavėjus atnaujinimas pristabdytas.';return;}
   busy=true;
   try {
     const res=await fetch(location.href,{cache:'no-store'});
     const next=new DOMParser().parseFromString(await res.text(),'text/html').getElementById('ok-live');
     if(!res.ok || !next) throw Error();
     if(!editing()){
       const scroll=box.querySelector('.ok-table-scroll') || box;
       const pos=[scroll.scrollLeft,scroll.scrollTop];
       box.replaceChildren(...next.childNodes);
       (box.querySelector('.ok-table-scroll') || box).scrollTo(...pos);
       note.textContent='Atnaujinta '+new Date().toLocaleTimeString('lt-LT');
     }
   } catch {note.textContent='Nepavyko atnaujinti. Patikrinkite prisijungimą.';}
   finally {busy=false;}
 },10000);
})();
</script>
