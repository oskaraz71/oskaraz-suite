<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$pageTitle = $pageTitle ?? Text::_('COM_OSECURITY_DASHBOARD_TITLE');
$pageSubtitle = $pageSubtitle ?? Text::_('COM_OSECURITY_PRODUCT_SUBTITLE');
$environment = $this->environment ?? [];
$state = $this->scanState ?? [];
$scanStatus = (string) ($state['status'] ?? 'idle');
$scanStatusLabels = [
    'idle' => Text::_('COM_OSECURITY_SCAN_IDLE'),
    'running' => Text::_('COM_OSECURITY_SCAN_RUNNING'),
    'stopped' => Text::_('COM_OSECURITY_SCAN_STOPPED'),
    'completed' => Text::_('COM_OSECURITY_SCAN_COMPLETED'),
];
$logo = Uri::root() . 'media/com_osecurity/images/security.svg';
$suite = ExtensionHelper::getExtensionRecord('com_oskarazsuite', 'component');
?>
<div class="osec-app">
  <header class="osec-header" data-osecurity-scan
    data-status="<?= htmlspecialchars((string) ($state['status'] ?? 'idle'), ENT_QUOTES, 'UTF-8'); ?>"
    data-processed="<?= (int) ($state['filesProcessed'] ?? 0); ?>"
    data-total="<?= (int) ($state['filesTotal'] ?? 0); ?>"
    data-progress="<?= (int) ($state['progress'] ?? 0); ?>">
    <div class="osec-brand">
      <img class="osec-brand__logo" src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="oSecurity">
      <div class="osec-brand__copy">
        <span class="osec-brand__suite">OSKARAZ SUITE</span>
        <strong class="osec-brand__title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></strong>
        <span class="osec-brand__subtitle"><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8'); ?></span>
        <span class="osec-brand__site"><?= htmlspecialchars((string) (($environment['siteName'] ?? '') ?: ($environment['siteUrl'] ?? '—')), ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    </div>
    <div class="osec-header__right">
      <nav class="osec-header__nav" aria-label="<?= Text::_('COM_OSECURITY_COMPONENT_NAVIGATION'); ?>">
        <a class="osec-chip" href="<?= Route::_('index.php?option=com_osecurity'); ?>"><?= Text::_('COM_OSECURITY_DASHBOARD'); ?></a>
        <a class="osec-chip" href="<?= Route::_('index.php?option=com_config&view=component&component=com_osecurity'); ?>"><?= Text::_('COM_OSECURITY_SETTINGS'); ?></a>
        <a class="osec-chip" href="<?= Route::_('index.php?option=com_actionlogs'); ?>"><?= Text::_('COM_OSECURITY_ACTION_LOGS'); ?></a>
        <?php if ($suite) : ?><a class="osec-chip" href="<?= Route::_('index.php?option=com_oskarazsuite'); ?>">Oskaraz Suite</a><?php endif; ?>
      </nav>
      <div class="osec-header__actions">
        <button type="button" class="osec-action is-primary" data-action="start"><?= Text::_('COM_OSECURITY_SCAN_START'); ?></button>
        <button type="button" class="osec-action is-danger" data-action="stop"><?= Text::_('COM_OSECURITY_SCAN_STOP'); ?></button>
        <button type="button" class="osec-action" data-action="refresh"><?= Text::_('COM_OSECURITY_RESULTS_REFRESH'); ?></button>
        <div class="osec-header__progress">
          <span><strong data-scan-status><?= htmlspecialchars((string) ($scanStatusLabels[$scanStatus] ?? $scanStatus), ENT_QUOTES, 'UTF-8'); ?></strong> <span data-scan-progress><?= (int) ($state['filesProcessed'] ?? 0); ?> / <?= (int) ($state['filesTotal'] ?? 0); ?></span></span>
          <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int) ($state['progress'] ?? 0); ?>">
            <div class="progress-bar" data-scan-progress-bar style="width: <?= (int) ($state['progress'] ?? 0); ?>%"></div>
          </div>
        </div>
        <span class="osec-version">v<?= htmlspecialchars((string) ($environment['componentVersion'] ?? '0.2.3'), ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    </div>
  </header>
  <main class="osec-main">
