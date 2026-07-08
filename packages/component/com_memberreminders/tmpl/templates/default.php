<?php
defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
$id = $this->editItem ? (int)$this->editItem->id : 0;
$title = $this->editItem->title ?? '';
$subject = $this->editItem->subject ?? '';
$body = $this->editItem->body ?? '';
$published = $this->editItem ? (int)$this->editItem->published : 1;
?>
<nav class="mb-3">
    <a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_SEND'); ?></a>
    <a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders&view=history'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_HISTORY'); ?></a>
    <a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_memberreminders&view=templates'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_TEMPLATES'); ?></a>
</nav>
<div class="row">
<div class="col-md-7">
<div class="card mb-3">
<div class="card-header"><strong><?php echo Text::_('COM_MEMBERREMINDERS_TEMPLATES'); ?></strong></div>
<div class="card-body">
<table class="table table-striped">
<thead><tr><th>ID</th><th><?php echo Text::_('COM_MEMBERREMINDERS_TITLE_FIELD'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_TEMPLATE_KEY'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_SYSTEM'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_PUBLISHED'); ?></th><th></th></tr></thead>
<tbody>
<?php foreach ($this->items as $row): ?>
<tr>
<td><?php echo (int)$row->id; ?></td>
<td><?php echo htmlspecialchars($row->title, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->alias, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo $row->is_system ? Text::_('JYES') : Text::_('JNO'); ?></td>
<td><?php echo $row->published ? Text::_('JYES') : Text::_('JNO'); ?></td>
<td>
<a class="btn btn-sm btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders&view=templates&id=' . (int)$row->id); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_EDIT'); ?></a>
<?php if (!$row->is_system): ?>
<a class="btn btn-sm btn-danger" onclick="return confirm('<?php echo Text::_('COM_MEMBERREMINDERS_CONFIRM_DELETE'); ?>');" href="<?php echo Route::_('index.php?option=com_memberreminders&task=deleteTemplate&id=' . (int)$row->id . '&' . HTMLHelper::_('form.token') . '=1'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_DELETE'); ?></a>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>
<div class="col-md-5">
<form action="<?php echo Route::_('index.php?option=com_memberreminders&task=saveTemplate'); ?>" method="post" class="card mb-3">
<div class="card-header"><strong><?php echo $id ? Text::_('COM_MEMBERREMINDERS_EDIT_TEMPLATE') : Text::_('COM_MEMBERREMINDERS_NEW_TEMPLATE'); ?></strong></div>
<div class="card-body">
<input type="hidden" name="id" value="<?php echo $id; ?>">
<label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_TITLE_FIELD'); ?></label>
<input class="form-control mb-3" name="title" value="<?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($this->editItem && $this->editItem->is_system) ? 'readonly' : ''; ?>>
<label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_SUBJECT'); ?></label>
<input class="form-control mb-3" name="subject" value="<?php echo htmlspecialchars($subject, ENT_QUOTES, 'UTF-8'); ?>" <?php echo ($this->editItem && $this->editItem->is_system) ? 'readonly' : ''; ?>>
<label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_BODY'); ?></label>
<textarea class="form-control mb-3" name="body" rows="14" <?php echo ($this->editItem && $this->editItem->is_system) ? 'readonly' : ''; ?>><?php echo htmlspecialchars($body, ENT_QUOTES, 'UTF-8'); ?></textarea>
<label class="form-check mb-3"><input type="checkbox" name="published" value="1" class="form-check-input" <?php echo $published ? 'checked' : ''; ?> <?php echo ($this->editItem && $this->editItem->is_system) ? 'disabled' : ''; ?>> <?php echo Text::_('COM_MEMBERREMINDERS_PUBLISHED'); ?></label>
<p class="small"><?php echo Text::_('COM_MEMBERREMINDERS_VARIABLES_HELP'); ?></p>
<?php echo HTMLHelper::_('form.token'); ?>
<?php if (!$this->editItem || !$this->editItem->is_system): ?>
<button class="btn btn-primary" type="submit"><?php echo Text::_('COM_MEMBERREMINDERS_SAVE'); ?></button>
<?php else: ?>
<div class="alert alert-info"><?php echo Text::_('COM_MEMBERREMINDERS_SYSTEM_TEMPLATE_READONLY'); ?></div>
<?php endif; ?>
<a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders&view=templates'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_NEW'); ?></a>
</div>
</form>
</div>
</div>
<?php include JPATH_ADMINISTRATOR . '/components/com_memberreminders/tmpl/footer.php'; ?>
