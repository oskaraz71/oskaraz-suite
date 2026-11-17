<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Oskaraz\Component\OskarazSuite\Administrator\Helper\DashboardHelper;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;

$modules = isset($modules) && is_array($modules)
    ? $modules
    : ModuleRegistry::getModules();

$environment = isset($environment) && is_array($environment)
    ? $environment
    : DashboardHelper::getEnvironment();

$logo = Uri::root() . 'administrator/components/com_oskarazsuite/media/images/logo.svg';
$iconBase = Uri::root() . 'administrator/components/com_oskarazsuite/media/images/icons/';

$componentVersion = (string) ($environment['component_version'] ?? '—');
$joomlaVersion = (string) ($environment['joomla'] ?? '—');
$phpVersion = (string) ($environment['php'] ?? '—');
$databaseVersion = (string) ($environment['database'] ?? '—');
$siteName = (string) ($environment['site_name'] ?? $environment['site'] ?? '—');
$serverTime = (string) ($environment['server_time'] ?? '—');

$preparedModules = [];
$enabledCount = 0;
$installedCount = 0;

foreach ($modules as $module) {
    $type = (string) ($module['type'] ?? 'component');

    $extension = $type === 'plugin'
        ? DashboardHelper::getExtension('plugin', (string) ($module['folder'] ?? ''), (string) $module['element'])
        : DashboardHelper::getComponent((string) $module['element']);

    $enabled = DashboardHelper::isEnabled($extension);
    $installed = $extension !== null;
    $version = DashboardHelper::getVersion($extension);

    if (($module['id'] ?? '') === 'security') {
        $componentParams = $extension && !empty($extension->params)
            ? json_decode((string) $extension->params, true)
            : [];
        $backupAlert = (int) ($componentParams['backup_alert_enabled'] ?? 1) === 1;
        $module['lines'] = [
            'Failų auditas' => $enabled ? 'Parengtas' : 'Išjungtas',
            'Kopijų priminimas' => $backupAlert ? 'Įjungtas' : 'Išjungtas',
        ];
    }

    if ($installed) {
        $installedCount++;
    }

    if ($enabled) {
        $enabledCount++;
    }

    $openUrl = null;

    if ($extension) {
        $openUrl = $type === 'plugin'
            ? 'index.php?option=com_plugins&task=plugin.edit&extension_id=' . (int) $extension->extension_id
            : 'index.php?option=' . rawurlencode((string) $module['element']);
    }

    $preparedModules[] = compact('module', 'extension', 'enabled', 'installed', 'version', 'openUrl');
}

$healthItems = [
    ['label' => Text::_('COM_OSKARAZSUITE_PHP_VERSION'), 'value' => $phpVersion, 'ok' => true],
    ['label' => Text::_('COM_OSKARAZSUITE_DATABASE_VERSION'), 'value' => $databaseVersion, 'ok' => $databaseVersion !== '—'],
    ['label' => Text::_('COM_OSKARAZSUITE_HTTPS'), 'value' => !empty($environment['https']) ? Text::_('JENABLED') : Text::_('JDISABLED'), 'ok' => !empty($environment['https'])],
    ['label' => Text::_('COM_OSKARAZSUITE_ROBOTS_TXT'), 'value' => !empty($environment['robots']) ? Text::_('COM_OSKARAZSUITE_FOUND') : Text::_('COM_OSKARAZSUITE_NOT_FOUND'), 'ok' => !empty($environment['robots'])],
    ['label' => Text::_('COM_OSKARAZSUITE_SITEMAP'), 'value' => !empty($environment['sitemap_declared']) ? Text::_('COM_OSKARAZSUITE_SITEMAP_DECLARED') : (!empty($environment['sitemap']) ? Text::_('COM_OSKARAZSUITE_FOUND') : Text::_('COM_OSKARAZSUITE_NOT_FOUND')), 'ok' => !empty($environment['sitemap'])],
];

$healthOk = count(array_filter($healthItems, static fn(array $item): bool => $item['ok']));
$healthState = $healthOk === count($healthItems)
    ? Text::_('COM_OSKARAZSUITE_HEALTH_GOOD')
    : Text::_('COM_OSKARAZSUITE_HEALTH_ATTENTION');
?>

