<?php
namespace Oskaraz\Component\OSecurity\Administrator\Service;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Date\Date;
use Joomla\Database\DatabaseInterface;

final class SecurityScanner
{
    private const MAX_FILES = 25000;
    private const RISK_DIRECTORIES = ['images', 'media', 'tmp', 'cache', 'administrator/cache', '.well-known'];

    private array $findings = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function begin(): array
    {
        $this->findings = [];
        $this->checkSensitiveFiles();
        $this->checkDirectories();
        $this->checkPermissions();
        $this->checkAdministrators();
        $this->checkScheduledTasks();
        $this->checkActionLogIp();
        $this->checkBackupAge();

        $queue = $this->collectPhpCandidates();

        return [
            'queue' => $queue,
            'report' => $this->finalize($this->findings, 0, count($queue) >= self::MAX_FILES),
        ];
    }

    public function scanBatch(array $paths): array
    {
        $this->findings = [];
        $scanned = 0;

        foreach ($paths as $relative) {
            $relative = ltrim(str_replace('\\', '/', (string) $relative), '/');
            $path = JPATH_ROOT . '/' . $relative;

            if (!is_file($path) || !is_readable($path)) {
                continue;
            }

            ++$scanned;
            $this->inspectPhpFile($path, $relative);
        }

        return ['findings' => $this->findings, 'filesScanned' => $scanned];
    }

    public function finalize(array $findings, int $filesScanned, bool $limited = false): array
    {
        $weight = ['critical' => 4, 'high' => 3, 'medium' => 2, 'low' => 1, 'info' => 0];
        usort($findings, static fn(array $a, array $b): int => $weight[$b['severity']] <=> $weight[$a['severity']]);

        $counts = array_fill_keys(array_keys($weight), 0);
        foreach ($findings as $finding) {
            if (isset($counts[$finding['severity']])) {
                ++$counts[$finding['severity']];
            }
        }

        $score = max(0, 100 - $counts['critical'] * 25 - $counts['high'] * 10 - $counts['medium'] * 4 - $counts['low']);

        return [
            'generatedAt' => gmdate('c'),
            'score' => $score,
            'filesScanned' => $filesScanned,
            'limited' => $limited,
            'counts' => $counts,
            'findings' => array_values($findings),
        ];
    }

