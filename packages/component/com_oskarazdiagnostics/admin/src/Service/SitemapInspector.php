<?php
declare(strict_types=1);

namespace Oskaraz\Component\OskarazDiagnostics\Administrator\Service;

defined('_JEXEC') or die;

final class SitemapInspector
{
    public static function discover(string $robots, string $root): array
    {
        preg_match_all('/^\s*Sitemap\s*:\s*(https?:\/\/[^\s#]+)/mi', $robots, $matches);
        return array_values(array_unique(array_merge($matches[1], [
            rtrim($root, '/') . '/sitemap.xml', rtrim($root, '/') . '/sitemap_index.xml',
        ])));
    }

    public static function parse(string $xml): array
    {
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $xml)) {
            throw new \RuntimeException('XML su DTD ar išoriniais objektais nepriimamas.');
        }
        $previous = libxml_use_internal_errors(true);
        try {
            $doc = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
            if ($doc === false || !in_array($doc->getName(), ['urlset', 'sitemapindex'], true)) {
                throw new \RuntimeException('Atsakas nėra tinkamas sitemap XML.');
            }
            $nodes = $doc->xpath('/*[local-name()="urlset"]/*[local-name()="url"]/*[local-name()="loc"] | /*[local-name()="sitemapindex"]/*[local-name()="sitemap"]/*[local-name()="loc"]');
            $urls = array_map(static fn($node): string => trim((string) $node), $nodes ?: []);
            return ['type' => $doc->getName(), 'count' => count($urls), 'duplicates' => count($urls) - count(array_unique($urls)), 'urls' => array_values(array_unique($urls))];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
