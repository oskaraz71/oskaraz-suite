<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\ExtensionHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$extension = ExtensionHelper::getExtensionRecord('com_memberreminders', 'component');
$manifest = $extension ? json_decode((string) $extension->manifest_cache, true) : [];
$registeredVersion = (string) ($manifest['version'] ?? '');
$xmlPath = dirname(__DIR__) . '/com_memberreminders.xml';
$xml = is_readable($xmlPath) ? @simplexml_load_file($xmlPath, 'SimpleXMLElement', LIBXML_NONET) : false;
$fileVersion = $xml === false ? '' : trim((string) $xml->version);
$componentVersion = $fileVersion ?: ($registeredVersion ?: '?');
$logo = Uri::root() . 'media/com_memberreminders/images/communication.svg';
$suite = ExtensionHelper::getExtensionRecord('com_oskarazsuite', 'component');
$activeTab = Joomla\CMS\Factory::getApplication()->input->getCmd('tab',
    Joomla\CMS\Factory::getApplication()->input->getCmd('view', 'send'));
if ($activeTab === 'reminders') { $activeTab = 'send'; }
?>
<div id="okomunikacija" class="okomunikacija">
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
        <a class="ok-suite-chip" <?= $activeTab === 'send' ? 'aria-current="page"' : ''; ?> href="<?= Route::_('index.php?option=com_memberreminders&tab=send'); ?>"><?= Text::_('COM_MEMBERREMINDERS_SEND'); ?></a>
        <a class="ok-suite-chip" <?= $activeTab === 'history' ? 'aria-current="page"' : ''; ?> href="<?= Route::_('index.php?option=com_memberreminders&tab=history'); ?>"><?= Text::_('COM_MEMBERREMINDERS_HISTORY'); ?></a>
        <a class="ok-suite-chip" <?= $activeTab === 'templates' ? 'aria-current="page"' : ''; ?> href="<?= Route::_('index.php?option=com_memberreminders&tab=templates'); ?>"><?= Text::_('COM_MEMBERREMINDERS_TEMPLATES'); ?></a>
        <a class="ok-suite-chip" <?= $activeTab === 'settings' ? 'aria-current="page"' : ''; ?> href="<?= Route::_('index.php?option=com_memberreminders&tab=settings'); ?>"><?= Text::_('COM_MEMBERREMINDERS_SETTINGS'); ?></a>
        <a class="ok-suite-chip" <?= $activeTab === 'scheduled' ? 'aria-current="page"' : ''; ?> href="<?= Route::_('index.php?option=com_memberreminders&tab=scheduled'); ?>">Kampanijos</a>
        <?php if ($suite) : ?><a class="ok-suite-chip" href="<?= Route::_('index.php?option=com_oskarazsuite'); ?>">Oskaraz Suite</a><?php endif; ?>
        <span class="ok-suite-version" title="<?= Text::_('COM_MEMBERREMINDERS_VERSION'); ?>">v<?= htmlspecialchars($componentVersion, ENT_QUOTES, 'UTF-8'); ?></span>
    </nav>
</header>
<?php if ($fileVersion === '' || $registeredVersion !== $fileVersion): ?>
<div class="alert alert-warning" role="alert">
    Versijų patikra · Komponento XML: <?= htmlspecialchars($fileVersion ?: 'nerastas', ENT_QUOTES, 'UTF-8') ?> ·
    „Joomla“ įrašas: <?= htmlspecialchars($registeredVersion ?: 'nerastas', ENT_QUOTES, 'UTF-8') ?>.
    Patikrinkite plėtinį „Joomla“ plėtinių tvarkytuvėje.
</div>
<?php endif; ?>
