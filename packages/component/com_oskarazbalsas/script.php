<?php
/**
 * @package     Oskaraz Balsas
 * @subpackage  com_oskarazbalsas
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\Database\DatabaseInterface;

final class Com_OskarazbalsasInstallerScript
{
    /**
     * Applies only the small compatibility adjustments that cannot be expressed
     * safely as repeatable update SQL. Joomla itself executes install and update SQL.
     */
    public function postflight(string $type, InstallerAdapter $parent): bool
    {
        if (!in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            if (!$this->tableExists($db, '#__oskarazbalsas_votes')
                || !$this->tableExists($db, '#__oskarazbalsas_voters')) {
                return true;
            }

            $this->ensureVoteLifecycleColumns($db);
            $this->ensureLinkVotingColumn($db);
            $this->ensureEmailTemplateSelectionColumn($db);
            $this->ensureTemporaryVoterColumns($db);
            $this->ensureRankingAnswerColumns($db);
            $this->ensureProtocolTable($db);
            $this->normalizeVoteDateColumns($db);

            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName('#__oskarazbalsas_votes')
                . ' MODIFY ' . $db->quoteName('state')
                . " varchar(20) NOT NULL DEFAULT 'draft'"
            )->execute();

            $db->setQuery(
                'UPDATE ' . $db->quoteName('#__oskarazbalsas_votes')
                . " SET " . $db->quoteName('state') . " = 'draft'"
                . ' WHERE ' . $db->quoteName('state') . ' IS NULL'
                . " OR " . $db->quoteName('state') . " = ''"
                . " OR " . $db->quoteName('state') . " IN ('0', '1')"
            )->execute();

            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName('#__oskarazbalsas_voters')
                . ' MODIFY ' . $db->quoteName('user_id') . ' int unsigned NULL'
            )->execute();

            if (!$this->indexExists($db, '#__oskarazbalsas_voters', 'uniq_vote_email')) {
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName('#__oskarazbalsas_voters')
                    . ' ADD UNIQUE KEY ' . $db->quoteName('uniq_vote_email')
                    . ' (' . $db->quoteName('vote_id') . ', ' . $db->quoteName('email_snapshot') . ')'
                )->execute();
            }
        } catch (Throwable $exception) {
            Factory::getApplication()->enqueueMessage(
                'oBalsas duomenų bazės atnaujinti nepavyko: ' . $exception->getMessage(),
                'error'
            );

            return false;
        }

        return true;
    }

    private function ensureLinkVotingColumn(DatabaseInterface $db): void
    {
        $table = '#__oskarazbalsas_votes';
        $columns = $db->getTableColumns($table, false);

        if (!array_key_exists('link_voting', $columns)) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('link_voting')
                . ' tinyint NOT NULL DEFAULT 0 AFTER ' . $db->quoteName('voting_mode')
            )->execute();
        }
    }

    private function ensureEmailTemplateSelectionColumn(DatabaseInterface $db): void
    {
        $table = '#__oskarazbalsas_votes';
        $columns = $db->getTableColumns($table, false);
        if (!array_key_exists('email_template_id', $columns)) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('email_template_id')
                . ' int unsigned NOT NULL DEFAULT 0 AFTER ' . $db->quoteName('meeting_place')
            )->execute();
        }
    }

    private function ensureRankingAnswerColumns(DatabaseInterface $db): void
    {
        $table = '#__oskarazbalsas_ballot_answers';
        if (!$this->tableExists($db, $table)) {
            return;
        }
        $columns = $db->getTableColumns($table, false);
        if (!array_key_exists('rank_position', $columns)) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('rank_position') . ' int unsigned NULL AFTER '
                . $db->quoteName('option_id')
            )->execute();
        }
        if (!array_key_exists('points', $columns)) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName('points')
                . ' int unsigned NOT NULL DEFAULT 1 AFTER ' . $db->quoteName('rank_position')
            )->execute();
        }
    }

    private function ensureTemporaryVoterColumns(DatabaseInterface $db): void
    {
        $table = '#__oskarazbalsas_voters';
        $columns = $db->getTableColumns($table, false);
        $definitions = [
            'temporary_login'         => 'varchar(40) NULL DEFAULT NULL',
            'temporary_password_hash' => 'varchar(255) NULL DEFAULT NULL',
            'access_token_hash'        => 'char(64) NULL DEFAULT NULL',
            'expires_at'               => 'datetime NULL DEFAULT NULL',
            'last_login_at'            => 'datetime NULL DEFAULT NULL',
        ];

        foreach ($definitions as $column => $definition) {
            if (!array_key_exists($column, $columns)) {
                $db->setQuery(
                    'ALTER TABLE ' . $db->quoteName($table)
                    . ' ADD ' . $db->quoteName($column) . ' ' . $definition
                )->execute();
            }
        }

        if (!$this->indexExists($db, $table, 'uniq_vote_temporary_login')) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD UNIQUE KEY ' . $db->quoteName('uniq_vote_temporary_login')
                . ' (' . $db->quoteName('vote_id') . ', ' . $db->quoteName('temporary_login') . ')'
            )->execute();
        }

        if (!$this->indexExists($db, $table, 'uniq_access_token_hash')) {
            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD UNIQUE KEY ' . $db->quoteName('uniq_access_token_hash')
                . ' (' . $db->quoteName('access_token_hash') . ')'
            )->execute();
        }
    }

    private function ensureProtocolTable(DatabaseInterface $db): void
    {
        $db->setQuery(
            'CREATE TABLE IF NOT EXISTS ' . $db->quoteName('#__oskarazbalsas_protocols') . ' ('
            . $db->quoteName('id') . ' bigint unsigned NOT NULL AUTO_INCREMENT,'
            . $db->quoteName('vote_id') . ' int unsigned NOT NULL,'
            . $db->quoteName('content') . ' mediumtext NOT NULL,'
            . $db->quoteName('checksum') . ' char(64) NOT NULL,'
            . $db->quoteName('generated_at') . ' datetime NOT NULL,'
            . $db->quoteName('generated_by') . ' int unsigned NOT NULL DEFAULT 0,'
            . ' PRIMARY KEY (' . $db->quoteName('id') . '),'
            . ' UNIQUE KEY ' . $db->quoteName('uniq_vote_protocol') . ' (' . $db->quoteName('vote_id') . ')'
            . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci'
        )->execute();
    }


    /**
     * Ensures lifecycle columns exist on installations that skipped the older
     * 0.4.0 schema update. The checks make this safe to run repeatedly.
     */
    private function ensureVoteLifecycleColumns(DatabaseInterface $db): void
    {
        $table = '#__oskarazbalsas_votes';
        $columns = $db->getTableColumns($table, false);

        $definitions = [
            'started_at'  => 'datetime NULL',
            'started_by'  => 'int unsigned NOT NULL DEFAULT 0',
            'paused_at'   => 'datetime NULL',
            'paused_by'   => 'int unsigned NOT NULL DEFAULT 0',
            'finished_at' => 'datetime NULL',
            'finished_by' => 'int unsigned NOT NULL DEFAULT 0',
        ];

        foreach ($definitions as $column => $definition) {
            if (array_key_exists($column, $columns)) {
                continue;
            }

            $db->setQuery(
                'ALTER TABLE ' . $db->quoteName($table)
                . ' ADD ' . $db->quoteName($column) . ' ' . $definition
            )->execute();
        }
    }

    private function normalizeVoteDateColumns(DatabaseInterface $db): void
    {
        $table = $db->quoteName('#__oskarazbalsas_votes');

        foreach (['starts_at', 'ends_at'] as $column) {
            $quotedColumn = $db->quoteName($column);

            $db->setQuery(
                'ALTER TABLE ' . $table
                . ' MODIFY ' . $quotedColumn . ' datetime NULL DEFAULT NULL'
            )->execute();

            // Zero dates may exist on older installations. NO_ZERO_DATE can make
            // literal comparisons fail, therefore NULLIF is used during conversion.
            $db->setQuery(
                'UPDATE ' . $table
                . ' SET ' . $quotedColumn . ' = NULL'
                . ' WHERE CAST(' . $quotedColumn . ' AS CHAR) IN ('
                . $db->quote('0000-00-00') . ', '
                . $db->quote('0000-00-00 00:00:00') . ')'
            )->execute();
        }
    }

    private function tableExists(DatabaseInterface $db, string $table): bool
    {
        return in_array($db->replacePrefix($table), $db->getTableList(), true);
    }

    private function indexExists(DatabaseInterface $db, string $table, string $indexName): bool
    {
        $db->setQuery(
            'SHOW INDEX FROM ' . $db->quoteName($table)
            . ' WHERE ' . $db->quoteName('Key_name') . ' = ' . $db->quote($indexName)
        );

        return (bool) $db->loadAssoc();
    }
}
