<?php
/**
 * @package     Oskaraz Suite
 */

defined('_JEXEC') or die;

use Oskaraz\Component\OskarazSuite\Administrator\Helper\DashboardHelper;
use Oskaraz\Component\OskarazSuite\Administrator\Service\ModuleRegistry;

$modules = ModuleRegistry::getModules();
?>

<div class="oskaraz-dashboard">

    <div class="osk-header">

        <div class="osk-title">

            <img src="../media/com_oskarazsuite/images/logo.png" class="osk-logo" alt="Oskaraz Suite">

            <div>

                <h1>Oskaraz Suite</h1>

                <div class="osk-version">
                    Version 0.4.0
                </div>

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

                <h3><?= htmlspecialchars($module['title']) ?></h3>

                <p><?= htmlspecialchars($module['description']) ?></p>

                <p>

                    <strong>Status:</strong>

                    <?= DashboardHelper::isEnabled($extension)
                        ? '🟢 Enabled'
                        : '🔴 Not installed'; ?>

                </p>

                <p>

                    <strong>Version:</strong>

                    <?= DashboardHelper::getVersion($extension); ?>

                </p>

            </div>

        <?php endforeach; ?>

    </div>

</div>