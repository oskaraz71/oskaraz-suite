<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.multiselect');
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn = $this->escape($this->state->get('list.direction'));
?>
<form action="<?= Route::_('index.php?option=com_oskarazebalsas&view=votes'); ?>" method="post" name="adminForm" id="adminForm">
  <div class="row mb-3">
    <div class="col-md-6"><input type="text" name="filter_search" value="<?= $this->escape($this->state->get('filter.search')); ?>" class="form-control" placeholder="<?= Text::_('JSEARCH_FILTER'); ?>"></div>
    <div class="col-md-3">
      <select name="filter_state" class="form-select" onchange="this.form.submit()">
        <option value=""><?= Text::_('JOPTION_SELECT_PUBLISHED'); ?></option>
        <?= HTMLHelper::_('select.options', HTMLHelper::_('jgrid.publishedOptions'), 'value', 'text', $this->state->get('filter.state'), true); ?>
      </select>
    </div>
  </div>
  <div class="card">
    <div class="table-responsive">
      <table class="table table-striped align-middle mb-0">
        <thead><tr>
          <th width="1%" class="text-center"><?= HTMLHelper::_('grid.checkall'); ?></th>
          <th><?= HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'v.title', $listDirn, $listOrder); ?></th>
          <th width="12%"><?= Text::_('COM_OSKARAZEBALSAS_FIELD_TYPE'); ?></th>
          <th width="14%"><?= Text::_('COM_OSKARAZEBALSAS_FIELD_START'); ?></th>
          <th width="14%"><?= Text::_('COM_OSKARAZEBALSAS_FIELD_END'); ?></th>
          <th width="9%" class="text-center"><?= Text::_('COM_OSKARAZEBALSAS_VOTERS'); ?></th>
          <th width="8%" class="text-center"><?= Text::_('JSTATUS'); ?></th>
          <th width="5%" class="text-center"><?= Text::_('JGRID_HEADING_ID'); ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($this->items as $i => $item) : ?>
          <tr>
            <td class="text-center"><?= HTMLHelper::_('grid.id', $i, $item->id); ?></td>
            <td><a href="<?= Route::_('index.php?option=com_oskarazebalsas&task=vote.edit&id=' . (int) $item->id); ?>"><?= $this->escape($item->title); ?></a><div class="small text-muted"><?= (int) $item->option_count; ?> <?= Text::_('COM_OSKARAZEBALSAS_OPTIONS_COUNT'); ?></div></td>
            <td><?= Text::_('COM_OSKARAZEBALSAS_TYPE_' . strtoupper($item->vote_type)); ?></td>
            <td><?= $item->starts_at ? HTMLHelper::_('date', $item->starts_at, 'Y-m-d H:i') : '—'; ?></td>
            <td><?= $item->ends_at ? HTMLHelper::_('date', $item->ends_at, 'Y-m-d H:i') : '—'; ?></td>
            <td class="text-center"><?= (int) $item->voter_count; ?></td>
            <td class="text-center"><?= HTMLHelper::_('jgrid.published', $item->state, $i, 'votes.', true, 'cb'); ?></td>
            <td class="text-center"><?= (int) $item->id; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$this->items) : ?><tr><td colspan="8" class="text-center py-5"><?= Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <?= $this->pagination->getListFooter(); ?>
  <input type="hidden" name="task" value="">
  <input type="hidden" name="boxchecked" value="0">
  <input type="hidden" name="filter_order" value="<?= $listOrder; ?>">
  <input type="hidden" name="filter_order_Dir" value="<?= $listDirn; ?>">
  <?= HTMLHelper::_('form.token'); ?>
</form>
