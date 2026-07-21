<?php
/**
 * CLI NewsGrabber for Joomla 4/5
 * - Fetches list and articles from a source URL
 * - Creates/updates com_content articles
 * - Deduplicates via #__newsgrabber_items table (by canonical URL hash)
 *
 * Place this file to JROOT/cli/newsgrabber.php
 * Run: php cli/newsgrabber.php --source="https://www.demokratai.lt/naujienos/" --mode=both --category="Partijos informacija" --author_alias="demokratai.lt"
 */

// Bootstrap Joomla CMS
const _JEXEC = 1;

$root = dirname(__DIR__);
if (file_exists($root . '/defines.php')) {
    require_once $root . '/defines.php';
}
require_once $root . '/includes/defines.php';
require_once $root . '/includes/framework.php';

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Date\Date;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Log\Log;
use Joomla\CMS\User\UserHelper;

$app = Factory::getApplication('site');

// --- Args ---
$options = getopt('', [
    'source:',
    'mode::',           // full|excerpt|both
    'category::',       // category title
    'lang::',           // e.g. lt-LT
    'state::',          // 1 published, 0 unpublished
    'author_id::',      // created_by user id (optional)
    'author_alias::',   // created_by_alias
    'images::',         // link|local (local NOT used now)
    'max::',            // max per run
    'throttle::',       // seconds sleep between HTTP requests
    'dry::',            // 1 = don't save
]);

$sourceUrl    = $options['source']        ?? 'https://www.demokratai.lt/naujienos/';
$mode         = strtolower($options['mode'] ?? 'both');
$categoryTitle= $options['category']      ?? 'Partijos informacija';
$lang         = $options['lang']          ?? '*';
$state        = (int)($options['state']   ?? 1);
$authorId     = isset($options['author_id']) ? (int)$options['author_id'] : 0;
$authorAlias  = $options['author_alias']  ?? 'demokratai.lt';
$imagesPolicy = strtolower($options['images'] ?? 'link');
$maxItems     = (int)($options['max']     ?? 15);
$throttle     = (float)($options['throttle'] ?? 1.0);
$dryRun       = (int)($options['dry']     ?? 0);

echo "[NewsGrabber] start " . (new Date())->format('Y-m-d H:i:s') . PHP_EOL;

// DB + ensure table
/** @var DatabaseDriver $db */
$db = Factory::getContainer()->get('DatabaseDriver');

$db->setQuery("CREATE TABLE IF NOT EXISTS `#__newsgrabber_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hash` CHAR(40) NOT NULL,
  `url` TEXT NOT NULL,
  `content_id` INT UNSIGNED DEFAULT NULL,
  `last_seen` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
$db->execute();

// Resolve / create category
$catId = (int) $db->setQuery("SELECT id FROM #__categories WHERE extension='com_content' AND title=" . $db->quote($categoryTitle) . " LIMIT 1")->loadResult();
if (!$catId) {
    if ($dryRun) {
        echo "[Dry] Would create category: {$categoryTitle}\n";
    } else {
        // minimal category
        $alias = OutputFilter::stringURLSafe($categoryTitle);
        $db->setQuery("INSERT INTO #__categories (asset_id, parent_id, lft, rgt, level, path, extension, title, alias, published, language)
            VALUES (0, 1, 0, 0, 1, " . $db->quote($alias) . ", 'com_content', " . $db->quote($categoryTitle) . ", " . $db->quote($alias) . ", 1, " . $db->quote($lang) . ")");
        $db->execute();
        $catId = (int)$db->insertid();
        echo "[OK] Created category '{$categoryTitle}' (ID {$catId})\n";
    }
} else {
    echo "[OK] Using category '{$categoryTitle}' (ID {$catId})\n";
}

// Http helper
function http_get($url, $retries = 2, $sleep = 1.0) {
    $ua = 'NewsGrabber/1.0 (+https://example.com)';
    for ($i = 0; $i <= $retries; $i++) {
        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => "User-Agent: {$ua}\r\nAccept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8\r\n",
                'timeout' => 20
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false
            ]
        ]);
        $html = @file_get_contents($url, false, $ctx);
        if ($html !== false && strlen($html) > 1000) return $html;
        usleep((int)($sleep * 1000000));
    }
    return false;
}

