<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Oskaraz\Component\OskarazSuite\Administrator\View\About\HtmlView $this */

HTMLHelper::_('behavior.core');

$info = $this->systemInfo;
?>

<div class="oskaraz-suite">

    <header class="osk-topbar">

        <div class="osk-brand">
            <img
                src="<?= htmlspecialchars(
                    $this->logo,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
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
                    'index.php?option=com_oskarazsuite&view=dashboard'
                ); ?>"
                class="osk-button osk-button-secondary"
            >
                <?= Text::_('COM_OSKARAZSUITE_BACK_TO_DASHBOARD'); ?>
            </a>
        </div>

    </header>

    <section class="osk-hero">

        <div class="osk-hero-main">

            <img
                src="<?= htmlspecialchars(
                    $this->logo,
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>"
                alt="Oskaraz Suite"
                class="osk-hero-logo"
            >

            <div class="osk-hero-copy">
                <h1><?= Text::_('COM_OSKARAZSUITE_ABOUT_TITLE'); ?></h1>

                <h2>
                    <?= Text::sprintf(
                        'COM_OSKARAZSUITE_VERSION_VALUE',
                        htmlspecialchars(
                            (string) $info['componentVersion'],
                            ENT_QUOTES,
                            'UTF-8'
                        )
                    ); ?>
                </h2>

                <p>
                    <?= Text::_('COM_OSKARAZSUITE_ABOUT_DESCRIPTION'); ?>
                </p>
            </div>

        </div>

    </section>

    <section class="osk-dashboard-grid">

        <article class="osk-panel">

            <div class="osk-panel-header">
                <h2><?= Text::_('COM_OSKARAZSUITE_PRODUCT_INFORMATION'); ?></h2>
            </div>

            <div class="osk-panel-body">

                <dl class="osk-info-list">

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_PRODUCT'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['product'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_VERSION'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['componentVersion'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_BUILD_DATE'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['creationDate'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_AUTHOR'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['author'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_LICENSE'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['license'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                </dl>

            </div>

        </article>

        <article class="osk-panel">

            <div class="osk-panel-header">
                <h2><?= Text::_('COM_OSKARAZSUITE_SYSTEM_INFORMATION'); ?></h2>
            </div>

            <div class="osk-panel-body">

                <dl class="osk-info-list">

                    <div>
                        <dt>Joomla</dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['joomlaVersion'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt>PHP</dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['phpVersion'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_DATABASE'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['databaseVersion'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt><?= Text::_('COM_OSKARAZSUITE_WEB_SERVER'); ?></dt>
                        <dd>
                            <?= htmlspecialchars(
                                (string) $info['webServer'],
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </dd>
                    </div>

                    <div>
                        <dt>HTTPS</dt>
                        <dd>
                            <?php if ($info['httpsEnabled']) : ?>
                                <span class="osk-status osk-status-success">
                                    <?= Text::_('JENABLED'); ?>
                                </span>
                            <?php else : ?>
                                <span class="osk-status osk-status-warning">
                                    <?= Text::_('JDISABLED'); ?>
                                </span>
                            <?php endif; ?>
                        </dd>
                    </div>

                </dl>

            </div>

        </article>

    </section>

    <section class="osk-panel">

        <div class="osk-panel-header">
            <h2><?= Text::_('COM_OSKARAZSUITE_OSKARAZ_PRODUCTS'); ?></h2>
        </div>

        <div class="osk-panel-body">

            <div class="osk-about-modules">

                <?php foreach ($this->modules as $module) : ?>
                    <?php
                    $title = (string) (
                        $module['title']
                        ?? $module['name']
                        ?? 'Oskaraz'
                    );

                    $enabled = (bool) (
                        $module['enabled']
                        ?? $module['active']
                        ?? false
                    );
                    ?>

                    <div class="osk-about-module">

                        <span>
                            <?= htmlspecialchars(
                                $title,
                                ENT_QUOTES,
                                'UTF-8'
                            ); ?>
                        </span>

                        <span class="osk-status <?= $enabled
                            ? 'osk-status-success'
                            : 'osk-status-warning'; ?>">
                            <?= $enabled
                                ? Text::_('JENABLED')
                                : Text::_('JDISABLED'); ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

        </div>

    </section>

    <section class="osk-panel">

        <div class="osk-panel-header">
            <h2><?= Text::_('COM_OSKARAZSUITE_USEFUL_LINKS'); ?></h2>
        </div>

        <div class="osk-panel-body">

            <div class="osk-link-actions">

                <a
                    href="https://github.com/oskaraz71/oskaraz-suite/blob/main/README.md"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="osk-button osk-button-secondary"
                >
                    README
                </a>

                <a
                    href="https://github.com/oskaraz71/oskaraz-suite"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="osk-button osk-button-secondary"
                >
                    GitHub
                </a>

                <a
                    href="https://oskaraz.lt"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="osk-button osk-button-secondary"
                >
                    oskaraz.lt
                </a>

                <a
                    href="https://sprendimokodas.lt"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="osk-button osk-button-secondary"
                >
                    sprendimokodas.lt
                </a>

            </div>

        </div>

    </section>

</div>