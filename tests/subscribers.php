<?php
/**
 * Gift 0.6.2 | tests/subscribers.php
 * Real disposable MariaDB membership and simulated scoped provider controls.
 * Copyright attribution and distribution licence are not declared.
 * @package Gift
 */
if (PHP_SAPI !== 'cli' || !extension_loaded('mysqli')) {
    exit(2);
}
$name = getenv('GIFT_STATS_DB');
$socket = getenv('GIFT_STATS_SOCKET');
$port = (int) getenv('GIFT_STATS_PORT');
if (!is_string($name) || !preg_match('/\Agiftstats_[a-f0-9]{12}\z/D', $name)
    || (!$socket && ($port < 1024 || $port > 65535))) {
    fwrite(STDERR, "A disposable Gift test database is required.\n");
    exit(2);
}
mysqli_report(MYSQLI_REPORT_OFF);
$db = new mysqli($socket ? 'localhost' : '127.0.0.1', 'root', (string) getenv('GIFT_STATS_PASSWORD'),
    $name, $socket ? 0 : $port, $socket ? $socket : null);
if ($db->connect_errno) {
    throw new RuntimeException($db->connect_error);
}
define('VERSION', '2.2.2');
define('USER_ACCOUNT_ACTIVE', 3);
require dirname(__DIR__) . '/subscribers.php';
$_DB_name = $name;
$_PLUGINS = array('gift');
$actor = 0;
$consent = array();
$providerMode = 'normal';
/** Real DB adapter for the narrowly scoped Core operations.
 * @param string $sql Query produced by Gift.
 * @param int $ignore Core compatibility argument.
 * @return mysqli_result|bool DB result.
 */
function DB_query($sql, $ignore)
{
    global $db;
    $result = $db->query($sql);
    if ($result === false) {
        throw new RuntimeException($db->error . ': ' . $sql);
    }
    return $result;
}
/** Read one SQL row.
 * @param mysqli_result $result Result set.
 * @param bool $both Core compatibility argument.
 * @return array|null One row.
 */
function DB_fetchArray($result, $both)
{
    return $result->fetch_assoc();
}
/** Read the registered version fixture.
 * @param string $table Table.
 * @param string $column Column.
 * @param string $where Scope.
 * @return string Native persisted version.
 */
function DB_getItem($table, $column, $where)
{
    $row = gift_row("SELECT $column FROM $table WHERE $where");
    return $row ? $row[$column] : '';
}
/** Quote Gift fixture values.
 * @param string $value Unquoted value.
 * @return string Quoted value.
 */
function gift_sql($value)
{
    global $db;
    return "'" . $db->real_escape_string($value) . "'";
}
/** Read single rows using the disposable DB.
 * @param string $sql Query.
 * @return array|null Result.
 */
function gift_row($sql)
{
    return DB_fetchArray(DB_query($sql, 1), false);
}
/** Simulate verified base schema; native fresh/upgrade separately tested.
 * @return bool Whether campaign runtime is active.
 */
function gift_enabled()
{
    return true;
}
/** Request-context account for this isolated provider fixture.
 * @return int Authenticated actor.
 */
function gift_active_member()
{
    global $actor;
    return $actor;
}
/** Simulate an optional scoped provider; does not send an email.
 * @param array $request Provider contract call.
 * @return array|null Recorded decision or unavailable result.
 */
function hello_gift_preferences_v1(array $request)
{
    global $_TABLES, $actor, $consent, $providerMode;
    if ($request['version'] !== 1 || $request['member_id'] !== $actor || $request['category'] !== 'gift') {
        return null;
    }
    $scope = $_TABLES['plugins'] . ':' . $actor;
    if ($request['action'] === 'set') {
        if ($providerMode === 'throws') {
            throw new RuntimeException('Simulated provider failure');
        }
        if ($providerMode === 'stale') {
            return array('subscribed' => true);
        }
        $consent[$scope] = $request['subscribed'];
    }
    return array('subscribed' => isset($consent[$scope]) ? $consent[$scope] : null);
}
/** Configure an isolated native table namespace.
 * @param string $prefix Isolated synthetic site prefix.
 * @param bool $collision Seed a non-Gift same-name group.
 * @return void
 */
