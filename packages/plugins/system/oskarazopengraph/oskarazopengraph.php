<?php
/**
 * @package     Oskaraz Open Graph
 * @subpackage  plg_system_oskarazopengraph
 * @copyright   (C) 2026 Oskaraz.lt
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\CMS\Log\Log;

final class PlgSystemOskarazopengraph extends CMSPlugin
{
    public const VERSION = '1.3.0';

    protected $autoloadLanguage = true;

    /**
     * Runs after Joomla and other plugins render the page.
     * This allows this plugin to remove duplicate OG/Twitter tags produced by templates or older plugins.
     */

    public function onAfterRender(): void
    {
        $app = Factory::getApplication();

        if (!$app->isClient('site')) {
            return;
        }

        $body = $app->getBody();

        if (!is_string($body) || stripos($body, '</head>') === false) {
            return;
        }

        $meta = $this->buildMeta();

        $this->debugLog('Meta generated', $meta);

        if (empty($meta['title']) && empty($meta['description']) && empty($meta['image'])) {
            return;
        }

        if ((int) $this->params->get('replace_existing', 1) === 1) {
            $body = $this->removeExistingMeta($body);
        }

        $tags = $this->renderTags($meta);
        $body = preg_replace('/<\/head>/i', $tags . "\n</head>", $body, 1);

        $app->setBody($body);
    }

    private function buildMeta(): array
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $document = $app->getDocument();

        $option = (string) $input->getCmd('option', '');
        $view   = (string) $input->getCmd('view', '');
        $id     = $this->parseId((string) $input->getString('id', '0'));
        $catid  = $this->parseId((string) $input->getString('catid', '0'));

        $siteName = trim((string) $this->params->get('site_name', ''));
        if ($siteName === '') {
            $siteName = (string) $app->get('sitename', '');
        }

        $meta = [
            'title' => $this->cleanText((string) $document->getTitle(), 180),
            'description' => $this->cleanText((string) $document->getDescription(), (int) $this->params->get('description_length', 200)),
            'image' => $this->cleanImage((string) $this->params->get('default_image', '')),
            'image_alt' => '',
            'url' => $this->currentUrl(),
            'type' => 'website',
            'locale' => trim((string) $this->params->get('locale', 'lt_LT')) ?: 'lt_LT',
            'site_name' => $siteName,
            'published_time' => '',
            'modified_time' => '',
            'author' => '',
            'generator' => 'System - Oskaraz Open Graph ' . self::VERSION,
        ];

        $defaultTitle = $this->cleanText((string) $this->params->get('default_title', ''), 180);
        $defaultDescription = $this->cleanText((string) $this->params->get('default_description', ''), (int) $this->params->get('description_length', 200));

        if ($meta['title'] === '' && $defaultTitle !== '') {
            $meta['title'] = $defaultTitle;
        }

        if ($meta['description'] === '' && $defaultDescription !== '') {
            $meta['description'] = $defaultDescription;
        }

        if ($option === 'com_content' && $view === 'article' && $id > 0) {
            $article = $this->loadArticle($id);

            if ($article) {
                $meta['type'] = 'article';
                $meta['title'] = $this->cleanText((string) $article->title, 180);

                $description = trim((string) $article->metadesc);
                if ($description === '') {
                    $description = (string) $article->introtext;
                }
                if (trim(strip_tags($description)) === '') {
                    $description = (string) $article->fulltext;
                }
                $meta['description'] = $this->cleanText($description, (int) $this->params->get('description_length', 200));

                $image = $this->getArticleImage($article);
                if ($image !== '') {
                    $meta['image'] = $image;
                }

                $meta['image_alt'] = $this->cleanText($this->getArticleImageAlt($article), 160);
                if ($meta['image_alt'] === '') {
                    $meta['image_alt'] = $meta['title'];
                }

                $meta['published_time'] = $this->formatDate((string) $article->publish_up ?: (string) $article->created);
                $meta['modified_time'] = $this->formatDate((string) $article->modified);
                $meta['author'] = $this->cleanText((string) ($article->created_by_alias ?: $article->author_name ?: ''), 160);
            }
        } elseif ($option === 'com_content' && in_array($view, ['category', 'featured'], true)) {
            // Category/featured fallback. Articles remain the priority above.
            if ($catid > 0) {
                $category = $this->loadCategory($catid);
                if ($category) {
                    $meta['type'] = 'website';
                    $meta['title'] = $this->cleanText((string) $category->title, 180) ?: $meta['title'];
                    $desc = trim((string) $category->metadesc) !== '' ? (string) $category->metadesc : (string) $category->description;
                    $meta['description'] = $this->cleanText($desc, (int) $this->params->get('description_length', 200)) ?: $meta['description'];
                    $catImage = $this->getCategoryImage($category);
                    if ($catImage !== '') {
                        $meta['image'] = $catImage;
                    }
                }
            }
        }

        if ($meta['image_alt'] === '' && $meta['title'] !== '') {
            $meta['image_alt'] = $meta['title'];
        }

        return $meta;
    }


    private function parseId(string $value): int
    {
        if (preg_match('/^(\d+)/', $value, $m)) {
            return (int) $m[1];
        }

        return 0;
    }

    private function loadCategory(int $id): ?object
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select(['id', 'title', 'description', 'metadesc', 'params'])
                ->from($db->quoteName('#__categories'))
                ->where($db->quoteName('id') . ' = ' . (int) $id)
                ->where($db->quoteName('published') . ' >= 0');

            $db->setQuery($query);
            $row = $db->loadObject();

            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function getCategoryImage(object $category): string
    {
        $params = json_decode((string) ($category->params ?? ''), true);
        if (!is_array($params)) {
            return '';
        }

        foreach (['image', 'image_intro', 'image_fulltext'] as $key) {
            $image = $this->cleanImage((string) ($params[$key] ?? ''));
            if ($image !== '') {
                return $image;
            }
        }

        return '';
    }

    private function loadArticle(int $id): ?object
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)
                ->select([
                    'a.id', 'a.title', 'a.alias', 'a.introtext', 'a.fulltext', 'a.images',
                    'a.metadesc', 'a.created', 'a.modified', 'a.publish_up', 'a.created_by_alias',
                    'u.name AS author_name'
                ])
                ->from($db->quoteName('#__content', 'a'))
                ->join('LEFT', $db->quoteName('#__users', 'u') . ' ON u.id = a.created_by')
                ->where($db->quoteName('a.id') . ' = ' . (int) $id)
                ->where($db->quoteName('a.state') . ' >= 0');

            $db->setQuery($query);
            $row = $db->loadObject();

            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    private function getArticleImage(object $article): string
    {
        $images = json_decode((string) $article->images, true);
        $order = (string) $this->params->get('image_order', 'intro_full_first');

        $intro = $this->cleanImage((string) ($images['image_intro'] ?? ''));
        $full  = $this->cleanImage((string) ($images['image_fulltext'] ?? ''));
        $first = '';

        if ((int) $this->params->get('use_first_content_image', 1) === 1) {
            $first = $this->findFirstContentImage((string) $article->introtext . ' ' . (string) $article->fulltext);
        }

        $candidates = $order === 'full_intro_first'
            ? [$full, $intro, $first]
            : [$intro, $full, $first];

        foreach ($candidates as $candidate) {
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    private function getArticleImageAlt(object $article): string
    {
        $images = json_decode((string) $article->images, true);
        $alt = (string) ($images['image_intro_alt'] ?? '');
        if (trim($alt) === '') {
            $alt = (string) ($images['image_fulltext_alt'] ?? '');
        }
        return $alt;
    }

    private function findFirstContentImage(string $html): string
    {
        if (preg_match_all('/<img[^>]+(?:src|data-src|data-lazy-src)=["\']([^"\']+)["\']/i', $html, $matches)) {
            foreach ($matches[1] as $candidate) {
                $image = $this->cleanImage((string) $candidate);
                if ($image !== '') {
                    return $image;
                }
            }
        }
        return '';
    }

    private function cleanImage(string $image): string
    {
        $image = trim($image);
        if ($image === '') {
            return '';
        }

        // Joomla 6 media field compatibility: keep only real path before #joomlaImage://...
        $image = explode('#', $image, 2)[0];
        $image = html_entity_decode($image, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $image = str_replace('\\', '/', $image);
        $image = ltrim($image);

        if ($this->isSuspicious($image)) {
            return '';
        }

        $path = parse_url($image, PHP_URL_PATH) ?: $image;
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($ext, $allowed, true)) {
            return '';
        }

        if (preg_match('#^//#', $image)) {
            $image = 'https:' . $image;
        } elseif (!preg_match('#^https?://#i', $image)) {
            $image = '/' . ltrim($image, '/');

            // If this is a local image and the file does not exist, do not output a broken og:image.
            if (!$this->localImageExists($image)) {
                return '';
            }

            $image = rtrim(Uri::root(), '/') . $image;
        }

        if ((int) $this->params->get('force_https', 1) === 1) {
            $image = preg_replace('#^http://#i', 'https://', $image);
        }

        return $image;
    }

    private function localImageExists(string $path): bool
    {
        $path = '/' . ltrim($path, '/');

        // Only check local site paths. External URLs are handled by the crawler.
        if (!str_starts_with($path, '/images/') && !str_starts_with($path, '/media/')) {
            return false;
        }

        $real = realpath(JPATH_ROOT . $path);
        $root = realpath(JPATH_ROOT);

        if ($real === false || $root === false) {
            return false;
        }

        return str_starts_with($real, $root . DIRECTORY_SEPARATOR) && is_file($real);
    }

    private function currentUrl(): string
    {
        $uri = Uri::getInstance();

        if ((int) $this->params->get('clean_canonical_query', 1) === 1) {
            foreach (['fbclid', 'gclid', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as $trackingKey) {
                $uri->delVar($trackingKey);
            }
        }

        $url = $uri->toString(['scheme', 'host', 'port', 'path', 'query']);

        if ((int) $this->params->get('force_https', 1) === 1) {
            $url = preg_replace('#^http://#i', 'https://', $url);
        }

        return $url;
    }

    private function cleanText(string $text, int $limit = 200): string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = strip_tags($text);
        $text = preg_replace('/\{[^}]+\}/u', ' ', $text); // simple shortcode cleanup
        $text = preg_replace('/\s+/u', ' ', $text);
        $text = trim($text);

        if ($limit > 0 && mb_strlen($text, 'UTF-8') > $limit) {
            $cut = mb_substr($text, 0, $limit, 'UTF-8');
            $space = mb_strrpos($cut, ' ', 0, 'UTF-8');
            if ($space !== false && $space > 80) {
                $cut = mb_substr($cut, 0, $space, 'UTF-8');
            }
            $text = rtrim($cut, " \t\n\r\0\x0B.,;:-") . '…';
        }

        return $text;
    }

    private function formatDate(string $date): string
    {
        $date = trim($date);
        if ($date === '' || $date === '0000-00-00 00:00:00') {
            return '';
        }
        try {
            return (new DateTime($date))->format(DateTime::ATOM);
        } catch (Throwable $e) {
            return '';
        }
    }

    private function isSuspicious(string $value): bool
    {
        $lower = strtolower($value);
        $bad = ['<script', 'javascript:', 'data:', 'php:', '../', '..\\', 'base64', '.php', '.phtml', '%00'];
        foreach ($bad as $needle) {
            if (strpos($lower, $needle) !== false) {
                return true;
            }
        }
        return false;
    }

    private function removeExistingMeta(string $body): string
    {
        $patterns = [
            // Remove Open Graph, Twitter Cards and article:* tags regardless of attribute order.
            '/\s*<meta\s+[^>]*(?:property|name)=["\'](?:og:[^"\']+|twitter:[^"\']+|article:[^"\']+)["\'][^>]*>\s*/i',
        ];

        foreach ($patterns as $pattern) {
            $body = preg_replace($pattern, "\n", $body);
        }

        if ((int) $this->params->get('enable_canonical', 1) === 1) {
            $body = preg_replace('/\s*<link\s+rel=["\']canonical["\'][^>]*>\s*/i', "\n", $body);
        }

        return $body;
    }

    private function renderTags(array $meta): string
    {
        $lines = [];

        if ((int) $this->params->get('enable_canonical', 1) === 1 && !empty($meta['url'])) {
            $lines[] = '<link rel="canonical" href="' . $this->esc($meta['url']) . '" />';
        }

        $lines[] = $this->tagProperty('og:locale', $meta['locale']);
        $lines[] = $this->tagProperty('og:type', $meta['type']);
        $lines[] = $this->tagProperty('og:title', $meta['title']);
        $lines[] = $this->tagProperty('og:description', $meta['description']);
        $lines[] = $this->tagProperty('og:url', $meta['url']);
        $lines[] = $this->tagProperty('og:site_name', $meta['site_name']);
        if (!empty($meta['modified_time'])) {
            $lines[] = $this->tagProperty('og:updated_time', $meta['modified_time']);
        }

        if (!empty($meta['image'])) {
            [$width, $height] = $this->imageDimensions($meta['image']);
            if (!$this->imageMeetsMinimum((int) $width, (int) $height)) {
                $this->debugLog('Image below minimum size, not rendering og:image', ['image' => $meta['image'], 'width' => $width, 'height' => $height]);
            } else {
                $lines[] = $this->tagProperty('og:image', $meta['image']);
                $lines[] = $this->tagProperty('og:image:secure_url', $meta['image']);
                $lines[] = $this->tagProperty('og:image:type', $this->imageMimeType($meta['image']));
                $lines[] = $this->tagProperty('og:image:alt', $meta['image_alt']);
                $lines[] = $this->tagProperty('og:image:width', $width);
                $lines[] = $this->tagProperty('og:image:height', $height);
            }
        }

        if ((int) $this->params->get('enable_article_meta', 1) === 1 && $meta['type'] === 'article') {
            $lines[] = $this->tagProperty('article:published_time', $meta['published_time']);
            $lines[] = $this->tagProperty('article:modified_time', $meta['modified_time']);
            $lines[] = $this->tagProperty('article:author', $meta['author']);
        }

        if ((int) $this->params->get('enable_twitter', 1) === 1) {
            $lines[] = $this->tagName('twitter:card', !empty($meta['image']) ? 'summary_large_image' : 'summary');
            $lines[] = $this->tagName('twitter:title', $meta['title']);
            $lines[] = $this->tagName('twitter:description', $meta['description']);
            if (!empty($meta['image'])) {
                $lines[] = $this->tagName('twitter:image', $meta['image']);
            }
            $twitterSite = trim((string) $this->params->get('twitter_site', ''));
            if ($twitterSite !== '') {
                $lines[] = $this->tagName('twitter:site', $twitterSite);
            }
        }

        return "\n\t<!-- Oskaraz Open Graph v" . self::VERSION . " -->\n\t" . implode("\n\t", array_filter($lines)) . "\n\t<!-- /Oskaraz Open Graph -->";
    }


    private function imageMimeType(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => '',
        };
    }

    private function imageDimensions(string $url): array
    {
        $defaultWidth = (string) $this->params->get('image_width', '1200');
        $defaultHeight = (string) $this->params->get('image_height', '630');

        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return [$defaultWidth, $defaultHeight];
        }

        $real = realpath(JPATH_ROOT . '/' . ltrim($path, '/'));
        $root = realpath(JPATH_ROOT);

        if ($real === false || $root === false || !str_starts_with($real, $root . DIRECTORY_SEPARATOR) || !is_file($real)) {
            return [$defaultWidth, $defaultHeight];
        }

        $size = @getimagesize($real);
        if (!is_array($size) || empty($size[0]) || empty($size[1])) {
            return [$defaultWidth, $defaultHeight];
        }

        return [(string) (int) $size[0], (string) (int) $size[1]];
    }

    private function imageMeetsMinimum(int $width, int $height): bool
    {
        if ((int) $this->params->get('enforce_min_image_size', 0) !== 1) {
            return true;
        }

        $minWidth = max(1, (int) $this->params->get('min_image_width', 300));
        $minHeight = max(1, (int) $this->params->get('min_image_height', 157));

        return $width >= $minWidth && $height >= $minHeight;
    }

    private function debugLog(string $message, array $context = []): void
    {
        if ((int) $this->params->get('enable_debug_log', 0) !== 1) {
            return;
        }

        try {
            Log::addLogger(
                ['text_file' => 'oskaraz-opengraph.log.php'],
                Log::INFO,
                ['oskarazopengraph']
            );

            $payload = $context ? ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '';
            Log::add($message . $payload, Log::INFO, 'oskarazopengraph');
        } catch (Throwable $e) {
            // Logging must never break the public site.
        }
    }

    private function tagProperty(string $property, string $content): string
    {
        if (trim($content) === '') {
            return '';
        }
        return '<meta property="' . $this->esc($property) . '" content="' . $this->esc($content) . '" />';
    }

    private function tagName(string $name, string $content): string
    {
        if (trim($content) === '') {
            return '';
        }
        return '<meta name="' . $this->esc($name) . '" content="' . $this->esc($content) . '" />';
    }

    private function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
