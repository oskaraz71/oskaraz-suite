<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$pageTitle = $pageTitle ?? Text::_('COM_OSKARAZBALSAS');
$pageSubtitle = $pageSubtitle ?? Text::_('COM_OSKARAZBALSAS_PRODUCT_SUBTITLE');
$logo = Uri::root() . 'media/com_oskarazbalsas/images/logo.svg';

$extension = ExtensionHelper::getExtensionRecord('com_oskarazbalsas', 'component');
$manifest = $extension ? json_decode((string) $extension->manifest_cache, true) : [];
$componentVersion = (string) ($manifest['version'] ?? '0.0.0');
$suite = ExtensionHelper::getExtensionRecord('com_oskarazsuite', 'component');
?>
<div class="ob-app">
  <header class="ob-header">
    <div class="ob-brand">
      <img class="ob-brand__logo" src="<?= htmlspecialchars($logo, ENT_QUOTES, 'UTF-8'); ?>" alt="oBalsas">
      <div class="ob-brand__copy">
        <span class="ob-brand__suite">OSKARAZ SUITE</span>
        <strong class="ob-brand__title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></strong>
        <span class="ob-brand__subtitle"><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    </div>
    <nav class="ob-header__nav" aria-label="<?= Text::_('COM_OSKARAZBALSAS_COMPONENT_NAVIGATION'); ?>">
      <a class="ob-chip" href="<?= Route::_('index.php?option=com_oskarazbalsas'); ?>"><?= Text::_('COM_OSKARAZBALSAS_SUBMENU_DASHBOARD'); ?></a>
      <a class="ob-chip" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=votes'); ?>"><?= Text::_('COM_OSKARAZBALSAS_SUBMENU_VOTES'); ?></a>
      <a class="ob-chip" href="<?= Route::_('index.php?option=com_oskarazbalsas&view=candidates'); ?>"><?= Text::_('COM_OSKARAZBALSAS_SUBMENU_CANDIDATES'); ?></a>
      <?php if ($suite) : ?><a class="ob-chip" href="<?= Route::_('index.php?option=com_oskarazsuite'); ?>">Oskaraz Suite</a><?php endif; ?>
      <span class="ob-version">v<?= htmlspecialchars($componentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
    </nav>
  </header>
  <main class="ob-main">
