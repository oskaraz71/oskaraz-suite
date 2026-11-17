<?php
declare(strict_types=1);
define('_JEXEC', 1);
if (empty($argv[1])) { throw new RuntimeException('Pass a Joomla installation path (libraries only; no site configuration is loaded).'); }
$loader = require rtrim($argv[1], '/\\') . '/libraries/vendor/autoload.php';
$source = dirname(__DIR__, 2) . '/packages/component/com_oskarazdiagnostics/admin/';
$loader->addPsr4('Oskaraz\\Component\\OskarazDiagnostics\\Administrator\\', $source . 'src');
function check(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
    echo 'PASS: ' . $message . PHP_EOL;
}
function rejected(callable $action, string $message): void {
    try { $action(); } catch (RuntimeException $e) { check(true, $message); return; }
    throw new LogicException($message);
}
foreach (['Controller\\DisplayController', 'Controller\\AuditController', 'View\\Dashboard\\HtmlView'] as $class) {
    check(class_exists('Oskaraz\\Component\\OskarazDiagnostics\\Administrator\\' . $class), 'Joomla class signatures: ' . $class);
}
$provider = require $source . 'services/provider.php';
$container = new Joomla\DI\Container();
$provider->register($container);
$container->set(Joomla\CMS\MVC\Factory\MVCFactoryInterface::class, new Joomla\CMS\MVC\Factory\MVCFactory('\\Oskaraz\\Component\\OskarazDiagnostics'));
$component = $container->get(Joomla\CMS\Extension\ComponentInterface::class);
check($component instanceof Joomla\CMS\Extension\MVCComponent, 'Provider resolves a modern Joomla MVC component');
check($component->getMVCFactory() instanceof Joomla\CMS\MVC\Factory\MVCFactoryInterface, 'MVC factory attached');

// SQLite exercises real Joomla queries/transactions. MySQL FOR UPDATE is removed only in this test adapter.
class TestSqlite extends Joomla\Database\Sqlite\SqliteDriver {
    public function setQuery($query, $offset = 0, $limit = 0) {
        return parent::setQuery(is_string($query) ? str_replace(' FOR UPDATE', '', $query) : $query, $offset, $limit);
    }
}
$db = new TestSqlite(['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => 't_']);
$db->setQuery('CREATE TABLE #__content (id INTEGER PRIMARY KEY, title TEXT, metadesc TEXT, attribs TEXT, introtext TEXT, fulltext TEXT, checked_out INTEGER, created_by INTEGER, state INTEGER, modified TEXT, modified_by INTEGER)')->execute();
$db->setQuery('CREATE TABLE #__menu (id INTEGER PRIMARY KEY, title TEXT, params TEXT, checked_out INTEGER, client_id INTEGER, published INTEGER)')->execute();
$db->setQuery('CREATE TABLE #__oskarazdiagnostics_changes (id INTEGER PRIMARY KEY AUTOINCREMENT, source_type TEXT, source_id INTEGER, user_id INTEGER, created_at TEXT, action TEXT, before_json TEXT, after_json TEXT, after_hash TEXT)')->execute();
$db->setQuery("INSERT INTO #__content VALUES (7,'Article','Old','{\"keep\":123}','<p>Existing text</p>','',0,4,1,'',0)")->execute();
$db->setQuery("INSERT INTO #__menu VALUES (9,'Menu','{\"keep\":456}',0,0,1)")->execute();
$identity = new class {
    public int $id = 4;
    public bool $allowed = true;
    public function authorise($action, $asset): bool { return $this->allowed; }
};
Joomla\CMS\Factory::$application = new class($identity) {
    public function __construct(private object $identity) {}
    public function getIdentity(): object { return $this->identity; }
};
$repo = new Oskaraz\Component\OskarazDiagnostics\Administrator\Service\MetadataRepository($db);
$before = $repo->get('article', 7);
$repo->save('article', 7, 'Browser title', 'New description', $before['version']);
$after = $repo->get('article', 7);
check($after['title'] === 'Browser title' && $after['description'] === 'New description', 'Article metadata saved');
check(json_decode($db->setQuery('SELECT attribs FROM #__content WHERE id=7')->loadResult(), true)['keep'] === 123, 'Unrelated article attributes preserved');
check(count($repo->history()) === 1, 'Change history persisted atomically');
rejected(fn() => $repo->save('article', 7, 'Stale', 'Stale', $before['version']), 'Stale editor cannot overwrite changes');
$repo->restore((int) $repo->history()[0]['id']);
check($repo->get('article', 7)['description'] === 'Old', 'Restore reverts only metadata');
$identity->allowed = false;
rejected(fn() => $repo->save('article', 7, 'Denied', 'Denied', $repo->get('article', 7)['version']), 'ACL rejects unauthorized writes');
$identity->allowed = true;
$db->setQuery('UPDATE #__content SET checked_out=4 WHERE id=7')->execute();
rejected(fn() => $repo->save('article', 7, '', '', $repo->get('article', 7)['version']), 'Checked-out Joomla records protected');
$menu = $repo->get('menu', 9);
$repo->save('menu', 9, 'Menu title', 'Menu description', $menu['version']);
$params = json_decode($db->setQuery('SELECT params FROM #__menu WHERE id=9')->loadResult(), true);
check($params['keep'] === 456 && $params['menu-meta_description'] === 'Menu description', 'Menu metadata merged without losing other options');
$count = count($repo->history());
$db->setQuery("CREATE TRIGGER reject_history BEFORE INSERT ON t_oskarazdiagnostics_changes BEGIN SELECT RAISE(ABORT, 'test history error'); END")->execute();
rejected(fn() => $repo->save('menu', 9, 'Broken', 'Broken', $repo->get('menu', 9)['version']), 'History failure rejects save');
check($repo->get('menu', 9)['title'] === 'Menu title' && count($repo->history()) === $count, 'Failed save rolled back');
echo "Joomla provider and metadata transaction tests passed.\n";