function gift_sb_fixture($prefix, $collision = false)
{
    global $_TABLES;
    $_TABLES = array();
    foreach (array('users','groups','group_assignments','access','plugins','gift_subscriber') as $name) {
        $_TABLES[$name] = $prefix . $name;
    }
    DB_query("CREATE TABLE {$_TABLES['users']} (uid INT PRIMARY KEY,status TINYINT NOT NULL) ENGINE=MyISAM", 1);
    DB_query("CREATE TABLE {$_TABLES['groups']} (grp_id INT AUTO_INCREMENT PRIMARY KEY,grp_name VARCHAR(50) UNIQUE,
        grp_descr VARCHAR(255),grp_gl_core TINYINT,grp_default TINYINT) ENGINE=MyISAM", 1);
    DB_query("CREATE TABLE {$_TABLES['group_assignments']} (ug_main_grp_id INT,ug_uid INT,ug_grp_id INT NULL,
        KEY(ug_main_grp_id),KEY(ug_uid)) ENGINE=MyISAM", 1);
    DB_query("CREATE TABLE {$_TABLES['access']} (acc_grp_id INT) ENGINE=MyISAM", 1);
    DB_query("CREATE TABLE {$_TABLES['plugins']} (pi_name VARCHAR(10),pi_version VARCHAR(10))", 1);
    DB_query("INSERT INTO {$_TABLES['plugins']} VALUES ('gift','0.6.0')", 1);
    DB_query("INSERT INTO {$_TABLES['users']} VALUES (1,3),(2,3),(3,2),(4,3)", 1);
    DB_query(gift_sb_sql(false), 1);
    if ($collision) {
        DB_query("INSERT INTO {$_TABLES['groups']} VALUES (1,'Gift Subscribers','Existing admin-owned group',0,0)", 1);
    }
}
/** Require the expected isolated result.
 * @param bool $result Test result.
 * @param string $message Scenario.
 * @return void
 */
function gift_sb_expect($result, $message)
{
    if (!$result) {
        throw new RuntimeException($message);
    }
    echo "PASS $message\n";
}

gift_sb_fixture('gift_sb_a_');
$site = $_TABLES;
$rows = array();
for ($i = 5; $i <= 259; ++$i) {
    $rows[] = '(' . $i . ',3)';
}
DB_query("INSERT INTO {$_TABLES['users']} VALUES " . implode(',', $rows), 1);
gift_sb_expect(gift_sb_batch(), 'fresh native group and bounded seed');
$idA = gift_sb_group();
gift_sb_expect($idA && (int) $idA['cursor_uid'] === 251 && !gift_sb_status(259)['segment_member'], 'cursor and count bound persist');
gift_sb_expect(gift_sb_batch() && gift_sb_status(259)['segment_member'], 'scheduler resumes and completes seed');
gift_sb_expect(gift_sb_batch() && gift_sb_batch() && gift_sb_candidates(1, 1) === array(
    'member_ids' => array(2), 'next_after' => 2), 'migration reruns idempotently; keyset paging excludes anonymous');
gift_sb_expect(gift_sb_status(3) === null && gift_sb_provider('get', 2) === null, 'inactive is excluded; no Hello dependency');

$actor = 2;
gift_sb_expect(!gift_sb_update('leave', 4) && !gift_sb_update('subscribe', 2), 'cross-account and absent provider writes denied');
gift_sb_expect(gift_sb_update('leave', 2) && !gift_sb_status(2)['segment_member'], 'authenticated voluntary withdrawal persisted');
gift_sb_sync(2);
DB_query("UPDATE {$_TABLES['users']} SET status=2 WHERE uid=2", 1);
gift_sb_sync(2);
DB_query("UPDATE {$_TABLES['users']} SET status=3 WHERE uid=2", 1);
gift_sb_sync(2);
gift_sb_batch();
gift_sb_expect(!gift_sb_status(2)['segment_member'], 'login, reactivation and repeated sweep do not restore excluded member');
gift_sb_expect(gift_sb_update('join', 2) && gift_sb_status(2)['email_held']
    && gift_sb_candidates(1, 1)['member_ids'] === array(4), 'group rejoin retains separate email hold');
