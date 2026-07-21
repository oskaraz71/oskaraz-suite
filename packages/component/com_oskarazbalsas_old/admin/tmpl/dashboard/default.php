<?php
defined('_JEXEC') or die;
use Joomla\CMS\Router\Route;
?>
<div class="osk-ebalsas">
    <header class="osk-ebalsas__header">
        <div>
            <div class="osk-ebalsas__eyebrow">OSKARAZ SUITE</div>
            <h1>eBalsas</h1>
            <p>Elektroninių balsavimų, apklausų ir rinkimų valdymo sistema.</p>
        </div>
        <div class="osk-ebalsas__version">v0.2.0</div>
    </header>

    <section class="osk-ebalsas__grid">
        <article class="osk-ebalsas__card"><span>Aktyvūs balsavimai</span><strong>0</strong></article>
        <article class="osk-ebalsas__card"><span>Suplanuoti</span><strong>0</strong></article>
        <article class="osk-ebalsas__card"><span>Baigti</span><strong>0</strong></article>
        <article class="osk-ebalsas__card"><span>Balsuotojai</span><strong>0</strong></article>
    </section>

    <section class="osk-ebalsas__panel">
        <h2>Balsavimų valdymas</h2>
        <p>Kurkite apklausas, balsavimus ir rinkimus bei nustatykite atsakymų variantus.</p>
        <a class="btn btn-primary" href="<?= Route::_('index.php?option=com_oskarazebalsas&view=votes'); ?>">Atidaryti balsavimus</a>
        <a class="btn btn-outline-primary" href="<?= Route::_('index.php?option=com_oskarazebalsas&task=vote.add'); ?>">Naujas balsavimas</a>
    </section>
</div>
