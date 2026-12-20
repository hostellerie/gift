<?php
/**
 * Gift 0.2.0 | stats.php
 *
 * Atomic MySQL/MariaDB measurement and site-local, anonymous aggregate reports.
 *
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Normalize a nonnegative database identifier without PHP word-size truncation.
 *
 * @param mixed $value Candidate identifier.
 * @return string Safe decimal SQL literal, or zero for invalid input.
 */
function gift_stats_id($value)
{
    return (is_int($value) || is_string($value)) && preg_match('/\A(?:0|[1-9][0-9]{0,17})\z/D', (string) $value)
        ? (string) $value : '0';
}

/**
 * Convert an event instant to its reporting date in the configured site zone.
 *
 * @param int $now Unix timestamp.
 * @return string YYYY-MM-DD reporting date.
 */
function gift_stats_day($now)
{
    $date = new DateTimeImmutable('@' . (int) $now);
    return $date->setTimezone(gift_timezone())->format('Y-m-d');
}

/**
 * Increment up to two named measures on the anonymous daily aggregate.
 *
 * @param string $day Site-local YYYY-MM-DD.
 * @param int|string $campaignId Campaign or zero when unavailable.
 * @param int|string $sourceId Tracked publication or zero for direct access.
 * @param string $metric Canonical statistic column.
 * @param int $count Nonnegative increment.
 * @param string|null $second Optional second statistic column.
 * @param int $secondCount Nonnegative increment of the second column.
 * @return bool True on successful write.
 */
