<?php
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$pageTitle = Text::_('COM_OSECURITY_DASHBOARD_TITLE');
$pageSubtitle = Text::_('COM_OSECURITY_PRODUCT_SUBTITLE');
$counts = $this->report['counts'] ?? [];
$critical = (int) ($counts['critical'] ?? 0);
$high = (int) ($counts['high'] ?? 0);
$medium = (int) ($counts['medium'] ?? 0);
$score = (int) ($this->report['score'] ?? 0);
$hasReport = !empty($this->report['generatedAt']);
$statusClass = !$hasReport ? 'is-idle' : ($critical > 0 ? 'is-critical' : ($high > 0 ? 'is-warning' : 'is-safe'));
$statusLabel = !$hasReport ? Text::_('COM_OSECURITY_SCAN_IDLE') : ($critical > 0 ? Text::_('COM_OSECURITY_STATUS_CRITICAL') : ($high > 0 ? Text::_('COM_OSECURITY_STATUS_ATTENTION') : Text::_('COM_OSECURITY_STATUS_GOOD')));
$state = $this->scanState;
$severityLabels = [
    'critical' => Text::_('COM_OSECURITY_SEVERITY_CRITICAL'),
    'high' => Text::_('COM_OSECURITY_SEVERITY_HIGH'),
    'medium' => Text::_('COM_OSECURITY_SEVERITY_MEDIUM'),
    'low' => Text::_('COM_OSECURITY_SEVERITY_LOW'),
    'info' => Text::_('COM_OSECURITY_SEVERITY_INFO'),
];
$translateFinding = static function (string $key, array $arguments = []): string {
    return $arguments === [] ? Text::_($key) : Text::sprintf($key, ...$arguments);
};

require __DIR__ . '/../layouts/header.php';
?>
<section class="osec-stats">
  <article class="osec-stat <?= $statusClass; ?>"><span><?= Text::_('COM_OSECURITY_SECURITY_STATUS'); ?></span><strong><?= $this->escape($statusLabel); ?></strong><small><?= Text::_('COM_OSECURITY_SCORE'); ?>: <?= $hasReport ? $score . '/100' : '—'; ?></small></article>
  <article class="osec-stat"><span><?= Text::_('COM_OSECURITY_CRITICAL'); ?></span><strong><?= $critical; ?></strong><small><?= Text::_('COM_OSECURITY_REQUIRES_IMMEDIATE_ACTION'); ?></small></article>
  <article class="osec-stat"><span><?= Text::_('COM_OSECURITY_HIGH'); ?></span><strong><?= $high; ?></strong><small><?= Text::_('COM_OSECURITY_REVIEW_RECOMMENDED'); ?></small></article>
  <article class="osec-stat"><span><?= Text::_('COM_OSECURITY_MEDIUM'); ?></span><strong><?= $medium; ?></strong><small><?= Text::_('COM_OSECURITY_HARDENING_ITEMS'); ?></small></article>
  <article class="osec-stat"><span><?= Text::_('COM_OSECURITY_FILES_SCANNED'); ?></span><strong><?= (int) ($this->report['filesScanned'] ?? 0); ?></strong><small><?= !empty($this->report['limited']) ? Text::_('COM_OSECURITY_PARTIAL_SCAN') : Text::_('COM_OSECURITY_SCAN_COMPLETE'); ?></small></article>
</section>

<section class="osec-environment">
  <div><span>Joomla</span><strong><?= $this->escape($this->environment['joomlaVersion'] ?? '—'); ?></strong></div>
  <div><span>PHP</span><strong><?= $this->escape($this->environment['phpVersion'] ?? '—'); ?></strong></div>
  <div><span><?= Text::_('COM_OSECURITY_DATABASE'); ?></span><strong><?= $this->escape($this->environment['databaseVersion'] ?? '—'); ?></strong></div>
  <div><span><?= Text::_('COM_OSECURITY_SITE'); ?></span><strong><?= $this->escape($this->environment['siteUrl'] ?? '—'); ?></strong></div>
</section>

<?php if (!empty($this->report['limited'])) : ?><joomla-alert type="warning"><?= Text::_('COM_OSECURITY_PARTIAL_SCAN_WARNING'); ?></joomla-alert><?php endif; ?>

<section class="osec-panel">
  <div class="osec-panel__head">
    <div><span class="osec-eyebrow"><?= Text::_('COM_OSECURITY_AUDIT'); ?></span><h2><?= Text::_('COM_OSECURITY_FINDINGS'); ?></h2></div>
    <span class="osec-readonly"><?= Text::_('COM_OSECURITY_READ_ONLY'); ?></span>
  </div>
  <div class="table-responsive">
    <table class="table osec-table">
      <thead><tr><th><?= Text::_('COM_OSECURITY_RISK'); ?></th><th><?= Text::_('COM_OSECURITY_FINDING'); ?></th><th><?= Text::_('COM_OSECURITY_LOCATION'); ?></th><th><?= Text::_('COM_OSECURITY_RECOMMENDATION'); ?></th></tr></thead>
      <tbody>
      <?php if (empty($this->report['findings'])) : ?><tr><td colspan="4" class="osec-empty"><?= Text::_($hasReport ? 'COM_OSECURITY_NO_FINDINGS' : 'COM_OSECURITY_NO_SCAN_YET'); ?></td></tr><?php endif; ?>
      <?php foreach (($this->report['findings'] ?? []) as $finding) : ?>
        <tr><td><span class="osec-badge is-<?= $this->escape($finding['severity']); ?>"><?= $this->escape($severityLabels[$finding['severity']] ?? strtoupper($finding['severity'])); ?></span></td><td><?= $this->escape($translateFinding((string) $finding['title'])); ?></td><td><code><?= $this->escape($translateFinding((string) $finding['location'])); ?></code></td><td><?= $this->escape($translateFinding((string) $finding['recommendation'], (array) ($finding['recommendationArgs'] ?? []))); ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/../layouts/footer.php'; ?>
