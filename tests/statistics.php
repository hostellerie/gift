<?php
/**
 * Gift 0.2.0 | tests/statistics.php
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
if (!is_string($dbName) || !preg_match('/\Agiftstats_[a-f0-9]{12}\z/D', $dbName) || !$socket) {
    fwrite(STDERR, "Supply a fresh disposable GIFT_STATS_DB and GIFT_STATS_SOCKET.\n");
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
    global $dbName, $socket;
    $db = new mysqli('localhost', 'root', '', $dbName, 0, $socket);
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

require dirname(__DIR__) . '/stats.php';
require dirname(__DIR__) . '/sql/statistics.php';
$_TABLES = array();
foreach (array('campaign', 'publication', 'options', 'visit', 'acquisition',
    'retrieval', 'touch', 'return', 'stat_daily', 'stat_lifecycle', 'stat_meta') as $name) {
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
// Simulate 0.1 exactly even after native 0.2 installer appends new tables.
foreach (array('stat_daily', 'stat_lifecycle', 'stat_meta') as $newSuffix) {
    DB_query('DROP TABLE IF EXISTS ' . $_TABLES['gift_' . $newSuffix]);
}
DB_query("INSERT INTO qa_gift_publication (id,campaign_id,prefix,copy) VALUES (7,2,'fbp',''),(8,2,'nl','')");
DB_query("INSERT INTO qa_gift_visit (event_day,campaign_id,source_id,hits) VALUES ('2026-11-28',2,7,10)");
DB_query("INSERT INTO qa_gift_acquisition (uid,source_id,captured_at,confirmed_at) VALUES (100,7,$early,$early)");
DB_query("INSERT INTO qa_gift_retrieval (uid,campaign_id,source_id,first_at,repeats) VALUES (100,2,7,$early,3)");
gift_stats_test_check(gift_stats_migrate() && gift_stats_migrate(), 'idempotent additive migration');
$old = gift_stats_test_total('2026-11-28', '2026-11-28');
gift_stats_test_check($old['landings'] === 10 && $old['registrations'] === 1 && $old['confirmed'] === 1
    && $old['confirmation_events'] === 0 && $old['first_logins'] === 0
    && $old['unique_retrievals'] === 1 && $old['repeat_retrievals'] === 3,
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
