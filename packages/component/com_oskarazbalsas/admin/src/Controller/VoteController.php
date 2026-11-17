<?php
namespace Oskaraz\Component\OskarazBalsas\Administrator\Controller;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\ParameterType;
use Oskaraz\Component\OskarazBalsas\Administrator\Service\VoteStateService;

final class VoteController extends FormController
{
    protected $view_list = 'votes';

    protected function allowAdd($data = []): bool
    {
        return Factory::getApplication()->getIdentity()->authorise('core.create', 'com_oskarazbalsas');
    }

    protected function allowEdit($data = [], $key = 'id'): bool
    {
        return Factory::getApplication()->getIdentity()->authorise('core.edit', 'com_oskarazbalsas');
    }


    /**
     * Keep the administrator in the current voting record after pressing Save.
     * Joomla's default `save` task redirects to the list; for oBalsas, Save and
     * Apply intentionally have the same redirect behaviour.
     */
    public function save($key = null, $urlVar = null): bool
    {
        if ($this->getTask() === 'save') {
            // FormController neturi setTask() metodo. Pakeičiame vykdomą
            // užduotį tiesiogiai, kad Joomla taikytų `apply` nukreipimą
            // ir po išsaugojimo paliktų tą patį balsavimo įrašą atvertą.
            $this->task = 'apply';
        }

        return parent::save($key, $urlVar);
    }


    public function addVoters(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $jform = $app->getInput()->post->get('jform', [], 'array');
        $emails = trim((string) ($jform['voters_text'] ?? ''));
        $groups = (array) ($jform['user_groups'] ?? []);

        try {
            $model = $this->getModel('Vote', 'Administrator');
            $model->importVoters($voteId, $emails, $groups);
        } catch (\Throwable $exception) {
            $app->enqueueMessage($exception->getMessage(), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#voters', false));
    }

    /**
     * Generates component-only credentials and immediately downloads them.
     * Plain passwords and bearer tokens are never stored in the database.
     */
    public function generateTemporaryVoters(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $jform = $app->getInput()->post->get('jform', [], 'array');
        $count = max(1, min(1000, (int) ($jform['temporary_voter_count'] ?? 0)));

        if ($voteId < 1) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_SAVE_BEFORE_VOTERS'));
        }

        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $vote = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('title'), $db->quoteName('ends_at'), $db->quoteName('state')])
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->where($db->quoteName('id') . ' = :voteId')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadObject();