<div class="oskaraz-suite">
    <header class="osk-shell-header">
        <div class="osk-brand">
            <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="Oskaraz Suite" class="osk-brand-logo">
            <div>
                <div class="osk-eyebrow"><?= Text::_('COM_OSKARAZSUITE_CONSOLE_SUBTITLE'); ?></div>
                <h1><?= Text::_('COM_OSKARAZSUITE_CONSOLE_TITLE'); ?></h1>
                <p><?= Text::_('COM_OSKARAZSUITE_HERO_DESCRIPTION'); ?></p>
            </div>
        </div>

        <div class="osk-header-actions">
            <span class="osk-pill">v<?= htmlspecialchars($componentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="osk-pill">Joomla <?= htmlspecialchars($joomlaVersion, ENT_QUOTES, 'UTF-8'); ?></span>
            <a class="osk-button" href="<?= Route::_('index.php?option=com_config&view=component&component=com_oskarazsuite'); ?>">
                <?= Text::_('COM_OSKARAZSUITE_OPTIONS'); ?>
            </a>
            <a class="osk-button osk-button-primary" href="<?= Route::_('index.php?option=com_oskarazsuite&view=about'); ?>">
                <?= Text::_('COM_OSKARAZSUITE_ABOUT_TITLE'); ?>
            </a>
        </div>
    </header>

    <section class="osk-overview-grid">
        <article class="osk-metric">
            <span><?= Text::_('COM_OSKARAZSUITE_INSTALLED_PRODUCTS'); ?></span>
            <strong><?= (int) $installedCount; ?> / <?= count($modules); ?></strong>
            <small><?= Text::_('COM_OSKARAZSUITE_INSTALLED_PRODUCTS_HINT'); ?></small>
        </article>
        <article class="osk-metric">
            <span><?= Text::_('COM_OSKARAZSUITE_ACTIVE_PRODUCTS'); ?></span>
            <strong><?= (int) $enabledCount; ?></strong>
            <small><?= Text::_('COM_OSKARAZSUITE_ACTIVE_PRODUCTS_HINT'); ?></small>
        </article>
        <article class="osk-metric">
            <span><?= Text::_('COM_OSKARAZSUITE_SYSTEM_STATUS'); ?></span>
            <strong><?= htmlspecialchars($healthState, ENT_QUOTES, 'UTF-8'); ?></strong>
            <small><?= $healthOk; ?> / <?= count($healthItems); ?> <?= Text::_('COM_OSKARAZSUITE_CHECKS_PASSED'); ?></small>
        </article>
        <article class="osk-metric">
            <span><?= Text::_('COM_OSKARAZSUITE_SITE'); ?></span>
            <strong class="osk-metric-site"><?= htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8'); ?></strong>
            <small><?= Text::_('COM_OSKARAZSUITE_LAST_REFRESH'); ?>: <?= htmlspecialchars($serverTime, ENT_QUOTES, 'UTF-8'); ?></small>
        </article>
    </section>

    <section class="osk-section">
        <div class="osk-section-heading">
            <div>
                <span class="osk-eyebrow"><?= Text::_('COM_OSKARAZSUITE_PRODUCTS'); ?></span>
                <h2><?= Text::_('COM_OSKARAZSUITE_PRODUCT_OVERVIEW'); ?></h2>
            </div>
            <span class="osk-section-note"><?= Text::_('COM_OSKARAZSUITE_PRODUCT_OVERVIEW_HINT'); ?></span>
        </div>

        <div class="osk-module-grid">
            <?php foreach ($preparedModules as $item) :
                $module = $item['module'];
                $enabled = $item['enabled'];
                $installed = $item['installed'];
                $version = $item['version'] ?: '—';
                $openUrl = $item['openUrl'];
                $iconType = $module['iconType'] ?? 'text';
                $icon = (string) ($module['icon'] ?? '');
                $iconClass = (string) ($module['iconClass'] ?? '');
            ?>
                <article class="osk-module-card <?= $enabled ? 'is-active' : ($installed ? 'is-disabled' : 'is-missing'); ?>">
                    <div class="osk-module-topline">
                        <div class="osk-module-icon <?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php if ($iconType === 'image') : ?>
                                <img src="<?= htmlspecialchars($iconBase . $icon, ENT_QUOTES, 'UTF-8'); ?>" alt="" aria-hidden="true">
                            <?php elseif ($iconType === 'logo') : ?>
                                <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="" aria-hidden="true">
                            <?php elseif ($iconType === 'class') : ?>
                                <span class="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></span>
                            <?php else : ?>
                                <span><?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
                        </div>
                        <span class="osk-status-badge">
                            <?= $enabled
                                ? Text::_('COM_OSKARAZSUITE_STATUS_ACTIVE')
                                : ($installed ? Text::_('COM_OSKARAZSUITE_STATUS_DISABLED') : Text::_('COM_OSKARAZSUITE_STATUS_NOT_INSTALLED')); ?>
                        </span>
                    </div>

                    <div class="osk-module-content">
                        <div class="osk-module-title-row">
                            <h3><?= htmlspecialchars((string) ($module['title'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></h3>
                            <span>v<?= htmlspecialchars((string) $version, ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>

                        <div class="osk-module-lines">
                            <?php foreach (($module['lines'] ?? []) as $label => $value) : ?>
                                <div>
                                    <span><?= htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8'); ?></span>
                                    <strong><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($openUrl) : ?>
                        <a class="osk-card-button" href="<?= htmlspecialchars($openUrl, ENT_QUOTES, 'UTF-8'); ?>">
                            <?= htmlspecialchars((string) ($module['button'] ?? Text::_('COM_OSKARAZSUITE_MANAGE')), ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    <?php else : ?>
                        <span class="osk-card-button is-disabled"><?= Text::_('COM_OSKARAZSUITE_NOT_AVAILABLE'); ?></span>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="osk-lower-grid">
        <article class="osk-panel">
            <div class="osk-panel-heading">
                <span class="osk-eyebrow"><?= Text::_('COM_OSKARAZSUITE_ACTIONS'); ?></span>
                <h2><?= Text::_('COM_OSKARAZSUITE_QUICK_ACTIONS'); ?></h2>
            </div>
            <div class="osk-action-list">
                <?php if (DashboardHelper::isEnabled(DashboardHelper::getComponent('com_oskarazdiagnostics'))): ?>
                <a href="<?= Route::_('index.php?option=com_oskarazdiagnostics'); ?>">
                    <span><?= Text::_('COM_OSKARAZSUITE_RUN_DIAGNOSTICS'); ?></span><strong>→</strong>
                </a>
                <?php else: ?>
                <span class="osk-diagnostics-unavailable"><?= Text::_('COM_OSKARAZSUITE_DIAGNOSTICS_UNAVAILABLE'); ?></span>
                <?php endif; ?>
                <a href="<?= Route::_('index.php?option=com_cache'); ?>">
                    <span><?= Text::_('COM_OSKARAZSUITE_CLEAR_CACHE'); ?></span><strong>→</strong>
                </a>
                <a href="<?= Route::_('index.php?option=com_actionlogs'); ?>">
                    <span><?= Text::_('COM_OSKARAZSUITE_VIEW_LOGS'); ?></span><strong>→</strong>
                </a>
                <a href="<?= Route::_('index.php?option=com_installer&view=manage'); ?>">
                    <span><?= Text::_('COM_OSKARAZSUITE_MANAGE_EXTENSIONS'); ?></span><strong>→</strong>
                </a>
            </div>
        </article>

        <article class="osk-panel">
            <div class="osk-panel-heading">
                <span class="osk-eyebrow"><?= Text::_('COM_OSKARAZSUITE_ENVIRONMENT'); ?></span>
                <h2><?= Text::_('COM_OSKARAZSUITE_SYSTEM_STATUS'); ?></h2>
            </div>
            <div class="osk-health-list">
                <?php foreach ($healthItems as $item) : ?>
                    <div>
                        <span><?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <strong><?= htmlspecialchars($item['value'], ENT_QUOTES, 'UTF-8'); ?></strong>
                        <i class="<?= $item['ok'] ? 'is-ok' : 'is-warning'; ?>"></i>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
    </section>

    <footer class="osk-footer">
        <div>
            <strong>Oskaraz Suite</strong>
            <span><?= Text::_('COM_OSKARAZSUITE_FOOTER_DESCRIPTION'); ?></span>
        </div>
        <div>
            <span><?= Text::_('COM_OSKARAZSUITE_VERSION'); ?> <?= htmlspecialchars($componentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
            <span>© 2026 Oskaraz / Sprendimo Kodas</span>
        </div>
    </footer>
</div>