    private function collectPhpCandidates(): array
    {
        $queue = [];

        foreach (self::RISK_DIRECTORIES as $relative) {
            $path = JPATH_ROOT . '/' . $relative;
            if (!is_dir($path)) {
                continue;
            }

            try {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
            } catch (\UnexpectedValueException) {
                $this->add('high', 'COM_OSECURITY_FINDING_DIRECTORY_UNREADABLE', $relative, 'COM_OSECURITY_RECOMMEND_CHECK_OWNER_PERMISSIONS');
                continue;
            }

            foreach ($iterator as $file) {
                if (count($queue) >= self::MAX_FILES) {
                    return $queue;
                }
                if (!$file->isFile() || !preg_match('/\.(?:php\d*|phtml|phar|phps)$/i', $file->getFilename())) {
                    continue;
                }
                $queue[] = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen(JPATH_ROOT))), '/');
            }
        }

        return array_values(array_unique($queue));
    }

    private function inspectPhpFile(string $path, string $relative): void
    {
        $content = @file_get_contents($path, false, null, 0, 524288) ?: '';
        $lower = strtolower($relative);
        $inWellKnown = str_starts_with($lower, '.well-known/');
        $inCache = str_starts_with($lower, 'cache/') || str_starts_with($lower, 'administrator/cache/');
        $expectedCache = $inCache && $this->isExpectedJoomlaCache($path, $relative, $content);
        $dangerous = preg_match('/(?:eval\s*\(|base64_decode\s*\(|gzinflate\s*\(|shell_exec\s*\(|passthru\s*\(|proc_open\s*\(|assert\s*\()/i', $content) === 1;
        $knownName = preg_match('/(?:accesson|lindex|inccbdb4f|tmp[0-9a-f]{5,}index|[0-9a-f]{7,}index)\.php$/i', basename($relative)) === 1;

        if ($knownName) {
            $this->add('critical', 'COM_OSECURITY_FINDING_KNOWN_INCIDENT_FILENAME', $relative, 'COM_OSECURITY_RECOMMEND_QUARANTINE_COMPARE');
        }

        if ($dangerous) {
            $this->add('critical', 'COM_OSECURITY_FINDING_DANGEROUS_PHP_CONSTRUCT', $relative, 'COM_OSECURITY_RECOMMEND_MANUAL_CODE_REVIEW');
        }

        if (!$expectedCache && !$knownName && !$dangerous) {
            $this->add($inWellKnown ? 'critical' : 'high', 'COM_OSECURITY_FINDING_PHP_IN_RISK_DIRECTORY', $relative, 'COM_OSECURITY_RECOMMEND_COMPARE_CLEAN_COPY');
        }
    }

    private function isExpectedJoomlaCache(string $path, string $relative, string $content): bool
    {
        $lower = strtolower(str_replace('\\', '/', $relative));
        if (in_array($lower, ['cache/autoload_psr4.php', 'administrator/cache/autoload_psr4.php'], true)) {
            return true;
        }
        if (str_starts_with($content, '<?php die("Access Denied"); ?>#x#') || str_starts_with($content, "<?php die('Access Denied'); ?>#x#")) {
            return true;
        }
        return str_contains($lower, '/language/')
            && preg_match('/\.ini\.\d+\.php$/', $lower) === 1
            && str_contains(substr($content, 0, 160), "defined('_JEXEC') or die;");
    }

    private function checkSensitiveFiles(): void
    {
        foreach (['configuration.bak.php', 'configuration.php.bak', 'configuration.old.php'] as $name) {
            if (is_file(JPATH_ROOT . '/' . $name)) {
                $this->add('critical', 'COM_OSECURITY_FINDING_EXPOSED_CONFIG_BACKUP', $name, 'COM_OSECURITY_RECOMMEND_MOVE_OUTSIDE_WEBROOT');
            }
        }
    }

    private function checkDirectories(): void
    {
        foreach (['images', 'media', 'tmp', 'cache', 'administrator/cache'] as $relative) {
            $path = JPATH_ROOT . '/' . $relative;
            if (!is_dir($path)) {
                $this->add('medium', 'COM_OSECURITY_FINDING_SYSTEM_DIRECTORY_MISSING', $relative, 'COM_OSECURITY_RECOMMEND_CREATE_DIRECTORY');
                continue;
            }
            if (in_array($relative, ['images', 'media'], true) && !$this->hasPhpGuard($path)) {
                $this->add('medium', 'COM_OSECURITY_FINDING_PHP_GUARD_MISSING', $relative . '/.htaccess', 'COM_OSECURITY_RECOMMEND_ADD_PHP_GUARD');
            }
        }
    }

    private function checkPermissions(): void
    {
        foreach (['.', 'administrator', 'components', 'images', 'media', 'plugins', 'templates', 'tmp', 'cache'] as $relative) {
            $path = $relative === '.' ? JPATH_ROOT : JPATH_ROOT . '/' . $relative;
            if (!file_exists($path)) {
                continue;
            }
            $mode = @fileperms($path);
            if ($mode !== false && (($mode & 0002) !== 0)) {
                $this->add('critical', 'COM_OSECURITY_FINDING_WORLD_WRITABLE_DIRECTORY', $relative, 'COM_OSECURITY_RECOMMEND_DIRECTORY_MODE', [$mode & 0777]);
            }
        }
        $mode = @fileperms(JPATH_CONFIGURATION . '/configuration.php');
        if ($mode !== false && (($mode & 0002) !== 0)) {
            $this->add('critical', 'COM_OSECURITY_FINDING_WORLD_WRITABLE_CONFIG', 'configuration.php', 'COM_OSECURITY_RECOMMEND_CONFIG_MODE', [$mode & 0777]);
        }
    }

    private function checkAdministrators(): void
    {
        $query = $this->db->getQuery(true)
            ->select(['u.id', 'u.block'])
            ->from($this->db->quoteName('#__users', 'u'))
            ->join('INNER', $this->db->quoteName('#__user_usergroup_map', 'm') . ' ON m.user_id = u.id')
            ->where('m.group_id = 8');
        $admins = (array) $this->db->setQuery($query)->loadAssocList();
        $active = array_filter($admins, static fn(array $row): bool => (int) $row['block'] === 0);
        $this->add('info', 'COM_OSECURITY_FINDING_ACTIVE_SUPER_USERS', (string) count($active), 'COM_OSECURITY_RECOMMEND_REVIEW_ACCOUNTS_MFA');
    }

    private function checkScheduledTasks(): void
    {
        if (!in_array($this->db->getPrefix() . 'scheduler_tasks', $this->db->getTableList(), true)) {
            return;
        }
        $query = $this->db->getQuery(true)->select('COUNT(*)')->from($this->db->quoteName('#__scheduler_tasks'))->where('state = 1');
        $this->add('info', 'COM_OSECURITY_FINDING_ACTIVE_SCHEDULED_TASKS', (string) (int) $this->db->setQuery($query)->loadResult(), 'COM_OSECURITY_RECOMMEND_REVIEW_AFTER_INCIDENT');
    }

    private function checkActionLogIp(): void
    {
        try {
            $query = $this->db->getQuery(true)->select('COUNT(*)')->from($this->db->quoteName('#__action_logs'))
                ->where($this->db->quoteName('ip_address') . ' = ' . $this->db->quote('COM_ACTIONLOGS_DISABLED'));
            $disabled = (int) $this->db->setQuery($query)->loadResult();
            if ($disabled > 0) {
                $this->add('low', 'COM_OSECURITY_FINDING_ACTION_LOG_IP_DISABLED', (string) $disabled, 'COM_OSECURITY_RECOMMEND_CONSIDER_IP_LOGGING');
            }
        } catch (\Throwable) {
        }
    }

    private function checkBackupAge(): void
    {
        $params = ComponentHelper::getParams('com_osecurity');
        if (!(bool) $params->get('backup_alert_enabled', 1)) {
            return;
        }
        $lastBackup = trim((string) $params->get('last_backup_at', ''));
        $maxDays = max(1, (int) $params->get('backup_max_age_days', 7));
        if ($lastBackup === '') {
            $this->add('low', 'COM_OSECURITY_FINDING_BACKUP_DATE_MISSING', 'COM_OSECURITY_LOCATION_SETTINGS', 'COM_OSECURITY_RECOMMEND_SET_BACKUP_DATE');
            return;
        }
        try {
            $saved = new Date($lastBackup, 'UTC');
            $ageDays = max(0, (int) floor((time() - $saved->toUnix()) / 86400));
            if ($ageDays > $maxDays) {
                $this->add('high', 'COM_OSECURITY_FINDING_BACKUP_STALE', (string) $ageDays, 'COM_OSECURITY_RECOMMEND_CREATE_VERIFY_BACKUP');
            }
        } catch (\Throwable) {
            $this->add('medium', 'COM_OSECURITY_FINDING_BACKUP_DATE_INVALID', $lastBackup, 'COM_OSECURITY_RECOMMEND_RESELECT_BACKUP_DATE');
        }
    }

    private function hasPhpGuard(string $directory): bool
    {
        $file = $directory . '/.htaccess';
        $content = is_file($file) && is_readable($file) ? (@file_get_contents($file) ?: '') : '';
        return preg_match('/FilesMatch[^>]*(?:php|phtml|phar).*Require\s+all\s+denied/is', $content) === 1;
    }

    private function add(string $severity, string $title, string $location, string $recommendation, array $recommendationArgs = []): void
    {
        $this->findings[] = compact('severity', 'title', 'location', 'recommendation', 'recommendationArgs');
    }
}
