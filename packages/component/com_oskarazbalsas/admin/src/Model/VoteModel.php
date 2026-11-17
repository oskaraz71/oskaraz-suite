<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\Database\ParameterType;
use Oskaraz\Component\OskarazBalsas\Administrator\Service\VoteStateService;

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
        $recordId = (int) ($data['id'] ?? 0);
        if ($recordId > 0) {
            $currentState = (string) $this->getDatabase()->setQuery(
                $this->getDatabase()->getQuery(true)
                    ->select($this->getDatabase()->quoteName('state'))
                    ->from($this->getDatabase()->quoteName('#__oskarazbalsas_votes'))
                    ->where($this->getDatabase()->quoteName('id') . ' = ' . $recordId)
            )->loadResult();
            if ($currentState !== '') {
                $data['state'] = $currentState;
            }
        } else {
            $data['state'] = 'draft';
        }

        $data['quorum_required'] = !empty($data['quorum_required']) ? 1 : 0;
        $data['quorum_count'] = max(0, (int) ($data['quorum_count'] ?? 0));
        $data['organization_id'] = max(0, (int) ($data['organization_id'] ?? 0));
        $data['email_template_id'] = max(0, (int) ($data['email_template_id'] ?? 0));

        if ($data['organization_id'] > 0) {
            $organization = $this->getDatabase()->setQuery(
                $this->getDatabase()->getQuery(true)
                    ->select(['name', 'code', 'address', 'logo'])
                    ->from($this->getDatabase()->quoteName('#__oskarazbalsas_organizations'))
                    ->where($this->getDatabase()->quoteName('id') . ' = ' . (int) $data['organization_id'])
                    ->where($this->getDatabase()->quoteName('state') . ' = 1')
            )->loadObject();
            if ($organization) {
                $data['organization_name'] = (string) $organization->name;
                $data['organization_code'] = (string) $organization->code;
                $data['organization_address'] = (string) $organization->address;
                $data['organization_logo'] = (string) $organization->logo;
            }
        }

        foreach ([
            'organization_name',
            'organization_code',
            'organization_address',
            'organization_logo',
            'chairman',
            'secretary',
            'meeting_place',
            'email_subject',
        ] as $textField) {
            $data[$textField] = trim((string) ($data[$textField] ?? ''));
        }

        $data['email_body'] = $this->normalizeEmailHtml((string) ($data['email_body'] ?? ''));

        foreach (['starts_at', 'ends_at'] as $dateField) {
            if (!isset($data[$dateField]) || trim((string) $data[$dateField]) === ''
                || in_array((string) $data[$dateField], ['0000-00-00', '0000-00-00 00:00:00'], true)) {
                $data[$dateField] = null;
            }
        }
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
        unset($data['voters_text'], $data['voters_csv'], $data['user_groups'], $data['questions_json'], $data['temporary_voter_count']);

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
            if ($data['email_template_id'] > 0) {
                $template = (object) [
                    'id' => $data['email_template_id'],
                    'subject' => $data['email_subject'],
                    'body' => $data['email_body'],
                    'modified' => Factory::getDate()->toSql(),
                    'modified_by' => (int) Factory::getApplication()->getIdentity()->id,
                ];
                $db->updateObject('#__oskarazbalsas_email_templates', $template, 'id');
            }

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
            VoteStateService::create()->refreshReadiness($voteId);
            $this->enqueueImportResult($stats);
        } catch (\Throwable $e) {
            $db->transactionRollback();
            $this->setError($e->getMessage());
            return false;
        }

        return true;
    }

    private function normalizeEmailHtml(string $body): string
    {
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));

        if ($body === '' || preg_match('/<(?:p|div|br|table|ul|ol|h[1-6])\b/i', $body)) {
            return $body;
        }

        $blocks = preg_split('/\n\s*\n/u', $body) ?: [$body];
        $paragraphs = array_map(
            static fn(string $block): string => '<p>' . str_replace("\n", '<br>', trim($block)) . '</p>',
            array_filter($blocks, static fn(string $block): bool => trim($block) !== '')
        );

        return implode("\n", $paragraphs);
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

            $type = in_array(($questionData['question_type'] ?? 'single'), ['single', 'multiple', 'candidate_election', 'candidate_ranking'], true)
                ? (string) $questionData['question_type']
                : 'single';
            $seats = max(0, (int) ($questionData['seats_count'] ?? 1));
            $min = max(0, (int) ($questionData['min_choices'] ?? 0));
            $max = max(1, (int) ($questionData['max_choices'] ?? 1));

            if ($type === 'candidate_ranking') {
                $seats = max(1, $seats);
                $max = $seats;
                $min = $seats;
            } elseif ($type === 'candidate_election') {
                if ($seats > 0) {
                    $max = $seats;
                }
                foreach ($options as $option) {
                    if ((int) ($option['candidate_id'] ?? 0) < 1) {
                        throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_ELECTION_CANDIDATES_REQUIRED', $number));
                    }
                }
            }

            if ($type !== 'single' && $min > $max) {
                throw new \RuntimeException(Text::sprintf('COM_OSKARAZBALSAS_QUESTION_LIMITS_INVALID', $number));
            }

            if ($type !== 'single' && $max > count($options)) {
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

            $type = in_array(($questionData['question_type'] ?? 'single'), ['single', 'multiple', 'candidate_election', 'candidate_ranking'], true)
                ? (string) $questionData['question_type']
                : 'single';
            $seats = max(0, (int) ($questionData['seats_count'] ?? 1));
            $min = max(0, (int) ($questionData['min_choices'] ?? ($type === 'single' ? 1 : 0)));
            $max = max(1, (int) ($questionData['max_choices'] ?? 1));
            if ($type === 'single') {
                $min = min($min, 1);
                $max = 1;
                $seats = 1;
            } elseif ($type === 'candidate_ranking') {
                $seats = max(1, $seats);
                $max = $seats;
                $min = $seats;
            } elseif ($type === 'candidate_election') {
                if ($seats > 0) {
                    $max = $seats;
                }
                $min = min($min, $max);
            } elseif ($min > $max) {
                $min = $max;
            }

            $question = (object) [
                'id'            => $existing ? $questionId : 0,
                'vote_id'       => $voteId,
                'title'         => $title,
                'description'   => InputFilter::getInstance([], [], 1, 1)->clean(
                    (string) ($questionData['description'] ?? ''),
                    'html'
                ),
                'question_type' => $type,
                'seats_count'   => $seats,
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
            $usedCandidateIds = [];
            foreach ((array) ($questionData['options'] ?? []) as $optionData) {
                $candidateId = (int) ($optionData['candidate_id'] ?? 0);
                $optionTitle = trim((string) ($optionData['title'] ?? ''));
                $candidate = null;

                if ($candidateId > 0) {
                    // A candidate may only appear once in the same question,
                    // including payloads submitted without the JavaScript UI.
                    if (isset($usedCandidateIds[$candidateId])) {
                        continue;
                    }
                    $usedCandidateIds[$candidateId] = true;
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

    public function getOrganizations(): array
    {
        $db = $this->getDatabase();
        return $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('name'), $db->quoteName('code'), $db->quoteName('address'), $db->quoteName('logo')])
                ->from($db->quoteName('#__oskarazbalsas_organizations'))
                ->where($db->quoteName('state') . ' = 1')
                ->order($db->quoteName('name') . ' ASC')
        )->loadObjectList() ?: [];
    }

    public function getEmailTemplates(): array
    {
        $db = $this->getDatabase();

        return $db->setQuery(
            $db->getQuery(true)
                ->select([
                    $db->quoteName('id'),
                    $db->quoteName('name'),
                    $db->quoteName('subject'),
                    $db->quoteName('body'),
                ])
                ->from($db->quoteName('#__oskarazbalsas_email_templates'))
                ->where($db->quoteName('state') . ' = 1')
                ->order($db->quoteName('name') . ' ASC')
        )->loadObjectList() ?: [];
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
            ->select(['v.id','v.user_id','v.name_snapshot','v.email_snapshot','v.source_type','v.source_reference','v.temporary_login','v.expires_at','v.status','v.voted_at'])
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
        $emails = array_values(array_unique(array_filter(array_map(
            static fn ($email): string => strtolower(trim((string) $email)),
            $emails
        ))));
        if (!$emails) {
            return $stats;
        }

        $quotedEmails = implode(',', array_map([$db, 'quote'], $emails));
        $users = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('name'), $db->quoteName('email')])
                ->from($db->quoteName('#__users'))
                ->where('LOWER(' . $db->quoteName('email') . ') IN (' . $quotedEmails . ')')
        )->loadObjectList() ?: [];
        $usersByEmail = [];
        foreach ($users as $user) {
            $usersByEmail[strtolower((string) $user->email)] = $user;
        }

        $existingEmails = array_fill_keys(array_map(
            'strtolower',
            $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName('email_snapshot'))
                    ->from($db->quoteName('#__oskarazbalsas_voters'))
                    ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                    ->where('LOWER(' . $db->quoteName('email_snapshot') . ') IN (' . $quotedEmails . ')')
            )->loadColumn() ?: []
        ), true);

        foreach ($emails as $email) {
            if (isset($existingEmails[$email])) {
                $stats['existing']++;
                continue;
            }
            $user = $usersByEmail[$email] ?? null;

            if ($user) {
                $this->insertVoter(
                    $voteId,
                    $user,
                    $source,
                    $source === 'csv' ? 'CSV importas' : 'El. paštas',
                    $stats,
                    true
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
                $stats,
                true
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

    private function insertVoter(int $voteId, object $user, string $sourceType, string $sourceReference, array &$stats, bool $skipDuplicateCheck = false): void
    {
        $db = $this->getDatabase();
        $email = strtolower(trim((string) ($user->email ?? '')));
        $userId = isset($user->id) && (int) $user->id > 0 ? (int) $user->id : null;

        if (!$skipDuplicateCheck) {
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
    public function getStatistics(): object
    {
        $voteId = (int) $this->getState($this->getName() . '.id');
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

        if ($voteId < 1) {
            return $stats;
        }

        $db = $this->getDatabase();
        $vote = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('quorum_required'), $db->quoteName('quorum_count')])
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->where($db->quoteName('id') . ' = ' . $voteId)
        )->loadObject();

        $stats->quorum_required = (bool) ($vote->quorum_required ?? 0);
        $stats->quorum_count = (int) ($vote->quorum_count ?? 0);
        $stats->eligible = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__oskarazbalsas_voters'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('status') . ' = ' . $db->quote('eligible'))
        )->loadResult();
        $stats->voted = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__oskarazbalsas_voters'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('voted_at') . ' IS NOT NULL')
        )->loadResult();
        $stats->not_voted = max(0, $stats->eligible - $stats->voted);
        $stats->participation = $stats->eligible > 0
            ? round(($stats->voted / $stats->eligible) * 100, 2)
            : 0.0;
        $stats->quorum_reached = !$stats->quorum_required || $stats->voted >= $stats->quorum_count;
        $stats->questions = $this->getQuestions();

        $resultsByQuestion = [];
        if ($stats->questions) {
            $questionIds = array_map(static fn (object $question): int => (int) $question->id, $stats->questions);
            $query = $db->getQuery(true)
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
            foreach ($db->setQuery($query)->loadObjectList() ?: [] as $result) {
                $resultsByQuestion[(int) $result->question_id][] = $result;
            }
        }

        foreach ($stats->questions as $question) {
            $question->results = $resultsByQuestion[(int) $question->id] ?? [];
            $question->total_votes = array_sum(array_map(static fn($row): int => (int) $row->votes, $question->results));

            foreach ($question->results as $row) {
                $row->percent = $question->total_votes > 0
                    ? round(((int) $row->votes / $question->total_votes) * 100, 2)
                    : 0.0;
            }

            $this->decorateElectionResults($question);
        }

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

}
