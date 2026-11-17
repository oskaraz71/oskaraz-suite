<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;

final class VotesModel extends ListModel
{
    protected function getListQuery(): DatabaseQuery
    {
        $db = $this->getDatabase();
        $userId = (int) Factory::getApplication()->getIdentity()->id;

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('v.id'),
                $db->quoteName('v.title'),
                $db->quoteName('v.description'),
                $db->quoteName('v.starts_at'),
                $db->quoteName('v.ends_at'),
                $db->quoteName('v.state'),
                $db->quoteName('v.voting_mode'),
                $db->quoteName('v.results_mode'),
                $db->quoteName('vr.id', 'voter_id'),
                $db->quoteName('vr.voted_at'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_votes', 'v'))
            ->leftJoin(
                $db->quoteName('#__oskarazbalsas_voters', 'vr')
                . ' ON ' . $db->quoteName('vr.vote_id') . ' = ' . $db->quoteName('v.id')
                . ' AND ' . $db->quoteName('vr.user_id') . ' = ' . $userId
                . ' AND ' . $db->quoteName('vr.status') . ' = ' . $db->quote('eligible')
            )
            ->whereIn($db->quoteName('v.state'), ['ready', 'test', 'active', 'paused', 'finished'])
            ->order($db->quoteName('v.created') . ' DESC');

        return $query;
    }
}
