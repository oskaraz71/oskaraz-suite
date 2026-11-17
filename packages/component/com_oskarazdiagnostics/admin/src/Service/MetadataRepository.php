<?php
declare(strict_types=1);

namespace Oskaraz\Component\OskarazDiagnostics\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

final class MetadataRepository
{
    public function __construct(private DatabaseInterface $db)
    {
    }

    private function table(string $type): string
    {
        return match ($type) {
            'article' => '#__content', 'menu' => '#__menu',
            default => throw new \RuntimeException('Nepalaikomas duomenų šaltinis.'),
        };
    }

    public function listing(string $type, string $search, int $page): array
    {
        $table = $this->table($type);
        $query = $this->db->getQuery(true)->select('*')->from($this->db->quoteName($table));
        $query->where($type === 'article' ? 'state >= 0' : 'client_id = 0 AND published >= 0 AND id > 1');
        if ($search !== '') {
            $query->where($this->db->quoteName('title') . ' LIKE ' . $this->db->quote('%' . $this->db->escape($search, true) . '%', false));
        }
        $query->order('id DESC');
        $rows = $this->db->setQuery($query, max(0, $page) * 30, 31)->loadAssocList();
        return ['more' => count($rows) > 30, 'rows' => array_map(fn(array $row): array => $this->normalize($type, $row), array_slice($rows, 0, 30))];
    }

    private function normalize(string $type, array $row): array
    {
        $params = json_decode((string) ($row[$type === 'article' ? 'attribs' : 'params'] ?? ''), true) ?: [];
        $title = (string) ($params[$type === 'article' ? 'article_page_title' : 'page_title'] ?? '');
        $description = (string) ($type === 'article' ? ($row['metadesc'] ?? '') : ($params['menu-meta_description'] ?? ''));
        $snapshot = json_encode([$title, $description], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $content = $type === 'article' ? (string) ($row['introtext'] ?? '') . ' ' . (string) ($row['fulltext'] ?? '') : '';
        $content = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', '', $content);
        $content = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($content), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        return [
            'id' => (int) $row['id'], 'type' => $type, 'name' => (string) $row['title'],
            'title' => $title, 'description' => $description, 'version' => hash('sha256', $snapshot),
            'suggestion' => mb_substr($content, 0, 180), 'checked_out' => (int) ($row['checked_out'] ?? 0),
            'editor' => $type === 'article' ? 'index.php?option=com_content&task=article.edit&id=' . (int) $row['id'] : 'index.php?option=com_menus&task=item.edit&id=' . (int) $row['id'],
            'can_edit' => $this->canEdit($type, $row),
        ];
    }

    private function canEdit(string $type, array $row): bool
    {
        $user = Factory::getApplication()->getIdentity();
        if (!$user->authorise('core.edit', 'com_oskarazdiagnostics')) {
            return false;
        }
        if ($type === 'menu') {
            // Menu editing is deliberately restricted to menu administrators in v0.1.
            return $user->authorise('core.admin', 'com_menus');
        }
        $asset = 'com_content.article.' . (int) $row['id'];
        return $user->authorise('core.edit', $asset)
            || ((int) ($row['created_by'] ?? 0) === (int) $user->id && $user->authorise('core.edit.own', $asset));
    }

    public function get(string $type, int $id): array
    {
        $query = $this->db->getQuery(true)->select('*')->from($this->db->quoteName($this->table($type)))
            ->where('id = ' . $id)->where($type === 'article' ? 'state >= 0' : 'client_id = 0 AND published >= 0 AND id > 1');
        $row = $this->db->setQuery($query)->loadAssoc();
        if (!$row) {
            throw new \RuntimeException('Įrašas nerastas.');
        }
        return $this->normalize($type, $row);
    }

    public function save(string $type, int $id, string $title, string $description, string $version, string $action = 'save'): void
    {
        if (mb_strlen($title) > 255 || mb_strlen($description) > 1000 || strip_tags($title) !== $title || strip_tags($description) !== $description) {
            throw new \RuntimeException('Naudokite paprastą tekstą: pavadinimas iki 255, aprašymas iki 1000 simbolių.');
        }
        $db = $this->db;
        $table = $this->table($type);
        $db->transactionStart();
        try {
            $row = $db->setQuery('SELECT * FROM ' . $db->quoteName($table) . ' WHERE id = ' . $id . ' FOR UPDATE')->loadAssoc();
            if (!$row || !$this->canEdit($type, $row) || ($type === 'menu' && (int) $row['client_id'] !== 0)) {
                throw new \RuntimeException('Neturite teisės redaguoti šio įrašo.', 403);
            }
            if ((int) ($row['checked_out'] ?? 0) !== 0) {
                throw new \RuntimeException('Įrašas atidarytas Joomla redaktoriuje. Pirma išsaugokite ir uždarykite jį.');
            }
            $old = $this->normalize($type, $row);
            if (!hash_equals($old['version'], $version)) {
                throw new \RuntimeException('Duomenys pasikeitė. Atnaujinkite langą ir peržiūrėkite naujas reikšmes.');
            }
            $column = $type === 'article' ? 'attribs' : 'params';
            $params = json_decode((string) ($row[$column] ?: '{}'), true, 512, JSON_THROW_ON_ERROR) ?: [];
            $params[$type === 'article' ? 'article_page_title' : 'page_title'] = trim($title);
            if ($type === 'menu') {
                $params['menu-meta_description'] = trim($description);
            }
            $query = $db->getQuery(true)->update($db->quoteName($table))
                ->set($db->quoteName($column) . ' = ' . $db->quote(json_encode($params, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)))
                ->where('id = ' . $id);
            if ($type === 'article') {
                $query->set('metadesc = ' . $db->quote(trim($description)));
                $query->set('modified = ' . $db->quote(gmdate('Y-m-d H:i:s')));
                $query->set('modified_by = ' . (int) Factory::getApplication()->getIdentity()->id);
            }
            $db->setQuery($query)->execute();
            $new = $this->get($type, $id);
            $record = (object) [
                'source_type' => $type, 'source_id' => $id, 'user_id' => (int) Factory::getApplication()->getIdentity()->id,
                'created_at' => gmdate('Y-m-d H:i:s'), 'action' => $action,
                'before_json' => json_encode(['title' => $old['title'], 'description' => $old['description']], JSON_THROW_ON_ERROR),
                'after_json' => json_encode(['title' => $new['title'], 'description' => $new['description']], JSON_THROW_ON_ERROR),
                'after_hash' => $new['version'],
            ];
            $db->insertObject('#__oskarazdiagnostics_changes', $record);
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
        foreach (['com_content', 'com_menus', 'com_modules', 'page'] as $group) {
            try {
                Factory::getCache($group)->clean();
            } catch (\Throwable) {
                // The saved values remain valid; external caches must be cleared separately.
            }
        }
    }

    public function history(): array
    {
        return $this->db->setQuery('SELECT * FROM #__oskarazdiagnostics_changes ORDER BY id DESC', 0, 30)->loadAssocList();
    }

    public function restore(int $id): void
    {
        $row = $this->db->setQuery('SELECT * FROM #__oskarazdiagnostics_changes WHERE id = ' . $id)->loadAssoc();
        if (!$row) {
            throw new \RuntimeException('Istorijos įrašas nerastas.');
        }
        $before = json_decode($row['before_json'], true, 512, JSON_THROW_ON_ERROR);
        $this->save($row['source_type'], (int) $row['source_id'], $before['title'], $before['description'], $row['after_hash'], 'restore');
    }
}