// Helpers
function canon($u) {
    $u = trim($u);
    if (!$u) return '';
    // remove tracking params
    $parts = parse_url($u);
    if (!$parts) return $u;
    $scheme = $parts['scheme'] ?? 'https';
    $host = $parts['host'] ?? '';
    $path = $parts['path'] ?? '/';
    return strtolower($scheme . '://' . $host . $path);
}

function excerpt_words($html, $words = 60) {
    $text = trim(strip_tags($html));
    $arr = preg_split('/\s+/u', $text);
    if (count($arr) <= $words) return $text;
    return implode(' ', array_slice($arr, 0, $words)) . '…';
}

// Parse list page (basic WordPress-like)
$listHtml = http_get($sourceUrl, 2, $throttle);
if ($listHtml === false) {
    echo "[ERR] Failed to fetch list page: {$sourceUrl}\n";
    exit(2);
}

// crude parse anchors from list
$links = [];
if (preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#si', $listHtml, $m, PREG_SET_ORDER)) {
    foreach ($m as $a) {
        $href = html_entity_decode($a[1], ENT_QUOTES);
        if (strpos($href, '/naujiena') !== false || strpos($href, '/naujienos') !== false || preg_match('#/\d{4}/\d{2}/#', $href)) {
            $links[] = $href;
        }
    }
}
// Fallback: find <article> with link
if (!$links && preg_match_all('#<article[^>]*>.*?<a[^>]+href=["\']([^"\']+)["\']#si', $listHtml, $mm)) {
    $links = $mm[1];
}
$links = array_values(array_unique($links));
if (!$links) {
    echo "[WARN] No links detected on the list page. You may need to tune selectors in the script.\n";
}

// Limit
$links = array_slice($links, 0, max(1, $maxItems));

$created = 0; $updated = 0; $skipped = 0; $errors = 0;

