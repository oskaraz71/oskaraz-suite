<?php
declare(strict_types=1);

namespace Oskaraz\Component\OskarazDiagnostics\Administrator\Service;

defined('_JEXEC') or die;

/** Parses the rendered head, never assumes that an empty Joomla field means a missing tag. */
final class MetadataAnalyzer
{
    public function analyze(string $html, string $url, array $headers = [], int $status = 200): array
    {
        $previous = libxml_use_internal_errors(true);
        $dom = new \DOMDocument();
        try {
            $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $xpath = new \DOMXPath($dom);
        $meta = [];
        foreach ($xpath->query('//head/meta') as $node) {
            $key = strtolower(trim($node->getAttribute('name') ?: $node->getAttribute('property')));
            if ($key !== '') {
                $meta[$key][] = trim($node->getAttribute('content'));
            }
        }
        $titles = [];
        foreach ($xpath->query('//head/title') as $node) {
            $titles[] = trim($node->textContent);
        }
        $canonical = [];
        $languages = [];
        foreach ($xpath->query('//head/link') as $node) {
            $rels = preg_split('/\s+/', strtolower($node->getAttribute('rel')));
            if (in_array('canonical', $rels, true)) {
                $canonical[] = $node->getAttribute('href');
            }
            if (in_array('alternate', $rels, true) && $node->hasAttribute('hreflang')) {
                $languages[] = ['language' => $node->getAttribute('hreflang'), 'url' => $node->getAttribute('href')];
            }
        }
        $findings = [];
        $add = static function (string $level, string $field, string $message) use (&$findings): void {
            $findings[] = compact('level', 'field', 'message');
        };
        if ($status !== 200) {
            $add('warning', 'HTTP', 'Galutinis HTTP atsakas: ' . $status . '.');
        }
        foreach (['title' => $titles, 'description' => $meta['description'] ?? [], 'canonical' => $canonical] as $key => $values) {
            if (!$values || trim(implode('', $values)) === '') {
                $add('warning', $key, 'Trūksta arba tuščia reikšmė. Patikrinkite puslapio paskirtį ir nustatymus.');
            } elseif (count($values) > 1) {
                $add('warning', $key, 'Puslapyje yra kelios šio lauko žymos.');
            }
        }
        foreach (['og:title', 'og:description', 'og:image', 'og:url', 'twitter:card'] as $key) {
            if (empty($meta[$key][0])) {
                $add('info', $key, 'Nepateikta dalijimosi žyma; tai nėra indeksavimo draudimas.');
            }
        }
        foreach ($meta as $key => $values) {
            if (count($values) > 1 && $key !== 'description') {
                $add('warning', $key, 'Pasikartojanti žyma: peržiūrėkite, ar reikšmės neprieštarauja.');
            }
        }
        $robots = array_merge($meta['robots'] ?? [], $meta['googlebot'] ?? [], $headers['x-robots-tag'] ?? []);
        $directives = strtolower(implode(', ', $robots));
        $tokens = preg_split('/[\s,:;]+/', $directives);
        $noindex = in_array('noindex', $tokens, true) || in_array('none', $tokens, true);
        if ($noindex) {
            $add('info', 'robots', 'Rasta noindex / none. Patikrinkite, ar šį puslapį numatyta neindeksuoti.');
        }
        if ($noindex && in_array('index', $tokens, true)) {
            $add('warning', 'robots', 'Rastos ir index, ir noindex direktyvos. Patikrinkite jų šaltinį bei robotų aprėptį.');
        }
        $lang = $dom->documentElement?->getAttribute('lang') ?? '';
        if ($lang === '') {
            $add('warning', 'lang', 'HTML elemente nenurodyta puslapio kalba.');
        }
        $schemas = [];
        foreach ($xpath->query('//script[@type="application/ld+json"]') as $node) {
            try {
                $data = json_decode($node->textContent, true, 64, JSON_THROW_ON_ERROR);
                $schemas[] = $data;
                if (!is_array($data)) {
                    $add('warning', 'JSON-LD', 'JSON-LD turi būti objektas arba masyvas.');
                }
            } catch (\JsonException) {
                $add('warning', 'JSON-LD', 'Netaisyklinga JSON-LD sintaksė.');
            }
        }
        $h1 = [];
        foreach ($xpath->query('//h1') as $node) {
            $h1[] = trim($node->textContent);
        }
        if (!$h1) {
            $add('info', 'H1', 'Nerasta H1 antraštė. Įvertinkite puslapio struktūrą.');
        }
        return [
            'url' => $url, 'status' => $status, 'checked_at' => gmdate('c'),
            'titles' => $titles, 'meta' => $meta, 'canonical' => $canonical,
            'language' => $lang, 'hreflang' => $languages, 'jsonld' => $schemas,
            'h1' => $h1, 'http_robots' => $headers['x-robots-tag'] ?? [],
            'noindex_detected' => $noindex, 'findings' => $findings,
            'scope' => 'HTML ir HTTP žymų patikra. Ne Google indekso ar išsami robots.txt taisyklių patikra. JSON-LD tikrinama sintaksė, ne visos Schema.org taisyklės.',
        ];
    }
}
