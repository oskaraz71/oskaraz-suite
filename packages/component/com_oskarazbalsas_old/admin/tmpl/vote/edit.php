<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
?>
<form action="<?= Route::_('index.php?option=com_oskarazebalsas&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="vote-form" class="form-validate">
  <?= HTMLHelper::_('uitab.startTabSet', 'voteTab', ['active' => 'details']); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'details', 'Pagrindinė informacija'); ?>
  <div class="card p-4"><?= $this->form->renderFieldset('details'); ?></div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.addTab', 'voteTab', 'options', 'Atsakymų variantai'); ?>
  <div class="card p-4"><?= $this->form->renderFieldset('options'); ?></div>
  <?= HTMLHelper::_('uitab.endTab'); ?>
  <?= HTMLHelper::_('uitab.endTabSet'); ?>
  <input type="hidden" name="task" value="">
  <?= HTMLHelper::_('form.token'); ?>
</form>