foreach ($links as $i => $u) {
    $articleUrl = $u;
    if (strpos($u, 'http') !== 0) {
        // make absolute
        $base = rtrim($sourceUrl, '/');
        if (strpos($u, '/') === 0) {
            $parts = parse_url($sourceUrl);
            $articleUrl = $parts['scheme'] . '://' . $parts['host'] . $u;
        } else {
            $articleUrl = $base . '/' . ltrim($u, '/');
        }
    }
    $can = canon($articleUrl);
    $hash = sha1($can);
    echo "[{$i}/" . count($links) . "] " . $can . PHP_EOL;

    // check dedup
    $existsId = (int) $db->setQuery("SELECT content_id FROM #__newsgrabber_items WHERE hash=" . $db->quote($hash))->loadResult();
    $html = http_get($articleUrl, 2, $throttle);
    if ($html === false) {
        echo "  [ERR] fetch failed\n"; $errors++; continue;
    }

    // title
    $title = '';
    if (preg_match('#<h1[^>]*>(.*?)</h1>#si', $html, $mm)) {
        $title = trim(strip_tags($mm[1]));
    } elseif (preg_match('#<title[^>]*>(.*?)</title>#si', $html, $mm)) {
        $title = trim(html_entity_decode($mm[1], ENT_QUOTES));
    } else {
        $title = 'Naujiena';
    }

    // date
    $publishUp = (new Date())->toSql();
    if (preg_match('#<time[^>]+datetime=["\']([^"\']+)#si', $html, $mt)) {
        $try = strtotime($mt[1]);
        if ($try) $publishUp = (new Date($try))->toSql();
    } elseif (preg_match('#class=["\'].*?(date|posted-on).*?["\'][^>]*>(.*?)</#si', $html, $mt)) {
        $try = strtotime(strip_tags($mt[2]));
        if ($try) $publishUp = (new Date($try))->toSql();
    }

    // content
    $full = '';
    if (preg_match('#<article[^>]*>(.*?)</article>#si', $html, $ma)) {
        $full = $ma[1];
    } elseif (preg_match('#<div[^>]+class=["\']entry-content[^"\']*["\'][^>]*>(.*?)</div>#si', $html, $ma)) {
        $full = $ma[1];
    } else {
        // fallback: body
        if (preg_match('#<body[^>]*>(.*?)</body>#si', $html, $mb)) $full = $mb[1];
    }

    // clean scripts/styles
    $full = preg_replace('#<script\b[^<]*(?:(?!</script>)<[^<]*)*</script>#si', '', $full);
    $full = preg_replace('#<style\b[^<]*(?:(?!</style>)<[^<]*)*</style>#si', '', $full);

    // find first image
    $img = '';
    if (preg_match('#<img[^>]+src=["\']([^"\']+)#si', $full, $mi)) {
        $img = html_entity_decode($mi[1], ENT_QUOTES);
        if (strpos($img, 'http') !== 0) {
            // make absolute
            $parts = parse_url($articleUrl);
            $base = $parts['scheme'] . '://' . $parts['host'];
            if (strpos($img, '/') === 0) $img = $base . $img;
            else $img = rtrim($base . dirname($parts['path']), '/') . '/' . ltrim($img, '/');
        }
    }

    // intro
    $intro = excerpt_words($full, 60);

    // mode
    $introtext = ($mode === 'full') ? '' : '<p>' . htmlspecialchars($intro, ENT_QUOTES, 'UTF-8') . '</p>';
    if ($mode === 'excerpt') {
        $fulltext = '<p><a rel="nofollow" target="_blank" href="' . htmlspecialchars($articleUrl, ENT_QUOTES, 'UTF-8') . '">Skaityti šaltinyje</a></p>';
    } else {
        $fulltext = $full;
    }

    // attribution footer
    $fulltext .= "\n<p><em>Šaltinis: <a rel=\"nofollow\" target=\"_blank\" href=\"" . htmlspecialchars($articleUrl, ENT_QUOTES, 'UTF-8') . '">demokratai.lt</a></em></p>';

    if ($dryRun) {
        echo "  [Dry] {$title}\n";
        $skipped++; continue;
    }

    // Create / Update content
    Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_content/tables');
    /** @var JTableContent $table */
    $table = Table::getInstance('Content', 'JTable', []);

    if ($existsId) {
        $table->load($existsId);
        $table->title       = $title;
        $table->introtext   = $introtext;
        $table->fulltext    = $fulltext;
        $table->catid       = $catId;
        $table->state       = $state;
        $table->language    = $lang;
        $table->publish_up  = $publishUp;
        $table->created_by  = $authorId;
        $table->created_by_alias = $authorAlias;
        if (!$table->store()) {
            echo "  [ERR] update: " . $table->getError() . "\n"; $errors++; continue;
        }
        $updated++;
        $db->setQuery("UPDATE #__newsgrabber_items SET last_seen=NOW() WHERE hash=" . $db->quote($hash))->execute();
        echo "  [OK] updated (ID {$table->id})\n";
    } else {
        $table->id          = 0;
        $table->title       = $title;
        $table->alias       = OutputFilter::stringURLSafe($title);
        $table->introtext   = $introtext;
        $table->fulltext    = $fulltext;
        $table->catid       = $catId;
        $table->state       = $state;
        $table->language    = $lang;
        $table->publish_up  = $publishUp;
        $table->created     = (new Date())->toSql();
        $table->created_by  = $authorId;
        $table->created_by_alias = $authorAlias;
        // basic metadata
        $table->metadesc    = mb_substr($intro, 0, 160);
        $table->metadata    = json_encode(['robots' => '', 'author' => $authorAlias], JSON_UNESCAPED_UNICODE);

        if (!$table->check() || !$table->store()) {
            echo "  [ERR] insert: " . $table->getError() . "\n"; $errors++; continue;
        }
        $contentId = (int)$table->id;
        $db->setQuery("INSERT INTO #__newsgrabber_items (hash, url, content_id, last_seen) VALUES ("
            . $db->quote($hash) . ", " . $db->quote($can) . ", " . (int)$contentId . ", NOW())")->execute();

        $created++;
        echo "  [OK] created (ID {$contentId})\n";
    }

    usleep((int)($throttle * 1000000));
}

echo "[Done] created: {$created}, updated: {$updated}, skipped: {$skipped}, errors: {$errors}\n";
exit(0);
