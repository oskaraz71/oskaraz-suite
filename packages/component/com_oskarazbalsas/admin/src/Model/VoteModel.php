<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\Database\ParameterType;

final class VoteModel extends AdminModel
{
    public function getTable($name = 'Vote', $prefix = 'Administrator', $options = []): Table
    {
        return parent::getTable($name, $prefix, $options);
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_oskarazbalsas.vote', 'vote', ['control' => 'jform', 'load_data' => $loadData]);
        return $form ?: false;
    }

    protected function loadFormData()
    {
        $app = Factory::getApplication();
        $data = $app->getUserState('com_oskarazbalsas.edit.vote.data', []);
        if (!$data) {
            $data = $this->getItem();
        }
        return $data;
    }

    protected function prepareTable($table): void
    {
        $date = Factory::getDate()->toSql();
        $userId = (int) Factory::getApplication()->getIdentity()->id;
        if (empty($table->id)) {
            $table->created = $date;
            $table->created_by = $userId;
        } else {
            $table->modified = $date;
            $table->modified_by = $userId;
        }
    }

    public function save($data): bool
    {
        $votersText = (string) ($data['voters_text'] ?? '');
        $questionsJson = (string) ($data['questions_json'] ?? '');
        $questions = [];

        if ($questionsJson !== '') {
            $decodedQuestions = json_decode($questionsJson, true);

            if (!is_array($decodedQuestions) || json_last_error() !== JSON_ERROR_NONE) {
                $this->setError(Text::_('COM_OSKARAZBALSAS_QUESTIONS_INVALID_DATA'));
                return false;
            }

            $questions = $decodedQuestions;
        } else {
            // Backward-compatible fallback for forms submitted without JavaScript.
            $postData = Factory::getApplication()->getInput()->post->getArray();
            $questions = isset($postData['questions']) && is_array($postData['questions'])
                ? $postData['questions']
                : [];
        }

        $userGroups = array_values(array_filter(array_map('intval', (array) ($data['user_groups'] ?? []))));
        unset($data['voters_text'], $data['voters_csv'], $data['user_groups'], $data['questions_json']);

        try {
            $this->validateQuestions($questions);
        } catch (\RuntimeException $exception) {
            $this->setError($exception->getMessage());
            return false;
        }

        if (!parent::save($data)) {
            return false;
        }

        $voteId = (int) $this->getState($this->getName() . '.id');
        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $this->saveQuestions($voteId, $questions);
            $emails = $this->parseEmails($votersText);
            $csvEmails = $this->readCsvEmails();
            $emails = array_values(array_unique(array_merge($emails, $csvEmails)));

            $stats = ['added' => 0, 'existing' => 0, 'missing' => []];
            if ($emails) {
                $stats = $this->addVotersByEmails($voteId, $emails, $csvEmails ? 'csv' : 'email');
            }

            if ($userGroups) {
                $groupStats = $this->addVotersByGroups($voteId, $userGroups);
                $stats['added'] += $groupStats['added'];
                $stats['existing'] += $groupStats['existing'];
            }

            $db->transactionCommit();
            $this->enqueueImportResult($stats);
        } catch (\Throwable $e) {
            $db->transactionRollback();
            $this->setError($e->getMessage());
            return false;
        }

