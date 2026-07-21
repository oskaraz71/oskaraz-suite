<?php
/**
 * newsgrabber.php — Joomla 4/5 grabber per SQL (be JTable / be Application start)
 * Šaltinis: https://www.demokratai.lt/lt/naujienos (WordPress)
 *
 * HTTP testas (pakeisk domeną ir tokeną):
 *   https://demokratai.online/cli/newsgrabber.php?token=9je_RGGvZ9qyZp8l_CRA8i8LFTmnS5w0_UUriAREKU&dry=1
 *
 * CLI (cron):
 *   php cli/newsgrabber.php --source="https://www.demokratai.lt/lt/naujienos" --mode=both --category="Partijos informacija" --author_alias="demokratai.lt" --images=link --lang="lt-LT" --state=1 --max=20 --throttle=1.0 --dry=0
 */

/* ---------- SAUGA per HTTP ---------- */
const WEB_TOKEN = 'b8cd22fa54b7830db57c201c69bb21fb22c1378de3d784956c5550c624327c4b'; // <- tavo slaptas raktas

/* ---------- BOOTSTRAP ---------- */
@ini_set('display_errors', 1);
@ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!defined('_JEXEC')) define('_JEXEC', 1);
if (!defined('JPATH_ROOT')) define('JPATH_ROOT', dirname(__DIR__));

if (file_exists(JPATH_ROOT . '/defines.php')) {
    require_once JPATH_ROOT . '/defines.php';
}
if (!defined('JPATH_BASE')) define('JPATH_BASE', JPATH_ROOT);

require_once JPATH_ROOT . '/includes/defines.php';
require_once JPATH_ROOT . '/includes/framework.php';

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\CMS\Date\Date;

/* ---------- HTTP kontrolė ---------- */
if (php_sapi_name() !== 'cli') {
    if (WEB_TOKEN === '') {
        http_response_code(403);
        echo "[ERR] HTTP disabled\n";
        exit(1);
    }
    $provided = $_GET['token'] ?? '';
    if ($provided !== WEB_TOKEN) {
        http_response_code(403);
        echo "[ERR] Forbidden\n";
        exit(1);
    }
}

/* ---------- Parametrai ---------- */
if (php_sapi_name() === 'cli') {
    $opt = getopt('', [
        'source:','mode::','category::','lang::','state::',
        'author_id::','author_alias::','images::','max::','pages::','throttle::','dry::','force_update::',
    ]);
} else {
    $opt = [];
    foreach (['source','mode','category','lang','state','author_id','author_alias','images','max','pages','throttle','dry','force_update'] as $k) {
        if (isset($_GET[$k])) $opt[$k] = $_GET[$k];
    }
}
$sourceUrl     = $opt['source']        ?? 'https://www.demokratai.lt/lt/naujienos';
$mode          = strtolower($opt['mode'] ?? 'both'); // full|excerpt|both
$categoryTitle = $opt['category']      ?? 'Partijos informacija';
$lang          = $opt['lang']          ?? 'lt-LT';
$state         = (int)($opt['state']   ?? 1);
$authorAlias   = $opt['author_alias']  ?? 'demokratai.lt';
$maxItems      = max(1, (int)($opt['max'] ?? 60));
$pagesToScan   = max(1, min(10, (int)($opt['pages'] ?? 3)));
$throttle      = (float)($opt['throttle'] ?? 1.0);
$dryRun        = (int)($opt['dry']     ?? 0);
$forceUpdate    = (int)($opt['force_update'] ?? 0);

$start = new Date();
echo "[NewsGrabber] start " . $start->format('Y-m-d H:i:s') . PHP_EOL;

/* ---------- DB ---------- */
/** @var DatabaseDriver $db */
$container = Factory::getContainer();
$db = $container->get('DatabaseDriver');

/* ---------- Helpers ---------- */
const REMOTE_MIN_LENGTH = 300;

