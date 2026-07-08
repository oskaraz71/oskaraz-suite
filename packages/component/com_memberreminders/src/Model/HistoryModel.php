<?php
namespace Oskaras\Component\Memberreminders\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class HistoryModel extends BaseDatabaseModel
{
    public function getItems(): array
    {
        $app = Factory::getApplication();
        $input = $app->input;
        $username = trim($input->getString('username', ''));
        $status = trim($input->getString('status', ''));
        $template = trim($input->getString('template', ''));
        $limit = max(10, min(500, $input->getInt('limit', 100)));

        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('l.*, creator.username AS created_by_username')
            ->from($db->quoteName('#__memberreminders_log', 'l'))
            ->join('LEFT', $db->quoteName('#__users', 'creator') . ' ON creator.id = l.created_by');

        if ($username !== '') {
            $query->where($db->quoteName('l.username') . ' LIKE ' . $db->quote('%' . $username . '%'));
        }
        if ($status !== '') {
            $query->where($db->quoteName('l.status') . ' = ' . $db->quote($status));
        }
        if ($template !== '') {
            $query->where($db->quoteName('l.template_key') . ' = ' . $db->quote($template));
        }

        $query->order($db->quoteName('l.sent_at') . ' DESC');
        $db->setQuery($query, 0, $limit);
        return $db->loadObjectList() ?: [];
    }
}
