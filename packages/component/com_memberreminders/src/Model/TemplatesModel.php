<?php
namespace Oskaras\Component\Memberreminders\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Table;
use Joomla\Filter\OutputFilter;

class TemplatesModel extends BaseDatabaseModel
{
    public function getTemplates(): array
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__memberreminders_templates'))
            ->order($db->quoteName('title') . ' ASC');
        $db->setQuery($query);
        return $db->loadObjectList() ?: [];
    }

    public function getTemplate(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__memberreminders_templates'))
            ->where($db->quoteName('id') . ' = ' . (int)$id);
        $db->setQuery($query);
        return $db->loadObject();
    }

    public function saveTemplate(array $data): void
    {
        $db = $this->getDatabase();
        $id = (int)($data['id'] ?? 0);
        $title = trim((string)($data['title'] ?? ''));
        $subject = trim((string)($data['subject'] ?? ''));
        $body = (string)($data['body'] ?? '');
        $published = !empty($data['published']) ? 1 : 0;

        if ($title === '') {
            $title = 'Custom template';
        }

        $alias = OutputFilter::stringURLSafe($title);
        if ($alias === '') {
            $alias = 'custom-template';
        }

        $now = Factory::getDate()->toSql();

        if ($id > 0) {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__memberreminders_templates'))
                ->set($db->quoteName('title') . ' = ' . $db->quote($title))
                ->set($db->quoteName('subject') . ' = ' . $db->quote($subject))
                ->set($db->quoteName('body') . ' = ' . $db->quote($body))
                ->set($db->quoteName('published') . ' = ' . (int)$published)
                ->set($db->quoteName('modified') . ' = ' . $db->quote($now))
                ->where($db->quoteName('id') . ' = ' . (int)$id)
                ->where($db->quoteName('is_system') . ' = 0');
            $db->setQuery($query)->execute();
            return;
        }

        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__memberreminders_templates'))
            ->columns($db->quoteName(['title', 'alias', 'subject', 'body', 'is_system', 'published', 'created', 'modified']))
            ->values(implode(',', [
                $db->quote($title),
                $db->quote($alias . '-' . time()),
                $db->quote($subject),
                $db->quote($body),
                0,
                (int)$published,
                $db->quote($now),
                $db->quote($now),
            ]));
        $db->setQuery($query)->execute();
    }

    public function deleteTemplate(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__memberreminders_templates'))
            ->where($db->quoteName('id') . ' = ' . (int)$id)
            ->where($db->quoteName('is_system') . ' = 0');
        $db->setQuery($query)->execute();
    }
}