function http_get($url, $retries = 2, $sleep = 1.0) {
    $ua = 'NewsGrabber/1.6 (+https://demokratai.online)';
    for ($i = 0; $i <= $retries; $i++) {
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'header'  => "User-Agent: {$ua}\r\nAccept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8\r\n",
                'timeout' => 25,
            ],
            'ssl' => [
                'verify_peer'      => false,
                'verify_peer_name' => false,
            ],
        ]);
        $html = @file_get_contents($url, false, $ctx);
        if ($html !== false && strlen($html) > REMOTE_MIN_LENGTH) {
            return $html;
        }
        usleep((int)($sleep * 1_000_000));
    }
    return false;
}

function abs_url($base, $u) {
    $u = html_entity_decode(trim($u), ENT_QUOTES, 'UTF-8');
    if ($u === '') return '';
    if (strpos($u, 'http://') === 0 || strpos($u, 'https://') === 0) return $u;

    $p = parse_url($base);
    if (!$p) return $u;

    $root = $p['scheme'].'://'.$p['host'];
    if (!empty($p['port'])) $root .= ':'.$p['port'];

    if (strpos($u, '//') === 0) return $p['scheme'].':'.$u;
    if ($u[0] === '/') return $root.$u;

    $dir = rtrim($root . rtrim(dirname($p['path'] ?? '/'), '/'), '/');
    return $dir.'/'.$u;
}

function canon_url($u) {
    $u = trim($u);
    if (!$u) return '';
    $p = parse_url($u);
    if (!$p) return $u;

    $scheme = $p['scheme'] ?? 'https';
    $host   = $p['host']   ?? '';
    $path   = $p['path']   ?? '/';

    $path   = preg_replace('#/index\.(php|html)$#i', '/', $path);
    return strtolower($scheme . '://' . $host . rtrim($path, '/'));
}

function slugify($s) {
    $tmp = @iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$s);
    $tmp = strtolower(preg_replace('~[^a-z0-9\-]+~', '-', $tmp ?: $s));
    $tmp = trim($tmp, '-');
    return $tmp ?: substr(sha1($s), 0, 16);
}


/**
 * Ištraukia tikrą straipsnio publikavimo datą.
 *
 * Bendros WebPage / WebSite schemų datos ignoruojamos.
 */
function extract_publish_date($html) {
    // 1. article:published_time meta.
    $patterns = [
        '#<meta[^>]+(?:property|name)=["\']article:published_time["\'][^>]+content=["\']([^"\']+)["\']#si',
        '#<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']article:published_time["\']#si',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            $ts = strtotime(trim($m[1]));
            if ($ts !== false) {
                return (new Date($ts))->toSql();
            }
        }
    }

    // 2. <time datetime="...">.
    if (preg_match('#<time[^>]+datetime=["\']([^"\']+)["\']#si', $html, $m)) {
        $ts = strtotime(trim($m[1]));
        if ($ts !== false) {
            return (new Date($ts))->toSql();
        }
    }

    // 3. Article tipo JSON-LD. WebPage / WebSite datos nenaudojamos.
    if (preg_match_all(
        '#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#si',
        $html,
        $blocks
    )) {
        foreach ($blocks[1] as $jsonText) {
            $jsonText = html_entity_decode(
                trim($jsonText),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );

            $data = json_decode($jsonText, true);
            if (!is_array($data)) {
                continue;
            }

            $stack = [$data];

            while ($stack) {
                $node = array_pop($stack);
                if (!is_array($node)) {
                    continue;
                }

                $type  = $node['@type'] ?? null;
                $types = is_array($type) ? $type : [$type];

                $articleTypes = [
                    'Article',
                    'NewsArticle',
                    'BlogPosting',
                    'ReportageNewsArticle',
                    'AnalysisNewsArticle',
                    'OpinionNewsArticle',
                ];

                if (array_intersect($articleTypes, $types) && !empty($node['datePublished'])) {
                    $ts = strtotime((string) $node['datePublished']);
                    if ($ts !== false) {
                        return (new Date($ts))->toSql();
                    }
                }

                foreach ($node as $value) {
                    if (is_array($value)) {
                        $stack[] = $value;
                    }
                }
            }
        }
    }

    // 4. Matoma straipsnio data YYYY-MM-DD. Senesnes nei 2020 m. technines datas atmetame.
    $plainText = preg_replace('/\s+/u', ' ', strip_tags($html));

    if (preg_match_all(
        '#\b(20[0-3][0-9]-[01][0-9]-[0-3][0-9])\b#',
        $plainText,
        $matches
    )) {
        foreach ($matches[1] as $dateText) {
            $ts = strtotime($dateText);
            if ($ts !== false && (int) date('Y', $ts) >= 2020) {
                return (new Date($ts))->toSql();
            }
        }
    }

    return null;
}