        return true;
    }

    private function validateQuestions(array $questions): void
    {
        foreach (array_values($questions) as $questionIndex => $questionData) {
            $number = $questionIndex + 1;
            $title = trim((string) ($questionData['title'] ?? ''));

            if ($title === '') {
                throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_QUESTION_TITLE_REQUIRED', $number));
            }

            $options = array_values(array_filter(
                (array) ($questionData['options'] ?? []),
                static fn(array $option): bool => trim((string) ($option['title'] ?? '')) !== '' || (int) ($option['candidate_id'] ?? 0) > 0
            ));

            if (count($options) < 2) {
                throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_QUESTION_OPTIONS_REQUIRED', $number));
            }

            $type = (($questionData['question_type'] ?? 'single') === 'multiple') ? 'multiple' : 'single';
            $min = max(0, (int) ($questionData['min_choices'] ?? 0));
            $max = max(1, (int) ($questionData['max_choices'] ?? 1));

            if ($type === 'multiple' && $min > $max) {
                throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_QUESTION_LIMITS_INVALID', $number));
            }

            if ($type === 'multiple' && $max > count($options)) {
                throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_QUESTION_MAX_EXCEEDS_OPTIONS', $number));
            }
        }
    }

    private function saveQuestions(int $voteId, array $questions): void
    {
        $db = $this->getDatabase();

        $existingRows = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('voting_state')])
                ->from($db->quoteName('#__oskarazbalsas_questions'))
                ->where($db->quoteName('vote_id') . ' = ' . (int) $voteId)
        )->loadObjectList('id');

        $keptIds = [];
        $ordering = 0;

        foreach (array_values($questions) as $questionData) {
            $title = trim((string) ($questionData['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $questionId = (int) ($questionData['id'] ?? 0);
            $existing = $questionId > 0 && isset($existingRows[$questionId])
                ? $existingRows[$questionId]
                : null;

            // Finished questions and their result source data are immutable.
            if ($existing && (string) $existing->voting_state === 'finished') {
                $keptIds[] = $questionId;
                continue;
            }

            $type = (($questionData['question_type'] ?? 'single') === 'multiple') ? 'multiple' : 'single';
            $min = max(0, (int) ($questionData['min_choices'] ?? ($type === 'single' ? 1 : 0)));
            $max = max(1, (int) ($questionData['max_choices'] ?? 1));
            if ($type === 'single') {
                $min = min($min, 1);
                $max = 1;
            } elseif ($min > $max) {
                $min = $max;
            }

            $question = (object) [
                'id'            => $existing ? $questionId : 0,
                'vote_id'       => $voteId,
                'title'         => $title,
                'description'   => (string) ($questionData['description'] ?? ''),
                'question_type' => $type,
                'min_choices'   => $min,
                'max_choices'   => $max,
                'required'      => !empty($questionData['required']) ? 1 : 0,
                'ordering'      => ++$ordering,
                'state'         => 1,
            ];

            if ($existing) {
                $db->updateObject('#__oskarazbalsas_questions', $question, 'id');
            } else {
                unset($question->id);
                $question->voting_state = 'waiting';
                $db->insertObject('#__oskarazbalsas_questions', $question, 'id');
                $questionId = (int) $question->id;
            }

            $keptIds[] = $questionId;

            $db->setQuery(
                $db->getQuery(true)
                    ->delete($db->quoteName('#__oskarazbalsas_question_options'))
                    ->where($db->quoteName('question_id') . ' = ' . $questionId)
            )->execute();

            $optionOrdering = 0;
            foreach ((array) ($questionData['options'] ?? []) as $optionData) {
                $candidateId = (int) ($optionData['candidate_id'] ?? 0);
                $optionTitle = trim((string) ($optionData['title'] ?? ''));
                $candidate = null;

                if ($candidateId > 0) {
                    $candidate = $db->setQuery(
                        $db->getQuery(true)
                            ->select('*')
                            ->from($db->quoteName('#__oskarazbalsas_candidates'))
                            ->where($db->quoteName('id') . ' = ' . $candidateId)
                    )->loadObject();
                    if ($candidate && $optionTitle === '') {
                        $optionTitle = trim($candidate->first_name . ' ' . $candidate->last_name);
                    }
                }

                if ($optionTitle === '') {
                    continue;
                }

                $option = (object) [
                    'question_id'                    => $questionId,
                    'option_type'                    => $candidate ? 'candidate' : 'standard',
                    'title'                          => $optionTitle,
                    'candidate_id'                   => $candidate ? $candidateId : null,
                    'candidate_name_snapshot'        => $candidate ? trim($candidate->first_name . ' ' . $candidate->last_name) : '',
                    'candidate_photo_snapshot'       => $candidate->photo ?? '',
                    'candidate_email_snapshot'       => $candidate->email ?? '',
                    'candidate_phone_snapshot'       => $candidate->phone ?? '',
                    'candidate_description_snapshot' => $candidate->description ?? '',
                    'show_photo'                     => $candidate ? (int) $candidate->show_photo : 0,
                    'show_email'                     => $candidate ? (int) $candidate->show_email : 0,
                    'show_phone'                     => $candidate ? (int) $candidate->show_phone : 0,
                    'show_description'               => $candidate ? (int) $candidate->show_description : 0,
                    'ordering'                       => ++$optionOrdering,
                    'state'                          => 1,
                ];
                $db->insertObject('#__oskarazbalsas_question_options', $option);
            }
        }

        // Delete only questions removed from the form. Finished questions remain locked.
        $removableIds = [];
        foreach ($existingRows as $existingId => $existingRow) {
            if (!in_array((int) $existingId, $keptIds, true) && (string) $existingRow->voting_state !== 'finished') {
                $removableIds[] = (int) $existingId;
            }
        }

        if ($removableIds) {
            $db->setQuery(
                $db->getQuery(true)
                    ->delete($db->quoteName('#__oskarazbalsas_question_options'))
                    ->where($db->quoteName('question_id') . ' IN (' . implode(',', $removableIds) . ')')
            )->execute();
            $db->setQuery(
                $db->getQuery(true)
                    ->delete($db->quoteName('#__oskarazbalsas_questions'))
                    ->where($db->quoteName('id') . ' IN (' . implode(',', $removableIds) . ')')
                    ->where($db->quoteName('vote_id') . ' = ' . (int) $voteId)
            )->execute();
        }
    }

    public function getQuestions(): array
    {
        $voteId = (int) $this->getState($this->getName() . '.id');
        if (!$voteId) {
            return [];
        }

        $db = $this->getDatabase();
        $questions = $db->setQuery(
            $db->getQuery(true)
                ->select('*')
                ->from($db->quoteName('#__oskarazbalsas_questions'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->order($db->quoteName('ordering') . ' ASC')
        )->loadObjectList();

        foreach ($questions as $question) {
            $question->options = $db->setQuery(
                $db->getQuery(true)
                    ->select('*')
                    ->from($db->quoteName('#__oskarazbalsas_question_options'))
                    ->where($db->quoteName('question_id') . ' = ' . (int) $question->id)
                    ->order($db->quoteName('ordering') . ' ASC')
            )->loadObjectList();
        }

        return $questions;
    }

    public function getCandidates(): array
    {
        $db = $this->getDatabase();
        return $db->setQuery(
            $db->getQuery(true)
                ->select(['id', 'first_name', 'last_name'])
                ->from($db->quoteName('#__oskarazbalsas_candidates'))
                ->where($db->quoteName('state') . ' = 1')
                ->order($db->quoteName('last_name') . ' ASC, ' . $db->quoteName('first_name') . ' ASC')
        )->loadObjectList();
    }

    public function importVoters(int $voteId, string $votersText, array $userGroups = []): array
    {
        if ($voteId <= 0) {
            throw new \InvalidArgumentException(Text::_('COM_OSKARAZBALSAS_INVALID_VOTE'));
        }

        $db = $this->getDatabase();
        $state = (string) $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName('state'))
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->where($db->quoteName('id') . ' = :voteId')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadResult();

        if ($state === '') {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_INVALID_VOTE'));
        }

        if (in_array($state, ['active', 'paused', 'finished', 'archived'], true)) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_VOTERS_LOCKED'));
        }

        $emails = $this->parseEmails($votersText);
        $csvEmails = $this->readCsvEmails();
        $emails = array_values(array_unique(array_merge($emails, $csvEmails)));
        $userGroups = array_values(array_unique(array_filter(array_map('intval', $userGroups))));

        if (!$emails && !$userGroups) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_SELECT_VOTER_SOURCE'));
        }

        $stats = ['added' => 0, 'existing' => 0, 'missing' => []];
        $db->transactionStart();

        try {
            if ($emails) {
                $emailStats = $this->addVotersByEmails($voteId, $emails, $csvEmails ? 'csv' : 'email');
                $stats['added'] += $emailStats['added'];
                $stats['existing'] += $emailStats['existing'];
                $stats['missing'] = array_merge($stats['missing'], $emailStats['missing']);
            }

            if ($userGroups) {
                $groupStats = $this->addVotersByGroups($voteId, $userGroups);
                $stats['added'] += $groupStats['added'];
                $stats['existing'] += $groupStats['existing'];
            }

            $db->transactionCommit();
        } catch (\Throwable $exception) {
            $db->transactionRollback();
            throw $exception;
        }

        $stats['missing'] = array_values(array_unique($stats['missing']));
        $this->enqueueImportResult($stats);

        return $stats;
    }

    public function getVoters(): array
    {
        $voteId = (int) $this->getState($this->getName() . '.id');
        if (!$voteId) return [];
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select(['v.id','v.user_id','v.name_snapshot','v.email_snapshot','v.source_type','v.source_reference','v.status','v.voted_at'])
            ->from($db->quoteName('#__oskarazbalsas_voters','v'))
            ->where($db->quoteName('v.vote_id') . ' = :voteId')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->order($db->quoteName('v.name_snapshot') . ' ASC');
        return $db->setQuery($query)->loadObjectList();
    }

    private function parseEmails(string $input): array
    {
        $parts = preg_split('/[\s,;]+/u', trim($input)) ?: [];
        $emails = [];
        foreach ($parts as $email) {
            $email = strtolower(trim($email));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) $emails[] = $email;
        }
        return array_values(array_unique($emails));
    }

    private function readCsvEmails(): array
    {
        $file = Factory::getApplication()->getInput()->files->get('jform', [], 'array');
        $csv = $file['voters_csv'] ?? null;
        if (!$csv || empty($csv['tmp_name']) || !is_uploaded_file($csv['tmp_name'])) return [];
        $emails = [];
        $handle = fopen($csv['tmp_name'], 'rb');
        if (!$handle) return [];
        while (($row = fgetcsv($handle, 0, ',')) !== false) {
            foreach ($row as $value) {
                $value = strtolower(trim((string) $value));
                if (filter_var($value, FILTER_VALIDATE_EMAIL)) { $emails[] = $value; break; }
            }
        }
        fclose($handle);
        return array_values(array_unique($emails));
    }

    private function addVotersByEmails(int $voteId, array $emails, string $source): array
    {
        $db = $this->getDatabase();
        $stats = ['added' => 0, 'existing' => 0, 'missing' => []];
        foreach ($emails as $email) {
            $query = $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('name'), $db->quoteName('email')])
                ->from($db->quoteName('#__users'))
                ->where('LOWER(' . $db->quoteName('email') . ') = :email')
                ->bind(':email', $email);
            $user = $db->setQuery($query)->loadObject();

            if ($user) {
                $this->insertVoter(
                    $voteId,
                    $user,
                    $source,
                    $source === 'csv' ? 'CSV importas' : 'El. paštas',
                    $stats
                );
                continue;
            }

            // The voter does not have to be a Joomla user. Store the email as an
            // independent eligible voter; an individual voting token will identify
            // this person in the frontend.
            $externalVoter = (object) [
                'id'    => null,
                'name'  => $email,
                'email' => $email,
            ];

            $this->insertVoter(
                $voteId,
                $externalVoter,
                $source === 'csv' ? 'csv' : 'email',
                $source === 'csv' ? 'CSV importas' : 'El. paštas',
                $stats
            );
        }
        return $stats;
    }

    private function addVotersByGroups(int $voteId, array $groupIds): array
    {
        $db = $this->getDatabase();
        $stats = ['added' => 0, 'existing' => 0, 'missing' => []];
        foreach ($groupIds as $groupId) {
            $query = $db->getQuery(true)
                ->select(['u.id','u.name','u.email'])
                ->from($db->quoteName('#__users','u'))
                ->join('INNER', $db->quoteName('#__user_usergroup_map','m') . ' ON m.user_id = u.id')
                ->where('m.group_id = :groupId')
                ->where('u.block = 0')
                ->bind(':groupId', $groupId, ParameterType::INTEGER);
            foreach ($db->setQuery($query)->loadObjectList() as $user) {
                $this->insertVoter($voteId, $user, 'group', (string) $groupId, $stats);
            }
        }
        return $stats;
    }

    private function insertVoter(int $voteId, object $user, string $sourceType, string $sourceReference, array &$stats): void
    {
        $db = $this->getDatabase();
        $email = strtolower(trim((string) ($user->email ?? '')));
        $userId = isset($user->id) && (int) $user->id > 0 ? (int) $user->id : null;

        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where('LOWER(' . $db->quoteName('email_snapshot') . ') = :email')
            ->bind(':voteId', $voteId, ParameterType::INTEGER)
            ->bind(':email', $email);

        if ((int) $db->setQuery($query)->loadResult() > 0) {
            $stats['existing']++;
            return;
        }

        $voter = (object) [
            'vote_id'          => $voteId,
            'user_id'          => $userId,
            'email_snapshot'   => $email,
            'name_snapshot'    => trim((string) ($user->name ?? '')) ?: $email,
            'source_type'      => $sourceType,
            'source_reference' => $sourceReference,
            'status'           => 'eligible',
            'voted_at'         => null,
            'created'          => Factory::getDate()->toSql(),
        ];

        $db->insertObject('#__oskarazbalsas_voters', $voter);
        $stats['added']++;
    }

    private function enqueueImportResult(array $stats): void
    {
        if (!$stats['added'] && !$stats['existing'] && empty($stats['missing'])) return;
        $message = Text::sprintf('COM_OSKARAZBALSAS_VOTERS_IMPORT_RESULT', $stats['added'], $stats['existing'], count($stats['missing']));
        if (!empty($stats['missing'])) $message .= ' ' . Text::_('COM_OSKARAZBALSAS_VOTERS_NOT_FOUND') . ': ' . implode(', ', $stats['missing']);
        Factory::getApplication()->enqueueMessage($message, empty($stats['missing']) ? 'success' : 'warning');
    }
}
