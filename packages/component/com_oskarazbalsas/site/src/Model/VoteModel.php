<?php

/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ItemModel;
use Joomla\Database\ParameterType;
use stdClass;

final class VoteModel extends ItemModel
{
    /**
     * Grąžina konkretų balsavimą.
     */
    public function getItem($pk = null): ?stdClass
    {
        $app = Factory::getApplication();

        $voteId = (int) ($pk ?: $app->getInput()->getInt('id'));

        if ($voteId < 1) {
            return null;
        }

       $db = $this->getDatabase();
$status = 'eligible';

$query = $db->getQuery(true)
            ->select([
                $db->quoteName('v.id'),
                $db->quoteName('v.title'),
                $db->quoteName('v.alias'),
                $db->quoteName('v.description'),
                $db->quoteName('v.vote_type'),
                $db->quoteName('v.visibility'),
                $db->quoteName('v.results_mode'),
                $db->quoteName('v.voting_mode'),
                $db->quoteName('v.starts_at'),
                $db->quoteName('v.ends_at'),
                $db->quoteName('v.state'),
                $db->quoteName('v.started_at'),
                $db->quoteName('v.finished_at'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_votes', 'v'))
            ->where($db->quoteName('v.id') . ' = :voteId')
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $item = $db->setQuery($query)->loadObject();

        return $item ?: null;
    }

    /**
     * Grąžina balsavimo klausimus su pasirinkimais.
     *
     * @return array<int, stdClass>
     */
    public function getQuestions(): array
    {
        $voteId = $this->getVoteId();

        if ($voteId < 1) {
            return [];
        }

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('q.id'),
                $db->quoteName('q.vote_id'),
                $db->quoteName('q.title'),
                $db->quoteName('q.description'),
                $db->quoteName('q.question_type'),
                $db->quoteName('q.min_choices'),
                $db->quoteName('q.max_choices'),
                $db->quoteName('q.required'),
                $db->quoteName('q.ordering'),
                $db->quoteName('q.voting_state'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_questions', 'q'))
            ->where($db->quoteName('q.vote_id') . ' = :voteId')
            ->where($db->quoteName('q.state') . ' = 1')
            ->order([
                $db->quoteName('q.ordering') . ' ASC',
                $db->quoteName('q.id') . ' ASC',
            ])
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $questions = $db->setQuery($query)->loadObjectList();

        if (!$questions) {
            return [];
        }

        foreach ($questions as $question) {
            $question->options = $this->getQuestionOptions((int) $question->id);
        }

        return $questions;
    }

    /**
     * Grąžina konkretaus klausimo pasirinkimus.
     *
     * @return array<int, stdClass>
     */
    private function getQuestionOptions(int $questionId): array
    {
        if ($questionId < 1) {
            return [];
        }

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('qo.id'),
                $db->quoteName('qo.question_id'),
                $db->quoteName('qo.option_type'),
                $db->quoteName('qo.title'),
                $db->quoteName('qo.candidate_id'),
                $db->quoteName('qo.candidate_name_snapshot'),
                $db->quoteName('qo.candidate_photo_snapshot'),
                $db->quoteName('qo.candidate_email_snapshot'),
                $db->quoteName('qo.candidate_phone_snapshot'),
                $db->quoteName('qo.candidate_description_snapshot'),
                $db->quoteName('qo.show_photo'),
                $db->quoteName('qo.show_email'),
                $db->quoteName('qo.show_phone'),
                $db->quoteName('qo.show_description'),
                $db->quoteName('qo.ordering'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_question_options', 'qo'))
            ->where($db->quoteName('qo.question_id') . ' = :questionId')
            ->where($db->quoteName('qo.state') . ' = 1')
            ->order([
                $db->quoteName('qo.ordering') . ' ASC',
                $db->quoteName('qo.id') . ' ASC',
            ])
            ->bind(':questionId', $questionId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObjectList() ?: [];
    }

    /**
     * Patikrina, ar prisijungęs vartotojas įtrauktas į balsuotojų sąrašą.
     */
    public function isEligible(): bool
    {
        return $this->getVoter() !== null;
    }

    /**
     * Grąžina prisijungusio vartotojo balsuotojo įrašą.
     */
    public function getVoter(): ?stdClass
    {
        $userId = (int) Factory::getApplication()->getIdentity()->id;
        $voteId = $this->getVoteId();

        if ($userId < 1 || $voteId < 1) {
            return null;
        }

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('voter.id'),
                $db->quoteName('voter.vote_id'),
                $db->quoteName('voter.user_id'),
                $db->quoteName('voter.email_snapshot'),
                $db->quoteName('voter.name_snapshot'),
                $db->quoteName('voter.status'),
                $db->quoteName('voter.voted_at'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_voters', 'voter'))
            ->where($db->quoteName('voter.vote_id') . ' = :voteId')
            ->where($db->quoteName('voter.user_id') . ' = :userId')
            ->where($db->quoteName('voter.status') . ' = :status')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':userId', $userId, ParameterType::INTEGER)
            ->bind(':status', $status);

        $voter = $db->setQuery($query)->loadObject();

        return $voter ?: null;
    }

    /**
     * Patikrina, ar vartotojas jau pateikė biuletenį.
     */
    public function hasVoted(): bool
    {
        $voter = $this->getVoter();

        if (!$voter) {
            return false;
        }

        $voteId = $this->getVoteId();
        $voterId = (int) $voter->id;

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__oskarazbalsas_ballots'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voter_id') . ' = :voterId')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':voterId', $voterId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() > 0;
    }

    /**
     * Patikrina, ar balsavimas šiuo metu leidžia balsuoti.
     */
    public function canVote(): bool
    {
        $vote = $this->getItem();

        if (!$vote || !$this->isEligible() || $this->hasVoted()) {
            return false;
        }

        if ($vote->state !== 'active') {
            return false;
        }

        $now = Factory::getDate()->toSql();

        if (!empty($vote->starts_at) && $vote->starts_at > $now) {
            return false;
        }

        if (!empty($vote->ends_at) && $vote->ends_at < $now) {
            return false;
        }

        return true;
    }

    /**
     * Grąžina balsavimo ID iš užklausos.
     */
    private function getVoteId(): int
    {
        return Factory::getApplication()
            ->getInput()
            ->getInt('id');
    }
}