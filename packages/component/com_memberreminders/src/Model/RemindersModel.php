<?php
namespace Oskaras\Component\Memberreminders\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\User\UserHelper;
use Throwable;

class RemindersModel extends BaseDatabaseModel
{
    private string $defaultTemplateKey = 'login_info';

    public function ensureTables(): void
    {
        $db = $this->getDatabase();
        $db->setQuery("CREATE TABLE IF NOT EXISTS `#__memberreminders_log` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int unsigned NOT NULL,
            `username` varchar(150) NOT NULL DEFAULT '',
            `email` varchar(255) NOT NULL DEFAULT '',
            `template_key` varchar(100) NOT NULL DEFAULT 'login_info',
            `subject` varchar(255) NOT NULL DEFAULT '',
            `body` mediumtext NULL,
            `sent_at` datetime NOT NULL,
            `status` varchar(20) NOT NULL DEFAULT 'sent',
            `message` text NULL,
            `created_by` int unsigned NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `idx_user_template` (`user_id`, `template_key`),
            KEY `idx_sent_at` (`sent_at`),
            KEY `idx_status` (`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci")->execute();

        foreach ([
            "ALTER TABLE `#__memberreminders_log` ADD `subject` varchar(255) NOT NULL DEFAULT '' AFTER `template_key`",
            "ALTER TABLE `#__memberreminders_log` ADD `body` mediumtext NULL AFTER `subject`",
            "ALTER TABLE `#__memberreminders_log` ADD `created_by` int unsigned NOT NULL DEFAULT 0 AFTER `message`",
        ] as $sql) {
            try { $db->setQuery($sql)->execute(); } catch (Throwable $e) {}
        }

        $db->setQuery("CREATE TABLE IF NOT EXISTS `#__memberreminders_templates` (
            `id` int unsigned NOT NULL AUTO_INCREMENT,
            `title` varchar(150) NOT NULL DEFAULT '',
            `alias` varchar(100) NOT NULL DEFAULT '',
            `subject` varchar(255) NOT NULL DEFAULT '',
            `body` mediumtext NULL,
            `is_system` tinyint unsigned NOT NULL DEFAULT 0,
            `published` tinyint NOT NULL DEFAULT 1,
            `created` datetime NULL,
            `modified` datetime NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `idx_alias` (`alias`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci")->execute();

        $db->setQuery("CREATE TABLE IF NOT EXISTS `#__memberreminders_settings` (
            `name` varchar(100) NOT NULL,
            `value` text NULL,
            PRIMARY KEY (`name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci")->execute();

        $this->seedDefaults();
    }

    private function seedDefaults(): void
    {
        $db = $this->getDatabase();
        $now = Factory::getDate()->toSql();
        $templates = [
            ['Prisijungimo duomenys', 'login_info', 'Prisijungimo duomenys prie Vilniaus demokratų narių sistemos', $this->defaultBody(), 1],
            ['Priminimas prisijungti', 'login_reminder', 'Priminimas prisijungti prie narių sistemos', "Sveiki, {name},<br><br>Primename, kad galite prisijungti prie narių sistemos:<br><a href=\"{login_url}\">{login_url}</a><br><br>Jūsų prisijungimo vardas: <strong>{username}</strong><br><br>Jeigu slaptažodžio neprisimenate, naudokite atkūrimo nuorodą:<br><a href=\"{reset_url}\">{reset_url}</a><br><br>Pagarbiai<br>Vilniaus miesto skyrius", 1],
            ['Renginio kvietimas', 'event_invitation', 'Kvietimas: {event_title}', "Sveiki, {name},<br><br>Kviečiame Jus dalyvauti renginyje:<br><strong>{event_title}</strong><br><br>Data ir laikas:<br>{event_date}<br><br>Vieta:<br>{event_location}<br><br>Daugiau informacijos:<br><a href=\"{event_url}\">{event_url}</a><br><br>Pagarbiai<br>Demokratų sąjungos „Vardan Lietuvos“<br>Vilniaus miesto skyrius", 1],
            ['Redaguojamas laiškas', 'editable', 'Pranešimas nariui', "Sveiki, {name},<br><br>Įrašykite laiško tekstą čia.<br><br>Pagarbiai<br>Vilniaus miesto skyrius", 0],
        ];
        foreach ($templates as $t) {
            $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__memberreminders_templates'))->where($db->quoteName('alias') . ' = ' . $db->quote($t[1]));
            $db->setQuery($q);
            if ((int)$db->loadResult() === 0) {
                $columns = ['title','alias','subject','body','is_system','published','created','modified'];
                $values = [$db->quote($t[0]),$db->quote($t[1]),$db->quote($t[2]),$db->quote($t[3]),(int)$t[4],1,$db->quote($now),$db->quote($now)];
                $db->setQuery($db->getQuery(true)->insert($db->quoteName('#__memberreminders_templates'))->columns($db->quoteName($columns))->values(implode(',', $values)))->execute();
            }
        }
        foreach ($this->defaultSettings() as $k => $v) {
            $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__memberreminders_settings'))->where($db->quoteName('name') . ' = ' . $db->quote($k));
            $db->setQuery($q);
            if ((int)$db->loadResult() === 0) {
                $db->setQuery($db->getQuery(true)->insert($db->quoteName('#__memberreminders_settings'))->columns($db->quoteName(['name','value']))->values($db->quote($k) . ',' . $db->quote((string)$v)))->execute();
            }
        }
    }

    private function defaultSettings(): array
    {
        return [
            'login_url' => 'https://demokratai.online/prisijungti',
            'reset_url' => 'https://demokratai.online/prisijungti?view=reset',
            'default_password' => 'Mano1Partija',
            'default_limit' => 'all',
            'allowed_groups' => '8',
        ];
    }

    public function getSettings(): array
    {
        $this->ensureTables();
        $settings = $this->defaultSettings();
        $db = $this->getDatabase();
        $db->setQuery($db->getQuery(true)->select('*')->from($db->quoteName('#__memberreminders_settings')));
        foreach (($db->loadObjectList() ?: []) as $row) {
            $settings[$row->name] = $row->value;
        }
        return $settings;
    }

    public function saveSettings(array $data): void
    {
        if (!$this->isSuperUser()) {
            throw new \RuntimeException('Tik Super User gali keisti nustatymus.', 403);
        }
        $db = $this->getDatabase();
        $allowed = $data['allowed_groups'] ?? [8];
        if (!is_array($allowed)) { $allowed = [$allowed]; }
        $values = [
            'login_url' => trim((string)($data['login_url'] ?? '')),
            'reset_url' => trim((string)($data['reset_url'] ?? '')),
            'default_password' => (string)($data['default_password'] ?? ''),
            'default_limit' => (string)($data['default_limit'] ?? 'all'),
            'allowed_groups' => implode(',', array_map('intval', $allowed)),
        ];
        foreach ($values as $k=>$v) {
            $db->setQuery('REPLACE INTO ' . $db->quoteName('#__memberreminders_settings') . ' (`name`,`value`) VALUES (' . $db->quote($k) . ',' . $db->quote($v) . ')')->execute();
        }
    }

    public function canUseComponent(): bool
    {
        if ($this->isSuperUser()) return true;
        $allowed = array_filter(array_map('intval', explode(',', (string)$this->getSettings()['allowed_groups'])));
        $userGroups = Factory::getUser()->getAuthorisedGroups();
        return count(array_intersect($allowed, $userGroups)) > 0;
    }

    private function isSuperUser(): bool
    {
        return in_array(8, Factory::getUser()->getAuthorisedGroups(), true);
    }

    public function getUserGroups(): array
    {
        $db = $this->getDatabase();
        $db->setQuery($db->getQuery(true)->select(['id','title'])->from($db->quoteName('#__usergroups'))->order('lft ASC'));
        return $db->loadObjectList() ?: [];
    }

    public function getTemplates(bool $includeArchived = false): array
    {
        $this->ensureTables();
        $db = $this->getDatabase();
        $q = $db->getQuery(true)->select('*')->from($db->quoteName('#__memberreminders_templates'))->order('is_system DESC, title ASC');
        if (!$includeArchived) {
            $q->where($db->quoteName('published') . ' = 1');
        }
        $db->setQuery($q);
        return $db->loadObjectList() ?: [];
    }

    public function getSelectedTemplate(array $input): array
    {
        if (!empty($input['new'])) {
            return ['id'=>0,'title'=>'Naujas šablonas','alias'=>'','subject'=>'','body'=>''];
        }
        $templateId = (int)($input['template_id'] ?? 0);
        $db = $this->getDatabase();
        if ($templateId > 0) {
            $db->setQuery($db->getQuery(true)->select('*')->from($db->quoteName('#__memberreminders_templates'))->where('id=' . (int)$templateId));
        } else {
            $db->setQuery($db->getQuery(true)->select('*')->from($db->quoteName('#__memberreminders_templates'))->where($db->quoteName('alias') . '=' . $db->quote($this->defaultTemplateKey)));
        }
        $row = $db->loadObject();
        return $row ? (array)$row : ['id'=>0,'title'=>'Prisijungimo duomenys','alias'=>'login_info','subject'=>'Prisijungimo duomenys prie Vilniaus demokratų narių sistemos','body'=>$this->defaultBody()];
    }

    public function saveTemplate(array $data): void
    {
        $db = $this->getDatabase();

        $id = (int) ($data['template_id'] ?? $data['id'] ?? 0);
        $title = trim((string) ($data['template_title'] ?? $data['title'] ?? 'Redaguojamas laiškas'));
        $subject = trim((string) ($data['subject'] ?? ''));

        $submittedAlias = trim((string) ($data['template_alias'] ?? $data['alias'] ?? ''));
        $alias = $submittedAlias !== ''
            ? $submittedAlias
            : (string) preg_replace('/[^a-z0-9_]+/i', '_', strtolower($title));

        if ($alias === '') {
            $alias = 'custom_template';
        }

        $body = (string) ($data['template_body'] ?? $data['body'] ?? '');
        $body = $this->normaliseTemplateBody($body);

        $now = Factory::getDate()->toSql();

        if ($id > 0) {
            $fields = [
                $db->quoteName('title') . ' = ' . $db->quote($title),
                $db->quoteName('alias') . ' = ' . $db->quote($alias),
                $db->quoteName('subject') . ' = ' . $db->quote($subject),
                $db->quoteName('body') . ' = ' . $db->quote($body),
                $db->quoteName('modified') . ' = ' . $db->quote($now),
            ];

            $query = $db->getQuery(true)
                ->update($db->quoteName('#__memberreminders_templates'))
                ->set($fields)
                ->where($db->quoteName('id') . ' = ' . $id);

            $db->setQuery($query)->execute();

            return;
        }

        $columns = [
            'title',
            'alias',
            'subject',
            'body',
            'is_system',
            'published',
            'created',
            'modified',
        ];

        $values = [
            $db->quote($title),
            $db->quote($alias),
            $db->quote($subject),
            $db->quote($body),
            0,
            1,
            $db->quote($now),
            $db->quote($now),
        ];

        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__memberreminders_templates'))
            ->columns($db->quoteName($columns))
            ->values(implode(',', $values));

        $db->setQuery($query)->execute();
    }

    private function normaliseTemplateBody(string $body): string
    {
        $body = str_replace("\0", '', $body);
        $body = trim($body);

        if ($body === '') {
            return '';
        }

        if (preg_match('/<(p|div|table|ul|ol|li|h[1-6]|blockquote|pre)\\b/i', $body)) {
            return $body;
        }

        if (preg_match('/<br\\s*\\/?>/i', $body)) {
            $parts = preg_split('/(?:\\s*<br\\s*\\/?>\\s*){2,}/i', $body) ?: [];
            $paragraphs = [];

            foreach ($parts as $part) {
                $part = trim($part);

                if ($part === '') {
                    continue;
                }

                $paragraphs[] = '<p>' . $part . '</p>';
            }

            return $paragraphs !== [] ? implode("\n", $paragraphs) : $body;
        }

        $plain = str_replace(["\r\n", "\r"], "\n", $body);
        $parts = preg_split('/\n{2,}/', $plain) ?: [];
        $paragraphs = [];

        foreach ($parts as $part) {
            $part = trim($part);

            if ($part === '') {
                continue;
            }

            $escaped = htmlspecialchars(
                $part,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );

            $paragraphs[] = '<p>' . nl2br($escaped, false) . '</p>';
        }

        return $paragraphs !== [] ? implode("\n", $paragraphs) : $body;
    }

    public function copyTemplate(int $id): void
    {
        if ($id <= 0) return;
        $db = $this->getDatabase();
        $db->setQuery($db->getQuery(true)->select('*')->from($db->quoteName('#__memberreminders_templates'))->where('id=' . $id));
        $tpl = $db->loadObject();
        if (!$tpl) return;
        $now = Factory::getDate()->toSql();
        $alias = preg_replace('/[^a-z0-9_]+/i', '_', strtolower($tpl->alias . '_copy_' . time()));
        $columns = ['title','alias','subject','body','is_system','published','created','modified'];
        $values = [$db->quote($tpl->title . ' (kopija)'),$db->quote($alias),$db->quote($tpl->subject),$db->quote($tpl->body),0,1,$db->quote($now),$db->quote($now)];
        $db->setQuery($db->getQuery(true)->insert($db->quoteName('#__memberreminders_templates'))->columns($db->quoteName($columns))->values(implode(',', $values)))->execute();
    }

    public function archiveTemplate(int $id): void
    {
        if ($id <= 0) return;
        $db = $this->getDatabase();
        $db->setQuery($db->getQuery(true)->update($db->quoteName('#__memberreminders_templates'))->set($db->quoteName('published') . ' = 0')->where('id=' . $id)->where($db->quoteName('is_system') . ' = 0'))->execute();
    }

   public function getJEvents(): array
{
    $db = $this->getDatabase();

    try {
        $db->setQuery('SHOW TABLES LIKE ' . $db->quote($db->getPrefix() . 'jevents_vevent'));
        if (!$db->loadResult()) {
            return [];
        }

        $db->setQuery('SHOW TABLES LIKE ' . $db->quote($db->getPrefix() . 'jevents_vevdetail'));
        if (!$db->loadResult()) {
            return [];
        }

        $db->setQuery('SHOW TABLES LIKE ' . $db->quote($db->getPrefix() . 'jevents_repetition'));
        if (!$db->loadResult()) {
            return [];
        }

        $q = $db->getQuery(true)
            ->select([
                'v.ev_id AS id',
                'r.rp_id AS repeat_id',
                'd.summary AS title',
                'd.location AS location',
                'r.startrepeat AS start_date',
                'r.endrepeat AS end_date'
            ])
            ->from($db->quoteName('#__jevents_repetition', 'r'))
            ->join(
                'INNER',
                $db->quoteName('#__jevents_vevent', 'v')
                . ' ON ' . $db->quoteName('v.ev_id') . ' = ' . $db->quoteName('r.eventid')
            )
            ->join(
                'LEFT',
                $db->quoteName('#__jevents_vevdetail', 'd')
                . ' ON ' . $db->quoteName('d.evdet_id') . ' = ' . $db->quoteName('v.detail_id')
            )
            ->where($db->quoteName('v.state') . ' = 1')
            ->order($db->quoteName('r.startrepeat') . ' DESC');

        $db->setQuery($q, 0, 100);
        $events = $db->loadObjectList() ?: [];

        $baseUrl = rtrim((string) Factory::getApplication()->get('live_site'), '/');

        if ($baseUrl === '') {
            $baseUrl = 'https://demokratai.online';
        }

        foreach ($events as $ev) {
            $title = trim((string) ($ev->title ?? '')) ?: 'Be pavadinimo';
            $date = trim((string) ($ev->start_date ?? '')) ?: 'Data nenurodyta';
            $location = trim((string) ($ev->location ?? '')) ?: 'Nenurodyta';
            $rpId = (int) ($ev->repeat_id ?? 0);

            $ev->title = $title;
            $ev->start_date = $date;
            $ev->location = $location;

            $ev->event_url = $rpId > 0
                ? $baseUrl . '/naujienos/renginiai/renginyssmulkiau/' . $rpId . '/'
                : $baseUrl . '/naujienos/renginiai/';

            $ev->display_title = $title . ' | ' . $date;
        }

        return $events;
    } catch (Throwable $e) {
        return [];
    }
}

    private function getJEventById(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }
        foreach ($this->getJEvents() as $event) {
            if ((int)$event->id === $id) {
                return $event;
            }
        }
        return null;
    }

    public function getEventVars(array $input): array
    {
        $event = $this->getJEventById((int)($input['event_id'] ?? 0));
        if (!$event) {
            return [
                '{event_title}' => 'Nepasirinktas renginys',
                '{event_date}' => 'Nenurodyta',
                '{event_location}' => 'Nenurodyta',
                '{event_url}' => 'Daugiau informacijos svetainėje',
            ];
        }

        $title = trim((string)($event->title ?? '')) ?: 'Nepavadintas renginys';
        $date = trim((string)($event->start_date ?? '')) ?: 'Nenurodyta';
        $location = trim((string)($event->location ?? '')) ?: 'Nenurodyta';
        $url = trim((string)($event->event_url ?? '')) ?: 'Daugiau informacijos svetainėje';

        return [
            '{event_title}' => $title,
            '{event_date}' => $date,
            '{event_location}' => $location,
            '{event_url}' => $url,
        ];
    }

    private function queue(): \Oskaras\Component\Memberreminders\Administrator\Service\MailQueue
    {
        $db = $this->getDatabase();
        $db->setQuery(file_get_contents(dirname(__DIR__, 2) . '/sql/queue.mysql.utf8.sql'))->execute();
        return new \Oskaras\Component\Memberreminders\Administrator\Service\MailQueue($db);
    }

    public function schedulerReady(): bool
    {
        if (!\Joomla\CMS\Plugin\PluginHelper::isEnabled('task', 'okomunikacija')) { return false; }
        try {
            $db = $this->getDatabase();
            return (int)$db->setQuery("SELECT COUNT(*) FROM #__scheduler_tasks WHERE type='okomunikacija.send' AND state=1")->loadResult() > 0;
        } catch (\Throwable $e) { return false; }
    }

    public function scheduleReminders(array $input): int
    {
        if (!$this->canUseComponent()) { throw new \RuntimeException('Neturite teisės siųsti laiškų.', 403); }
        if (!$this->schedulerReady()) {
            throw new \InvalidArgumentException('Pirmiausia įjunkite oKomunikacijos užduoties įskiepį ir sukurkite aktyvią užduotį Joomla užduočių planuoklyje.');
        }
        $due = \Oskaras\Component\Memberreminders\Administrator\Service\MailQueue::parseTime(
            (string)($input['schedule_at'] ?? ''), (string)Factory::getConfig()->get('offset', 'UTC')
        );
        $recipients = $this->getPreview($input);
        $tpl = $this->getSelectedTemplate($input);
        $subject = trim((string)($input['subject'] ?? $tpl['subject']));
        $body = (string)($input['body'] ?? $tpl['body']);
        if ($subject === '' || trim($body) === '') { throw new \InvalidArgumentException('Įrašykite laiško temą ir turinį.'); }
        $vars = $this->getEventVars($input); $messages = [];
        foreach ($recipients as $member) {
            if (!MailHelper::isEmailAddress($member->email)) { throw new \InvalidArgumentException('Gavėjų sąraše yra neteisingas el. pašto adresas.'); }
            $messages[] = [
                'user_id' => (int)$member->id, 'name' => $member->name, 'username' => $member->username,
                'email' => $member->email, 'template_key' => $tpl['alias'],
                'subject' => $this->renderTemplate($subject, $member, $vars),
                'body' => $this->normaliseEmailAssetUrls($this->renderTemplate($body, $member, $vars)),
            ];
        }
        return $this->queue()->enqueue($messages, $due, (string)($input['schedule_key'] ?? ''), (int)Factory::getUser()->id);
    }

    public function getScheduled(): array
    {
        if (!$this->canUseComponent()) { throw new \RuntimeException('Neturite prieigos.', 403); }
        return $this->queue()->overview((int)Factory::getUser()->id, $this->isSuperUser());
    }

    public function cancelScheduled(string $key): void
    {
        if (!$this->canUseComponent()) { throw new \RuntimeException('Neturite prieigos.', 403); }
        $this->queue()->cancel($key, (int)Factory::getUser()->id, $this->isSuperUser());
    }

    public function processScheduled(): array
    {
        $config = Factory::getConfig();
        return $this->queue()->run(
            static function (object $row) use ($config): bool {
                $mail = Factory::getMailer();
                $mail->CharSet = 'UTF-8';
                $mail->Timeout = 15;
                $mail->setSender([(string)$config->get('mailfrom'), (string)$config->get('fromname')]);
                $mail->addRecipient($row->email);
                $mail->setSubject($row->subject);
                $mail->setBody($row->body);
                $mail->isHtml($row->body !== strip_tags($row->body));
                return $mail->Send() === true;
            },
            function (object $row, string $status, string $message): void {
                $member = (object)['id' => $row->user_id, 'name' => $row->name, 'username' => $row->username, 'email' => $row->email];
                $this->logSend($member, $status, $message, $row->template_key, $row->subject, $row->body, (int)$row->created_by);
            }
        );
    }

    public function getPreview(array $input): array
    {
        $settings = $this->getSettings();

        $filter = (string) ($input['filter'] ?? 'all');
        $username = trim((string) ($input['username'] ?? ''));
        $days = max(1, (int) ($input['days'] ?? 90));
        $limit = $this->normalizeLimit($input['limit'] ?? $settings['default_limit']);
        $onlyNotSent = isset($input['only_not_sent'])
            && (string) $input['only_not_sent'] === '1';
        $groupIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['group_ids'] ?? [$input['group_id'] ?? 0])), static fn($id) => $id > 0)));
        $template = $this->getSelectedTemplate($input);
        $templateKey = (string) ($template['alias'] ?? $this->defaultTemplateKey);

        $manualEmails = $this->parseAdditionalEmails((string) ($input['additional_emails'] ?? ''));
        $recipients = $filter === 'external_only' ? [] : $this->getRecipients(
            $filter,
            $username,
            $days,
            $limit,
            $onlyNotSent,
            $groupIds,
            $templateKey
        );
        return $this->mergeAdditionalRecipients($recipients, $manualEmails, $onlyNotSent, $templateKey);
    }

    public function parseAdditionalEmails(string $input): array
    {
        $emails = [];
        foreach (preg_split('/[\s,;]+/u', trim($input)) ?: [] as $email) {
            if ($email === '') { continue; }
            if (!MailHelper::isEmailAddress($email)) {
                throw new \InvalidArgumentException('Neteisingas papildomas el. pašto adresas. Patikrinkite įvestą sąrašą; laiškai nesiunčiami.');
            }
            $emails[strtolower($email)] = $email;
        }
        return array_values($emails);
    }

    private function mergeAdditionalRecipients(array $recipients, array $emails, bool $onlyNotSent, string $templateKey): array
    {
        $merged = [];
        foreach ($recipients as $recipient) {
            $key = strtolower(trim($recipient->email));
            if (!isset($merged[$key])) { $merged[$key] = $recipient; }
        }
        $sent = [];
        if ($onlyNotSent && $emails) {
            $db = $this->getDatabase();
            $query = $db->getQuery(true)->select('email')->from($db->quoteName('#__memberreminders_log'))
                ->where('template_key=' . $db->quote($templateKey))->where('status=' . $db->quote('sent'));
            foreach ($db->setQuery($query)->loadColumn() ?: [] as $email) {
                $sent[strtolower(trim($email))] = true;
            }
        }
        foreach ($emails as $email) {
            $key = strtolower($email);
            if (isset($merged[$key]) || isset($sent[$key])) { continue; }
            $merged[$key] = (object) [
                'id' => 0, 'name' => $email, 'username' => '', 'email' => $email,
                'registerDate' => '', 'lastvisitDate' => '', 'external' => true,
            ];
        }
        return array_values($merged);
    }
public function sendTestEmail(array $input, string $testEmail): bool
{
    $testEmail = trim($testEmail);

    if (!MailHelper::isEmailAddress($testEmail)) {
        throw new \RuntimeException('Neteisingas testinio laiško el. pašto adresas.');
    }

    $tpl = $this->getSelectedTemplate($input);

    $subjectTemplate = trim((string)($input['subject'] ?? $tpl['subject'] ?? 'Testinis laiškas'));
    $bodyTemplate = (string)($input['body'] ?? $tpl['body'] ?? '');

    $eventVars = $this->getEventVars($input);

    $member = (object) [
        'id' => 0,
        'name' => 'Testinis narys',
        'username' => 'testinis',
        'email' => $testEmail,
    ];

    $renderedSubject = '[TEST] ' . $this->renderTemplate($subjectTemplate, $member, $eventVars);
    $renderedBody = $this->normaliseEmailAssetUrls($this->renderTemplate($bodyTemplate, $member, $eventVars));

    $config = Factory::getConfig();
    $fromEmail = (string) $config->get('mailfrom');
    $fromName = (string) $config->get('fromname');

    $mail = Factory::getMailer();
                $mail->CharSet = 'UTF-8';
    $mail->setSender([$fromEmail, $fromName]);
    $mail->addRecipient($testEmail);
    $mail->setSubject($renderedSubject);
    $mail->setBody($renderedBody);
    $mail->isHtml($this->looksLikeHtml($renderedBody));

    $result = $mail->Send();

    return $result === true;
}
    public function sendReminders(array $input): array
    {
        $s = $this->getSettings();
        $tpl = $this->getSelectedTemplate($input);
        $subjectTemplate = trim((string)($input['subject'] ?? $tpl['subject']));
        $bodyTemplate = (string)($input['body'] ?? $tpl['body']);
        $eventVars = $this->getEventVars($input);
        $templateKey = (string)($tpl['alias'] ?? $this->defaultTemplateKey);
        $limit = $this->normalizeLimit($input['limit'] ?? $s['default_limit']);
        if (!$this->canUseComponent()) {
            throw new \RuntimeException('Neturite teisės siųsti laiškų.', 403);
        }
        // Preview and sending must resolve exactly the same recipient set.
        $recipients = $this->getPreview($input);
        $report = ['found'=>count($recipients),'limit'=>$limit===0?'Visi':$limit,'sent'=>0,'failed'=>0,'rows'=>[]];
        $config = Factory::getConfig();
        $fromEmail = (string)$config->get('mailfrom');
        $fromName = (string)$config->get('fromname');
        foreach ($recipients as $member) {
            $status='sent'; $message='';
            $renderedSubject = $this->renderTemplate($subjectTemplate, $member, $eventVars);
            $renderedBody = $this->normaliseEmailAssetUrls($this->renderTemplate($bodyTemplate, $member, $eventVars));
            if (!MailHelper::isEmailAddress($member->email)) { $status='failed'; $message='Neteisingas el. pašto adresas'; $report['failed']++; }
            else {
                $mail = Factory::getMailer();
                $mail->CharSet = 'UTF-8';
                $mail->setSender([$fromEmail,$fromName]);
                $mail->addRecipient($member->email);
                $mail->setSubject($renderedSubject);
                $mail->setBody($renderedBody);
                $mail->isHtml($this->looksLikeHtml($renderedBody));
                try { $result=$mail->Send(); if ($result===true) $report['sent']++; else { $status='failed'; $message='Joomla Mailer grąžino klaidą'; $report['failed']++; } }
                catch (Throwable $e) { $status='failed'; $message=$e->getMessage(); $report['failed']++; }
            }
            $this->logSend($member,$status,$message,$templateKey,$renderedSubject,$renderedBody);
            $report['rows'][]=['name'=>$member->name,'username'=>$member->username,'email'=>$member->email,'status'=>$status,'message'=>$message];
        }
        return $report;
    }

    private function getRecipients(string $filter, string $username, int $days, int $limit, bool $onlyNotSent, array $groupIds, string $templateKey): array
    {
        $db = $this->getDatabase();
        $q = $db->getQuery(true)->select(['u.id','u.name','u.username','u.email','u.password','u.registerDate','u.lastvisitDate'])->from($db->quoteName('#__users','u'))->where('u.block=0')->where('u.email <> ' . $db->quote(''))->where('u.id NOT IN (SELECT user_id FROM ' . $db->quoteName('#__user_usergroup_map') . ' WHERE group_id IN (7,8))');
        if ($groupIds) { $q->where('u.id IN (SELECT user_id FROM ' . $db->quoteName('#__user_usergroup_map') . ' WHERE group_id IN (' . implode(',', $groupIds) . '))'); }
        if ($onlyNotSent) {
            $sub=$db->getQuery(true)->select('l.user_id')->from($db->quoteName('#__memberreminders_log','l'))->where('l.template_key=' . $db->quote($templateKey))->where('l.status=' . $db->quote('sent'));
            $q->where('u.id NOT IN (' . $sub . ')');
        }
        switch ($filter) {
            case 'all':
                // Papildomo vartotojų filtro netaikome.
                break;

            case 'old_login':
                $date = Factory::getDate('-' . $days . ' days')->toSql();
                $q->where(
                    $db->quoteName('u.lastvisitDate') . ' < ' . $db->quote($date)
                )->where(
                    $db->quoteName('u.lastvisitDate')
                    . ' <> '
                    . $db->quote('0000-00-00 00:00:00')
                );
                break;

            case 'default_password':
                // Slaptažodžio maiša tikrinama PHP pusėje po SQL užklausos.
                break;

            case 'username':
                if ($username === '') {
                    return [];
                }

                $q->where(
                    $db->quoteName('u.username')
                    . ' LIKE '
                    . $db->quote(
                        '%' . $db->escape($username, true) . '%',
                        false
                    )
                );
                break;

            case 'never_logged':
                $q->where(
                    '('
                    . $db->quoteName('u.lastvisitDate')
                    . ' IS NULL OR '
                    . $db->quoteName('u.lastvisitDate')
                    . ' = '
                    . $db->quote('0000-00-00 00:00:00')
                    . ')'
                );
                break;

            default:
                // Nežinomas filtras traktuojamas kaip „Visi“.
                break;
        }
        $q->order('u.name ASC'); $db->setQuery($q); $rows=$db->loadObjectList() ?: [];
        if ($filter === 'default_password') { $pwd = $this->getSettings()['default_password']; $rows = array_values(array_filter($rows, fn($r)=>UserHelper::verifyPassword($pwd,$r->password,(int)$r->id))); }
        // Deduplicate before limiting: overlapping groups and shared account emails count once.
        $unique = [];
        foreach ($rows as $row) {
            $key = strtolower(trim($row->email));
            if (!isset($unique[$key])) { $unique[$key] = $row; }
        }
        $rows = array_values($unique);
        if ($limit>0) $rows=array_slice($rows,0,$limit);
        return $rows;
    }

    private function normalizeLimit($value): int { if ((string)$value==='all') return 0; $v=(int)$value; return in_array($v,[10,25,50,100],true)?$v:25; }

    private function renderTemplate(string $template, object $member, array $extraVars = []): string
    {
        $s=$this->getSettings();
        $vars = ['{name}'=>$member->name,'{username}'=>$member->username,'{email}'=>$member->email,'{login_url}'=>$s['login_url'],'{reset_url}'=>$s['reset_url'],'{default_password}'=>$s['default_password'],'{today}'=>(new \DateTimeImmutable('now', new \DateTimeZone((string) Factory::getConfig()->get('offset', 'UTC'))))->format('Y-m-d'),'{site_name}'=>Factory::getConfig()->get('sitename')];
        if (!empty($member->external)) {
            foreach (['{username}', '{login_url}', '{reset_url}', '{default_password}'] as $key) {
                $vars[$key] = '';
            }
        }
        return strtr($template, array_merge($vars, $extraVars));
    }

    private function absoluteEmailAssetUrl(string $url, string $root): string
    {
        $url = trim($url);
        if ($url === '' || $url[0] === '#' || preg_match('~^[a-z][a-z0-9+.-]*:~i', $url)) {
            return $url;
        }
        $base = parse_url($root);
        if (empty($base['scheme']) || empty($base['host'])) {
            return $url;
        }
        if (strpos($url, '//') === 0) {
            return $base['scheme'] . ':' . $url;
        }
        $origin = $base['scheme'] . '://' . $base['host'];
        if (isset($base['port'])) {
            $origin .= ':' . $base['port'];
        }
        $parts = preg_split('/(?=[?#])/', $url, 2);
        $path = $parts[0];
        $suffix = $parts[1] ?? '';
        if ($path === '' || $path[0] !== '/') {
            $path = rtrim($base['path'] ?? '/', '/') . '/' . $path;
        }
        $segments = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }
            if ($segment === '..') {
                array_pop($segments);
            } else {
                $segments[] = $segment;
            }
        }
        return $origin . '/' . implode('/', $segments) . $suffix;
    }

    private function restoreOrphanedOutlookButtons(string $html): string
    {
        // Keep intentional dual rendering when an Outlook VML button exists.
        if (preg_match('~<v:roundrect\b~i', $html)) {
            return $html;
        }
        // Some editors remove VML but retain the HTML fallback's !mso wrapper.
        // Reveal only complete fallback blocks containing a linked HTML button.
        return preg_replace_callback(
            '~<!--\[if\s+!mso\]><!-->(.*?)<!--<!\[endif\]-->~is',
            static function (array $m): string {
                if (preg_match('~<a\b[^>]*\bhref\s*=~i', $m[1])
                    && preg_match('~<table\b~i', $m[1])) {
                    return $m[1];
                }
                return $m[0];
            },
            $html
        ) ?? $html;
    }

    private function normaliseEmailAssetUrls(string $html): string
    {
        // Uri::root() is the public Joomla root, not /administrator/.
        $html = $this->restoreOrphanedOutlookButtons($html);
        $root = \Joomla\CMS\Uri\Uri::root();
        $html = preg_replace_callback(
            '~(<[a-z][^<>]*?\s)(src|background|poster|href)(\s*=\s*)(?:(["\'])(.*?)\4|([^\s>]+))~is',
            function (array $m) use ($root): string {
                $url = html_entity_decode(!empty($m[4]) ? $m[5] : $m[6], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $absolute = $this->absoluteEmailAssetUrl($url, $root);
                return $m[1] . $m[2] . $m[3] . '"' . htmlspecialchars($absolute, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
            },
            $html
        ) ?? $html;
        // Canva/Outlook backgrounds may also use CSS url(...).
        return preg_replace_callback(
            '~url\(\s*(["\']?)([^()]*?)\1\s*\)~i',
            function (array $m) use ($root): string {
                return 'url(' . $m[1] . $this->absoluteEmailAssetUrl($m[2], $root) . $m[1] . ')';
            },
            $html
        ) ?? $html;
    }


    private function looksLikeHtml(string $body): bool
    {
        return $body !== strip_tags($body);
    }

    private function logSend(object $member, string $status, string $message, string $templateKey, string $subject, string $body, ?int $createdBy = null): void
    {
        $db=$this->getDatabase(); $cols=['user_id','username','email','template_key','subject','body','sent_at','status','message','created_by'];
        $vals=[(int)$member->id,$db->quote($member->username),$db->quote($member->email),$db->quote($templateKey),$db->quote($subject),$db->quote($body),$db->quote(Factory::getDate()->toSql()),$db->quote($status),$db->quote($message),($createdBy ?? (int)Factory::getUser()->id)];
        $db->setQuery($db->getQuery(true)->insert($db->quoteName('#__memberreminders_log'))->columns($db->quoteName($cols))->values(implode(',',$vals)))->execute();
    }

    public function getHistory(array $input): array
    {
        $db=$this->getDatabase();
        $q=$db->getQuery(true)->select('*')->from($db->quoteName('#__memberreminders_log'))->order('sent_at DESC');
        $username=trim((string)($input['h_username'] ?? ''));
        $email=trim((string)($input['h_email'] ?? ''));
        $status=trim((string)($input['h_status'] ?? ''));
        $template=trim((string)($input['h_template'] ?? ''));
        $dateFrom=trim((string)($input['h_date_from'] ?? ''));
        $dateTo=trim((string)($input['h_date_to'] ?? ''));
        if ($username!=='') $q->where('username LIKE ' . $db->quote('%'.$username.'%'));
        if ($email!=='') $q->where('email LIKE ' . $db->quote('%'.$email.'%'));
        if ($status!=='') $q->where('status=' . $db->quote($status));
        if ($template!=='') $q->where('template_key=' . $db->quote($template));
        $siteZone = new \DateTimeZone((string) Factory::getConfig()->get('offset', 'UTC'));
        $utcZone = new \DateTimeZone('UTC');
        if ($dateFrom!=='') {
            $from = new \DateTimeImmutable($dateFrom . ' 00:00:00', $siteZone);
            $q->where('sent_at >= ' . $db->quote($from->setTimezone($utcZone)->format('Y-m-d H:i:s')));
        }
        if ($dateTo!=='') {
            $until = (new \DateTimeImmutable($dateTo . ' 00:00:00', $siteZone))->modify('+1 day');
            $q->where('sent_at < ' . $db->quote($until->setTimezone($utcZone)->format('Y-m-d H:i:s')));
        }
        $db->setQuery($q,0,200); return $db->loadObjectList() ?: [];
    }

    public function defaultBody(): string
    {
        return "Sveiki, {name},<br><br>Jums sukurta paskyra Demokratų sąjungos „Vardan Lietuvos“ Vilniaus miesto skyriaus narių sistemoje.<br><br>Prisijungimo adresas:<br><a href=\"{login_url}\">{login_url}</a><br><br>Jūsų prisijungimo vardas:<br><strong>{username}</strong><br><br>Pradinis slaptažodis:<br><strong>{default_password}</strong><br><br>Prisijungus rekomenduojame pasikeisti slaptažodį į savo pasirinktą.<br><br>Jeigu šis slaptažodis neveikia arba esate jį pakeitę anksčiau, naudokite slaptažodžio atkūrimo funkciją:<br><a href=\"{reset_url}\">{reset_url}</a><br><br>Pagarbiai<br>Demokratų sąjungos „Vardan Lietuvos“<br>Vilniaus miesto skyrius";
    }
}
