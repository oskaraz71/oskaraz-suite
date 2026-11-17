<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
?>
<div class="card"><div class="card-header"><strong>Suplanuoti siuntimai</strong></div><div class="card-body">
<p>Laiko juosta: <strong><?php echo mrH($siteTimezone); ?></strong>. Rodomi paskutiniai 100 siuntimų. Gavėjai ir turinys išsaugoti planavimo metu.</p>
<?php if (!$this->schedulerReady): ?><p class="alert alert-warning">Planuoklio užduotis neįjungta. Laukiantys laiškai nebus siunčiami, kol ji nebus įjungta.</p><?php endif; ?>
<p class="form-text">„Pradėti / tikrinti“ – šiuo metu siunčiami arba nutrūkus vykdymui neaiškios baigties laiškai. Jie automatiškai nekartojami, kad gavėjas negautų dublikato. Nesėkmingi laiškai taip pat nekartojami automatiškai.</p>
<div class="ok-table-scroll" role="region" aria-label="Suplanuoti siuntimai" tabindex="0"><table class="table"><thead><tr><th>Laikas</th><th>Tema</th><th>Gavėjų</th><th>Laukia</th><th>Išsiųsta</th><th>Klaidos</th><th>Pradėti / tikrinti</th><th>Atšaukta</th><th>Veiksmai</th></tr></thead><tbody>
<?php foreach ($this->scheduled as $row): ?>
<tr><td><?php echo mrH((new DateTimeImmutable($row->send_at, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($siteTimezone))->format('Y-m-d H:i')); ?></td><td><?php echo mrH($row->subject); ?></td>
<?php foreach (['total','pending','sent','failed','sending','cancelled'] as $field): ?><td><?php echo (int)$row->$field; ?></td><?php endforeach; ?>
<td><?php if ((int)$row->pending > 0): ?><form method="post" action="<?php echo Route::_('index.php?option=com_memberreminders&task=cancelScheduled'); ?>" onsubmit="return confirm('Atšaukti dar nepradėtus šio siuntimo laiškus?');"><input type="hidden" name="batch_key" value="<?php echo mrH($row->batch_key); ?>"><?php echo HTMLHelper::_('form.token'); ?><button class="btn btn-sm btn-outline-danger">Atšaukti laukiančius</button></form><?php endif; ?></td></tr>
<?php endforeach; ?>
<?php if (!$this->scheduled): ?><tr><td colspan="9">Suplanuotų laiškų dar nėra.</td></tr><?php endif; ?>
</tbody></table></div>
</div></div>
