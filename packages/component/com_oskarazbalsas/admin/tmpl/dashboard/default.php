<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$pageTitle = Text::_('COM_OSKARAZBALSAS_DASHBOARD_TITLE');
$pageSubtitle = Text::_('COM_OSKARAZBALSAS_PRODUCT_SUBTITLE');
require __DIR__ . '/../layouts/header.php';
?>
<section class="ob-stats">
  <?php
  $cards = [
      ['label' => Text::_('COM_OSKARAZBALSAS_ACTIVE_VOTES'), 'value' => $this->stats['active'] ?? 0],
      ['label' => Text::_('COM_OSKARAZBALSAS_SCHEDULED_VOTES'), 'value' => $this->stats['scheduled'] ?? 0],
      ['label' => Text::_('COM_OSKARAZBALSAS_FINISHED_VOTES'), 'value' => $this->stats['finished'] ?? 0],
      ['label' => Text::_('COM_OSKARAZBALSAS_VOTERS_TOTAL'), 'value' => $this->stats['voters'] ?? 0],
      ['label' => Text::_('COM_OSKARAZBALSAS_CANDIDATES_TOTAL'), 'value' => $this->stats['candidates'] ?? 0],
  ];
  foreach ($cards as $card):
  ?>
  <article class="ob-stat">
    <span><?= htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></span>
    <strong><?= (int) $card['value']; ?></strong>
  </article>
  <?php endforeach; ?>
</section>

<section class="ob-dashboard-grid">
  <article class="ob-panel">
    <div class="ob-panel__head">
      <div>
        <span class="ob-eyebrow"><?= Text::_('COM_OSKARAZBALSAS_MANAGEMENT'); ?></span>
        <h2><?= Text::_('COM_OSKARAZBALSAS_RECENT_VOTES'); ?></h2>
      </div>
      <a class="btn btn-primary ob-btn" href="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.add'); ?>"><?= Text::_('COM_OSKARAZBALSAS_NEW_VOTE'); ?></a>
    </div>
    <div class="ob-list">
      <?php if (!$this->recentVotes): ?>
        <div class="ob-empty"><?= Text::_('COM_OSKARAZBALSAS_NO_VOTES'); ?></div>
      <?php endif; ?>
      <?php foreach ($this->recentVotes as $vote): ?>
        <a class="ob-list__row" href="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.edit&id=' . (int) $vote->id); ?>">
          <span>
            <strong><?= htmlspecialchars($vote->title, ENT_QUOTES, 'UTF-8'); ?></strong>
            <small><?= $vote->starts_at ? HTMLHelper::_('date', $vote->starts_at, 'Y-m-d H:i') : Text::_('COM_OSKARAZBALSAS_DATE_NOT_SET'); ?></small>
          </span>
          <span class="ob-status ob-status--<?= htmlspecialchars((string) $vote->state, ENT_QUOTES, 'UTF-8'); ?>"><?= Text::_('COM_OSKARAZBALSAS_STATE_' . strtoupper((string) $vote->state)); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </article>

  <article class="ob-panel">
    <div class="ob-panel__head">
      <div>
        <span class="ob-eyebrow"><?= Text::_('COM_OSKARAZBALSAS_QUICK_ACTIONS'); ?></span>
        <h2><?= Text::_('COM_OSKARAZBALSAS_COMPONENT_TOOLS'); ?></h2>
      </div>
    </div>
    <div class="ob-action-list">
      <a href="<?= Route::_('index.php?option=com_oskarazbalsas&view=votes'); ?>"><?= Text::_('COM_OSKARAZBALSAS_OPEN_VOTES'); ?><span>→</span></a>
      <a href="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.add'); ?>"><?= Text::_('COM_OSKARAZBALSAS_CREATE_VOTE'); ?><span>→</span></a>
      <a href="<?= Route::_('index.php?option=com_oskarazbalsas&view=candidates'); ?>"><?= Text::_('COM_OSKARAZBALSAS_MANAGE_CANDIDATES'); ?><span>→</span></a>
      <a href="<?= Route::_('index.php?option=com_config&view=component&component=com_oskarazbalsas'); ?>"><?= Text::_('COM_OSKARAZBALSAS_SETTINGS'); ?><span>→</span></a>
    </div>
  </article>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
