<?php
/**
 * @package     Oskaraz Suite
 * @subpackage  com_oskarazsuite
 * @version     0.2.0
 * @author      Oskaraz.lt
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

$app = Factory::getApplication();

if (!$app->isClient('administrator')) {
    return;
}

$document = Factory::getDocument();
$document->setTitle(Text::_('COM_OSKARAZSUITE_TITLE'));

function oskarazSuiteEsc(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function oskarazSuiteGetExtension(string $type, string $folder, string $element): ?object
{
    $db = Factory::getDbo();
    $query = $db->getQuery(true)
        ->select($db->quoteName(['extension_id', 'name', 'type', 'folder', 'element', 'enabled', 'manifest_cache', 'params']))
        ->from($db->quoteName('#__extensions'))
        ->where($db->quoteName('type') . ' = ' . $db->quote($type))
        ->where($db->quoteName('folder') . ' = ' . $db->quote($folder))
        ->where($db->quoteName('element') . ' = ' . $db->quote($element));

    try {
        $db->setQuery($query);
        $row = $db->loadObject();
    } catch (Throwable $e) {
        return null;
    }

    return $row ?: null;
}

function oskarazSuiteFindExtensions(string $needle): array
{
    $db = Factory::getDbo();
    $like = '%' . $db->escape($needle, true) . '%';
    $query = $db->getQuery(true)
        ->select($db->quoteName(['extension_id', 'name', 'type', 'folder', 'element', 'enabled', 'manifest_cache']))
        ->from($db->quoteName('#__extensions'))
        ->where('LOWER(' . $db->quoteName('name') . ') LIKE LOWER(' . $db->quote($like, false) . ') OR LOWER(' . $db->quoteName('element') . ') LIKE LOWER(' . $db->quote($like, false) . ')')
        ->order($db->quoteName('name') . ' ASC');

    try {
        $db->setQuery($query);
        return $db->loadObjectList() ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function oskarazSuiteManifestVersion(?object $extension): string
{
    if (!$extension || empty($extension->manifest_cache)) {
        return '—';
    }

    $manifest = json_decode((string) $extension->manifest_cache, true);

    return is_array($manifest) && !empty($manifest['version']) ? oskarazSuiteEsc((string) $manifest['version']) : '—';
}

function oskarazSuiteStatusBadge(?object $extension): string
{
    if (!$extension) {
        return '<span class="badge bg-secondary">Neįdiegtas</span>';
    }

    return ((int) $extension->enabled === 1)
        ? '<span class="badge bg-success">Įjungtas</span>'
        : '<span class="badge bg-warning text-dark">Išjungtas</span>';
}

function oskarazSuiteOk(bool $ok, string $okText = 'OK', string $badText = 'Reikia dėmesio'): string
{
    return $ok
        ? '<span class="badge bg-success">' . oskarazSuiteEsc($okText) . '</span>'
        : '<span class="badge bg-warning text-dark">' . oskarazSuiteEsc($badText) . '</span>';
}

function oskarazSuitePluginLink(?object $extension, string $label = 'Atidaryti'): string
{
    if (!$extension) {
        return '<span class="text-muted">—</span>';
    }

    return '<a class="btn btn-primary btn-sm" href="' . Route::_('index.php?option=com_plugins&view=plugin&layout=edit&extension_id=' . (int) $extension->extension_id) . '">' . oskarazSuiteEsc($label) . '</a>';
}

function oskarazSuiteParams(?object $extension): array
{
    if (!$extension || empty($extension->params)) {
        return [];
    }

    $params = json_decode((string) $extension->params, true);
    return is_array($params) ? $params : [];
}

$ogPlugin = oskarazSuiteGetExtension('plugin', 'system', 'oskarazopengraph');
$ogFixPlugin = oskarazSuiteGetExtension('plugin', 'system', 'ogimagefix');
$phocaExtensions = array_values(array_filter(oskarazSuiteFindExtensions('phoca'), static function ($extension) {
    return stripos((string) $extension->name, 'open graph') !== false || stripos((string) $extension->element, 'opengraph') !== false;
}));
$helixPlugin = oskarazSuiteGetExtension('plugin', 'system', 'helixultimate');

$ogVersion = oskarazSuiteManifestVersion($ogPlugin);
$ogParams = oskarazSuiteParams($ogPlugin);
$joomlaVersion = defined('JVERSION') ? JVERSION : '—';
$phpVersion = PHP_VERSION;
$siteUrl = rtrim(Uri::root(), '/');
$facebookDebugger = 'https://developers.facebook.com/tools/debug/?q=' . rawurlencode($siteUrl . '/');
$phocaEnabled = false;
foreach ($phocaExtensions as $extension) {
    if ((int) $extension->enabled === 1) {
        $phocaEnabled = true;
        break;
    }
}

HTMLHelper::_('bootstrap.framework');
?>
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="p-4 mb-4 bg-light rounded-3 border">
                <h1 class="mb-2">Oskaraz Suite</h1>
                <p class="lead mb-0">Centrinis Joomla įrankių valdymo skydas. Open Graph modulis užbaigiamas; kitas etapas – Security modulis.</p>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-4 col-md-6">
            <div class="card h-100 border-success">
                <div class="card-header fw-bold">System - Oskaraz Open Graph</div>
                <div class="card-body">
                    <p class="mb-2"><strong>Statusas:</strong> <?php echo oskarazSuiteStatusBadge($ogPlugin); ?></p>
                    <p class="mb-2"><strong>Versija:</strong> <?php echo $ogVersion; ?></p>
                    <p class="mb-2"><strong>Phoca priklausomybė:</strong> <?php echo oskarazSuiteOk(!$phocaEnabled, 'Nėra', 'Phoca dar įjungta'); ?></p>
                    <p class="mb-3"><strong>Paskirtis:</strong> Open Graph, Twitter Cards, canonical, Joomla 6 <code>#joomlaImage://</code> taisymas.</p>
                    <?php echo oskarazSuitePluginLink($ogPlugin, 'Atidaryti OG pluginą'); ?>
                    <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="<?php echo oskarazSuiteEsc($facebookDebugger); ?>">Facebook Debugger</a>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="card h-100">
                <div class="card-header fw-bold">OG konfigūracija</div>
                <div class="card-body">
                    <p class="mb-2"><strong>Replace Existing:</strong> <?php echo oskarazSuiteOk((int) ($ogParams['replace_existing'] ?? 1) === 1, 'Įjungta', 'Išjungta'); ?></p>
                    <p class="mb-2"><strong>Twitter Cards:</strong> <?php echo oskarazSuiteOk((int) ($ogParams['enable_twitter'] ?? 1) === 1, 'Įjungta', 'Išjungta'); ?></p>
                    <p class="mb-2"><strong>Canonical:</strong> <?php echo oskarazSuiteOk((int) ($ogParams['enable_canonical'] ?? 1) === 1, 'Įjungta', 'Išjungta'); ?></p>
                    <p class="mb-2"><strong>Force HTTPS:</strong> <?php echo oskarazSuiteOk((int) ($ogParams['force_https'] ?? 1) === 1, 'Įjungta', 'Išjungta'); ?></p>
                    <p class="mb-0"><strong>Default image:</strong> <?php echo !empty($ogParams['default_image']) ? oskarazSuiteEsc((string) $ogParams['default_image']) : '<span class="text-muted">Nenustatytas</span>'; ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-12">
            <div class="card h-100">
                <div class="card-header fw-bold">Aplinka</div>
                <div class="card-body">
                    <p class="mb-2"><strong>Joomla:</strong> <?php echo oskarazSuiteEsc($joomlaVersion); ?></p>
                    <p class="mb-2"><strong>PHP:</strong> <?php echo oskarazSuiteEsc($phpVersion); ?></p>
                    <p class="mb-2"><strong>Komponentas:</strong> 0.3.0</p>
                    <p class="mb-0"><strong>Svetainė:</strong> <a target="_blank" rel="noopener" href="<?php echo oskarazSuiteEsc($siteUrl); ?>"><?php echo oskarazSuiteEsc($siteUrl); ?></a></p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Senų OG įskiepių kontrolė</div>
                <div class="card-body">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Įskiepis</th><th>Statusas</th><th>Versija</th><th></th></tr></thead>
                        <tbody>
                            <tr>
                                <td>System - OG Image Fix</td>
                                <td><?php echo oskarazSuiteStatusBadge($ogFixPlugin); ?></td>
                                <td><?php echo oskarazSuiteManifestVersion($ogFixPlugin); ?></td>
                                <td><?php echo oskarazSuitePluginLink($ogFixPlugin, 'Atidaryti'); ?></td>
                            </tr>
                            <tr>
                                <td>System - Helix Ultimate</td>
                                <td><?php echo oskarazSuiteStatusBadge($helixPlugin); ?></td>
                                <td><?php echo oskarazSuiteManifestVersion($helixPlugin); ?></td>
                                <td><?php echo oskarazSuitePluginLink($helixPlugin, 'Atidaryti'); ?></td>
                            </tr>
                            <?php if (!$phocaExtensions) : ?>
                                <tr><td>Phoca Open Graph</td><td colspan="3"><span class="badge bg-success">Nerasta aktyvių Phoca OG įskiepių</span></td></tr>
                            <?php else : ?>
                                <?php foreach ($phocaExtensions as $extension) : ?>
                                    <tr>
                                        <td><?php echo oskarazSuiteEsc((string) $extension->name); ?></td>
                                        <td><?php echo oskarazSuiteStatusBadge($extension); ?></td>
                                        <td><?php echo oskarazSuiteManifestVersion($extension); ?></td>
                                        <td><?php echo oskarazSuitePluginLink($extension, 'Atidaryti'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                    <p class="small text-muted mb-0">Kai Oskaraz Open Graph veikia stabiliai, seną OG Image Fix galima išjungti, o Phoca Open Graph laikyti išjungtą.</p>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-bold">Tolimesnis planas</div>
                <div class="card-body">
                    <ol class="mb-0">
                        <li><strong>Security v0.3:</strong> galutinė OG stabilizacija, dublių kontrolė ir Facebook parengtis.</li>
                        <li><strong>Security v0.3:</strong> admin vartotojų ir konfigūracijos kontrolė.</li>
                        <li><strong>Security v0.3:</strong> admin vartotojų ir konfigūracijos kontrolė.</li>
                        <li><strong>Security v0.3:</strong> admin vartotojų ir konfigūracijos kontrolė.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