$_PLUGINS[] = 'hello';
gift_sb_expect(gift_sb_provider('get', 2)['subscribed'] === null, 'provider unknown is not consent');
$providerMode = 'stale';
gift_sb_expect(!gift_sb_update('subscribe', 2) && gift_sb_status(2)['email_held'], 'provider success without read-back does not remove hold');
$providerMode = 'normal';
gift_sb_expect(gift_sb_update('subscribe', 2) && gift_sb_provider('get', 2)['subscribed'] === true
    && !gift_sb_status(2)['email_held'], 'separate explicit simulated provider opt-in');
$providerMode = 'throws';
gift_sb_expect(gift_sb_update('unsubscribe', 2) && gift_sb_status(2)['email_held']
    && !gift_sb_status(2)['segment_member'] && gift_sb_provider('get', 2)['subscribed'] === true,
    'provider exception cannot prevent local withdrawal or resurrect email eligibility');
$providerMode = 'normal';
gift_sb_expect(gift_sb_update('unsubscribe', 2) && gift_sb_provider('get', 2)['subscribed'] === false
    && !gift_sb_status(2)['segment_member'] && gift_sb_status(2)['email_held'], 'email unsubscribe withdraws segment and blocks eligibility');
DB_query("UPDATE {$_TABLES['users']} SET status=2 WHERE uid=3", 1);
gift_sb_expect(gift_sb_provider_withdraw(3), 'provider records verified withdrawal for inactive account');
DB_query("UPDATE {$_TABLES['users']} SET status=3 WHERE uid=3", 1);
gift_sb_sync(3);
gift_sb_expect(!gift_sb_status(3)['segment_member'], 'provider withdrawal survives reactivation');
DB_query("INSERT INTO {$_TABLES['users']} VALUES (260,3)", 1);
gift_sb_sync(260);
gift_sb_expect(gift_sb_status(260)['segment_member'], 'new active account joins via native lifecycle');
DB_query("DELETE FROM {$_TABLES['users']} WHERE uid=2", 1);
gift_sb_forget(2);
gift_sb_expect(gift_sb_status(2) === null && gift_row("SELECT uid FROM {$_TABLES['gift_subscriber']} WHERE uid=2") === null, 'deleted account purges Gift preference');

gift_sb_fixture('gift_sb_b_', true);
gift_sb_expect(!gift_sb_batch() && gift_sb_group(false, true) === null
    && gift_row("SELECT grp_descr FROM {$_TABLES['groups']} WHERE grp_id=1")['grp_descr'] === 'Existing admin-owned group',
    'same-name group collision fails closed; not marked for uninstall');
DB_query("DELETE FROM {$_TABLES['groups']} WHERE grp_id=1", 1);
gift_sb_expect(gift_sb_batch() && gift_sb_group()['marker'] !== $idA['marker'], 'same UID and shared code still isolate the two site schemas');
$owned = gift_sb_group();
DB_query("UPDATE {$_TABLES['gift_subscriber']} SET group_id=0,cursor_uid=0 WHERE uid=0", 1);
gift_sb_expect(gift_sb_batch() && gift_sb_group()['group_id'] === $owned['group_id'],
    'ownership marker makes an interrupted group setup retryable without taking a foreign group');
$gid = (int) gift_sb_group()['group_id'];
DB_query("INSERT INTO {$_TABLES['access']} VALUES ($gid)", 1);
gift_sb_expect(gift_sb_group() === null && gift_sb_candidates(1, 1) === null, 'privileged group quarantined');
$_TABLES = $site;
gift_sb_expect(gift_sb_group()['marker'] === $idA['marker'], 'site B collision and rights do not affect site A');

if (!gift_sb_form_action_allowed('subscribe', 'gift')
    || !gift_sb_form_action_allowed('unsubscribe', 'gift')
    || gift_sb_form_action_allowed('leave', 'gift')
    || gift_sb_form_action_allowed('join', 'gift')
    || !gift_sb_form_action_allowed('leave', 'account')
    || !gift_sb_form_action_allowed('join', 'account')
    || gift_sb_form_action_allowed('join', array())
    || gift_sb_form_action_allowed(array(), 'account')) {
    throw new RuntimeException('Unexpected preference action validation.');
}
