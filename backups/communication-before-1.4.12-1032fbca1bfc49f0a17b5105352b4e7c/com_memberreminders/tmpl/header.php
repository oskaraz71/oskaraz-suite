<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$extension = ExtensionHelper::getExtensionRecord('com_memberreminders', 'component');
$manifest = $extension ? json_decode((string) $extension->manifest_cache, true) : [];
$componentVersion = (string) ($manifest['version'] ?? '1.4.7');
$logo = Uri::root() . 'media/com_memberreminders/images/communication.svg';
$suite = ExtensionHelper::getExtensionRecord('com_oskarazsuite', 'component');
?>
<header class="ok-suite-header">
    <div class="ok-suite-brand">
        <img class="ok-suite-logo" src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="oKomunikacija">
        <div class="ok-suite-copy">
            <span class="ok-suite-name"><?= Text::_('COM_MEMBERREMINDERS_SUITE'); ?></span>
            <strong class="ok-suite-title"><?= Text::_('COM_MEMBERREMINDERS_TITLE'); ?></strong>
            <span class="ok-suite-subtitle"><?= Text::_('COM_MEMBERREMINDERS_PRODUCT_SUBTITLE'); ?></span>
        </div>
    </div>
    <nav class="ok-suite-nav" aria-label="<?= Text::_('COM_MEMBERREMINDERS_TITLE'); ?>">
        <a class="ok-suite-chip" href="<?= Route::_('index.php?option=com_memberreminders&tab=send'); ?>"><?= Text::_('COM_MEMBERREMINDERS_SEND'); ?></a>
        <a class="ok-suite-chip" href="<?= Route::_('index.php?option=com_memberreminders&tab=history'); ?>"><?= Text::_('COM_MEMBERREMINDERS_HISTORY'); ?></a>
        <a class="ok-suite-chip" href="<?= Route::_('index.php?option=com_memberreminders&tab=templates'); ?>"><?= Text::_('COM_MEMBERREMINDERS_TEMPLATES'); ?></a>
        <a class="ok-suite-chip" href="<?= Route::_('index.php?option=com_memberreminders&tab=settings'); ?>"><?= Text::_('COM_MEMBERREMINDERS_SETTINGS'); ?></a>
        <?php if ($suite) : ?><a class="ok-suite-chip" href="<?= Route::_('index.php?option=com_oskarazsuite'); ?>">Oskaraz Suite</a><?php endif; ?>
        <span class="ok-suite-version" title="<?= Text::_('COM_MEMBERREMINDERS_VERSION'); ?>">v<?= htmlspecialchars($componentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
    </nav>
</header>
