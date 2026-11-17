<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

final class VotesModel extends ListModel
{
    public function __construct($config = [], $factory = null)
    {
        $config['filter_fields'] = $config['filter_fields'] ?? [
            'id', 'v.id', 'title', 'v.title', 'vote_type', 'v.vote_type',
            'state', 'v.state', 'starts_at', 'v.starts_at', 'ends_at', 'v.ends_at'
        ];
        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'v.id', $direction = 'DESC'): void
    {
        $app = \Joomla\CMS\Factory::getApplication();
        $this->setState('filter.search', $app->getUserStateFromRequest($this->context . '.filter.search', 'filter_search'));
        $this->setState('filter.state', $app->getUserStateFromRequest($this->context . '.filter.state', 'filter_state', '', 'string'));
        parent::populateState($ordering, $direction);
    }

    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([
                'v.*',
                '(SELECT COUNT(*) FROM ' . $db->quoteName('#__oskarazbalsas_question_options', 'qo')
                    . ' INNER JOIN ' . $db->quoteName('#__oskarazbalsas_questions', 'q')
                    . ' ON ' . $db->quoteName('q.id') . ' = ' . $db->quoteName('qo.question_id')
                    . ' WHERE ' . $db->quoteName('q.vote_id') . ' = ' . $db->quoteName('v.id') . ') AS option_count',
                '(SELECT COUNT(*) FROM ' . $db->quoteName('#__oskarazbalsas_voters', 'vr')
                    . ' WHERE ' . $db->quoteName('vr.vote_id') . ' = ' . $db->quoteName('v.id')
                    . ' AND ' . $db->quoteName('vr.voted_at') . ' IS NOT NULL) AS voter_count',
            ])
            ->from($db->quoteName('#__oskarazbalsas_votes', 'v'));

        $search = trim((string) $this->getState('filter.search'));
        if ($search !== '') {
            if (str_starts_with($search, 'id:')) {
                $query->where('v.id = ' . (int) substr($search, 3));
            } else {
                $query->where('v.title LIKE ' . $db->quote('%' . $db->escape($search, true) . '%', false));
            }
        }

        $state = $this->getState('filter.state');
        if ($state !== '') {
            $query->where($db->quoteName('v.state') . ' = ' . $db->quote($state));
        }

        $query->order($db->escape($this->getState('list.ordering', 'v.id')) . ' ' . $db->escape($this->getState('list.direction', 'DESC')));
        return $query;
    }
}
