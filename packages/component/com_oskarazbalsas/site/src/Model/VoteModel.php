<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

namespace Oskaraz\Component\OskarazBalsas\Site\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ItemModel;
use Joomla\Database\ParameterType;
use stdClass;

final class VoteModel extends ItemModel
{
    /** @var array<int, ?stdClass> */
    private array $itemCache = [];
    /** @var array<int, array<int, stdClass>> */
    private array $questionsCache = [];
    /** @var array<int, ?stdClass> */
    private array $voterCache = [];
    /** @var array<string, bool> */
    private array $hasVotedCache = [];

    public function getItem($pk = null): ?stdClass
    {
        $voteId = (int) ($pk ?: $this->getVoteId());

        if ($voteId < 1) {
            return null;
        }

        if (array_key_exists($voteId, $this->itemCache)) {
            return $this->itemCache[$voteId];
        }

        $db = $this->getDatabase();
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
                $db->quoteName('v.created'),
                $db->quoteName('v.quorum_required'),
                $db->quoteName('v.quorum_count'),
                $db->quoteName('v.organization_name'),
                $db->quoteName('v.organization_code'),
                $db->quoteName('v.organization_address'),
                $db->quoteName('v.organization_logo'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_votes', 'v'))
            ->where($db->quoteName('v.id') . ' = :voteId')
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $item = $db->setQuery($query)->loadObject();

        return $this->itemCache[$voteId] = ($item ?: null);
    }

    /**
     * Grąžina balsavimo klausimus su pasirinkimais.
     * Pirmajame veikiančiame etape balsas pateikiamas už visą automatinio
     * balsavimo biuletenį vienu veiksmu.
     *
     * @return array<int, stdClass>
     */
    public function getQuestions(): array
    {
        $voteId = $this->getVoteId();

        if ($voteId < 1) {
            return [];
        }

        if (array_key_exists($voteId, $this->questionsCache)) {
            return $this->questionsCache[$voteId];
        }

        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('q.id'),
                $db->quoteName('q.vote_id'),
                $db->quoteName('q.title'),
                $db->quoteName('q.description'),
                $db->quoteName('q.question_type'),
                $db->quoteName('q.seats_count'),
                $db->quoteName('q.min_choices'),
                $db->quoteName('q.max_choices'),
                $db->quoteName('q.required'),
                $db->quoteName('q.ordering'),
                $db->quoteName('q.voting_state'),
            ])
            ->from($db->quoteName('#__oskarazbalsas_questions', 'q'))
            ->where($db->quoteName('q.vote_id') . ' = :voteId');

        $vote = $this->getItem($voteId);

        if ($vote && $vote->voting_mode === 'manual') {
            $query->where($db->quoteName('q.voting_state') . ' = ' . $db->quote('active'));
        } else {
            $query->where($db->quoteName('q.state') . ' = 1');
        }

        $query->order([
                $db->quoteName('q.ordering') . ' ASC',
                $db->quoteName('q.id') . ' ASC',
            ])
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $questions = $db->setQuery($query)->loadObjectList() ?: [];

        $optionsByQuestion = [];
        $questionIds = array_map(static fn (object $question): int => (int) $question->id, $questions);

        if ($questionIds) {
            $optionQuery = $db->getQuery(true)
                ->select([
                    $db->quoteName('qo.id'), $db->quoteName('qo.question_id'),
                    $db->quoteName('qo.option_type'), $db->quoteName('qo.title'),
                    $db->quoteName('qo.candidate_id'), $db->quoteName('qo.candidate_name_snapshot'),
                    $db->quoteName('qo.candidate_photo_snapshot'), $db->quoteName('qo.candidate_email_snapshot'),
                    $db->quoteName('qo.candidate_phone_snapshot'), $db->quoteName('qo.candidate_description_snapshot'),
                    $db->quoteName('qo.show_photo'), $db->quoteName('qo.show_email'),
                    $db->quoteName('qo.show_phone'), $db->quoteName('qo.show_description'),
                    $db->quoteName('qo.ordering'),
                ])
                ->from($db->quoteName('#__oskarazbalsas_question_options', 'qo'))
                ->where($db->quoteName('qo.question_id') . ' IN (' . implode(',', $questionIds) . ')')
                ->where($db->quoteName('qo.state') . ' = 1')
                ->order([
                    $db->quoteName('qo.question_id') . ' ASC',
                    $db->quoteName('qo.ordering') . ' ASC',
                    $db->quoteName('qo.id') . ' ASC',
                ]);
            foreach ($db->setQuery($optionQuery)->loadObjectList() ?: [] as $option) {
                $optionsByQuestion[(int) $option->question_id][] = $option;
            }
        }