/**
 * Ištraukia pagrindinį straipsnio paveikslėlį.
 */
function extract_primary_image($articleUrl, $html) {
    $patterns = [
        '#<meta[^>]+property=["\']og:image(?::secure_url)?["\'][^>]+content=["\']([^"\']+)["\']#si',
        '#<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image(?::secure_url)?["\']#si',
        '#<meta[^>]+name=["\']twitter:image(?::src)?["\'][^>]+content=["\']([^"\']+)["\']#si',
        '#<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']twitter:image(?::src)?["\']#si',
        '#<link[^>]+rel=["\']image_src["\'][^>]+href=["\']([^"\']+)["\']#si',
        '#background-image\s*:\s*url\(\s*["\']?([^"\')]+)#si',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $m)) {
            $url = abs_url($articleUrl, html_entity_decode(trim($m[1]), ENT_QUOTES, 'UTF-8'));

            if ($url !== '' && !str_contains($url, '/Assets/Web/img/share.png')) {
                return $url;
            }
        }
    }

    return null;
}

/**
 * Iš WP straipsnio HTML išrenkam turinį, paliekam bazinius tag’us, sutvarkom URL, IMG.
 * Grąžina: [ 'clean' => HTML, 'first_img' => url|null, 'intro_html' => HTML ]
 */