        if (!$vote || in_array((string) $vote->state, ['active', 'finished', 'archived'], true)) {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_VOTERS_LOCKED'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#voters', false));
            return;
        }

        $created = Factory::getDate()->toSql();
        $expiresAt = !empty($vote->ends_at) ? (string) $vote->ends_at : null;
        $rows = [];

        $db->transactionStart();

        try {
            for ($number = 1; $number <= $count; $number++) {
                $login = 'OB-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
                $password = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
                $token = bin2hex(random_bytes(32));

                $record = (object) [
                    'vote_id' => $voteId,
                    'user_id' => null,
                    'email_snapshot' => null,
                    'name_snapshot' => Text::sprintf('COM_OSKARAZBALSAS_TEMPORARY_VOTER_NAME', $number),
                    'source_type' => 'temporary',
                    'source_reference' => '',
                    'temporary_login' => $login,
                    'temporary_password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'access_token_hash' => hash('sha256', $token),
                    'expires_at' => $expiresAt,
                    'last_login_at' => null,
                    'status' => 'eligible',
                    'voted_at' => null,
                    'created' => $created,
                ];

                $db->insertObject('#__oskarazbalsas_voters', $record);
                $rows[] = [
                    $number,
                    $login,
                    $password,
                    Uri::root() . 'index.php?option=com_oskarazbalsas&task=vote.access&id=' . $voteId . '&token=' . rawurlencode($token),
                    $expiresAt ?: '',
                ];
            }

            $db->transactionCommit();
            VoteStateService::create()->refreshReadiness($voteId);
        } catch (\Throwable $exception) {
            $db->transactionRollback();
            throw $exception;
        }

        $app->setHeader('Content-Type', 'text/html; charset=UTF-8', true);
        $app->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private', true);
        $app->setHeader('Pragma', 'no-cache', true);
        $app->sendHeaders();
        $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        $scriptUrl = Uri::root() . 'media/com_oskarazbalsas/js/qrcode.js';
        echo '<!doctype html><html lang="lt"><head><meta charset="utf-8"><meta name="robots" content="noindex,nofollow">';
        echo '<meta name="viewport" content="width=device-width,initial-scale=1"><title>'
            . $escape(Text::_('COM_OSKARAZBALSAS_TEMPORARY_CARDS')) . '</title>';
        echo '<style>body{font:15px system-ui;margin:24px;color:#162331}.toolbar{position:sticky;top:0;background:#fff;padding:12px 0;border-bottom:1px solid #ccd5df}.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;margin-top:20px}.card{border:1px solid #aebccc;border-radius:12px;padding:18px;break-inside:avoid}.qr{width:190px;height:190px;margin:10px auto}.qr svg{width:100%;height:100%}.credentials{font-size:18px}.secret{font-family:ui-monospace,monospace;font-weight:700}.muted{color:#536579;font-size:13px}@media print{.toolbar{display:none}.cards{grid-template-columns:repeat(2,1fr)}body{margin:0}.card{page-break-inside:avoid}}</style>';
        echo '<script defer src="' . $escape($scriptUrl) . '"></script></head><body>';
        echo '<div class="toolbar"><button type="button" onclick="window.print()">'
            . $escape(Text::_('COM_OSKARAZBALSAS_PRINT_CARDS')) . '</button> '
            . '<button type="button" id="obalsas-download-links" data-filename="obalsas-' . $voteId . '-laikinos-nuorodos.txt">'
            . $escape(Text::_('COM_OSKARAZBALSAS_DOWNLOAD_LINKS_TXT')) . '</button> '
            . '<strong>' . $escape((string) $vote->title) . '</strong><p class="muted">'
            . $escape(Text::_('COM_OSKARAZBALSAS_SAVE_CARDS_WARNING')) . '</p></div><main class="cards">';

        foreach ($rows as $row) {
            [$number, $login, $password, $url, $expiry] = $row;
            echo '<article class="card obalsas-card"'
                . ' data-number="' . (int) $number . '"'
                . ' data-login="' . $escape($login) . '"'
                . ' data-password="' . $escape($password) . '"'
                . ' data-url="' . $escape($url) . '">'
                . '<h2>' . $escape(Text::sprintf('COM_OSKARAZBALSAS_CARD_HEADING', $number)) . '</h2>';
            echo '<div class="obalsas-qr qr" data-url="' . $escape($url) . '"></div>';
            echo '<p class="credentials">' . $escape(Text::_('COM_OSKARAZBALSAS_TEMPORARY_LOGIN')) . ': <span class="secret">' . $escape($login) . '</span><br>';
            echo $escape(Text::_('JGLOBAL_PASSWORD')) . ': <span class="secret">' . $escape($password) . '</span></p>';
            echo '<p class="muted">' . $escape(Text::_('COM_OSKARAZBALSAS_SCAN_QR_OR_LOGIN')) . '</p>';
            if ($expiry !== '') {
                echo '<p class="muted">' . $escape(Text::_('COM_OSKARAZBALSAS_EXPIRES_AT')) . ': ' . $escape($expiry) . '</p>';
            }
            echo '</article>';
        }

        echo '</main></body></html>';
        $app->close();
    }

    public function deleteVoter(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterId = $app->getInput()->post->getInt('voter_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('id') . ' = :voterId')
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voted_at') . ' IS NULL')
            ->bind(':voterId', $voterId, ParameterType::INTEGER)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $db->setQuery($query)->execute();
        VoteStateService::create()->refreshReadiness($voteId);
        $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_VOTER_DELETED'), 'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }


    public function deleteVoters(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterIds = $app->getInput()->post->get('cid', [], 'array');
        $voterIds = array_values(array_unique(array_filter(array_map('intval', $voterIds))));

        if (!$voteId || !$voterIds) {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_NO_VOTERS_SELECTED'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
            return;
        }

        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__oskarazbalsas_voters'))
            ->where($db->quoteName('vote_id') . ' = :voteId')
            ->where($db->quoteName('voted_at') . ' IS NULL')
            ->whereIn($db->quoteName('id'), $voterIds)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $db->setQuery($query)->execute();
        $removed = $db->getAffectedRows();
        VoteStateService::create()->refreshReadiness($voteId);

        $app->enqueueMessage(Text::sprintf('COM_OSKARAZBALSAS_VOTERS_REMOVED', $removed), 'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }

    public function remindVoter(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterId = $app->getInput()->post->getInt('voter_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);

        $query = $db->getQuery(true)
            ->select([
                'v.email_snapshot',
                'v.name_snapshot',
                'v.voted_at',
                'v.id',
                'b.title AS vote_title',
                'b.link_voting',
                'b.email_subject',
                'b.email_body',
                'b.organization_name',
                'b.starts_at',
                'b.ends_at',
                'b.chairman',
                'b.secretary',
                'b.meeting_place',
            ])
            ->from($db->quoteName('#__oskarazbalsas_voters', 'v'))
            ->join('INNER', $db->quoteName('#__oskarazbalsas_votes', 'b') . ' ON b.id = v.vote_id')
            ->where('v.id = :voterId')
            ->where('v.vote_id = :voteId')
            ->bind(':voterId', $voterId, ParameterType::INTEGER)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);
        $voter = $db->setQuery($query)->loadObject();

        if (!$voter || $voter->voted_at || !filter_var($voter->email_snapshot, FILTER_VALIDATE_EMAIL)) {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_REMINDER_NOT_SENT'), 'warning');
        } else {
            $config = Factory::getConfig();
            $url = $this->getVoterVotingUrl($voter, $voteId);
            $mailer = Factory::getMailer();
            $mailer->setSender([$config->get('mailfrom'), $config->get('fromname')]);
            $mailer->addRecipient($voter->email_snapshot, $voter->name_snapshot);
            [$subject, $body] = $this->renderVoterEmail($voter, $url);
            $mailer->setSubject($subject);
            $mailer->isHtml(true);
            $mailer->setBody($body);
            $mailer->Send();
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_REMINDER_SENT'), 'success');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }


    public function saveOrganization(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
        $app = Factory::getApplication();
        $input = $app->getInput();
        $voteId = $input->post->getInt('vote_id');
        $jform = $input->post->get('jform', [], 'array');
        $organizationId = (int) ($jform['organization_id'] ?? 0);
        $name = trim((string) ($jform['organization_name'] ?? ''));
        if ($name === '') {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_ORGANIZATION_NAME_REQUIRED'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#organization', false));
            return;
        }
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $now = Factory::getDate()->toSql();
        $record = (object) [
            'id' => $organizationId,
            'name' => $name,
            'code' => trim((string) ($jform['organization_code'] ?? '')),
            'address' => trim((string) ($jform['organization_address'] ?? '')),
            'logo' => trim((string) ($jform['organization_logo'] ?? '')),
            'state' => 1,
            'modified' => $now,
            'modified_by' => (int) $app->getIdentity()->id,
        ];
        if ($organizationId > 0) {
            $db->updateObject('#__oskarazbalsas_organizations', $record, 'id');
        } else {
            unset($record->id);
            $record->created = $now;
            $record->created_by = (int) $app->getIdentity()->id;
            $db->insertObject('#__oskarazbalsas_organizations', $record, 'id');
            $organizationId = (int) $record->id;
        }
        if ($voteId > 0) {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__oskarazbalsas_votes'))
                    ->set($db->quoteName('organization_id') . ' = ' . $organizationId)
                    ->set($db->quoteName('organization_name') . ' = ' . $db->quote($record->name))
                    ->set($db->quoteName('organization_code') . ' = ' . $db->quote($record->code))
                    ->set($db->quoteName('organization_address') . ' = ' . $db->quote($record->address))
                    ->set($db->quoteName('organization_logo') . ' = ' . $db->quote($record->logo))
                    ->where($db->quoteName('id') . ' = ' . $voteId)
            )->execute();
        }
        $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_ORGANIZATION_SAVED'), 'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#organization', false));
    }

    public function saveEmailTemplate(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $name = trim($app->getInput()->post->getString('email_template_name'));
        $jform = $app->getInput()->post->get('jform', [], 'array');
        $form = $this->getModel('Vote', 'Administrator')->getForm($jform, false);
        $filtered = $form ? $form->filter($jform) : [];
        $selectedTemplateId = max(0, (int) ($filtered['email_template_id'] ?? 0));
        $subject = trim((string) ($filtered['email_subject'] ?? ''));
        $body = $this->normalizeEmailHtml((string) ($filtered['email_body'] ?? ''));

        if ($name === '') {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_NAME_REQUIRED'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#email', false));
            return;
        }

        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $selectedTemplate = null;
        if ($selectedTemplateId > 0) {
            $selectedQuery = $db->getQuery(true)
                ->select([$db->quoteName('id'), $db->quoteName('name')])
                ->from($db->quoteName('#__oskarazbalsas_email_templates'))
                ->where($db->quoteName('id') . ' = :templateId')
                ->bind(':templateId', $selectedTemplateId, ParameterType::INTEGER);
            $selectedTemplate = $db->setQuery($selectedQuery)->loadObject();
        }

        $namedQuery = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__oskarazbalsas_email_templates'))
            ->where($db->quoteName('name') . ' = :name')
            ->bind(':name', $name);
        $namedTemplateId = (int) $db->setQuery($namedQuery)->loadResult();

        // The same selected name updates that template. A new name creates a copy
        // (or updates an already existing template with that exact name).
        $existingId = 0;
        if ($selectedTemplate && trim((string) $selectedTemplate->name) === $name) {
            $existingId = (int) $selectedTemplate->id;
        } elseif ($namedTemplateId > 0) {
            $existingId = $namedTemplateId;
        }
        $now = Factory::getDate()->toSql();
        $userId = (int) $app->getIdentity()->id;

        if ($existingId > 0) {
            $record = (object) [
                'id' => $existingId,
                'name' => $name,
                'subject' => $subject,
                'body' => $body,
                'state' => 1,
                'modified' => $now,
                'modified_by' => $userId,
            ];
            $db->updateObject('#__oskarazbalsas_email_templates', $record, 'id');
        } else {
            $record = (object) [
                'name' => $name,
                'subject' => $subject,
                'body' => $body,
                'state' => 1,
                'created' => $now,
                'created_by' => $userId,
            ];
            $db->insertObject('#__oskarazbalsas_email_templates', $record, 'id');
            $existingId = (int) $record->id;
        }

        if ($voteId > 0) {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__oskarazbalsas_votes'))
                    ->set($db->quoteName('email_template_id') . ' = ' . $existingId)
                    ->set($db->quoteName('email_subject') . ' = ' . $db->quote($subject))
                    ->set($db->quoteName('email_body') . ' = ' . $db->quote($body))
                    ->where($db->quoteName('id') . ' = ' . $voteId)
            )->execute();
        }

        $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_EMAIL_TEMPLATE_SAVED'), 'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#email', false));
    }

    public function startQuestion(): void { $this->changeQuestionState('active'); }
    public function pauseQuestion(): void { $this->changeQuestionState('paused'); }
    public function resumeQuestion(): void { $this->changeQuestionState('active'); }
    public function finishQuestion(): void { $this->changeQuestionState('finished'); }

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

    private function changeQuestionState(string $state): void
    {
        $this->assertAuthorised('core.edit.state');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $questionId = $app->getInput()->post->getInt('question_id');

        try {
            VoteStateService::create()->changeQuestionState(
                $voteId,
                $questionId,
                $state,
                (int) $app->getIdentity()->id
            );

            $this->writeAudit($voteId, 'question_' . $state, [
                'question_id' => $questionId,
                'state' => $state,
            ]);

            if ($state === 'finished') {
                $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
                $voteState = (string) $db->setQuery(
                    $db->getQuery(true)
                        ->select($db->quoteName('state'))
                        ->from($db->quoteName('#__oskarazbalsas_votes'))
                        ->where($db->quoteName('id') . ' = ' . $voteId)
                )->loadResult();

                if ($voteState === 'finished') {
                    $this->generateProtocolSnapshot($voteId, (int) $app->getIdentity()->id);
                }
            }

            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_QUESTION_STATE_CHANGED'), 'success');
        } catch (\Throwable $exception) {
            $app->enqueueMessage($exception->getMessage(), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#questions', false));
    }

    public function startTest(): void { $this->changeState('test', 'test_started', 'COM_OSKARAZBALSAS_TEST_STARTED'); }
    public function startOfficial(): void { $this->changeState('active', 'official_started', 'COM_OSKARAZBALSAS_OFFICIAL_STARTED'); }
    public function pauseVote(): void { $this->changeState('paused', 'vote_paused', 'COM_OSKARAZBALSAS_VOTE_PAUSED'); }
    public function resumeVote(): void { $this->changeState('active', 'vote_resumed', 'COM_OSKARAZBALSAS_VOTE_RESUMED'); }
    public function finishVote(): void { $this->changeState('finished', 'vote_finished', 'COM_OSKARAZBALSAS_VOTE_FINISHED'); }

    private function changeState(string $state, string $action, string $messageKey): void
    {
        $this->assertAuthorised('core.edit.state');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $userId = (int) $app->getIdentity()->id;

        try {
            $service = VoteStateService::create();
            if (in_array($state, ['test', 'active'], true)) {
                $service->startVote($voteId, $state, $userId);
            } else {
                $service->setVoteState($voteId, $state, $userId);
            }

            $this->writeAudit($voteId, $action, ['state' => $state]);

            if ($state === 'finished') {
                $this->generateProtocolSnapshot($voteId, $userId);
            }

            $app->enqueueMessage(Text::_($messageKey), 'success');
        } catch (\Throwable $exception) {
            $app->enqueueMessage($exception->getMessage(), 'error');
        }

        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId, false));
    }

    public function downloadProtocol(): void
    {
        $this->assertAuthorised('core.manage');
        Session::checkToken('get') or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->getInt('id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $protocol = $db->setQuery(
            $db->getQuery(true)
                ->select([$db->quoteName('content'), $db->quoteName('checksum')])
                ->from($db->quoteName('#__oskarazbalsas_protocols'))
                ->where($db->quoteName('vote_id') . ' = :voteId')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadObject();

        if ($protocol && !str_contains((string) $protocol->content, 'data-protocol-version="0.12.1"')) {
            $this->generateProtocolSnapshot($voteId, (int) $app->getIdentity()->id);
            $protocol = $db->setQuery(
                $db->getQuery(true)
                    ->select([$db->quoteName('content'), $db->quoteName('checksum')])
                    ->from($db->quoteName('#__oskarazbalsas_protocols'))
                    ->where($db->quoteName('vote_id') . ' = :voteId')
                    ->bind(':voteId', $voteId, ParameterType::INTEGER)
            )->loadObject();
        }

        if (!$protocol) {
            $state = (string) $db->setQuery(
                $db->getQuery(true)
                    ->select($db->quoteName('state'))
                    ->from($db->quoteName('#__oskarazbalsas_votes'))
                    ->where($db->quoteName('id') . ' = :voteId')
                    ->bind(':voteId', $voteId, ParameterType::INTEGER)
            )->loadResult();

            if ($state !== 'finished') {
                $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_PROTOCOL_ONLY_FINISHED'), 'error');
                $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#results', false));
                return;
            }

            $this->generateProtocolSnapshot($voteId, (int) $app->getIdentity()->id);
            $protocol = $db->setQuery(
                $db->getQuery(true)
                    ->select([$db->quoteName('content'), $db->quoteName('checksum')])
                    ->from($db->quoteName('#__oskarazbalsas_protocols'))
                    ->where($db->quoteName('vote_id') . ' = :voteId')
                    ->bind(':voteId', $voteId, ParameterType::INTEGER)
            )->loadObject();
        }

        if (!$protocol) {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_PROTOCOL_GENERATION_FAILED'));
        }

        $app->setHeader('Content-Type', 'text/html; charset=UTF-8', true);
        $app->setHeader(
            'Content-Disposition',
            'attachment; filename="obalsas-protokolas-' . $voteId . '.html"',
            true
        );
        $app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $app->sendHeaders();
        echo (string) $protocol->content;
        $app->close();
    }

    private function generateProtocolSnapshot(int $voteId, int $userId): void
    {
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $vote = $db->setQuery(
            $db->getQuery(true)
                ->select('*')
                ->from($db->quoteName('#__oskarazbalsas_votes'))
                ->where($db->quoteName('id') . ' = :voteId')
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->loadObject();

        if (!$vote || (string) $vote->state !== 'finished') {
            throw new \RuntimeException(Text::_('COM_OSKARAZBALSAS_PROTOCOL_ONLY_FINISHED'));
        }

        $eligible = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__oskarazbalsas_voters'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('status') . ' = ' . $db->quote('eligible'))
        )->loadResult();
        $voted = (int) $db->setQuery(
            $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__oskarazbalsas_voters'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->where($db->quoteName('voted_at') . ' IS NOT NULL')
        )->loadResult();
        $questions = $db->setQuery(
            $db->getQuery(true)
                ->select('*')
                ->from($db->quoteName('#__oskarazbalsas_questions'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
                ->order([$db->quoteName('ordering') . ' ASC', $db->quoteName('id') . ' ASC'])
        )->loadObjectList() ?: [];

        $escape = static fn(mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $generatedAt = Factory::getDate()->toSql();
        $finishedAtDisplay = $this->formatLocalDate($vote->finished_at ?? $generatedAt);
        $participation = $eligible > 0 ? round(($voted / $eligible) * 100, 2) : 0;
        $logo = trim((string) ($vote->organization_logo ?? ''));
        $logoUrl = $logo === ''
            ? ''
            : (preg_match('#^https?://#i', $logo) ? $logo : Uri::root() . ltrim($logo, '/'));
        $html = '<!doctype html><html lang="lt" data-protocol-version="0.12.1"><head><meta charset="utf-8">'
            . '<meta name="robots" content="noindex,nofollow"><title>'
            . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_TITLE')) . '</title>'
            . '<style>body{font:15px Arial,sans-serif;max-width:1000px;margin:32px auto;color:#17202a}.protocol-head{display:flex;align-items:center;justify-content:center;gap:24px;margin-bottom:24px}.protocol-logo{display:block;max-width:180px;max-height:90px;object-fit:contain}.protocol-head h1{margin:0;text-align:center}table{width:100%;border-collapse:collapse;margin:16px 0 28px}th,td{border:1px solid #9aa6b2;padding:8px;text-align:left}th{background:#edf2f7}.winner{font-weight:700;background:#e8f7ee}.below-cutoff td{border-top:4px solid #17202a}.meta{display:grid;grid-template-columns:1fr 1fr;gap:10px 24px}.submitted{margin:18px 0;padding:12px 16px;border:2px solid #334e68;background:#f5f8fb;font-size:18px}.signatures{margin-top:42px;display:grid;gap:26px}.signature-row{display:grid;grid-template-columns:minmax(240px,1.5fr) minmax(180px,1fr) minmax(220px,1fr);gap:18px;align-items:end}.signature-line{display:block;min-height:24px;border-bottom:1px solid #17202a}.signature-caption{display:block;margin-top:4px;color:#52606d;font-size:11px;text-align:center}.checksum{margin-top:42px;word-break:break-all;font-family:monospace;font-size:11px}@media(max-width:700px){.protocol-head{flex-direction:column}.meta,.signature-row{grid-template-columns:1fr}}@media print{body{margin:12mm}}</style>'
            . '</head><body><header class="protocol-head">'
            . ($logoUrl !== '' ? '<img class="protocol-logo" src="' . $escape($logoUrl) . '" alt="' . $escape($vote->organization_name ?? '') . '">' : '')
            . '<h1>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_TITLE')) . '</h1></header>'
            . '<h2>' . $escape($vote->title) . '</h2><div class="meta">'
            . '<div><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_ORGANIZATION')) . ':</strong> ' . $escape($vote->organization_name ?? '') . '</div>'
            . '<div><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_FINISHED_AT')) . ':</strong> ' . $escape($finishedAtDisplay) . '</div>'
            . '<div><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_MEETING_PLACE')) . ':</strong> ' . $escape($vote->meeting_place ?? '') . '</div>'
            . '<div><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_PARTICIPATION')) . ':</strong> ' . number_format($participation, 2, ',', ' ') . '%</div>'
            . '<div><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_CHAIRMAN')) . ':</strong> ' . $escape($vote->chairman ?? '') . '</div>'
            . '<div><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_SECRETARY')) . ':</strong> ' . $escape($vote->secretary ?? '') . '</div>'
            . '</div><div class="submitted"><strong>'
            . $escape(Text::sprintf('COM_OSKARAZBALSAS_PROTOCOL_SUBMITTED_VOTES', $voted, $eligible))
            . '</strong></div>';

        foreach ($questions as $questionIndex => $question) {
            $isRanking = (string) $question->question_type === 'candidate_ranking';
            $scoreExpression = $isRanking
                ? 'COALESCE(SUM(' . $db->quoteName('a.points') . '), 0)'
                : 'COUNT(' . $db->quoteName('a.id') . ')';
            $results = $db->setQuery(
                $db->getQuery(true)
                    ->select([
                        $db->quoteName('o.id'),
                        $db->quoteName('o.title'),
                        $db->quoteName('o.ordering'),
                        $scoreExpression . ' AS ' . $db->quoteName('votes'),
                        'SUM(CASE WHEN ' . $db->quoteName('a.rank_position') . ' = 1 THEN 1 ELSE 0 END) AS ' . $db->quoteName('first_places'),
                    ])
                    ->from($db->quoteName('#__oskarazbalsas_question_options', 'o'))
                    ->leftJoin(
                        $db->quoteName('#__oskarazbalsas_ballot_answers', 'a')
                        . ' ON ' . $db->quoteName('a.option_id') . ' = ' . $db->quoteName('o.id')
                        . ' AND ' . $db->quoteName('a.vote_id') . ' = ' . $voteId
                    )
                    ->where($db->quoteName('o.question_id') . ' = ' . (int) $question->id)
                    ->group([$db->quoteName('o.id'), $db->quoteName('o.title'), $db->quoteName('o.ordering')])
                    ->order([$db->quoteName('votes') . ' DESC', $db->quoteName('first_places') . ' DESC', $db->quoteName('o.ordering') . ' ASC'])
            )->loadObjectList() ?: [];
            $totalSelections = array_sum(array_map(static fn($row): int => (int) $row->votes, $results));
            $seats = in_array((string) $question->question_type, ['candidate_election', 'candidate_ranking'], true)
                ? max(0, (int) $question->seats_count)
                : 0;
            $cutoffVotes = $seats > 0 && $results
                ? (int) $results[min($seats, count($results)) - 1]->votes
                : null;
            $aboveCutoff = $cutoffVotes === null ? 0 : count(array_filter(
                $results,
                static fn($row): bool => (int) $row->votes > $cutoffVotes
            ));
            $atCutoff = $cutoffVotes === null ? 0 : count(array_filter(
                $results,
                static fn($row): bool => (int) $row->votes === $cutoffVotes
            ));
            $boundaryTie = $seats > 0
                && $cutoffVotes !== null
                && $aboveCutoff < $seats
                && ($aboveCutoff + $atCutoff) > $seats;

            $html .= '<h3>' . ($questionIndex + 1) . '. ' . $escape($question->title) . '</h3>'
                . '<table><thead><tr><th>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_RANK')) . '</th><th>'
                . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_CHOICE')) . '</th><th>'
                . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_VOTES')) . '</th><th>'
                . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_PERCENT')) . '</th><th>'
                . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_STATUS')) . '</th></tr></thead><tbody>';
            $previousVotes = null;
            $rank = 0;

            foreach ($results as $index => $row) {
                if ($previousVotes === null || (int) $row->votes < $previousVotes) {
                    $rank = $index + 1;
                }
                $winner = $seats > 0 && (
                    $boundaryTie
                        ? (int) $row->votes > $cutoffVotes
                        : $index < $seats
                );
                $boundaryRow = $boundaryTie && (int) $row->votes === $cutoffVotes;
                $percent = $totalSelections > 0 ? ((int) $row->votes / $totalSelections) * 100 : 0;
                $rowClasses = array_filter([
                    $winner ? 'winner' : '',
                    $seats > 0 && $index === $seats ? 'below-cutoff' : '',
                ]);
                $html .= '<tr' . ($rowClasses ? ' class="' . implode(' ', $rowClasses) . '"' : '') . '><td>' . $rank . '</td><td>'
                    . $escape($row->title) . '</td><td>' . (int) $row->votes . '</td><td>'
                    . number_format($percent, 2, ',', ' ') . '%</td><td>'
                    . ($winner
                        ? $escape(Text::_('COM_OSKARAZBALSAS_ELECTED'))
                        : ($boundaryRow ? $escape(Text::_('COM_OSKARAZBALSAS_BOUNDARY_TIE')) : ''))
                    . '</td></tr>';
                $previousVotes = (int) $row->votes;
            }

            $html .= '</tbody></table>';
        }

        $html .= '<section class="signatures">'
            . '<div class="signature-row"><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_CHAIRMAN')) . ':</strong><span><span class="signature-line"></span><span class="signature-caption">' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_SIGNATURE')) . '</span></span><span><span class="signature-line">' . $escape($vote->chairman ?? '') . '</span><span class="signature-caption">' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_NAME_SURNAME')) . '</span></span></div>'
            . '<div class="signature-row"><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_SECRETARY')) . ':</strong><span><span class="signature-line"></span><span class="signature-caption">' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_SIGNATURE')) . '</span></span><span><span class="signature-line">' . $escape($vote->secretary ?? '') . '</span><span class="signature-caption">' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_NAME_SURNAME')) . '</span></span></div>'
            . '<div class="signature-row"><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_COUNTING_COMMISSION_CHAIR')) . ':</strong><span><span class="signature-line"></span><span class="signature-caption">' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_SIGNATURE')) . '</span></span><span><span class="signature-line"></span><span class="signature-caption">' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_NAME_SURNAME')) . '</span></span></div>'
            . '</section>';
        $bodyChecksum = hash('sha256', $html);
        $html .= '<p><strong>' . $escape(Text::_('COM_OSKARAZBALSAS_PROTOCOL_GENERATED_AT')) . ':</strong> '
            . $escape($generatedAt) . '</p><p class="checksum"><strong>SHA-256:</strong> '
            . $escape($bodyChecksum) . '</p></body></html>';
        $record = (object) [
            'vote_id' => $voteId,
            'content' => $html,
            'checksum' => hash('sha256', $html),
            'generated_at' => $generatedAt,
            'generated_by' => $userId,
        ];
        $existingId = (int) $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__oskarazbalsas_protocols'))
                ->where($db->quoteName('vote_id') . ' = ' . $voteId)
        )->loadResult();

        if ($existingId > 0) {
            $record->id = $existingId;
            $db->updateObject('#__oskarazbalsas_protocols', $record, 'id');
        } else {
            $db->insertObject('#__oskarazbalsas_protocols', $record);
        }
    }

    private function writeAudit(int $voteId, string $action, array $details): void
    {
        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $audit = (object) [
            'vote_id' => $voteId,
            'user_id' => (int) $app->getIdentity()->id,
            'action' => $action,
            'ip_address' => (string) $app->getInput()->server->getString('REMOTE_ADDR'),
            'details' => json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created' => Factory::getDate()->toSql(),
        ];
        $db->insertObject('#__oskarazbalsas_audit', $audit);
    }

    public function sendSelectedReminders(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $voterIds = $app->getInput()->post->get('cid', [], 'array');
        $voterIds = array_values(array_unique(array_filter(array_map('intval', $voterIds))));

        if (!$voteId || !$voterIds) {
            $app->enqueueMessage(Text::_('COM_OSKARAZBALSAS_NO_VOTERS_SELECTED'), 'warning');
            $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#voters', false));
            return;
        }

        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select([
                'v.id',
                'v.email_snapshot',
                'v.name_snapshot',
                'b.title AS vote_title',
                'b.link_voting',
                'b.email_subject',
                'b.email_body',
                'b.organization_name',
                'b.starts_at',
                'b.ends_at',
                'b.chairman',
                'b.secretary',
                'b.meeting_place',
            ])
            ->from($db->quoteName('#__oskarazbalsas_voters', 'v'))
            ->join('INNER', $db->quoteName('#__oskarazbalsas_votes', 'b') . ' ON b.id = v.vote_id')
            ->where($db->quoteName('v.vote_id') . ' = :voteId')
            ->where($db->quoteName('v.voted_at') . ' IS NULL')
            ->where($db->quoteName('v.status') . ' = ' . $db->quote('eligible'))
            ->where($db->quoteName('v.email_snapshot') . ' IS NOT NULL')
            ->where($db->quoteName('v.email_snapshot') . " <> ''")
            ->whereIn($db->quoteName('v.id'), $voterIds)
            ->bind(':voteId', $voteId, ParameterType::INTEGER);

        $voters = $db->setQuery($query)->loadObjectList();
        $config = Factory::getConfig();
        $sent = 0;
        $failed = 0;
        foreach ($voters as $voter) {
            try {
                $mailer = Factory::getMailer();
                $mailer->setSender([$config->get('mailfrom'), $config->get('fromname')]);
                $mailer->addRecipient($voter->email_snapshot, $voter->name_snapshot);
                [$subject, $body] = $this->renderVoterEmail(
                    $voter,
                    $this->getVoterVotingUrl($voter, $voteId)
                );
                $mailer->setSubject($subject);
                $mailer->isHtml(true);
                $mailer->setBody($body);

                $result = $mailer->Send();

                if ($result !== true) {
                    throw new \RuntimeException('Mail delivery failed.');
                }

                $sent++;
                $now = Factory::getDate()->toSql();
                $notification = (object) [
                    'vote_id' => $voteId,
                    'voter_id' => (int) $voter->id,
                    'channel' => 'email',
                    'notification_type' => 'reminder',
                    'recipient' => $voter->email_snapshot,
                    'status' => 'sent',
                    'provider_reference' => '',
                    'sent_at' => $now,
                    'delivered_at' => null,
                    'error_message' => null,
                    'created' => $now,
                ];
                $db->insertObject('#__oskarazbalsas_notifications', $notification);
            } catch (\Throwable $exception) {
                $failed++;
            }
        }

        $notProcessed = max(0, count($voterIds) - count($voters));
        $failed += $notProcessed;

        $app->enqueueMessage(
            Text::sprintf('COM_OSKARAZBALSAS_SELECTED_REMINDER_RESULT', $sent, $failed),
            $failed ? 'warning' : 'success'
        );
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id=' . $voteId . '#voters', false));
    }


    public function sendReminders(): void
    {
        $this->assertAuthorised('core.edit');
        Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));
        $app = Factory::getApplication();
        $voteId = $app->getInput()->post->getInt('vote_id');
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $query = $db->getQuery(true)
            ->select([
                'v.id',
                'v.email_snapshot',
                'v.name_snapshot',
                'b.title AS vote_title',
                'b.link_voting',
                'b.email_subject',
                'b.email_body',
                'b.organization_name',
                'b.starts_at',
                'b.ends_at',
                'b.chairman',
                'b.secretary',
                'b.meeting_place',
            ])
            ->from($db->quoteName('#__oskarazbalsas_voters','v'))
            ->join('INNER', $db->quoteName('#__oskarazbalsas_votes','b').' ON b.id=v.vote_id')
            ->where('v.vote_id = :voteId')->where('v.voted_at IS NULL')->where('v.status = '.$db->quote('eligible'))
            ->where($db->quoteName('v.email_snapshot') . ' IS NOT NULL')
            ->where($db->quoteName('v.email_snapshot') . " <> ''")
            ->bind(':voteId',$voteId,ParameterType::INTEGER);
        $voters=$db->setQuery($query)->loadObjectList();
        $config=Factory::getConfig(); $sent=0; $failed=0;
        foreach($voters as $voter){
            try{
                $mailer=Factory::getMailer();
                $mailer->setSender([$config->get('mailfrom'),$config->get('fromname')]);
                $mailer->addRecipient($voter->email_snapshot,$voter->name_snapshot);
                [$subject, $body] = $this->renderVoterEmail(
                    $voter,
                    $this->getVoterVotingUrl($voter, $voteId)
                );
                $mailer->setSubject($subject);
                $mailer->isHtml(true);
                $mailer->setBody($body);
                $mailer->Send(); $sent++;
                $notification=(object)['vote_id'=>$voteId,'voter_id'=>(int)$voter->id,'channel'=>'email','notification_type'=>'reminder','recipient'=>$voter->email_snapshot,'status'=>'sent','provider_reference'=>'','sent_at'=>Factory::getDate()->toSql(),'delivered_at'=>null,'error_message'=>null,'created'=>Factory::getDate()->toSql()];
                $db->insertObject('#__oskarazbalsas_notifications',$notification);
            }catch(\Throwable $e){$failed++;}
        }
        $app->enqueueMessage(Text::sprintf('COM_OSKARAZBALSAS_BULK_REMINDER_RESULT',$sent,$failed),$failed?'warning':'success');
        $this->setRedirect(Route::_('index.php?option=com_oskarazbalsas&view=vote&layout=edit&id='.$voteId,false));
    }

    private function renderVoterEmail(object $voter, string $url): array
    {
        $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        $values = [
            '{voter_name}' => $escape($voter->name_snapshot ?? ''),
            '{vote_title}' => $escape($voter->vote_title ?? ''),
            '{vote_url}' => $escape($url),
            '{organization_name}' => $escape($voter->organization_name ?? ''),
            '{starts_at}' => $escape($this->formatLocalDate($voter->starts_at ?? null)),
            '{ends_at}' => $escape($this->formatLocalDate($voter->ends_at ?? null)),
            '{chairman}' => $escape($voter->chairman ?? ''),
            '{secretary}' => $escape($voter->secretary ?? ''),
            '{meeting_place}' => $escape($voter->meeting_place ?? ''),
        ];

        $subjectTemplate = trim((string) ($voter->email_subject ?? ''));
        $bodyTemplate = trim((string) ($voter->email_body ?? ''));

        if ($subjectTemplate === '') {
            $subjectTemplate = Text::sprintf(
                'COM_OSKARAZBALSAS_REMINDER_SUBJECT',
                (string) ($voter->vote_title ?? '')
            );
        }

        if ($bodyTemplate === '') {
            $bodyTemplate = Text::sprintf(
                'COM_OSKARAZBALSAS_REMINDER_BODY',
                $values['{voter_name}'],
                $values['{vote_title}'],
                $values['{vote_url}']
            );
        }

        // A personal-link vote must always deliver the actual access link,
        // even when an older custom template does not contain {vote_url}.
        if (!empty($voter->link_voting) && !str_contains($bodyTemplate, '{vote_url}')) {
            $bodyTemplate .= '<p>'
                . Text::_('COM_OSKARAZBALSAS_PERSONAL_VOTE_LINK')
                . ': <a href="{vote_url}">{vote_url}</a></p>';
        }

        $subject = strtr($subjectTemplate, array_map('strip_tags', $values));
        $body = strtr($bodyTemplate, $values);

        // Preserve line breaks for templates entered as plain text. Explicit
        // HTML templates keep their original markup unchanged.
        if ($body === strip_tags($body)) {
            $body = nl2br($body, false);
        }

        return [$subject, $body];
    }

    /**
     * Builds a stable, vote-scoped bearer link without storing its secret in
     * the database. It identifies the existing voter record and never logs the
     * visitor into a Joomla account.
     */
    private function getVoterVotingUrl(object $voter, int $voteId): string
    {
        $base = rtrim(
            Factory::getApplication()->get('live_site') ?: Uri::root(),
            '/'
        );
        $url = $base . '/index.php?option=com_oskarazbalsas&view=vote&id=' . $voteId;

        if (empty($voter->link_voting) || empty($voter->id)) {
            return $url;
        }

        $voterId = (int) $voter->id;
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $db = Factory::getContainer()->get(\Joomla\Database\DatabaseInterface::class);
        $db->setQuery(
            $db->getQuery(true)
                ->update($db->quoteName('#__oskarazbalsas_voters'))
                ->set($db->quoteName('access_token_hash') . ' = :tokenHash')
                ->where($db->quoteName('id') . ' = :voterId')
                ->where($db->quoteName('vote_id') . ' = :voteId')
                ->bind(':tokenHash', $tokenHash)
                ->bind(':voterId', $voterId, ParameterType::INTEGER)
                ->bind(':voteId', $voteId, ParameterType::INTEGER)
        )->execute();

        return $base
            . '/index.php?option=com_oskarazbalsas&task=vote.access'
            . '&id=' . $voteId
            . '&voter=' . $voterId
            . '&token=' . rawurlencode($token);
    }

    private function formatLocalDate(mixed $value, string $format = 'Y-m-d H:i:s'): string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0000-00-00 00:00:00') {
            return '';
        }

        $date = Factory::getDate($value, 'UTC');
        $date->setTimezone(new \DateTimeZone((string) Factory::getConfig()->get('offset', 'UTC')));

        return $date->format($format, true);
    }

    private function assertAuthorised(string $action): void
    {
        if (!Factory::getApplication()->getIdentity()->authorise($action, 'com_oskarazbalsas')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
