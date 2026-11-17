<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$pageTitle = Text::_('COM_OSKARAZBALSAS_CANDIDATES');
$pageSubtitle = Text::_('COM_OSKARAZBALSAS_CANDIDATES_SUBTITLE');
require __DIR__ . '/../layouts/header.php';
?>
<form action="<?= Route::_('index.php?option=com_oskarazbalsas&view=candidates'); ?>" method="post" name="adminForm" id="adminForm">
  <div class="ob-panel ob-table-panel">
    <div class="ob-panel__head">
      <div>
        <span class="ob-eyebrow"><?= Text::_('COM_OSKARAZBALSAS_DIRECTORY'); ?></span>
        <h2><?= Text::_('COM_OSKARAZBALSAS_CANDIDATES'); ?></h2>
      </div>
      <a class="btn btn-primary ob-btn" href="<?= Route::_('index.php?option=com_oskarazbalsas&task=candidate.add'); ?>"><?= Text::_('COM_OSKARAZBALSAS_NEW_CANDIDATE'); ?></a>
    </div>
    <div class="table-responsive">
      <table class="table align-middle mb-0 ob-table">
        <thead>
          <tr>
            <th width="1%"><?= HTMLHelper::_('grid.checkall'); ?></th>
            <th><?= Text::_('COM_OSKARAZBALSAS_CANDIDATE'); ?></th>
            <th><?= Text::_('JGLOBAL_EMAIL'); ?></th>
            <th><?= Text::_('COM_OSKARAZBALSAS_FIELD_PHONE'); ?></th>
            <th width="8%" class="text-center"><?= Text::_('JGRID_HEADING_ID'); ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($this->items as $i => $item): ?>
          <tr>
            <td><?= HTMLHelper::_('grid.id', $i, $item->id); ?></td>
            <td><a class="ob-table__title" href="<?= Route::_('index.php?option=com_oskarazbalsas&task=candidate.edit&id=' . (int) $item->id); ?>"><?= htmlspecialchars(trim($item->first_name . ' ' . $item->last_name), ENT_QUOTES, 'UTF-8'); ?></a></td>
            <td><?= htmlspecialchars((string) $item->email, ENT_QUOTES, 'UTF-8'); ?></td>
            <td><?= htmlspecialchars((string) $item->phone, ENT_QUOTES, 'UTF-8'); ?></td>
            <td class="text-center"><?= (int) $item->id; ?></td>
          </tr>
          <?php endforeach; ?>
          <?php if (!$this->items): ?>
          <tr><td colspan="5" class="ob-empty"><?= Text::_('COM_OSKARAZBALSAS_NO_CANDIDATES'); ?></td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <input type="hidden" name="task" value="">
  <input type="hidden" name="boxchecked" value="0">
  <?= HTMLHelper::_('form.token'); ?>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