function extract_article($articleUrl, $html) {
    libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $htmlUtf = $html;
    if (stripos($html, '<meta charset=') === false) {
        $htmlUtf = '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">'.$html;
    }
    $dom->loadHTML($htmlUtf);
    $xp = new DOMXPath($dom);

    // Naujos svetainės turinio blokai + senos versijos fallback'ai.
    $queries = [
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' article-content ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' news-content ')]",
        "//*[contains(concat(' ', normalize-space(@class), ' '), ' entry-content ')]",
        "//main//article",
        "//article",
        "//main",
    ];

    $nodes = null;
    foreach ($queries as $query) {
        $candidate = $xp->query($query);
        if ($candidate && $candidate->length > 0) {
            $nodes = $candidate;
            break;
        }
    }

    if (!$nodes || $nodes->length === 0) {
        $nodes = $dom->getElementsByTagName('body');
    }
    if ($nodes->length === 0) {
        return ['clean' => '', 'first_img' => null, 'intro_html' => ''];
    }

    $root = $nodes->item(0);

    // Pašalinam script/style/iframe/form/nav
    $removeTags = ['script','style','iframe','form','nav','noscript'];
    foreach ($removeTags as $tag) {
        foreach ($root->getElementsByTagName($tag) as $n) {
            if ($n->parentNode) $n->parentNode->removeChild($n);
        }
    }

    // Leidžiami tag’ai
    $allowed = ['p','br','strong','em','b','i','u','a','ul','ol','li','h2','h3','h4','blockquote','figure','figcaption','img','span','div'];
    $walker = new RecursiveIteratorIterator(new RecursiveDOMIterator($root), RecursiveIteratorIterator::SELF_FIRST);
    $toRemove = [];
    foreach ($walker as $node) {
        if ($node instanceof DOMElement) {
            $tag = strtolower($node->tagName);
            if (!in_array($tag, $allowed, true)) {
                $toRemove[] = $node;
                continue;
            }
            // Absoliutinam href/src
            if ($node->hasAttribute('href')) {
                $node->setAttribute('href', abs_url($articleUrl, $node->getAttribute('href')));
                $node->setAttribute('rel', 'nofollow');
                $node->setAttribute('target', '_blank');
            }
            if ($tag === 'img') {
                // IMG src/srcset/data-src → src absoliutus
                $src    = $node->getAttribute('src');
                $srcset = $node->getAttribute('srcset');
                $data   = $node->getAttribute('data-src');
                $use = $src ?: $data;
                if (!$use && $srcset) {
                    // imame pirmą iš srcset
                    $parts = preg_split('/\s*,\s*/', $srcset);
                    if (!empty($parts[0])) {
                        $use = trim(explode(' ', $parts[0])[0]);
                    }
                }
                if ($use) {
                    $node->setAttribute('src', abs_url($articleUrl, $use));
                } else {
                    // jei neturi realaus src – šaliname tuščią img
                    $toRemove[] = $node;
                }
                // pašalinam WP lazy atributus
                foreach (['srcset','data-src','data-lazy','loading','decoding','sizes'] as $att) {
                    if ($node->hasAttribute($att)) $node->removeAttribute($att);
                }
                // inline style – minimaliai
                if ($node->hasAttribute('style')) $node->removeAttribute('style');
            }
            // Per daug dekoratyvių classų – valom
            if ($node->hasAttribute('class')) $node->removeAttribute('class');
            if ($node->hasAttribute('id')) $node->removeAttribute('id');
            // <span>/<div> be children → pašalinti
            if (($tag === 'span' || $tag === 'div') && !$node->hasChildNodes()) $toRemove[] = $node;
        }
    }
    foreach ($toRemove as $n) {
        if ($n->parentNode) $n->parentNode->removeChild($n);
    }

    // Surenkam vidinį HTML
    $innerHtml = '';
    foreach ($root->childNodes as $child) {
        $innerHtml .= $root->ownerDocument->saveHTML($child);
    }
    $innerHtml = trim($innerHtml);

    // Intro: pirmoji turinio pastraipa.
    $introHtml = '';
    $paras = $root->getElementsByTagName('p');
    if ($paras->length > 0) {
        $introHtml = trim($dom->saveHTML($paras->item(0)));
    }

    // Pirmiausia tikriname straipsnio meta / hero paveikslėlį.
    $firstImg = extract_primary_image($articleUrl, $html);

    // Jei meta paveikslėlio nėra, naudojame pirmą turinio <img>.
    if (!$firstImg) {
        $imgs = $root->getElementsByTagName('img');
        if ($imgs->length > 0) {
            $firstImg = $imgs->item(0)->getAttribute('src') ?: null;
        }
    }

    return ['clean' => $innerHtml, 'first_img' => $firstImg, 'intro_html' => $introHtml];
}

/* DOM iteratorius */
class RecursiveDOMIterator implements RecursiveIterator {
    private $position;
    private $nodeList;

    public function __construct(DOMNode $domNode) {
        $this->position = 0;
        $this->nodeList = [];
        foreach ($domNode->childNodes as $child) {
            $this->nodeList[] = $child;
        }
    }
    public function rewind(): void { $this->position = 0; }
    public function valid(): bool { return $this->position < count($this->nodeList); }
    public function key(): int { return $this->position; }
    public function current(): mixed { return $this->nodeList[$this->position]; }
    public function next(): void { $this->position++; }
    public function hasChildren(): bool { return $this->current()->hasChildNodes(); }
    public function getChildren(): RecursiveDOMIterator { return new self($this->current()); }
}


/**
 * Grąžina numatytos com_content workflow stadijos ID.
 */
function get_default_workflow_stage_id($db) {
    try {
        $query = $db->getQuery(true)
            ->select($db->quoteName('s.id'))
            ->from($db->quoteName('#__workflow_stages', 's'))
            ->innerJoin(
                $db->quoteName('#__workflows', 'w') .
                ' ON ' . $db->quoteName('w.id') . ' = ' . $db->quoteName('s.workflow_id')
            )
            ->where($db->quoteName('w.extension') . ' = ' . $db->quote('com_content.article'))
            ->where($db->quoteName('s.published') . ' = 1')
            ->order($db->quoteName('w.default') . ' DESC')
            ->order($db->quoteName('s.default') . ' DESC')
            ->order($db->quoteName('s.id') . ' ASC');

        return (int)$db->setQuery($query, 0, 1)->loadResult();
    } catch (Throwable $e) {
        return 0;
    }
}

