<?php
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
$input = Joomla\CMS\Factory::getApplication()->input;
$username = $input->getString('username', '');
$status = $input->getString('status', '');
$template = $input->getString('template', '');
$limit = $input->getInt('limit', 100);
?>
<nav class="mb-3">
    <a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_SEND'); ?></a>
    <a class="btn btn-primary" href="<?php echo Route::_('index.php?option=com_memberreminders&view=history'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_HISTORY'); ?></a>
    <a class="btn btn-secondary" href="<?php echo Route::_('index.php?option=com_memberreminders&view=templates'); ?>"><?php echo Text::_('COM_MEMBERREMINDERS_TEMPLATES'); ?></a>
</nav>
<form action="<?php echo Route::_('index.php'); ?>" method="get" class="card mb-3">
    <input type="hidden" name="option" value="com_memberreminders">
    <input type="hidden" name="view" value="history">
    <div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_USERNAME'); ?></label><input class="form-control" name="username" value="<?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="col-md-3"><label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_STATUS'); ?></label><select class="form-select" name="status"><option value=""><?php echo Text::_('COM_MEMBERREMINDERS_ALL'); ?></option><option value="sent" <?php echo $status==='sent'?'selected':''; ?>>sent</option><option value="failed" <?php echo $status==='failed'?'selected':''; ?>>failed</option></select></div>
        <div class="col-md-3"><label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_TEMPLATE_KEY'); ?></label><input class="form-control" name="template" value="<?php echo htmlspecialchars($template, ENT_QUOTES, 'UTF-8'); ?>"></div>
        <div class="col-md-2"><label class="form-label"><?php echo Text::_('COM_MEMBERREMINDERS_LIMIT'); ?></label><input type="number" class="form-control" name="limit" value="<?php echo (int)$limit; ?>"></div>
        <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary" type="submit"><?php echo Text::_('COM_MEMBERREMINDERS_FILTER_BUTTON'); ?></button></div>
    </div>
</form>
<div class="card">
<div class="card-header"><strong><?php echo Text::_('COM_MEMBERREMINDERS_HISTORY'); ?></strong></div>
<div class="card-body">
<table class="table table-striped">
<thead><tr><th>ID</th><th><?php echo Text::_('COM_MEMBERREMINDERS_SENT_AT'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_USERNAME'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_EMAIL'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_TEMPLATE_KEY'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_SUBJECT'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_STATUS'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_CREATED_BY'); ?></th><th><?php echo Text::_('COM_MEMBERREMINDERS_MESSAGE'); ?></th></tr></thead>
<tbody>
<?php foreach ($this->items as $row): ?>
<tr>
<td><?php echo (int)$row->id; ?></td>
<td><?php echo htmlspecialchars($row->sent_at, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->username, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->email, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->template_key, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->subject ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->status, ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->created_by_username ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
<td><?php echo htmlspecialchars($row->message, ENT_QUOTES, 'UTF-8'); ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<?php include JPATH_ADMINISTRATOR . '/components/com_memberreminders/tmpl/footer.php'; ?>
