<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

final class VoteStateService
{
    public function __construct(private readonly DatabaseInterface $db) {}

    public static function create(): self
    {
        return new self(Factory::getContainer()->get(DatabaseInterface::class));
    }

    public function refreshReadiness(int $voteId): string
    {
        $vote = $this->getVote($voteId);
        if (!$vote) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_INVALID_VOTE'));
        }

        $current = (string) $vote->state;
        if (!in_array($current, ['draft', 'ready'], true)) {
            return $current;
        }

        $validQuestions = (int) $this->db->setQuery(
            $this->db->getQuery(true)
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__oskarazbalsas_questions', 'q'))
                ->where($this->db->quoteName('q.vote_id') . ' = :voteId')
                ->where($this->db->quoteName('q.state') . ' = 1')
                ->where('(SELECT COUNT(*) FROM ' . $this->db->quoteName('#__oskarazbalsas_question_options', 'qo')
                    . ' WHERE ' . $this->db->quoteName('qo.question_id') . ' = ' . $this->db->quoteName('q.id')
                    . ' AND ' . $this->db->quoteName('qo.state') . ' = 1) >= 2')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadResult();

        $eligibleVoters = (int) $this->db->setQuery(
            $this->db->getQuery(true)
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__oskarazbalsas_voters'))
                ->where($this->db->quoteName('vote_id') . ' = :voteId')
                ->where($this->db->quoteName('status') . ' = ' . $this->db->quote('eligible'))
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadResult();

        $newState = trim((string) $vote->title) !== '' && $validQuestions > 0 && $eligibleVoters > 0
            ? 'ready'
            : 'draft';

        if ($newState !== $current) {
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__oskarazbalsas_votes'))
                ->set($this->db->quoteName('state') . ' = :state')
                ->where($this->db->quoteName('id') . ' = :voteId')
                ->bind(':state', $newState)
                ->bind(':voteId', $voteId, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();
        }

        return $newState;
    }

    public function startVote(int $voteId, string $targetState, int $userId): void
    {
        if (!in_array($targetState, ['test', 'active'], true)) {
            throw new \InvalidArgumentException('Unsupported vote state.');
        }

        $state = $this->refreshReadiness($voteId);
        $vote = $this->getVote($voteId);
        if (!$vote || !in_array($state, ['ready', 'test', 'active', 'paused'], true)) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_READY'));
        }

        $now = Factory::getDate()->toSql();
        $this->db->transactionStart();
        try {
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__oskarazbalsas_votes'))
                ->set([
                    $this->db->quoteName('state') . ' = :state',
                    $this->db->quoteName('started_at') . ' = COALESCE(' . $this->db->quoteName('started_at') . ', :now)',
                    $this->db->quoteName('started_by') . ' = CASE WHEN ' . $this->db->quoteName('started_by') . ' = 0 THEN :uid ELSE ' . $this->db->quoteName('started_by') . ' END',
                ])
                ->where($this->db->quoteName('id') . ' = :voteId')
                ->bind(':state', $targetState)
                ->bind(':now', $now)
                ->bind(':uid', $userId, ParameterType::INTEGER)
                ->bind(':voteId', $voteId, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();

            if ((string) $vote->voting_mode === 'automatic') {
                $questionQuery = $this->db->getQuery(true)
                    ->update($this->db->quoteName('#__oskarazbalsas_questions'))
                    ->set($this->db->quoteName('voting_state') . ' = ' . $this->db->quote('active'))
                    ->set($this->db->quoteName('voting_started_at') . ' = COALESCE(' . $this->db->quoteName('voting_started_at') . ', ' . $this->db->quote($now) . ')')
                    ->where($this->db->quoteName('vote_id') . ' = ' . (int) $voteId)
                    ->where($this->db->quoteName('voting_state') . ' <> ' . $this->db->quote('finished'));
                $this->db->setQuery($questionQuery)->execute();
            }

            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }

    public function setVoteState(int $voteId, string $state, int $userId): void
    {
        if ($state === 'active') {
            $this->startVote($voteId, 'active', $userId);
            return;
        }
        if (!in_array($state, ['paused', 'finished'], true)) {
            throw new \InvalidArgumentException('Unsupported vote state.');
        }

        $now = Factory::getDate()->toSql();
        $sets = [$this->db->quoteName('state') . ' = :state'];
        if ($state === 'paused') {
            $sets[] = $this->db->quoteName('paused_at') . ' = :now';
            $sets[] = $this->db->quoteName('paused_by') . ' = :uid';
        } else {
            $sets[] = $this->db->quoteName('finished_at') . ' = :now';
            $sets[] = $this->db->quoteName('finished_by') . ' = :uid';
            $sets[] = $this->db->quoteName('ends_at') . ' = :now';
        }

        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__oskarazbalsas_votes'))
            ->set($sets)
            ->where($this->db->quoteName('id') . ' = :voteId')
            ->bind(':state', $state)
            ->bind(':now', $now)
            ->bind(':uid', $userId, ParameterType::INTEGER)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();

        if ($state === 'finished') {
            $this->db->setQuery(
                $this->db->getQuery(true)
                    ->update($this->db->quoteName('#__oskarazbalsas_questions'))
                    ->set($this->db->quoteName('voting_state') . ' = ' . $this->db->quote('finished'))
                    ->set($this->db->quoteName('voting_finished_at') . ' = COALESCE(' . $this->db->quoteName('voting_finished_at') . ', ' . $this->db->quote($now) . ')')
                    ->where($this->db->quoteName('vote_id') . ' = ' . (int) $voteId)
                    ->where($this->db->quoteName('voting_state') . ' <> ' . $this->db->quote('finished'))
            )->execute();
        }
    }

    public function changeQuestionState(int $voteId, int $questionId, string $state, int $userId): void
    {
        $vote = $this->getVote($voteId);
        if (!$vote || (string) $vote->voting_mode !== 'manual') {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_MANUAL_MODE_REQUIRED'));
        }

        $now = Factory::getDate()->toSql();
        $this->db->transactionStart();
        try {
            if ($state === 'active') {
                $currentState = $this->refreshReadiness($voteId);
                if (!in_array($currentState, ['ready', 'test', 'active', 'paused'], true)) {
                    throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_READY'));
                }
                $this->setParentVoteActive($voteId, $userId, $now);
                $this->activateQuestion($voteId, $questionId, $now);
            } elseif ($state === 'paused') {
                $this->updateQuestion($voteId, $questionId, 'paused', $now);
            } elseif ($state === 'finished') {
                $this->updateQuestion($voteId, $questionId, 'finished', $now);

                // Rankiniame režime kitas klausimas niekada nepaleidžiamas automatiškai.
                // Administratorius pats pasirenka, kada paleisti kiekvieną klausimą.
                if ($this->countUnfinishedQuestions($voteId) === 0) {
                    $this->setVoteState($voteId, 'finished', $userId);
                }
            } else {
                throw new \InvalidArgumentException('Unsupported question state.');
            }
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();
            throw $e;
        }
    }

    private function activateQuestion(int $voteId, int $questionId, string $now): void
    {
        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__oskarazbalsas_questions'))
            ->set($this->db->quoteName('voting_state') . ' = ' . $this->db->quote('paused'))
            ->where($this->db->quoteName('vote_id') . ' = ' . (int) $voteId)
            ->where($this->db->quoteName('id') . ' <> ' . (int) $questionId)
            ->where($this->db->quoteName('voting_state') . ' = ' . $this->db->quote('active'));
        $this->db->setQuery($query)->execute();

        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__oskarazbalsas_questions'))
            ->set([
                $this->db->quoteName('state') . ' = 1',
                $this->db->quoteName('voting_state') . ' = ' . $this->db->quote('active'),
                $this->db->quoteName('voting_started_at') . ' = COALESCE(' . $this->db->quoteName('voting_started_at') . ', ' . $this->db->quote($now) . ')',
            ])
            ->where($this->db->quoteName('vote_id') . ' = ' . (int) $voteId)
            ->where($this->db->quoteName('id') . ' = ' . (int) $questionId)
            ->where($this->db->quoteName('voting_state') . ' <> ' . $this->db->quote('finished'));
        $this->db->setQuery($query)->execute();
        if ($this->db->getAffectedRows() < 1) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_QUESTION_NOT_FOUND'));
        }
    }

    private function updateQuestion(int $voteId, int $questionId, string $state, string $now): void
    {
        $sets = [$this->db->quoteName('voting_state') . ' = ' . $this->db->quote($state)];
        if ($state === 'finished') {
            $sets[] = $this->db->quoteName('voting_finished_at') . ' = ' . $this->db->quote($now);
        }
        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__oskarazbalsas_questions'))
            ->set($sets)
            ->where($this->db->quoteName('vote_id') . ' = ' . (int) $voteId)
            ->where($this->db->quoteName('id') . ' = ' . (int) $questionId)
            ->where($this->db->quoteName('voting_state') . ' <> ' . $this->db->quote('finished'));
        $this->db->setQuery($query)->execute();
    }

    private function setParentVoteActive(int $voteId, int $userId, string $now): void
    {
        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__oskarazbalsas_votes'))
            ->set([
                $this->db->quoteName('state') . ' = ' . $this->db->quote('active'),
                $this->db->quoteName('started_at') . ' = COALESCE(' . $this->db->quoteName('started_at') . ', ' . $this->db->quote($now) . ')',
                $this->db->quoteName('started_by') . ' = CASE WHEN ' . $this->db->quoteName('started_by') . ' = 0 THEN ' . (int) $userId . ' ELSE ' . $this->db->quoteName('started_by') . ' END',
            ])
            ->where($this->db->quoteName('id') . ' = ' . (int) $voteId);
        $this->db->setQuery($query)->execute();
    }

    private function getVote(int $voteId): ?object
    {
        $query = $this->db->getQuery(true)
            ->select([$this->db->quoteName('id'), $this->db->quoteName('title'), $this->db->quoteName('state'), $this->db->quoteName('voting_mode')])
            ->from($this->db->quoteName('#__oskarazbalsas_votes'))
            ->where($this->db->quoteName('id') . ' = :voteId')
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        return $this->db->setQuery($query)->loadObject() ?: null;
    }

    private function getActiveQuestionId(int $voteId): int
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('id'))
            ->from($this->db->quoteName('#__oskarazbalsas_questions'))
            ->where($this->db->quoteName('vote_id') . ' = :voteId')
            ->where($this->db->quoteName('state') . ' = 1')
            ->where($this->db->quoteName('voting_state') . ' = ' . $this->db->quote('active'))
            ->order([$this->db->quoteName('ordering') . ' ASC', $this->db->quoteName('id') . ' ASC'])
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        return (int) $this->db->setQuery($query, 0, 1)->loadResult();
    }