        foreach ($questions as $question) {
            $question->options = $optionsByQuestion[(int) $question->id] ?? [];
        }

        return $this->questionsCache[$voteId] = $questions;
    }

    /** @return array<int, stdClass> */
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

    public function isEligible(): bool
    {
        return $this->getVoter() !== null;
    }

    public function getEligible(): bool
    {
        return $this->isEligible();
    }

    public function getVoter(?int $voteId = null): ?stdClass
    {
        $app = Factory::getApplication();
        $userId = (int) $app->getIdentity()->id;
        $voteId = $voteId ?: $this->getVoteId();
        $status = 'eligible';

        if ($voteId < 1) {
            return null;
        }

        if (array_key_exists($voteId, $this->voterCache)) {
            return $this->voterCache[$voteId];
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
            ->where($db->quoteName('voter.status') . ' = :status')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':status', $status);

        $temporaryVoterId = (int) $app->getSession()->get(
            'temporary_voter.' . $voteId,
            0,
            'com_oskarazbalsas'
        );

        if ($temporaryVoterId > 0) {
            $now = Factory::getDate()->toSql();
            $query->where($db->quoteName('voter.id') . ' = :temporaryVoterId')
                ->where(
                    '(' . $db->quoteName('voter.expires_at') . ' IS NULL'
                    . ' OR ' . $db->quoteName('voter.expires_at') . ' >= :now)'
                )
                ->bind(':temporaryVoterId', $temporaryVoterId, ParameterType::INTEGER)
                ->bind(':now', $now);
        } elseif ($userId > 0) {
            $query->where($db->quoteName('voter.user_id') . ' = :userId')
                ->bind(':userId', $userId, ParameterType::INTEGER);
        } else {
            return $this->voterCache[$voteId] = null;
        }

        $voter = $db->setQuery($query)->loadObject();

        return $this->voterCache[$voteId] = ($voter ?: null);
    }

    public function hasVoted(): bool
    {
        $voter = $this->getVoter();
        $vote = $this->getItem();

        if (!$voter || !$vote) {
            return false;
        }

        $db = $this->getDatabase();
        $voteId = $this->getVoteId();
        $voterId = (int) $voter->id;
        $cacheKey = $voteId . ':' . $voterId . ':' . (string) $vote->voting_mode;

        if (array_key_exists($cacheKey, $this->hasVotedCache)) {
            return $this->hasVotedCache[$cacheKey];
        }

        $questionId = $vote->voting_mode === 'manual'
            ? $this->getActiveManualQuestionId($voteId)
            : 0;

        if ($vote->voting_mode === 'manual' && $questionId < 1) {
            return $this->hasVotedCache[$cacheKey] = false;
        }

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__oskarazbalsas_voter_submissions'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voter_id') . ' = :voterId')
            ->where($db->quoteName('question_id') . ' = :questionId')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':voterId', $voterId, ParameterType::INTEGER)
            ->bind(':questionId', $questionId, ParameterType::INTEGER);

        return $this->hasVotedCache[$cacheKey] = ((int) $db->setQuery($query)->loadResult() > 0);
    }

    public function getCanVote(): bool
    {
        return $this->canVote();
    }

    public function getHasVoted(): bool
    {
        return $this->hasVoted();
    }

    public function canVote(): bool
    {
        $vote = $this->getItem();

        if (!$vote || !$this->isEligible() || !$this->isVotingStateOpen($vote->state)) {
            return false;
        }

        if (!in_array($vote->voting_mode, ['automatic', 'manual'], true)) {
            return false;
        }

        $now = Factory::getDate()->toSql();

        if ($this->hasDateValue($vote->starts_at) && $vote->starts_at > $now) {
            return false;
        }

        if ($this->hasDateValue($vote->ends_at) && $vote->ends_at < $now) {
            return false;
        }

        if ($vote->voting_mode === 'manual' && $this->getActiveManualQuestionId((int) $vote->id) < 1) {
            return false;
        }

        if (!$this->getQuestions()) {
            return false;
        }

        return !$this->hasVoted();
    }

    /**
     * Patikrina pasirinkimus ir atominiu veiksmu išsaugo biuletenį.
     */
    public function submitBallot(int $voteId, array $answers): void
    {
        if ($voteId < 1) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_AVAILABLE'));
        }

        $app = Factory::getApplication();
        $userId = (int) $app->getIdentity()->id;

        // Modelio metodai skaito ID iš užklausos; submit užklausoje jį nustatome aiškiai.
        $app->getInput()->set('id', $voteId);

        $vote = $this->getItem($voteId);
        $voter = $this->getVoter($voteId);

        if (!$vote || !$this->isVotingStateOpen($vote->state)) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_ACTIVE'));
        }

        if (!in_array($vote->voting_mode, ['automatic', 'manual'], true)) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_AVAILABLE'));
        }

        if (!$voter) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_NOT_ELIGIBLE'));
        }

        $now = Factory::getDate()->toSql();

        if ($this->hasDateValue($vote->starts_at) && $vote->starts_at > $now) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_STARTED'));
        }

        if ($this->hasDateValue($vote->ends_at) && $vote->ends_at < $now) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_ENDED'));
        }

        $questions = $this->getQuestions();

        if (!$questions) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_NO_QUESTIONS'));
        }

        $validated = [];

        foreach ($questions as $question) {
            $questionId = (int) $question->id;
            $raw = $answers[$questionId] ?? [];

            if ($question->question_type === 'candidate_ranking') {
                $ranking = is_array($raw) ? $raw : [];
                $requiredRanks = max(1, (int) $question->seats_count);
                $usedRanks = [];

                foreach ($ranking as $optionId => $position) {
                    $optionId = (int) $optionId;
                    $position = (int) $position;
                    if ($position < 1) continue;

                    $allowedOption = false;
                    foreach ($question->options as $option) {
                        if ((int) $option->id === $optionId) {
                            $allowedOption = true;
                            break;
                        }
                    }
                    if (!$allowedOption || $position > $requiredRanks || isset($usedRanks[$position])) {
                        throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_INVALID_RANKING'));
                    }
                    $usedRanks[$position] = true;
                    $validated[] = [
                        'question_id' => $questionId,
                        'option_id' => $optionId,
                        'rank_position' => $position,
                        'points' => $requiredRanks - $position + 1,
                    ];
                }

                if (count($usedRanks) !== $requiredRanks) {
                    throw new \RuntimeException(
                        Text::sprintf('COM_OSKARAZBALSAS_RANKING_COUNT_INVALID', $question->title, $requiredRanks)
                    );
                }
                continue;
            }

            $selected = is_array($raw) ? $raw : [$raw];
            $selected = array_values(array_unique(array_filter(array_map('intval', $selected))));

            $allowed = [];
            foreach ($question->options as $option) {
                $allowed[(int) $option->id] = true;
            }

            foreach ($selected as $optionId) {
                if (!isset($allowed[$optionId])) {
                    throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_INVALID_SELECTION'));
                }
            }

            $count = count($selected);
            $minimum = (int) $question->min_choices;
            $maximum = (int) $question->max_choices;

            if ((int) $question->required === 1 && $count === 0) {
                throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_QUESTION_REQUIRED', $question->title));
            }

            if ($count < $minimum || $count > $maximum) {
                throw new \RuntimeException(
                    Text::sprintf('COM_OSKARAZBALSAS_SELECTION_COUNT_INVALID', $question->title, $minimum, $maximum)
                );
            }

            if ($question->question_type === 'single' && $count > 1) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_INVALID_SELECTION'));
            }

            foreach ($selected as $optionId) {
                $validated[] = [
                    'question_id' => $questionId,
                    'option_id' => $optionId,
                    'rank_position' => null,
                    'points' => 1,
                ];
            }
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            // Serialize submissions for the same voter and re-check all mutable
            // voting state inside the transaction. This closes the window where
            // an administrator could finish a vote between validation and insert.
            $lockedVoterQuery = $db->getQuery(true)
                    ->select([$db->quoteName('id'), $db->quoteName('status')])
                    ->from($db->quoteName('#__oskarazbalsas_voters'))
                    ->where($db->quoteName('id') . ' = ' . (int) $voter->id)
                    ->where($db->quoteName('vote_id') . ' = ' . $voteId);
            $lockedVoter = $db->setQuery((string) $lockedVoterQuery . ' FOR UPDATE')->loadObject();
            $lockedVoteQuery = $db->getQuery(true)
                    ->select([
                        $db->quoteName('state'),
                        $db->quoteName('voting_mode'),
                        $db->quoteName('starts_at'),
                        $db->quoteName('ends_at'),
                    ])
                    ->from($db->quoteName('#__oskarazbalsas_votes'))
                    ->where($db->quoteName('id') . ' = ' . $voteId);
            $lockedVote = $db->setQuery((string) $lockedVoteQuery . ' FOR UPDATE')->loadObject();

            if (!$lockedVoter || (string) $lockedVoter->status !== 'eligible' || !$lockedVote) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_NOT_ELIGIBLE'));
            }
            if (!$this->isVotingStateOpen($lockedVote->state)) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_ACTIVE'));
            }
            if ($this->hasDateValue($lockedVote->starts_at) && $lockedVote->starts_at > $now) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_NOT_STARTED'));
            }
            if ($this->hasDateValue($lockedVote->ends_at) && $lockedVote->ends_at < $now) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTE_ENDED'));
            }

            $submissionQuestionId = $vote->voting_mode === 'automatic' ? 0 : (int) ($questions[0]->id ?? 0);
            if ($vote->voting_mode === 'manual') {
                $activeQuestionQuery = $db->getQuery(true)
                        ->select($db->quoteName('id'))
                        ->from($db->quoteName('#__oskarazbalsas_questions'))
                        ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                        ->where($db->quoteName('voting_state') . ' = ' . $db->quote('active'))
                        ->order([$db->quoteName('ordering') . ' ASC', $db->quoteName('id') . ' ASC']);
                $activeQuestionId = (int) $db->setQuery(
                    (string) $activeQuestionQuery . ' FOR UPDATE'
                )->loadResult();
                if ($activeQuestionId < 1 || $activeQuestionId !== $submissionQuestionId) {
                    throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_NO_QUESTIONS'));
                }
            }

            $alreadySubmitted = (int) $db->setQuery(
                $db->getQuery(true)
                    ->select('COUNT(*)')
                    ->from($db->quoteName('#__oskarazbalsas_voter_submissions'))
                    ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                    ->where($db->quoteName('voter_id') . ' = ' . (int) $voter->id)
                    ->where($db->quoteName('question_id') . ' = ' . $submissionQuestionId)
            )->loadResult();
            if ($alreadySubmitted > 0) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_ALREADY_VOTED'));
            }

            $isSecret = (string) $vote->visibility === 'secret';
            $recordedAt = $isSecret
                ? (string) ($vote->started_at ?: $vote->created)
                : $now;
            $ballot = null;

            if (!$isSecret) {
                $ballot = $db->setQuery(
                    $db->getQuery(true)
                        ->select('*')
                        ->from($db->quoteName('#__oskarazbalsas_ballots'))
                        ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                        ->where($db->quoteName('voter_id') . ' = ' . (int) $voter->id)
                )->loadObject();
            }

            if ($vote->voting_mode === 'automatic' && $ballot) {
                throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_ALREADY_VOTED'));
            }

            if (!$ballot) {
                $ballot = (object) [
                    'vote_id' => $voteId,
                    'voter_id' => $isSecret ? null : (int) $voter->id,
                    'user_id' => $isSecret ? null : $userId,
                    'ballot_hash' => hash('sha256', random_bytes(32) . ':' . $voteId . ':' . $voter->id . ':' . microtime(true)),
                    'submitted_at' => $recordedAt,
                    'created' => $recordedAt,
                ];
                $db->insertObject('#__oskarazbalsas_ballots', $ballot, 'id');
            }

            foreach ($questions as $question) {
                $questionId = (int) $question->id;
                $alreadySubmitted = (int) $db->setQuery(
                    $db->getQuery(true)
                        ->select('COUNT(*)')
                        ->from($db->quoteName('#__oskarazbalsas_ballot_questions'))
                        ->where($db->quoteName('ballot_id') . ' = ' . (int) $ballot->id)
                        ->where($db->quoteName('question_id') . ' = ' . $questionId)
                )->loadResult();

                if ($alreadySubmitted > 0) {
                    throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_ALREADY_VOTED'));
                }
            }

            foreach ($validated as $answer) {
                $row = (object) [
                    'ballot_id' => (int) $ballot->id,
                    'vote_id' => $voteId,
                    'question_id' => $answer['question_id'],
                    'option_id' => $answer['option_id'],
                    'rank_position' => $answer['rank_position'],
                    'points' => $answer['points'],
                    'created' => $now,
                ];
                $db->insertObject('#__oskarazbalsas_ballot_answers', $row);
            }

            foreach ($questions as $question) {
                $submission = (object) [
                    'ballot_id' => (int) $ballot->id,
                    'vote_id' => $voteId,
                    'question_id' => (int) $question->id,
                    'submitted_at' => $recordedAt,
                    'created' => $recordedAt,
                ];
                $db->insertObject('#__oskarazbalsas_ballot_questions', $submission);

                if ($vote->voting_mode === 'manual') {
                    $voterSubmission = (object) [
                        'vote_id' => $voteId,
                        'voter_id' => (int) $voter->id,
                        'question_id' => (int) $question->id,
                        'submitted_at' => $recordedAt,
                        'created' => $recordedAt,
                    ];
                    $db->insertObject('#__oskarazbalsas_voter_submissions', $voterSubmission);
                }
            }

            if ($vote->voting_mode === 'automatic') {
                $voterSubmission = (object) [
                    'vote_id' => $voteId,
                    'voter_id' => (int) $voter->id,
                    'question_id' => 0,
                    'submitted_at' => $recordedAt,
                    'created' => $recordedAt,
                ];
                $db->insertObject('#__oskarazbalsas_voter_submissions', $voterSubmission);
            }

            $markCompleted = $vote->voting_mode === 'automatic' || $this->allQuestionsSubmitted(
                $voteId,
                (int) $voter->id
            );

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__oskarazbalsas_voters'))
                ->set($db->quoteName('voted_at') . ' = :votedAt')
                ->where($db->quoteName('id') . ' = :voterId')
                ->where($db->quoteName('vote_id') . ' = :voteId')
                ->bind(':votedAt', $recordedAt)
                ->bind(':voterId', $voter->id, ParameterType::INTEGER)
                ->bind(':voteId', $voteId, ParameterType::INTEGER);
            if ($markCompleted) {
                $db->setQuery($query)->execute();
            }

            if (!$isSecret) {
                $audit = (object) [
                    'vote_id' => $voteId,
                    'user_id' => $userId,
                    'action' => $vote->voting_mode === 'manual' ? 'question_ballot_submitted' : 'ballot_submitted',
                    'ip_address' => (string) $app->getInput()->server->getString('REMOTE_ADDR'),
                    'details' => json_encode([
                        'voter_id' => (int) $voter->id,
                        'ballot_id' => (int) $ballot->id,
                        'answers' => count($validated),
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'created' => $now,
                ];
                $db->insertObject('#__oskarazbalsas_audit', $audit);
            }

            $db->transactionCommit();
        } catch (\Throwable $exception) {
            $db->transactionRollback();
            throw $exception;
        }
    }

    public function getCanViewResults(): bool
    {
        $vote = $this->getItem();

        if (!$vote) {
            return false;
        }

        return match ((string) $vote->results_mode) {
            'immediate' => true,
            'eligible' => $this->isEligible(),
            'voters_voted' => $this->hasVoted(),
            'after_close' => in_array((string) $vote->state, ['finished', 'archived'], true),
            default => false,
        };
    }

    public function getStatistics(): object
    {
        $vote = $this->getItem();
        $stats = (object) [
            'eligible' => 0,
            'voted' => 0,
            'not_voted' => 0,
            'participation' => 0.0,
            'quorum_required' => false,
            'quorum_count' => 0,
            'quorum_reached' => true,
            'questions' => [],
        ];

        if (!$vote || !$this->getCanViewResults()) {
            return $stats;
        }

        $voteId = (int) $vote->id;
        $db = $this->getDatabase();
        $eligibleStatus = 'eligible';

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('status') . ' = :status')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':status', $eligibleStatus);
        $stats->eligible = (int) $db->setQuery($query)->loadResult();

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voted_at') . ' IS NOT NULL')
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        $stats->voted = (int) $db->setQuery($query)->loadResult();
        $stats->not_voted = max(0, $stats->eligible - $stats->voted);
        $stats->participation = $stats->eligible > 0
            ? round(($stats->voted / $stats->eligible) * 100, 2)
            : 0.0;
        $stats->quorum_required = (bool) $vote->quorum_required;
        $stats->quorum_count = (int) $vote->quorum_count;
        $stats->quorum_reached = !$stats->quorum_required || $stats->voted >= $stats->quorum_count;

        $questions = $db->setQuery(
            $db->getQuery(true)
                ->select([
                    $db->quoteName('id'),
                    $db->quoteName('title'),
                    $db->quoteName('question_type'),
                    $db->quoteName('seats_count'),
                    $db->quoteName('ordering'),
                ])
                ->from($db->quoteName('#__oskarazbalsas_questions'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('state') . ' = 1')
                ->order([$db->quoteName('ordering') . ' ASC', $db->quoteName('id') . ' ASC'])
        )->loadObjectList() ?: [];

        $resultsByQuestion = [];
        if ($questions) {
            $questionIds = array_map(static fn (object $question): int => (int) $question->id, $questions);
            $resultQuery = $db->getQuery(true)
                ->select([
                    $db->quoteName('o.id'), $db->quoteName('o.question_id'),
                    $db->quoteName('o.title'), $db->quoteName('o.ordering'),
                    'CASE WHEN ' . $db->quoteName('q.question_type') . ' = ' . $db->quote('candidate_ranking')
                        . ' THEN COALESCE(SUM(' . $db->quoteName('a.points') . '), 0)'
                        . ' ELSE COUNT(' . $db->quoteName('a.id') . ') END AS ' . $db->quoteName('votes'),
                    'COUNT(' . $db->quoteName('a.id') . ') AS ' . $db->quoteName('selections'),
                    'SUM(CASE WHEN ' . $db->quoteName('a.rank_position') . ' = 1 THEN 1 ELSE 0 END) AS ' . $db->quoteName('first_places'),
                ])
                ->from($db->quoteName('#__oskarazbalsas_question_options', 'o'))
                ->join('INNER', $db->quoteName('#__oskarazbalsas_questions', 'q')
                    . ' ON ' . $db->quoteName('q.id') . ' = ' . $db->quoteName('o.question_id'))
                ->leftJoin($db->quoteName('#__oskarazbalsas_ballot_answers', 'a')
                    . ' ON ' . $db->quoteName('a.option_id') . ' = ' . $db->quoteName('o.id')
                    . ' AND ' . $db->quoteName('a.vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('o.question_id') . ' IN (' . implode(',', $questionIds) . ')')
                ->where($db->quoteName('o.state') . ' = 1')
                ->group([
                    $db->quoteName('o.id'), $db->quoteName('o.question_id'),
                    $db->quoteName('o.title'), $db->quoteName('o.ordering'),
                    $db->quoteName('q.question_type'),
                ])
                ->order([
                    $db->quoteName('o.question_id') . ' ASC', $db->quoteName('votes') . ' DESC',
                    $db->quoteName('first_places') . ' DESC', $db->quoteName('o.ordering') . ' ASC',
                ]);
            foreach ($db->setQuery($resultQuery)->loadObjectList() ?: [] as $result) {
                $resultsByQuestion[(int) $result->question_id][] = $result;
            }
        }

        foreach ($questions as $question) {
            $question->results = $resultsByQuestion[(int) $question->id] ?? [];
            $question->total_votes = array_sum(array_map(static fn($row): int => (int) $row->votes, $question->results));

            foreach ($question->results as $row) {
                $row->percent = $question->total_votes > 0
                    ? round(((int) $row->votes / $question->total_votes) * 100, 2)
                    : 0.0;
            }

            $this->decorateElectionResults($question);
        }

        $stats->questions = $questions;

        return $stats;
    }

    private function decorateElectionResults(object $question): void
    {
        if (!in_array((string) ($question->question_type ?? ''), ['candidate_election', 'candidate_ranking'], true) || !$question->results) {
            return;
        }

        $seats = max(0, (int) ($question->seats_count ?? 0));
        if ((string) $question->question_type === 'candidate_ranking') {
            $previousKey = null;
            $rank = 0;
            foreach ($question->results as $index => $row) {
                $key = (int) $row->votes . ':' . (int) ($row->first_places ?? 0);
                if ($key !== $previousKey) $rank = $index + 1;
                $row->rank = $rank;
                $row->winner = $seats > 0 && $index < $seats;
                $row->boundary_tie = false;
                $row->separator_before = $seats > 0 && $index === $seats;
                $previousKey = $key;
            }
            $question->boundary_tie = false;
            return;
        }

        if ($seats === 0) {
            $previousVotes = null;
            $rank = 0;

            foreach ($question->results as $index => $row) {
                if ($previousVotes === null || (int) $row->votes < $previousVotes) {
                    $rank = $index + 1;
                }
                $row->rank = $rank;
                $row->winner = false;
                $row->boundary_tie = false;
                $row->separator_before = false;
                $previousVotes = (int) $row->votes;
            }

            $question->boundary_tie = false;
            return;
        }
        $cutoffIndex = min($seats, count($question->results)) - 1;
        $cutoffVotes = (int) $question->results[$cutoffIndex]->votes;
        $aboveCutoff = count(array_filter(
            $question->results,
            static fn($row): bool => (int) $row->votes > $cutoffVotes
        ));
        $atCutoff = count(array_filter(
            $question->results,
            static fn($row): bool => (int) $row->votes === $cutoffVotes
        ));
        $hasBoundaryTie = $aboveCutoff < $seats && ($aboveCutoff + $atCutoff) > $seats;
        $previousVotes = null;
        $rank = 0;

        foreach ($question->results as $index => $row) {
            if ($previousVotes === null || (int) $row->votes < $previousVotes) {
                $rank = $index + 1;
            }
            $row->rank = $rank;
            $row->winner = $hasBoundaryTie
                ? (int) $row->votes > $cutoffVotes
                : $index < $seats;
            $row->boundary_tie = $hasBoundaryTie && (int) $row->votes === $cutoffVotes;
            $row->separator_before = $hasBoundaryTie
                ? $index > 0 && (int) $row->votes < $cutoffVotes
                : $index === $seats;
            $previousVotes = (int) $row->votes;
        }

        $question->boundary_tie = $hasBoundaryTie;
    }

    private function getActiveManualQuestionId(int $voteId): int
    {
        if ($voteId < 1) {
            return 0;
        }

        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__oskarazbalsas_questions'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voting_state') . ' = ' . $db->quote('active'))
            ->order([$db->quoteName('ordering') . ' ASC', $db->quoteName('id') . ' ASC'])
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        return (int) $db->setQuery($query, 0, 1)->loadResult();
    }

    private function allQuestionsSubmitted(int $voteId, int $voterId): bool
    {
        $db = $this->getDatabase();

        $total = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__oskarazbalsas_questions'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('state') . ' = 1')
        )->loadResult();

        $submitted = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(DISTINCT ' . $db->quoteName('question_id') . ')')
                ->from($db->quoteName('#__oskarazbalsas_voter_submissions'))
                ->where($db->quoteName('voter_id') . ' = ' . $voterId)
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('question_id') . ' > 0')
        )->loadResult();

        return $total > 0 && $submitted >= $total;
    }

    private function isVotingStateOpen(mixed $state): bool
    {
        $state = strtolower(trim((string) $state));

        return in_array($state, ['active', 'test', 'testing'], true);
    }

    private function hasDateValue(mixed $value): bool
    {
        $value = trim((string) $value);

        return $value !== ''
            && $value !== '0000-00-00'
            && $value !== '0000-00-00 00:00:00';
    }

    private function getVoteId(): int
    {
        return Factory::getApplication()->getInput()->getInt('id');
    }
}
