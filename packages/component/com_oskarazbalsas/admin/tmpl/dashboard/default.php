<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */
defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$logo = Uri::root() . 'media/com_oskarazbalsas/images/logo.svg';
$icon = Uri::root() . 'media/com_oskarazbalsas/images/obalsas.svg';
?>
<div class="osk-obalsas">
    <header class="osk-obalsas__topbar">
        <div class="osk-obalsas__brand">
            <img src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="Oskaraz" class="osk-obalsas__logo">
            <div>
                <div class="osk-obalsas__suite">OSKARAZ SUITE</div>
                <div class="osk-obalsas__title">Oskaraz Balsas</div>
                <div class="osk-obalsas__subtitle">Elektroninių balsavimų, apklausų ir rinkimų sistema</div>
            </div>
        </div>
        <div class="osk-obalsas__version">v0.1.0</div>
    </header>

    <section class="osk-obalsas__hero">
        <img src="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8'); ?>" alt="" aria-hidden="true" class="osk-obalsas__product-icon">
        <div>
            <h1>oBalsas</h1>
            <p>Oskaraz Balsas – savarankiškas Oskaraz Suite produktas.</p>
        </div>
    </section>

    <section class="osk-obalsas__grid">
        <article class="osk-obalsas__card"><span>Aktyvūs balsavimai</span><strong>0</strong></article>
        <article class="osk-obalsas__card"><span>Suplanuoti</span><strong>0</strong></article>
        <article class="osk-obalsas__card"><span>Baigti</span><strong>0</strong></article>
        <article class="osk-obalsas__card"><span>Balsuotojai</span><strong>0</strong></article>
    </section>

    <section class="osk-obalsas__panel">
        <h2>Balsavimų valdymas</h2>
        <p>Kurkite apklausas, balsavimus ir rinkimus.</p>
        <div class="osk-obalsas__actions">
            <a class="btn btn-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=votes'); ?>">Atidaryti balsavimus</a>
            <a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_oskarazbalsas&task=vote.add'); ?>">Naujas balsavimas</a>
        </div>
    </section>
</div>
