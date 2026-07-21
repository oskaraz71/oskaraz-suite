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
     * Ensures that all required database tables exist after install or update.
     */
    public function postflight(string $type, InstallerAdapter $parent): bool
    {
        if (!in_array($type, ['install', 'update', 'discover_install'], true)) {
            return true;
        }

        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);
            $sqlFile = __DIR__ . '/admin/sql/install.mysql.utf8.sql';

            if (!is_file($sqlFile)) {
                throw new RuntimeException('Database schema file was not found: ' . $sqlFile);
            }

            $sql = file_get_contents($sqlFile);

            if ($sql === false) {
                throw new RuntimeException('Database schema file could not be read.');
            }

            foreach ($db->splitSql($sql) as $query) {
                $query = trim($query);

                if ($query === '') {
                    continue;
                }

                $db->setQuery($query)->execute();
            }

            // Older oBalsas versions created the votes.state column as an integer.
            // The workflow now stores textual states: draft, test, active, paused, finished, archived.
            $db->setQuery(
                "ALTER TABLE " . $db->quoteName('#__oskarazbalsas_votes')
                . " MODIFY " . $db->quoteName('state') . " varchar(20) NOT NULL DEFAULT 'draft'"
            )->execute();

            $db->setQuery(
                "UPDATE " . $db->quoteName('#__oskarazbalsas_votes')
                . " SET " . $db->quoteName('state') . " = 'draft'"
                . " WHERE " . $db->quoteName('state') . " IS NULL"
                . " OR " . $db->quoteName('state') . " = ''"
                . " OR " . $db->quoteName('state') . " IN ('0', '1')"
            )->execute();


            // External voters are allowed: they may have an email address without a Joomla user account.
            $db->setQuery(
                "ALTER TABLE " . $db->quoteName('#__oskarazbalsas_voters')
                . " MODIFY " . $db->quoteName('user_id') . " int unsigned NULL"
            )->execute();

            $indexes = $db->getTableKeys('#__oskarazbalsas_voters');
            if (!isset($indexes['uniq_vote_email'])) {
                $db->setQuery(
                    "ALTER TABLE " . $db->quoteName('#__oskarazbalsas_voters')
                    . " ADD UNIQUE KEY " . $db->quoteName('uniq_vote_email')
                    . " (" . $db->quoteName('vote_id') . ", " . $db->quoteName('email_snapshot') . ")"
                )->execute();
            }
        } catch (Throwable $exception) {
            Factory::getApplication()->enqueueMessage(
                'Oskaraz Balsas duomenų bazės lentelių sukurti nepavyko: ' . $exception->getMessage(),
                'error'
            );

            return false;
        }

        return true;
    }
}
