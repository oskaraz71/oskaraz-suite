<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');
$pageTitle = $this->item->id ? Text::_('COM_OSKARAZBALSAS_EDIT_CANDIDATE') : Text::_('COM_OSKARAZBALSAS_NEW_CANDIDATE');
$pageSubtitle = Text::_('COM_OSKARAZBALSAS_CANDIDATE_FORM_SUBTITLE');
require __DIR__ . '/../layouts/header.php';
?>
<form action="<?= Route::_('index.php?option=com_oskarazbalsas&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="candidate-form" class="form-validate">
  <div class="ob-panel ob-form-panel">
    <?= $this->form->renderFieldset('details'); ?>
  </div>
  <input type="hidden" name="task" value="">
  <?= HTMLHelper::_('form.token'); ?>
</form>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