function gift_stats_bump($day, $campaignId, $sourceId, $metric, $count = 1, $second = null, $secondCount = 1)
{
    global $_TABLES;
    $metrics = array('landings', 'registrations', 'confirmed', 'first_logins',
        'unique_retrievals', 'repeat_retrievals', 'confirmation_events', 'first_login_events');
    if (!in_array($metric, $metrics, true) || ($second !== null
        && ($second === $metric || !in_array($second, $metrics, true)))) {
        return false;
    }
    $cols = $metric;
    $count = max(0, (int) $count);
    $values = (string) $count;
    $updates = "$metric=$metric+$count";
    if ($second !== null) {
        $secondCount = max(0, (int) $secondCount);
        $cols .= ',' . $second;
        $values .= ',' . $secondCount;
        $updates .= ",$second=$second+$secondCount";
    }
    $date = gift_sql($day);
    $cid = gift_stats_id($campaignId);
    $source = gift_stats_id($sourceId);
    return DB_query("INSERT INTO {$_TABLES['gift_stat_daily']} (event_day,campaign_id,source_id,$cols)
        VALUES ($date,$cid,$source,$values) ON DUPLICATE KEY UPDATE $updates", 1) !== false;
}

/**
 * Finish a metric transaction, reporting failure rather than altering the user journey.
 *
 * @param bool $ok Whether all transactional statements succeeded.
 * @return bool True only on successful commit.
 */
function gift_stats_finish($ok)
{
    if ($ok && DB_query('COMMIT', 1) !== false) {
        return true;
    }
    DB_query('ROLLBACK', 1);
    return false;
}

/**
 * Record an eligible public landing page request, without an individual identifier.
 *
 * @param int|string $sourceId Tracked publication ID or zero.
 * @param int|string $campaignId Campaign displayed to the visitor.
 * @param int $now Unix timestamp.
 * @return bool True on recorded request.
 */
function gift_stats_landing($sourceId, $campaignId, $now)
{
    return gift_stats_bump(gift_stats_day($now), $campaignId, $sourceId, 'landings');
}

/**
 * Capture measured registration once and increment its registration cohort.
 *
 * @param int|string $uid Native account identifier.
 * @param int|string $sourceId Tracked publication or direct zero.
 * @param int|string $campaignId Campaign shown at acquisition; zero if unknown.
 * @param int $now Unix timestamp of native registration.
 * @return bool True on committed write or already captured account.
 */
function gift_stats_register($uid, $sourceId, $campaignId, $now)
{
    global $_TABLES;
    $uid = gift_stats_id($uid);
    $cid = gift_stats_id($campaignId);
    $source = gift_stats_id($sourceId);
    $now = (int) $now;
    if ($uid === '0' || $uid === '1' || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    // The only ignored conflict for these sanitized values is the account primary key.
    $insert = DB_query("INSERT IGNORE INTO {$_TABLES['gift_stat_lifecycle']}
        (uid,campaign_id,source_id,registered_at,cohort_day)
        VALUES ($uid,$cid,$source,$now," . gift_sql(gift_stats_day($now)) . ')', 1);
    if ($insert === false) {
        return gift_stats_finish(false);
    }
    if ((int) DB_affectedRows($insert) === 0) {
        return gift_stats_finish(true);
    }
    $legacy = DB_query("INSERT INTO {$_TABLES['gift_acquisition']} (uid,source_id,captured_at)
        VALUES ($uid,$source,$now) ON DUPLICATE KEY UPDATE uid=uid", 1);
    return gift_stats_finish($legacy !== false
        && gift_stats_bump(gift_stats_day($now), $cid, $source, 'registrations'));
}

/**
 * Record a proven account lifecycle event once and update its cohort and event date.
 *
 * Staff approval is only confirmation when the Core's configured policy makes it
 * the verifying step. The caller, not the reporting layer, supplies native proof.
 *
 * @param int|string $uid Native account identifier.
 * @param int $now Unix timestamp of the verified event.
 * @param bool $confirmed True for verified confirmation, false for first login.
 * @return bool True on commit, including an already recorded or out-of-window event.
 */
function gift_stats_lifecycle_event($uid, $now, $confirmed)
{
    global $_TABLES;
    $uid = gift_stats_id($uid);
    $now = (int) $now;
    $column = $confirmed ? 'confirmed_at' : 'first_login_at';
    $metric = $confirmed ? 'confirmed' : 'first_logins';
    $event = $confirmed ? 'confirmation_events' : 'first_login_events';
    if ($uid === '0' || $uid === '1' || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    $result = DB_query("SELECT * FROM {$_TABLES['gift_stat_lifecycle']} WHERE uid=$uid FOR UPDATE", 1);
    if ($result === false) {
        return gift_stats_finish(false);
    }
    $row = DB_fetchArray($result, false);
    if (!$row || $row[$column] !== null || $now < (int) $row['registered_at']
        || $now - (int) $row['registered_at'] > 2592000) {
        return gift_stats_finish(true);
    }
    $write = DB_query("UPDATE {$_TABLES['gift_stat_lifecycle']} SET $column=$now WHERE uid=$uid", 1);
    if ($write !== false && $confirmed) {
        $write = DB_query("UPDATE {$_TABLES['gift_acquisition']} SET confirmed_at=$now WHERE uid=$uid", 1);
    }
    $day = gift_stats_day($now);
    if ($write === false) {
        return gift_stats_finish(false);
    }
    if ($row['cohort_day'] === $day) {
        return gift_stats_finish(gift_stats_bump($day, $row['campaign_id'], $row['source_id'], $metric, 1, $event));
    }
    // All lifecycle writers acquire daily aggregate rows in chronological order.
    return gift_stats_finish(gift_stats_bump($row['cohort_day'], $row['campaign_id'], $row['source_id'], $metric)
        && gift_stats_bump($day, $row['campaign_id'], $row['source_id'], $event));
}

/**
 * Record a confirmed account upon native proof, independently of first login.
 *
 * @param int|string $uid Native account identifier.
 * @param int $now Unix timestamp.
 * @return bool True on committed measurement or if already recorded.
 */
function gift_stats_confirm($uid, $now)
{
    return gift_stats_lifecycle_event($uid, $now, true);
}

/**
 * Record a first successful native login without inferring confirmation.
 *
 * @param int|string $uid Native account identifier.
 * @param int $now Unix timestamp.
 * @return bool True on committed measurement or if already recorded.
 */
function gift_stats_first_login($uid, $now)
{
    return gift_stats_lifecycle_event($uid, $now, false);
}

/**
 * Count an authorized download atomically; a concurrent request is a repeat.
 *
 * Uniqueness is per account/campaign within the individual retention window.
 * Once that identifier expires, a later download can start a new unique period.
 * Delivery means acceptance of the request, not that every byte was received.
 *
 * @param int|string $uid Active native account ID.
 * @param int|string $campaignId Campaign delivered.
 * @param int|string $sourceId Publication used for this request or direct zero.
 * @param int $now Unix timestamp.
 * @return bool True on successful commit.
 */
function gift_stats_retrieval($uid, $campaignId, $sourceId, $now)
{
    global $_TABLES;
    $uid = gift_stats_id($uid);
    $cid = gift_stats_id($campaignId);
    $source = gift_stats_id($sourceId);
    $now = (int) $now;
    if ($uid === '0' || $uid === '1' || $cid === '0' || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    $insert = DB_query("INSERT INTO {$_TABLES['gift_retrieval']}
        (uid,campaign_id,source_id,member_kind,first_at) VALUES ($uid,$cid,$source,0,$now)
        ON DUPLICATE KEY UPDATE repeats=repeats+1", 1);
    if ($insert === false) {
        return gift_stats_finish(false);
    }
    // MySQL's affected row count is 1 on insert and 2 on a changed duplicate.
    $changed = (int) DB_affectedRows($insert);
    if ($changed !== 1 && $changed !== 2) {
        return gift_stats_finish(false);
    }
    $metric = $changed === 1 ? 'unique_retrievals' : 'repeat_retrievals';
    return gift_stats_finish(gift_stats_bump(gift_stats_day($now), $cid, $source, $metric));
}

/**
 * Expire individual lifecycle rows without deleting any anonymous aggregate.
 *
 * @param array $options Gift measurement options.
 * @param int $now Unix timestamp.
 * @return bool True on successful deletion.
 */
function gift_stats_prune($options, $now)
{
    global $_TABLES;
    $days = min(365, max(30, (int) $options['retention_days']));
    $cutoff = (int) $now - 86400 * $days;
    return DB_query("DELETE FROM {$_TABLES['gift_stat_lifecycle']} WHERE registered_at < $cutoff", 1) !== false;
}

/**
 * Remove an account's individual reporting bridge following native deletion.
 *
 * @param int|string $uid Native user identifier.
 * @return bool True on successful deletion.
 */
function gift_stats_forget($uid)
{
    global $_TABLES;
    return DB_query("DELETE FROM {$_TABLES['gift_stat_lifecycle']} WHERE uid=" . gift_stats_id($uid), 1) !== false;
}

/**
 * Summarize durable metrics for a site-local range; never divide by visits.
 *
 * Confirmation rate uses registrations captured in the range as denominator
 * and their confirmed members as numerator, including later confirmations
 * within the supported 30-day attribution window. Recent cohorts are provisional.
 *
 * @param string $from Inclusive YYYY-MM-DD.
 * @param string $to Inclusive YYYY-MM-DD.
 * @param string $group One of total, campaign, publication, channel.
 * @return array Report rows; empty on invalid input or unavailable schema.
 */
function gift_stats_report($from, $to, $group)
{
    global $_TABLES;
    if (!is_string($from) || !is_string($to) || !is_string($group) || $from > $to
        || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $from)
        || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/D', $to)
        || !checkdate((int) substr($from, 5, 2), (int) substr($from, 8, 2), (int) substr($from, 0, 4))
        || !checkdate((int) substr($to, 5, 2), (int) substr($to, 8, 2), (int) substr($to, 0, 4))) {
        return array();
    }
    $dims = array(
        'total' => array('0', '0', "''", ''),
        'campaign' => array('a.campaign_id', '0', "''", ' GROUP BY a.campaign_id'),
        'publication' => array('0', 'a.source_id', "''", ' GROUP BY a.source_id'),
        'channel' => array('0', '0', "CASE
            WHEN a.source_id=0 THEN 'direct'
            WHEN p.prefix IN ('fbp','fbr') THEN 'facebook'
            WHEN p.prefix IN ('igp','igs','igr') THEN 'instagram'
            WHEN p.prefix='tgm' THEN 'telegram'
            WHEN p.prefix='nl' THEN 'newsletter'
            WHEN p.prefix='art' THEN 'website'
            ELSE 'unknown' END", ' GROUP BY channel'),
    );
    if (!isset($dims[$group])) {
        return array();
    }
    list($campaign, $source, $channel, $groups) = $dims[$group];
    $join = $group === 'channel' ? " LEFT JOIN {$_TABLES['gift_publication']} p ON p.id=a.source_id" : '';
    $result = DB_query("SELECT $campaign AS campaign_id,$source AS source_id,$channel AS channel,
        SUM(a.landings) AS landings,SUM(a.registrations) AS registrations,
        SUM(a.confirmed) AS confirmed,SUM(a.first_logins) AS first_logins,
        SUM(a.unique_retrievals) AS unique_retrievals,SUM(a.repeat_retrievals) AS repeat_retrievals,
        SUM(a.confirmation_events) AS confirmation_events,SUM(a.first_login_events) AS first_login_events
        FROM {$_TABLES['gift_stat_daily']} a$join WHERE a.event_day BETWEEN "
        . gift_sql($from) . ' AND ' . gift_sql($to) . $groups
        . ' ORDER BY campaign_id,source_id,channel', 1);
    $rows = array();
    if ($result !== false) {
        while ($row = DB_fetchArray($result, false)) {
            foreach (array('landings', 'registrations', 'confirmed', 'first_logins', 'unique_retrievals',
                'repeat_retrievals', 'confirmation_events', 'first_login_events') as $key) {
                $row[$key] = (int) $row[$key];
            }
            $row['confirmation_rate'] = $row['registrations'] > 0
                ? 100.0 * $row['confirmed'] / $row['registrations'] : null;
            $row['first_login_rate'] = $row['registrations'] > 0
                ? 100.0 * $row['first_logins'] / $row['registrations'] : null;
            $rows[] = $row;
        }
    }
    return $rows;
}