    private function countUnfinishedQuestions(int $voteId): int
    {
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__oskarazbalsas_questions'))
            ->where($this->db->quoteName('vote_id') . ' = :voteId')
            ->where($this->db->quoteName('state') . ' = 1')
            ->where($this->db->quoteName('voting_state') . ' <> ' . $this->db->quote('finished'))
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        return (int) $this->db->setQuery($query)->loadResult();
    }

    private function getNextQuestionId(int $voteId, int $afterQuestionId): int
    {
        $afterOrdering = 0;
        if ($afterQuestionId > 0) {
            $afterOrdering = (int) $this->db->setQuery(
                $this->db->getQuery(true)
                    ->select($this->db->quoteName('ordering'))
                    ->from($this->db->quoteName('#__oskarazbalsas_questions'))
                    ->where($this->db->quoteName('id') . ' = ' . (int) $afterQuestionId)
                    ->where($this->db->quoteName('vote_id') . ' = ' . (int) $voteId)
            )->loadResult();
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('id'))
            ->from($this->db->quoteName('#__oskarazbalsas_questions'))
            ->where($this->db->quoteName('vote_id') . ' = :voteId')
            ->where($this->db->quoteName('state') . ' = 1')
            ->where($this->db->quoteName('voting_state') . ' <> ' . $this->db->quote('finished'));
        if ($afterQuestionId > 0) {
            $query->where('(' . $this->db->quoteName('ordering') . ' > :ordering OR ('
                . $this->db->quoteName('ordering') . ' = :ordering AND ' . $this->db->quoteName('id') . ' > :afterId))')
                ->bind(':ordering', $afterOrdering, ParameterType::INTEGER)
                ->bind(':afterId', $afterQuestionId, ParameterType::INTEGER);
        }
        $query->order([$this->db->quoteName('ordering') . ' ASC', $this->db->quoteName('id') . ' ASC'])
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        return (int) $this->db->setQuery($query, 0, 1)->loadResult();
    }
}
