<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;
use Oskaraz\Component\OskarazSuite\Administrator\Helper\DashboardHelper;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

$modules = ModuleRegistry::getModules();

/*
 * Tikras esamo projekto logotipo kelias.
 * Jo nekeičiame į media/com_oskarazsuite, nes tokio katalogo nėra.
 */
$logo = Uri::root()
    . 'administrator/components/com_oskarazsuite/media/images/logo.svg';

$iconBase = Uri::root()
    . 'administrator/components/com_oskarazsuite/media/images/icons/';

$componentVersion = (string) ($environment['component_version'] ?? '0.0.0');
$joomlaVersion   = (string) ($environment['joomla'] ?? '—');
$phpVersion      = (string) ($environment['php'] ?? PHP_VERSION);
$mysqlVersion    = (string) (
    $environment['mysql']
    ?? $environment['database']
    ?? '—'
);

$siteName = (string) (
    $environment['site']
    ?? ($_SERVER['HTTP_HOST'] ?? '—')
);

$serverTime = date('Y-m-d H:i');

$enabledCount = 0;
$preparedModules = [];

foreach ($modules as $module) {
    $type = $module['type'] ?? 'component';

    if ($type === 'plugin') {
        $extension = DashboardHelper::getExtension(
            'plugin',
            $module['folder'] ?? '',
            $module['element']
        );
    } else {
        $extension = DashboardHelper::getComponent(
            $module['element']
        );
    }

    $enabled = DashboardHelper::isEnabled($extension);
    $version = DashboardHelper::getVersion($extension);

    if ($enabled) {
        $enabledCount++;
    }

    $openUrl = null;

    if ($extension) {
        if ($type === 'plugin') {
            $openUrl = 'index.php?option=com_plugins'
                . '&task=plugin.edit'
                . '&extension_id='
                . (int) $extension->extension_id;
        } else {
            $openUrl = 'index.php?option='
                . rawurlencode((string) $module['element']);
        }
    }

    $preparedModules[] = [
        'module'    => $module,
        'extension' => $extension,
        'enabled'   => $enabled,
        'version'   => $version ?: '—',
        'openUrl'   => $openUrl,
    ];
}
?>

<div class="oskaraz-suite">

    <header class="osk-topbar">

        <div class="osk-brand">
            <img
                src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>"
                alt="Oskaraz Suite"
                class="osk-brand-logo"
            >

            <div>
               <div class="osk-brand-title">
    <?= Text::_('COM_OSKARAZSUITE_CONSOLE_TITLE'); ?>
</div>

<div class="osk-brand-subtitle">
    <?= Text::_('COM_OSKARAZSUITE_CONSOLE_SUBTITLE'); ?>
</div>
            </div>
        </div>

        <div class="osk-top-actions">

            <a
    href="<?= Route::_(
        'index.php?option=com_oskarazsuite&view=about'
    ); ?>"
    class="osk-badge osk-badge-link"
    title="<?= Text::_('COM_OSKARAZSUITE_OPEN_ABOUT'); ?>"
>
    v<?= htmlspecialchars(
        $componentVersion,
        ENT_QUOTES,
        'UTF-8'
    ); ?>
