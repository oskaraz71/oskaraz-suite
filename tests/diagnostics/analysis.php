<?php
declare(strict_types=1);
define('_JEXEC', 1);
$source = dirname(__DIR__, 2) . '/packages/component/com_oskarazdiagnostics/admin/src/Service/';
foreach (['MetadataAnalyzer', 'PublicFetcher', 'SitemapInspector'] as $class) {
    require $source . $class . '.php';
}
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\MetadataAnalyzer;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\PublicFetcher;
use Oskaraz\Component\OskarazDiagnostics\Administrator\Service\SitemapInspector;
function check(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
    echo 'PASS: ' . $message . PHP_EOL;
}
$analyzer = new MetadataAnalyzer();
$html = '<!doctype html><html lang="lt"><head><title>Vilniaus skyrius</title><meta name="description" content="Aprašymas"><meta name="robots" content="index,follow"><meta property="og:title" content="Pavadinimas"><link rel="canonical" href="https://example.com/"><script type="application/ld+json">{"@type":"Organization"}</script></head><body><h1>Veikla</h1><meta name="description" content="not in head"></body></html>';
$report = $analyzer->analyze($html, 'https://example.com/');
check($report['titles'] === ['Vilniaus skyrius'], 'UTF-8 title preserved');
check($report['meta']['description'] === ['Aprašymas'], 'Only head metadata considered');
check($report['language'] === 'lt' && count($report['jsonld']) === 1, 'Language and JSON-LD extracted');
check(!$report['noindex_detected'], 'Index is not mistaken for noindex');
$report = $analyzer->analyze(str_replace('</head>', '<title>Duplicate</title><script type="application/ld+json">{bad}</script></head>', $html), 'https://example.com/', ['x-robots-tag' => ['noindex']]);
check($report['noindex_detected'], 'HTTP noindex detected');
check(count(array_filter($report['findings'], fn($f) => $f['field'] === 'title' && $f['level'] === 'warning')) === 1, 'Duplicate title reported');
check(count(array_filter($report['findings'], fn($f) => $f['field'] === 'JSON-LD')) === 1, 'Broken JSON-LD reported');
check(count(array_filter($report['findings'], fn($f) => $f['field'] === 'robots' && $f['level'] === 'warning')) === 1, 'Conflicting robots sources reported');
check($analyzer->analyze('<html><head></head></html>', 'https://example.com/')['language'] === '', 'Missing language handled');
$candidates = SitemapInspector::discover("User-agent: *\n Sitemap: https://example.com/component/osmap/?view=xml&id=1&format=xml\n", 'https://example.com/');
check(str_contains($candidates[0], 'component/osmap'), 'Dynamic sitemap discovered from robots.txt');
$map = SitemapInspector::parse('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>https://example.com/?x=1&amp;y=2</loc></url><url><loc>https://example.com/?x=1&amp;y=2</loc></url></urlset>');
check($map['count'] === 2 && $map['duplicates'] === 1 && str_contains($map['urls'][0], '&y=2'), 'XML entities and duplicate URLs handled');
check(SitemapInspector::parse('<sitemapindex><sitemap><loc>https://example.com/map.xml</loc></sitemap></sitemapindex>')['type'] === 'sitemapindex', 'Sitemap index distinguished from pages');
foreach (['<html>login</html>', '<!DOCTYPE x [<!ENTITY x SYSTEM "file:///etc/passwd">]><urlset/>', 'broken'] as $bad) {
    try { SitemapInspector::parse($bad); throw new LogicException('Invalid XML accepted'); }
    catch (RuntimeException $e) { check(true, 'Invalid or unsafe sitemap rejected'); }
}
$fetcher = new PublicFetcher('https://example.com/');
check($fetcher->validate('https://example.com/page')['host'] === 'example.com', 'Same-origin public URL allowed');
foreach (['http://example.com/', 'https://evil.test/', 'https://example.com@evil.test/', 'https://example.com:444/', 'https://example.com/administrator/index.php', 'https://example.com/%61dministrator/', 'https://example.com/a/../private', 'file:///tmp/a'] as $bad) {
    try { $fetcher->validate($bad); throw new LogicException('Unsafe URL accepted: ' . $bad); }
    catch (RuntimeException $e) { check(true, 'Unsafe URL rejected: ' . $bad); }
}
check($fetcher->absolute('?page=2', 'https://example.com/news') === 'https://example.com/news?page=2', 'Query-only redirects resolved');
check($fetcher->absolute('//evil.test/', 'https://example.com/') === 'https://evil.test/', 'Protocol-relative redirects resolved before validation');
echo "All analysis tests passed.\n";
