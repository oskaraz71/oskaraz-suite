<?php
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$user = Factory::getApplication()->getIdentity();
?>
<div class="com-oskarazbalsas-vote container py-4">
<?php if (!$this->item): ?>
  <div class="alert alert-warning"><?= Text::_('COM_OSKARAZBALSAS_VOTE_NOT_AVAILABLE'); ?></div>
<?php elseif ($user->guest): ?>
  <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
  <div class="alert alert-info"><?= Text::_('COM_OSKARAZBALSAS_LOGIN_REQUIRED'); ?></div>
  <a class="btn btn-primary" href="<?= Route::_('index.php?option=com_users&view=login&return=' . base64_encode((string) \Joomla\CMS\Uri\Uri::getInstance())); ?>"><?= Text::_('JLOGIN'); ?></a>
<?php elseif (!$this->eligible): ?>
  <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
  <div class="alert alert-danger"><?= Text::_('COM_OSKARAZBALSAS_NOT_ELIGIBLE'); ?></div>
<?php else: ?>
  <h1><?= htmlspecialchars($this->item->title, ENT_QUOTES, 'UTF-8'); ?></h1>
  <div class="mb-4"><?= $this->item->description; ?></div>
  <div class="card p-4">
    <?php foreach ($this->options as $option): ?>
      <div class="form-check mb-3">
        <input class="form-check-input" type="radio" disabled>
        <label class="form-check-label"><?= htmlspecialchars($option->title, ENT_QUOTES, 'UTF-8'); ?></label>
      </div>
    <?php endforeach; ?>
    <div class="alert alert-secondary mb-0"><?= Text::_('COM_OSKARAZBALSAS_VOTING_SUBMISSION_NEXT'); ?></div>
  </div>
<?php endif; ?>
</div>
