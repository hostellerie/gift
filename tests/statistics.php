<?php
/**
 * Gift 0.7.0 | tests/statistics.php
 *
 * Integration tests for real MariaDB with a disposable database; no Geeklog bootstrap.
 *
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
if (PHP_SAPI !== 'cli' || !extension_loaded('mysqli')) {
    exit(2);
}

$dbName = getenv('GIFT_STATS_DB');
$socket = getenv('GIFT_STATS_SOCKET');
$port = (int) getenv('GIFT_STATS_PORT');
if (!is_string($dbName) || !preg_match('/\Agiftstats_[a-f0-9]{12}\z/D', $dbName)
    || (!$socket && ($port < 1024 || $port > 65535))) {
    fwrite(STDERR, "Supply a fresh disposable GIFT_STATS_DB and GIFT_STATS_SOCKET or GIFT_STATS_PORT.\n");
    exit(2);
}
mysqli_report(MYSQLI_REPORT_OFF);

/**
 * Establish a fresh connection, including after fork.
 *
 * @return mysqli Connection to the disposable test database.
 */
function gift_stats_test_connect()
{
    global $dbName, $socket, $port;
    $db = new mysqli($socket ? 'localhost' : '127.0.0.1', 'root', (string) getenv('GIFT_STATS_PASSWORD'),
        $dbName, $socket ? 0 : $port, $socket ? $socket : null);
    if ($db->connect_errno) {
        throw new RuntimeException('Disposable test database unavailable');
    }
    $db->set_charset('utf8mb4');
    return $db;
}

/**
 * Minimal Geeklog database wrapper adapter for this test process.
 *
 * @param string $sql Query with literal safe inputs.
 * @param int $ignoreErrors Compatibility parameter used by module.
 * @return mysqli_result|bool Query result.
 */
function DB_query($sql, $ignoreErrors = 0)
{
    global $db;
    $result = $db->query($sql);
    if ($result === false && !$ignoreErrors) {
        throw new RuntimeException($db->error);
    }
    return $result;
}

/**
 * Read affected rows for the adapter's current connection.
 *
 * @param mixed $result Previous result (compatibility argument).
 * @return int Number of affected rows.
 */
function DB_affectedRows($result)
{
    global $db;
    return $db->affected_rows;
}

/**
 * Read one associative result row.
 *
 * @param mysqli_result $result Query result to consume.
 * @param bool $both Compatibility flag.
 * @return array|null Next row or null.
 */
function DB_fetchArray($result, $both = false)
{
    return $result->fetch_assoc();
}

/**
 * Quote data through the live database connection.
 *
 * @param string $value Value to quote.
 * @return string Single-quoted SQL literal.
 */
function gift_sql($value)
{
    global $db;
    return "'" . $db->real_escape_string($value) . "'";
}

/**
 * Use a non-UTC site time zone so day-boundary tests are meaningful.
 *
 * @return DateTimeZone Reporting zone.
 */
function gift_timezone()
{
    return new DateTimeZone('Asia/Bangkok');
}

/**
 * Verify a protection or accounting expectation without printing user data.
 *
 * @param bool $condition Condition to check.
 * @param string $name Label on success or failure.
 * @return void
 */
function gift_stats_test_check($condition, $name)
{
    if (!$condition) {
        throw new RuntimeException($name);
    }
    echo "PASS ", $name, PHP_EOL;
}

/**
 * Return the overall row for the requested site-local interval.
 *
 * @param string $from First day.
 * @param string $to Last day.
 * @return array Per-period metrics.
 */
function gift_stats_test_total($from, $to)
{
    $rows = gift_stats_report($from, $to, 'total');
    if (count($rows) !== 1) {
        throw new RuntimeException('Expected one totals row');
    }
    return $rows[0];
}

