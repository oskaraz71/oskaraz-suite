<?php
/**
 * @package     Oskaraz Suite
 */

defined('_JEXEC') or die;

use Oskaraz\Component\OskarazSuite\Administrator\Helper\DashboardHelper;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;

$modules = ModuleRegistry::getModules();
?>

<div class="osk-topbar">

    <div class="osk-brand">

        <img
            src="../media/com_oskarazsuite/images/logo.png"
            alt="Oskaraz Suite"
            class="osk-brand-logo">

        <div>

            <div class="osk-brand-title">
                OSKARAZ SUITE
            </div>

            <div class="osk-brand-subtitle">
                Sprendimo Kodas
            </div>

        </div>

    </div>

    <div class="osk-top-actions">

        <span class="osk-badge">
            v<?= htmlspecialchars($this->environment['component_version']); ?>
        </span>

        <span class="osk-badge">
            Joomla <?= htmlspecialchars($this->environment['joomla']); ?>
        </span>

        <a href="#" class="osk-button">⚙ Parinktys</a>

        <a href="#" class="osk-button">❓ Pagalba</a>

        <a href="#" class="osk-button">⚙ Nustatymai</a>

    </div>

</div>

<div class="oskaraz-dashboard">
    <div class="osk-hero">

    <div class="osk-hero-left">

        <img
            src="../media/com_oskarazsuite/images/logo.png"
            alt="Oskaraz Suite"
            class="osk-hero-logo">

        <div>

            <h2>Sveiki atvykę į Oskaraz Suite</h2>

            <p class="osk-hero-text">
                Centralizuotas Joomla plėtinių valdymo centras.
            </p>

        </div>

    </div>

    <div class="osk-hero-right">

        <div class="osk-stat">
            <div class="osk-stat-value"><?= count($modules); ?></div>
            <div class="osk-stat-label">Moduliai</div>
        </div>

        <div class="osk-stat">
            <div class="osk-stat-value"><?= htmlspecialchars($this->environment['joomla']); ?></div>
            <div class="osk-stat-label">Joomla</div>
        </div>

        <div class="osk-stat">
            <div class="osk-stat-value"><?= htmlspecialchars($this->environment['php']); ?></div>
            <div class="osk-stat-label">PHP</div>
        </div>

        <div class="osk-stat">
            <div class="osk-stat-value"><?= htmlspecialchars($this->environment['component_version']); ?></div>
            <div class="osk-stat-label">Versija</div>
        </div>

    </div>

</div>

    <div class="osk-grid">

        <?php foreach ($modules as $module) : ?>

            <?php

            if ($module['type'] === 'plugin')
            {
                $extension = DashboardHelper::getExtension(
                    'plugin',
                    $module['folder'],
                    $module['element']
                );
            }
            else
            {
                $extension = DashboardHelper::getComponent(
                    $module['element']
                );
            }

            ?>

            <div class="osk-card">

                <h3 class="osk-card-title">
    <?= htmlspecialchars($module['title']); ?>
</h3>

                <p class="osk-card-description">
    <?= htmlspecialchars($module['description']); ?>
</p>
<div class="osk-card-status">

    <?php if (DashboardHelper::isEnabled($extension)) : ?>

        <span class="osk-status osk-status-ok">🟢 Įjungtas</span>

    <?php else : ?>

        <span class="osk-status osk-status-error">🔴 Neįdiegtas</span>

    <?php endif; ?>

</div>

               <div class="osk-card-version">
    v<?= DashboardHelper::getVersion($extension); ?>
</div>
            </div>

        <?php endforeach; ?>

    </div>

</div>