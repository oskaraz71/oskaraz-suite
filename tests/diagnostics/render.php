<?php
declare(strict_types=1);
namespace Joomla\CMS\HTML { class HTMLHelper { public static function _($key): string {return '<input type="hidden" name="test-token" value="1">';} } }
namespace Joomla\CMS\Router { class Route { public static function _($url): string { return htmlspecialchars($url, ENT_QUOTES); } } }
namespace Joomla\CMS\Uri { class Uri { public static function root(): string { return './'; } } }
namespace {
define('_JEXEC', 1);
$output = $argv[1];
$component = dirname(__DIR__, 2) . '/packages/component/com_oskarazdiagnostics';
require $component . '/admin/src/Service/MetadataAnalyzer.php';
$row = ['id' => 7, 'name' => 'Vilniaus skyriaus veikla', 'title' => '', 'description' => '', 'version' => 'test', 'suggestion' => 'Skyriaus susirinkimų informacija ir viešos veiklos aprašymai.', 'can_edit' => true, 'editor' => 'index.php'];
$data = ['root' => 'https://example.com/', 'source' => 'article', 'search' => '', 'page' => 0, 'listing' => ['rows' => [$row], 'more' => false], 'edit' => $row, 'history' => [], 'reports' => [], 'environment' => ['PHP' => '8.3'], 'robots' => "User-agent: *\nSitemap: https://example.com/map.xml", 'candidates' => ['https://example.com/component/osmap/?view=xml&id=1&format=xml'], 'sitemap' => ['source' => 'https://example.com/map.xml', 'type' => 'urlset', 'count' => 2, 'duplicates' => 0, 'checked_at' => '2026-11-17', 'urls' => ['https://example.com/', 'https://example.com/contact']], 'report' => (new \Oskaraz\Component\OskarazDiagnostics\Administrator\Service\MetadataAnalyzer())->analyze('<html lang="lt"><head><title>Veikla</title></head><body><h1>Veikla</h1></body></html>', 'https://example.com/')];
foreach (['audit', 'metadata', 'history', 'environment'] as $tab) {
    $data['tab'] = $tab;
    $view = new class($data) {
        public function __construct(public array $data) {}
        public function render($path): void { require $path; }
    };
    ob_start();
    echo '<!doctype html><html lang="lt"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="media/com_oskarazdiagnostics/css/admin.css"><style>body{margin:0;padding:20px;background:#eef2f8}</style><script>window.Joomla={getOptions:()=>({token:"test-token"})};</script><script defer src="media/com_oskarazdiagnostics/js/admin.js"></script></head><body>';
    $view->render($component . '/admin/tmpl/dashboard/default.php');
    echo '</body></html>';
    file_put_contents($output . '/' . $tab . '.html', ob_get_clean());
}
}