define('VERSION', '2.2.2');
require dirname(__DIR__) . '/stats.php';
require dirname(__DIR__) . '/sql/statistics.php';
$_TABLES = array();
foreach (array('campaign', 'publication', 'options', 'visit', 'acquisition',
    'retrieval', 'touch', 'return', 'stat_daily', 'stat_lifecycle', 'stat_meta', 'stat_touch', 'subscriber', 'email') as $name) {
    $_TABLES['gift_' . $name] = 'qa_gift_' . $name;
}
$early = strtotime('2026-11-27 20:00:00 UTC');
$registered = strtotime('2026-12-02 20:00:00 UTC');
$later = $registered + 86400;
$db = gift_stats_test_connect();
require dirname(__DIR__) . '/sql/mysql_install.php';
foreach ($_SQL as $sql) {
    DB_query($sql);
}
/** Capture a test mail without calling any transport.
 * @param string $address Account email.
 * @param string $subject Link subject.
 * @param string $body Plain text message.
 * @return bool Simulate local acceptance.
 */
function COM_mail($address,$subject,$body)
{
    $GLOBALS['test_mail'][] = $body;
    return true;
}
define('USER_ACCOUNT_ACTIVE',3);
$_TABLES['users']='qa_members';
DB_query("CREATE TEMPORARY TABLE qa_members (uid INT,email VARCHAR(100),status INT)");
DB_query("INSERT INTO qa_members VALUES (7,'member@example.test',3),(8,'inactive@example.test',2)");
$_SERVER['REMOTE_ADDR']='192.0.2.4';
$ctx=array('url'=>'https://example.test/gift/?r=nl8','cid'=>2,'pid'=>8,'measure'=>true,
    'files'=>array('one.pdf'),'day'=>'2026-12-30','fr'=>true);
$requestStart=time();
$request=new ReflectionMethod('GiftEmail','request');
if (PHP_VERSION_ID < 80100) { $request->setAccessible(true); }
foreach (array('inactive','unknown','member','member') as $local) {
    $request->invoke(null,$ctx,$local.'@example.test');
}
gift_stats_test_check(count($GLOBALS['test_mail'])===1 && preg_match('/r=nl8&gift_pass=([0-9a-f]{64})/',$GLOBALS['test_mail'][0],$matches),
    'only an active member receives one scoped email despite a repeated request');
$hash=hash('sha256',$matches[1]);
$grant=DB_fetchArray(DB_query("SELECT uid,expires FROM qa_gift_email WHERE k='$hash'"));
gift_stats_test_check((int)$grant['uid']===7 && $grant['expires']>=$requestStart+7200 && $grant['expires']<=time()+7200
    && strpos($GLOBALS['test_mail'][0],'2 heures')!==false,'the hashed grant and member email agree on a two-hour lifetime');