/**
 * Sukuria trūkstamą workflow asociaciją, kad straipsnis būtų matomas administracijoje.
 */
function ensure_workflow_association($db, $contentId, $stageId) {
    if ($contentId <= 0 || $stageId <= 0) return false;

    $exists = (int)$db->setQuery(
        'SELECT COUNT(*) FROM #__workflow_associations' .
        ' WHERE item_id = ' . (int)$contentId .
        ' AND extension = ' . $db->quote('com_content.article')
    )->loadResult();

    if ($exists > 0) return true;

    $query = $db->getQuery(true)
        ->insert($db->quoteName('#__workflow_associations'))
        ->columns([
            $db->quoteName('item_id'),
            $db->quoteName('stage_id'),
            $db->quoteName('extension'),
        ])
        ->values(
            (int)$contentId . ',' .
            (int)$stageId . ',' .
            $db->quote('com_content.article')
        );

    $db->setQuery($query)->execute();
    return true;
}

/* ---------- Deduplikacijos lentelė ---------- */
try {
    $db->setQuery("
        CREATE TABLE IF NOT EXISTS `#__newsgrabber_items` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `hash` CHAR(40) NOT NULL,
            `url` TEXT NOT NULL,
            `content_id` INT UNSIGNED DEFAULT NULL,
            `last_seen` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_hash` (`hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ")->execute();
} catch (Throwable $e) {
    echo "[ERR] DB init: " . $e->getMessage() . PHP_EOL;
    exit(2);
}

/* ---------- Kategorija ---------- */
try {
    $catId = (int)$db->setQuery(
        "SELECT id FROM #__categories WHERE extension='com_content' AND title=" .
        $db->quote($categoryTitle) .
        " LIMIT 1"
    )->loadResult();
} catch (Throwable $e) {
    echo "[ERR] Category query: " . $e->getMessage() . PHP_EOL;
    exit(2);
}
if (!$catId) {
    echo "[ERR] Category '{$categoryTitle}' not found. Create it in Admin.\n";
    exit(2);
}
echo "[OK] Using category '{$categoryTitle}' (ID {$catId})\n";

$workflowStageId = get_default_workflow_stage_id($db);

if ($workflowStageId <= 0) {
    echo "[WARN] Default Joomla workflow stage not found. Admin visibility may be affected.\n";
} else {
    echo "[OK] Workflow stage ID {$workflowStageId}\n";

    // Sutvarkome anksčiau skreiperio sukurtus straipsnius, kuriems trūksta workflow asociacijos.
    try {
        $oldContentIds = $db->setQuery(
            'SELECT content_id FROM #__newsgrabber_items WHERE content_id IS NOT NULL AND content_id > 0'
        )->loadColumn();

        $repaired = 0;
        foreach ($oldContentIds as $oldContentId) {
            $before = (int)$db->setQuery(
                'SELECT COUNT(*) FROM #__workflow_associations' .
                ' WHERE item_id = ' . (int)$oldContentId .
                ' AND extension = ' . $db->quote('com_content.article')
            )->loadResult();

            ensure_workflow_association($db, (int)$oldContentId, $workflowStageId);

            if ($before === 0) $repaired++;
        }

        if ($repaired > 0) {
            echo "[OK] Repaired workflow associations: {$repaired}\n";
        }
    } catch (Throwable $e) {
        echo "[WARN] Workflow repair failed: " . $e->getMessage() . "\n";
    }
}

/* ---------- Naujienų sąrašų parsisiuntimas ---------- */
$links = [];

for ($page = 0; $page < $pagesToScan; $page++) {
    $listUrl = $page === 0
        ? $sourceUrl
        : $sourceUrl . (str_contains($sourceUrl, '?') ? '&' : '?') . 'page=' . $page;
        // Unikalus parametras apeina nuotolinio serverio arba CDN talpyklą.
$listUrl .= (str_contains($listUrl, '?') ? '&' : '?')
    . '_ngcb=' . time();

    $listHtml = http_get($listUrl, 2, $throttle);

    if ($listHtml === false) {
        echo "[WARN] Failed to fetch list page: {$listUrl}\n";
        continue;
    }

    if (preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>#si', $listHtml, $m)) {
        foreach ($m[1] as $href) {
            $u = html_entity_decode($href, ENT_QUOTES, 'UTF-8');
            $u = abs_url($listUrl, $u);

            // Naujos svetainės individualaus straipsnio adresas:
            // /lt/straipsnis/straipsnio-alias
            if (preg_match('~https?://[^/]+/lt/straipsnis/[^/?#]+~i', $u)) {
                $links[] = canon_url($u);
            }
        }
    }

    usleep((int)($throttle * 1_000_000));
}

$links = array_values(array_unique($links));

if (!$links) {
    echo "[WARN] No article links detected. Expected URL pattern: /lt/straipsnis/...\n";
}

/*
 * Pirmiausia atskiriame naujas ir jau importuotas nuorodas.
 *
 * Anksčiau buvo paimami pirmi $maxItems URL ir tik po to tikrinama,
 * ar jie jau importuoti. Todėl naujesnės nuorodos, esančios toliau
 * puslapio HTML kode, niekada nebūdavo pasiekiamos.
 */
$newLinks   = [];
$knownLinks = [];

foreach ($links as $candidateUrl) {
    $candidateCanonical = canon_url($candidateUrl);
    $candidateHash      = sha1($candidateCanonical);

    try {
        $candidateExistsId = (int) $db->setQuery(
            'SELECT content_id
             FROM #__newsgrabber_items
             WHERE hash = ' . $db->quote($candidateHash)
        )->loadResult();
    } catch (Throwable $e) {
        echo "[WARN] URL pre-check failed: {$candidateCanonical}: "
            . $e->getMessage() . PHP_EOL;

        $candidateExistsId = 0;
    }

    if ($candidateExistsId > 0) {
        $knownLinks[] = $candidateCanonical;
    } else {
        $newLinks[] = $candidateCanonical;
    }
}

echo '[SCAN] detected: ' . count($links)
    . ', new: ' . count($newLinks)
    . ', already imported: ' . count($knownLinks)
    . PHP_EOL;

/*
 * Naujos nuorodos dedamos į sąrašo pradžią.
 * Tik po to taikomas max limitas.
 */
$links = array_values(
    array_unique(
        array_merge($newLinks, $knownLinks)
    )
);

$links = array_slice($links, 0, $maxItems);

/* ---------- Straipsnių kūrimas/atnaujinimas per SQL ---------- */
$created = 0;
$updated = 0;
$skipped = 0;
$errors  = 0;

foreach ($links as $i => $articleUrl) {
    $can  = canon_url($articleUrl);
    $hash = sha1($can);
    echo "[" . ($i + 1) . "/" . count($links) . "] {$can}\n";

    try {
        $existsId = (int)$db->setQuery(
            "SELECT content_id FROM #__newsgrabber_items WHERE hash=" . $db->quote($hash)
        )->loadResult();
    } catch (Throwable $e) {
        echo "  [ERR] DB exists: " . $e->getMessage() . PHP_EOL;
        $errors++;
        continue;
    }

    // Įprastas cron nekeičia jau importuotų straipsnių.
    // force_update=1 leidžia pataisyti datas, tekstą ir paveikslėlius.
    if ($existsId > 0 && !$forceUpdate) {
        try {
            if ($workflowStageId > 0) {
                ensure_workflow_association($db, $existsId, $workflowStageId);
            }

            $db->setQuery(
                'UPDATE #__newsgrabber_items SET last_seen = NOW() WHERE hash = ' . $db->quote($hash)
            )->execute();
        } catch (Throwable $e) {
            echo "  [WARN] Existing item maintenance failed: " . $e->getMessage() . PHP_EOL;
        }

        $skipped++;
        echo "  [SKIP] already imported (ID {$existsId})\n";
        continue;
    }

    if ($existsId > 0 && $forceUpdate) {
        echo "  [FORCE] updating existing article (ID {$existsId})\n";
    }

    $html = http_get($articleUrl, 2, $throttle);
    if ($html === false) {
        echo "  [ERR] fetch failed\n";
        $errors++;
        continue;
    }

    // Title
    $title = 'Naujiena';
    if (preg_match('#<h1[^>]*>(.*?)</h1>#si', $html, $mm)) {
        $title = trim(strip_tags($mm[1]));
    } elseif (preg_match('#<title[^>]*>(.*?)</title>#si', $html, $mm)) {
        $title = trim(html_entity_decode($mm[1], ENT_QUOTES));
    }

    // Originali publikavimo data iš naujos svetainės.
    $publishUp = extract_publish_date($html);
    if (!$publishUp) {
        echo "  [WARN] Original publish date not found; using current time\n";
        $publishUp = (new Date())->toSql();
    }
    $createdSql = $publishUp;

    // Turinio ištraukimas + intro + pirmas paveikslėlis
    $ext     = extract_article($articleUrl, $html);
    $clean   = $ext['clean'];
    $firstImg= $ext['first_img'];
    $introH  = $ext['intro_html'];

    // Intro / fulltext pagal mode
    if ($mode === 'excerpt') {
        $introtext = $introH ?: '<p>' . htmlspecialchars(mb_substr(strip_tags($clean), 0, 200), ENT_QUOTES, 'UTF-8') . '…</p>';
        $fulltext  = '<p><a rel="nofollow" target="_blank" href="' .
            htmlspecialchars($articleUrl, ENT_QUOTES, 'UTF-8') .
            '">Skaityti šaltinyje</a></p>';
    } else {
        $introtext = $introH ?: '<p>' . htmlspecialchars(mb_substr(strip_tags($clean), 0, 300), ENT_QUOTES, 'UTF-8') . '…</p>';

        // Joomla pilname straipsnyje rodo introtext + fulltext.
        // Todėl pirmąją pastraipą pašaliname iš fulltext, kad ji nesidubliuotų.
        if ($introH !== '' && str_starts_with($clean, $introH)) {
            $fulltext = ltrim(substr($clean, strlen($introH)));
        } else {
            $fulltext = $clean;
        }
    }

    // Pridėti „Šaltinis“
    $fulltext .= "\n<p><em>Šaltinis: <a rel=\"nofollow\" target=\"_blank\" href=\"" .
        htmlspecialchars($articleUrl, ENT_QUOTES, 'UTF-8') .
        '">demokratai.lt</a></em></p>';

    // Joomla images JSON (gražesnis vaizdas sąraše)
    $imagesJson = $firstImg ? json_encode([
        'image_intro'           => $firstImg,
        'image_intro_alt'       => $title,
        'image_intro_caption'   => '',
        'float_intro'           => 'none',
        'image_fulltext'        => $firstImg,
        'image_fulltext_alt'    => $title,
        'image_fulltext_caption'=> '',
        'float_fulltext'        => 'none',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';

    // Alias (unikalus)
    $aliasBase = slugify($title);
    $alias     = $aliasBase;

    // Būtini #__content laukai
    $nowSql     = (new Date())->toSql();
    $access     = 1;
    $hits       = 0;
    $featured   = 0;
    $urls       = '';
    $attribs    = '';
    $version    = 1;
    $metadesc   = mb_substr(strip_tags($introH ?: $clean), 0, 160);
    $metakey    = '';
    $metadata   = json_encode(['robots' => '', 'author' => $authorAlias], JSON_UNESCAPED_UNICODE);
    $created_by = 0;
    $created_by_alias = $authorAlias;

    if ($dryRun) {
        echo "  [Dry] {$title} ({$publishUp})\n";
        $skipped++;
        usleep((int)($throttle * 1_000_000));
        continue;
    }

    try {
        if ($existsId) {
            // UPDATE – perrašom datą ir turinį pagal šaltinį
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__content'))
                ->set([
                    $db->quoteName('title')            . '=' . $db->quote($title),
                    $db->quoteName('alias')            . '=' . $db->quote($alias),
                    $db->quoteName('introtext')        . '=' . $db->quote($introtext),
                    $db->quoteName('fulltext')         . '=' . $db->quote($fulltext),
                    $db->quoteName('state')            . '=' . (int)$state,
                    $db->quoteName('catid')            . '=' . (int)$catId,
                    $db->quoteName('language')         . '=' . $db->quote($lang),
                    $db->quoteName('publish_up')       . '=' . $db->quote($publishUp),
                    $db->quoteName('publish_down')     . '=NULL',
                    $db->quoteName('created')          . '=' . $db->quote($createdSql),
                    $db->quoteName('modified')         . '=' . $db->quote($nowSql),
                    $db->quoteName('modified_by')      . '=0',
                    $db->quoteName('images')           . '=' . $db->quote($imagesJson),
                    $db->quoteName('metadesc')         . '=' . $db->quote($metadesc),
                    $db->quoteName('metadata')         . '=' . $db->quote($metadata),
                    $db->quoteName('created_by_alias') . '=' . $db->quote($created_by_alias),
                ])
                ->where($db->quoteName('id') . '=' . (int)$existsId);
            $db->setQuery($query)->execute();

            $db->setQuery(
                "UPDATE #__newsgrabber_items SET last_seen=NOW(), content_id=" . (int)$existsId .
                " WHERE hash=" . $db->quote($hash)
            )->execute();

            $updated++;
            echo "  [OK] updated (ID {$existsId})\n";
        } else {
            // INSERT – created ir publish_up = originali data, modified = dabar
            $columns = [
                'title','alias','introtext','fulltext','state','catid',
                'created','created_by','created_by_alias',
                'publish_up','publish_down','language','access','hits','featured',
                'images','urls','attribs','version',
                'metadesc','metakey','metadata',
                'modified','modified_by',
            ];
            $values = [
                $db->quote($title),
                $db->quote($alias),
                $db->quote($introtext),
                $db->quote($fulltext),
                (int)$state,
                (int)$catId,
                $db->quote($createdSql),      // original publish date
                (int)$created_by,
                $db->quote($created_by_alias),
                $db->quote($publishUp),
                'NULL',
                $db->quote($lang),
                (int)$access,
                (int)$hits,
                (int)$featured,
                $db->quote($imagesJson),
                $db->quote($urls),
                $db->quote($attribs),
                (int)$version,
                $db->quote($metadesc),
                $db->quote($metakey),
                $db->quote($metadata),
                $db->quote($nowSql),
                0,
            ];

            $query = $db->getQuery(true)
                ->insert($db->quoteName('#__content'))
                ->columns(array_map([$db,'quoteName'], $columns))
                ->values(implode(',', $values));
            try {
                $db->setQuery($query)->execute();
            } catch (Throwable $eInsert) {
                // alias konfliktas – prirašom hash
                if (stripos($eInsert->getMessage(), 'Duplicate entry') !== false
                    && stripos($eInsert->getMessage(), 'alias') !== false) {

                    $alias = $aliasBase . '-' . substr($hash, 0, 6);
                    $values[1] = $db->quote($alias);

                    $query = $db->getQuery(true)
                        ->insert($db->quoteName('#__content'))
                        ->columns(array_map([$db,'quoteName'], $columns))
                        ->values(implode(',', $values));
                    $db->setQuery($query)->execute();
                } else {
                    throw $eInsert;
                }
            }

            $contentId = (int)$db->insertid();

            if ($workflowStageId > 0) {
                ensure_workflow_association($db, $contentId, $workflowStageId);
            }

            $db->setQuery(
                "INSERT INTO #__newsgrabber_items (hash,url,content_id,last_seen) VALUES (" .
                $db->quote($hash) . ',' . $db->quote($can) . ',' . (int)$contentId . ",NOW())"
            )->execute();

            $created++;
            echo "  [OK] created (ID {$contentId})\n";
        }
    } catch (Throwable $e) {
        echo "  [ERR] write content: " . $e->getMessage() . PHP_EOL;
        $errors++;
        continue;
    }

    usleep((int)($throttle * 1_000_000));
}

/* ---------- Pabaiga ---------- */
$end = new Date();
echo "[Done] created: {$created}, updated: {$updated}, skipped: {$skipped}, errors: {$errors}\n";
exit(0);