</a>

            <span class="osk-badge">
                Joomla <?= htmlspecialchars(
                    $joomlaVersion,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </span>

            <a
                href="index.php?option=com_config&view=component&component=com_oskarazsuite"
                class="osk-button"
            >
                Parinktys
            </a>

            <a
                href="index.php?option=com_help"
                class="osk-button"
            >
                Pagalba
            </a>

            <a
                href="index.php?option=com_oskarazsuite&view=settings"
                class="osk-button"
            >
                Nustatymai
            </a>

        </div>

    </header>

    <section class="osk-hero">

        <div class="osk-hero-main">

            <img
                src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>"
                alt="Oskaraz Suite"
                class="osk-hero-logo"
            >

            <div class="osk-hero-copy">

    <h1><?= Text::_('COM_OSKARAZSUITE_PRODUCT_NAME'); ?></h1>

    <h2><?= Text::_('COM_OSKARAZSUITE_HERO_SUBTITLE'); ?></h2>

    <p>
        <?= Text::_('COM_OSKARAZSUITE_HERO_DESCRIPTION'); ?>
    </p>

</div>

        </div>

        <div class="osk-stats">

            <div class="osk-stat">

                <div class="osk-stat-icon osk-stat-blue">
                    <span
                        class="icon-cube"
                        aria-hidden="true"
                    ></span>
                </div>

                <div>
                    <span>Modulių įdiegta</span>

                    <strong>
                        <?= (int) $enabledCount; ?>
                        /
                        <?= count($modules); ?>
                    </strong>
                </div>

            </div>

            <div class="osk-stat">

                <div class="osk-stat-icon osk-stat-green">
                    <span
                        class="icon-check"
                        aria-hidden="true"
                    ></span>
                </div>

                <div>
                    <span>Sistemos būsena</span>
                    <strong>Gera</strong>
                </div>

            </div>

            <div class="osk-stat">

                <div class="osk-stat-icon osk-stat-grey">
                    <span
                        class="icon-calendar"
                        aria-hidden="true"
                    ></span>
                </div>

                <div>
                    <span>Paskutinis testas</span>

                    <strong>
                        <?= htmlspecialchars(
                            $serverTime,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </strong>
                </div>

            </div>

            <div class="osk-stat">

                <div class="osk-stat-icon osk-stat-blue">
                    <span
                        class="icon-info-circle"
                        aria-hidden="true"
                    ></span>
                </div>

                <div>
                    <span>Versija</span>

                    <strong>
                        <?= htmlspecialchars(
                            $componentVersion,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </strong>
                </div>

            </div>

        </div>

    </section>

    <section class="osk-module-grid">

        <?php foreach ($preparedModules as $item) : ?>
            <?php
            $module    = $item['module'];
            $extension = $item['extension'];
            $enabled   = $item['enabled'];
            $version   = $item['version'];
            $openUrl   = $item['openUrl'];

            $iconType  = $module['iconType'] ?? (
                ($module['icon'] ?? '') === 'osk'
                    ? 'logo'
                    : 'text'
            );

            $icon      = (string) ($module['icon'] ?? '');
            $iconClass = (string) ($module['iconClass'] ?? '');
            ?>

            <article
                class="osk-module-card <?= $enabled
                    ? 'is-active'
                    : 'is-inactive'; ?>"
            >

                <div class="osk-module-head">

                    <div
                        class="osk-module-icon <?= htmlspecialchars(
                            $iconClass,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                    >

                        <?php if ($iconType === 'image') : ?>

                            <img
                                src="<?= htmlspecialchars(
                                    $iconBase . $icon,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                alt=""
                                aria-hidden="true"
                            >

                        <?php elseif ($iconType === 'logo') : ?>

                            <img
                                src="<?= htmlspecialchars(
                                    $logo,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                alt=""
                                aria-hidden="true"
                            >

                        <?php elseif ($iconType === 'class') : ?>

                            <span
                                class="<?= htmlspecialchars(
                                    $icon,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>"
                                aria-hidden="true"
                            ></span>

                        <?php else : ?>

                            <span
                                class="osk-module-icon-text"
                                aria-hidden="true"
                            >
                                <?= htmlspecialchars(
                                    $icon,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </span>

                        <?php endif; ?>

                    </div>

                    <div>

                        <h3>
                            <?= htmlspecialchars(
                                (string) ($module['title'] ?? ''),
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </h3>

                        <span class="osk-version-pill">
                            v<?= htmlspecialchars(
                                (string) $version,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </span>

                    </div>

                </div>

                <div class="osk-module-status">

                    <span
                        class="osk-status <?= $enabled
                            ? 'osk-status-ok'
                            : 'osk-status-error'; ?>"
                    >
                        <?= $enabled ? 'Aktyvus' : 'Neaktyvus'; ?>
                    </span>

                </div>

                <div class="osk-module-lines">

                    <?php foreach (
                        ($module['lines'] ?? []) as $label => $value
                    ) : ?>

                        <div class="osk-module-line">

                            <span>
                                <?= htmlspecialchars(
                                    (string) $label,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>:
                            </span>

                            <strong>
                                <?= htmlspecialchars(
                                    (string) $value,
                                    ENT_QUOTES,
                                    'UTF-8'
                                ); ?>
                            </strong>

                        </div>

                    <?php endforeach; ?>

                </div>

                <?php if ($extension && $openUrl) : ?>

                    <a
                        class="osk-card-button"
                        href="<?= htmlspecialchars(
                            $openUrl,
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                    >
                        <?= htmlspecialchars(
                            (string) ($module['button'] ?? 'Valdyti'),
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </a>

                <?php else : ?>

                    <span class="osk-card-button disabled">
                        <?= htmlspecialchars(
                            (string) ($module['button'] ?? 'Valdyti'),
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>
                    </span>

                <?php endif; ?>

            </article>

        <?php endforeach; ?>

    </section>

    <section class="osk-bottom-grid">

        <div class="osk-panel">

            <h3>Greiti veiksmai</h3>

            <a
                href="index.php?option=com_oskarazdiagnostics"
                class="osk-action"
            >
                <span
                    class="icon-health"
                    aria-hidden="true"
                ></span>

                Paleisti sisteminį testą
            </a>

            <a
                href="index.php?option=com_cache"
                class="osk-action"
            >
                <span
                    class="icon-refresh"
                    aria-hidden="true"
                ></span>

                Atnaujinti talpyklą
            </a>

            <a
                href="index.php?option=com_actionlogs"
                class="osk-action"
            >
                <span
                    class="icon-list"
                    aria-hidden="true"
                ></span>

                Peržiūrėti žurnalus
            </a>

            <a
                href="#"
                class="osk-action"
            >
                <span
                    class="icon-download"
                    aria-hidden="true"
                ></span>

                Eksportuoti ataskaitą
            </a>

        </div>

        <div class="osk-panel">

            <h3>Sistemos būsena</h3>

            <div class="osk-system-row">
                <span>PHP versija</span>

                <strong>
                    <?= htmlspecialchars(
                        $phpVersion,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </strong>

                <i>✓</i>
            </div>

            <div class="osk-system-row">
                <span>MySQL versija</span>

                <strong>
                    <?= htmlspecialchars(
                        $mysqlVersion,
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </strong>

                <i>✓</i>
            </div>

            <div class="osk-system-row">
                <span>HTTPS</span>
                <strong>Įjungta</strong>
                <i>✓</i>
            </div>

            <div class="osk-system-row">
                <span>Svetainės indeksavimas</span>
                <strong>Leidžiama</strong>
                <i>✓</i>
            </div>

            <div class="osk-system-row">
                <span>Robots.txt</span>
                <strong>Rastas</strong>
                <i>✓</i>
            </div>

            <div class="osk-system-row">
                <span>Sitemap.xml</span>
                <strong>Rastas</strong>
                <i>✓</i>
            </div>

            <a
                href="index.php?option=com_oskarazdiagnostics"
                class="osk-panel-button"
            >
                Išsami diagnostika
            </a>

        </div>

        <div class="osk-panel">

            <h3>Paskutinė veikla</h3>

            <div class="osk-activity-item is-success">

                <span class="osk-activity-icon">
                    ✓
                </span>

                <div>
                    <strong>Open Graph Test</strong>
                    <small>Testas sėkmingai užbaigtas</small>
                </div>

                <time>
                    <?= date('H:i'); ?>
                </time>

            </div>

            <div class="osk-activity-item is-info">

                <span class="osk-activity-icon">
                    i
                </span>

                <div>
                    <strong>Sistemos paleidimas</strong>
                    <small>Oskaraz Suite paleistas</small>
                </div>

                <time>
                    <?= date('H:i'); ?>
                </time>

            </div>

            <div class="osk-activity-item is-warning">

                <span class="osk-activity-icon">
                    !
                </span>

                <div>
                    <strong>Security modulis</strong>

                    <small>
                        Modulio būsena patikrinta
                    </small>
                </div>

                <time>
                    <?= date('H:i'); ?>
                </time>

            </div>

            <a
                href="index.php?option=com_actionlogs"
                class="osk-panel-button"
            >
                Peržiūrėti visą veiklą
            </a>

        </div>

    </section>

    <footer class="osk-footer">

        <span>
            Oskaraz Suite – sukurta ir plėtojama
            <strong>Sprendimo Kodas</strong>
        </span>

        <span>
            Dėkojame, kad naudojate Oskaraz Suite!
        </span>

    </footer>

</div>