$counts=DB_fetchArray(DB_query("SELECT requests,sent FROM qa_gift_email WHERE pid=8 AND cid=2"));
gift_stats_test_check((int)$counts['requests']===3 && (int)$counts['sent']===1,'email funnel is scoped to the publication');
// Simulate 0.1 exactly even after native 0.2 installer appends new tables.
foreach (array('stat_daily', 'stat_lifecycle', 'stat_meta', 'stat_touch') as $newSuffix) {
    DB_query('DROP TABLE IF EXISTS ' . $_TABLES['gift_' . $newSuffix]);
}
DB_query("INSERT INTO qa_gift_publication (id,campaign_id,prefix,copy) VALUES (7,2,'fbp',''),(8,2,'nl','')");
DB_query("INSERT INTO qa_gift_visit (event_day,campaign_id,source_id,hits) VALUES ('2026-11-28',2,7,10)");
DB_query("INSERT INTO qa_gift_acquisition (uid,source_id,captured_at,confirmed_at) VALUES (100,7,$early,$early)");
DB_query("INSERT INTO qa_gift_retrieval (uid,campaign_id,source_id,first_at,repeats) VALUES (100,2,7,$early,3)");
gift_stats_test_check(gift_stats_migrate() && gift_stats_migrate(), 'idempotent additive migration');
// Exercise a populated 0.2 deployment and then its repeatable 0.3 upgrade.
DB_query('ALTER TABLE qa_gift_stat_daily DROP attributable_visits, DROP visit_registrations, DROP visit_confirmed,
    DROP visit_first_logins, DROP new_recipients, DROP existing_recipients');
DB_query('ALTER TABLE qa_gift_stat_lifecycle DROP visit_day');
gift_stats_test_check(gift_stats_upgrade_030() && gift_stats_upgrade_030(), '0.2 to 0.3 migration and safe re-run');

$old = gift_stats_test_total('2026-11-28', '2026-11-28');
gift_stats_test_check($old['landings'] === 10 && $old['registrations'] === 1 && $old['confirmed'] === 1
    && $old['confirmation_events'] === 0 && $old['first_logins'] === 0
    && $old['unique_retrievals'] === 1 && $old['repeat_retrievals'] === 3
    && $old['attributable_visits'] === 0 && $old['visit_registration_rate'] === null
    && $old['unknown_recipients'] === 1,
    'legacy counts retained without inventing first login or confirmation date');

gift_stats_test_check(gift_stats_landing(7, 2, $registered) && gift_stats_landing(8, 2, $registered)
    && gift_stats_landing(0, 2, $registered), 'campaign and channel landings recorded');
gift_stats_test_check(gift_stats_register(101, 7, 2, $registered)
    && gift_stats_register(101, 8, 2, $registered)
    && gift_stats_register(102, 7, 2, $registered)
    && gift_stats_register(103, 8, 2, $registered), 'duplicate native registration is idempotent');
$cohort = gift_stats_test_total('2026-12-03', '2026-12-03');
gift_stats_test_check($cohort['registrations'] === 3 && $cohort['confirmed'] === 0
    && $cohort['first_logins'] === 0 && $cohort['confirmation_rate'] == 0.0,
    'registration alone changes no verified lifecycle numerator');
gift_stats_test_check(gift_stats_confirm(101, $later) && gift_stats_confirm(101, $later)
    && gift_stats_first_login(102, $later) && gift_stats_first_login(102, $later),
    'confirmation and first-login events recorded distinctly and idempotently');
$cohort = gift_stats_test_total('2026-12-03', '2026-12-03');
$events = gift_stats_test_total('2026-12-04', '2026-12-04');
gift_stats_test_check($cohort['confirmed'] === 1 && $cohort['first_logins'] === 1
    && abs($cohort['confirmation_rate'] - 100 / 3) < 0.0001
    && abs($cohort['first_login_rate'] - 100 / 3) < 0.0001
    && $events['confirmation_events'] === 1 && $events['first_login_events'] === 1
    && $events['confirmation_rate'] === null && $events['first_login_rate'] === null,
    'delayed events use event day and update registration cohort, not a false visit-based rate');
$campaignRows = gift_stats_report('2026-12-03', '2026-12-04', 'campaign');
$publicationRows = gift_stats_report('2026-12-03', '2026-12-04', 'publication');
$channelRows = gift_stats_report('2026-12-03', '2026-12-04', 'channel');
gift_stats_test_check(count($campaignRows) === 1 && $campaignRows[0]['campaign_id'] == 2
    && count($publicationRows) === 3 && count($channelRows) === 3
    && $channelRows[0]['channel'] === 'direct' && $channelRows[1]['channel'] === 'facebook'
    && $channelRows[2]['channel'] === 'newsletter'
    && $channelRows[0]['confirmation_rate'] === null, 'four reports with coherent groupings and empty denominator');

if (!function_exists('pcntl_fork')) {
    if (getenv('GIFT_STATS_REQUIRE_PCNTL')) {
        throw new RuntimeException('CI requires pcntl to verify concurrency');
    }
    echo "SKIP concurrent retrievals; pcntl unavailable", PHP_EOL;
} else {
    $db->close();
    unset($db);
    $start = microtime(true) + 1.0;
    $children = array();
    for ($i = 0; $i < 6; $i++) {
        $pid = pcntl_fork();
        if ($pid < 0) {
            throw new RuntimeException('Cannot fork retrieval workers');
        }
        if ($pid === 0) {
            $db = gift_stats_test_connect();
            while (microtime(true) < $start) {
                usleep(1000);
            }
            exit(gift_stats_retrieval(101, 2, 7, $later) ? 0 : 1);
        }
        $children[] = $pid;
    }
    foreach ($children as $pid) {
        pcntl_waitpid($pid, $status);
        if (!pcntl_wifexited($status) || pcntl_wexitstatus($status) !== 0) {
            throw new RuntimeException('Concurrent retrieval failed');
        }
    }
    $db = gift_stats_test_connect();
    $events = gift_stats_test_total('2026-12-04', '2026-12-04');
    gift_stats_test_check($events['unique_retrievals'] === 1 && $events['repeat_retrievals'] === 5,
        'six concurrent requests create one unique and five repeat events');
}
$before = gift_stats_test_total('2026-11-28', '2026-12-04');
gift_stats_test_check(gift_stats_forget(101)
    && gift_stats_prune(array('retention_days' => 30), $registered + 60 * 86400),
    'individual lifecycle rows erased or expired');
DB_query('DELETE FROM qa_gift_acquisition');
DB_query('DELETE FROM qa_gift_retrieval');
DB_query('DELETE FROM qa_gift_visit');
$after = gift_stats_test_total('2026-11-28', '2026-12-04');
gift_stats_test_check($before === $after, 'aggregate unchanged after all individual data are purged');

// Make an aggregate write fail after the individual row is inserted.
DB_query('RENAME TABLE qa_gift_stat_daily TO qa_gift_stat_backup');
gift_stats_test_check(!gift_stats_register(104, 7, 2, $registered)
    && !gift_stats_retrieval(104, 2, 7, $later), 'aggregate failure returned without false success');
$result = DB_query('SELECT (SELECT COUNT(*) FROM qa_gift_stat_lifecycle WHERE uid=104) AS lifecycle,
    (SELECT COUNT(*) FROM qa_gift_acquisition WHERE uid=104) AS legacy,
    (SELECT COUNT(*) FROM qa_gift_retrieval WHERE uid=104) AS retrieval');
$check = DB_fetchArray($result);
gift_stats_test_check((int) $check['lifecycle'] === 0 && (int) $check['legacy'] === 0 && (int) $check['retrieval'] === 0,
    'aggregate failure rolls back individual writes');
DB_query('RENAME TABLE qa_gift_stat_backup TO qa_gift_stat_daily');

$digest = str_repeat('a', 64);
$noCohort = str_repeat('b', 64);
$olderThanWindow = $registered - 31 * 86400;
gift_stats_test_check(gift_stats_touch($digest, 2, 7, $registered)
    && gift_stats_touch($digest, 2, 7, $registered + 60)
    && gift_stats_touch($digest, 2, 8, $registered + 61)
    && gift_stats_touch($digest, 2, 7, $registered + 62)
    && gift_stats_touch($digest, 2, 0, $registered + 63)
    && gift_stats_browser_known($digest, $registered + 64)
    && !gift_stats_browser_known(str_repeat('d', 64), $registered + 64), 'cookie repeat dedupes across reference switches');
gift_stats_test_check(gift_stats_register(201, 0, 0, $later, $digest)
    && gift_stats_register(202, 0, 0, $later, $digest)
    && gift_stats_confirm(201, $later + 86400)
    && gift_stats_first_login(201, $later + 2 * 86400),
    'one delayed registration claims the selected qualified visit once');
$day3 = gift_stats_report('2026-12-03', '2026-12-03', 'publication');
$byPublication = array();
foreach ($day3 as $item) {
    $byPublication[(int) $item['source_id']] = $item;
}
gift_stats_test_check($byPublication[7]['attributable_visits'] === 1
    && $byPublication[7]['visit_registrations'] === 1 && $byPublication[7]['visit_confirmed'] === 1
    && $byPublication[7]['visit_first_logins'] === 1 && $byPublication[7]['registrations'] === 2
    && $byPublication[7]['visit_registration_rate'] == 100.0 && $byPublication[7]['visit_confirmation_rate'] == 100.0
    && $byPublication[8]['attributable_visits'] === 1 && $byPublication[8]['visit_registrations'] === 0
    && $byPublication[0]['attributable_visits'] === 0 && $byPublication[0]['visit_registrations'] === 0,
    'true visit cohorts retain observed dates and direct does not override a tracked publication');
gift_stats_test_check(gift_stats_touch($noCohort, 2, 7, $olderThanWindow)
    && gift_stats_register(203, 0, 0, $registered, $noCohort), 'expired visit does not attribute a subsequent registration');
$expired = DB_fetchArray(DB_query('SELECT COUNT(*) AS count FROM qa_gift_stat_lifecycle WHERE uid IN (202,203)'));
gift_stats_test_check((int) $expired['count'] === 0, 'duplicate/expired account attribution has no ledger record');

gift_stats_test_check(gift_stats_recipient_kind('2026-12-03 01:00:00', $later) === 1
    && gift_stats_recipient_kind('2020-12-03 01:00:00', $later) === 2
    && gift_stats_recipient_kind('invalid', $later) === 0
    && gift_stats_retrieval(210, 2, 8, $later, 1)
    && gift_stats_retrieval(210, 2, 8, $later + 3, 2)
    && gift_stats_retrieval(211, 2, 8, $later + 4, 2), 'recipient category is fixed at the first unique delivery');
$final = gift_stats_test_total('2026-12-04', '2026-12-04');
gift_stats_test_check($final['new_recipients'] === 1 && $final['existing_recipients'] === 1
    && $final['unique_retrievals'] === $final['unknown_recipients'] + 2, 'recipient split reconciles with unique counts');

if (function_exists('pcntl_fork')) {
    $race = str_repeat('c', 64);
    gift_stats_test_check(gift_stats_touch($race, 4, 7, $registered), 'qualified visit created for concurrent claim');
    $db->close();
    unset($db);
    $start = microtime(true) + 1;
    $pids = array();
    foreach (array(220, 221, 222) as $candidateUid) {
        $pid = pcntl_fork();
        if ($pid < 0) {
            throw new RuntimeException('Cannot fork enrollment workers');
        }
        if (!$pid) {
            $db = gift_stats_test_connect();
            while (microtime(true) < $start) {
                usleep(1000);
            }
            exit(gift_stats_register($candidateUid, 0, 0, $later, $race) ? 0 : 1);
        }
        $pids[] = $pid;
    }
    foreach ($pids as $pid) {
        pcntl_waitpid($pid, $status);
        if (!pcntl_wifexited($status) || pcntl_wexitstatus($status) !== 0) {
            throw new RuntimeException('Concurrent enrollment failed');
        }
    }
    $db = gift_stats_test_connect();
    $n = DB_fetchArray(DB_query('SELECT COUNT(*) AS count FROM qa_gift_stat_lifecycle WHERE uid IN (220,221,222)'));
    gift_stats_test_check((int) $n['count'] === 1, 'three concurrent accounts can claim the same visit only once');
}

DB_query("INSERT INTO qa_gift_publication (id,campaign_id,prefix,copy) VALUES (91,2,'lip',''),(92,2,'lia',''),(93,2,'xtf','')");
foreach (array(91,92,93) as $sourceId) {
    gift_stats_landing($sourceId,2,strtotime('2027-01-15 12:00:00 UTC'));
}
$networks=gift_stats_report('2027-01-15','2027-01-15','channel');
gift_stats_test_check(count($networks)===2 && $networks[0]['channel']==='linkedin'
    && (int)$networks[0]['landings']===2 && $networks[1]['channel']==='x','LinkedIn formats aggregate separately from X');
