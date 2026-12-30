<?php
/**
 * Gift 0.7.0 | stats.php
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

/** Aggregate navigation metrics introduced in 0.5.9.
 * @return array Allowlisted metric names.
 */
function gift_auth_metrics()
{
    return array('login_choices', 'recovery_choices', 'signup_choices', 'auth_returns');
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
        'unique_retrievals', 'repeat_retrievals', 'confirmation_events', 'first_login_events',
        'attributable_visits', 'visit_registrations', 'visit_confirmed', 'visit_first_logins',
        'new_recipients', 'existing_recipients');
    $metrics = array_merge($metrics, gift_auth_metrics());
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
 * @param string|null $tokenHash Browser touch digest for atomic cohort attribution.
 * @return bool True on committed write or already captured account.
 */
function gift_stats_register($uid, $sourceId, $campaignId, $now, $tokenHash = null)
{
    global $_TABLES;
    $uid = gift_stats_id($uid);
    $cid = gift_stats_id($campaignId);
    $source = gift_stats_id($sourceId);
    $now = (int) $now;
    if ($uid === '0' || $uid === '1' || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    $visitDay = null;
    $token = 'NULL';
    if ($tokenHash !== null) {
        if (!is_string($tokenHash) || !preg_match('/\A[a-f0-9]{64}\z/D', $tokenHash)) {
            return gift_stats_finish(false);
        }
        $token = gift_sql($tokenHash);
        $touch = DB_query("SELECT source_id,campaign_id FROM {$_TABLES['gift_touch']}
            WHERE token_hash=$token AND expires_at>$now FOR UPDATE", 1);
        if ($touch === false) {
            return gift_stats_finish(false);
        }
        $selected = DB_fetchArray($touch, false);
        if (!$selected) {
            return gift_stats_finish(true);
        }
        $source = gift_stats_id($selected['source_id']);
        $cid = gift_stats_id($selected['campaign_id']);
        $result = DB_query("SELECT visit_day,claimed FROM {$_TABLES['gift_stat_touch']}
            WHERE token_hash=$token AND campaign_id=$cid AND source_id=$source AND expires_at>$now FOR UPDATE", 1);
        if ($result === false) {
            return gift_stats_finish(false);
        }
        $known = DB_fetchArray($result, false);
        if ($known && (int) $known['claimed']) {
            return gift_stats_finish(true);
        }
        $visitDay = $known ? $known['visit_day'] : null; // Any legacy touch has no attributable visit cohort.
    }
    $visit = $visitDay === null ? 'NULL' : gift_sql($visitDay);
    // The only ignored conflict for these sanitized values is the account primary key.
    $insert = DB_query("INSERT IGNORE INTO {$_TABLES['gift_stat_lifecycle']}
        (uid,campaign_id,source_id,registered_at,cohort_day,visit_day)
        VALUES ($uid,$cid,$source,$now," . gift_sql(gift_stats_day($now)) . ",$visit)", 1);
    if ($insert === false) {
        return gift_stats_finish(false);
    }
    if ((int) DB_affectedRows($insert) === 0) {
        return gift_stats_finish(true);
    }
    $legacy = DB_query("INSERT INTO {$_TABLES['gift_acquisition']} (uid,source_id,captured_at)
        VALUES ($uid,$source,$now) ON DUPLICATE KEY UPDATE uid=uid", 1);
    $today = gift_stats_day($now);
    $ok = $legacy !== false;
    if ($ok && $visitDay !== null) {
        $ok = DB_query("UPDATE {$_TABLES['gift_stat_touch']} SET claimed=1
            WHERE token_hash=$token AND campaign_id=$cid AND source_id=$source", 1) !== false;
    }
    if ($ok && $visitDay === $today) {
        $ok = gift_stats_bump($today, $cid, $source, 'registrations', 1, 'visit_registrations');
    } else {
        // Acquire cohort and event day in chronological order to match delayed updates.
        if ($ok && $visitDay !== null) {
            $ok = gift_stats_bump($visitDay, $cid, $source, 'visit_registrations');
        }
        $ok = $ok && gift_stats_bump($today, $cid, $source, 'registrations');
    }
    if ($ok && $tokenHash !== null) {
        $ok = DB_query("DELETE FROM {$_TABLES['gift_touch']} WHERE token_hash=$token", 1) !== false;
    }
    return gift_stats_finish($ok);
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
    $dates = array();
    $dates[$row['cohort_day']] = array($metric);
    $dates[$day][] = $event;
    if ($row['visit_day'] !== null) {
        $dates[$row['visit_day']][] = $confirmed ? 'visit_confirmed' : 'visit_first_logins';
    }
    // Consistent row-lock ordering even when a conversion crosses three reporting dates.
    ksort($dates);
    foreach ($dates as $localDate => $measures) {
        foreach ($measures as $measure) {
            if (!gift_stats_bump($localDate, $row['campaign_id'], $row['source_id'], $measure)) {
                return gift_stats_finish(false);
            }
        }
    }
    return gift_stats_finish(true);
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
 * @param int $memberKind 0 unknown, 1 new native account, 2 existing native account.
 * @return bool True on successful commit.
 */
function gift_stats_retrieval($uid, $campaignId, $sourceId, $now, $memberKind = 0)
{
    global $_TABLES;
    $uid = gift_stats_id($uid);
    $cid = gift_stats_id($campaignId);
    $source = gift_stats_id($sourceId);
    $now = (int) $now;
    if ($uid === '0' || $uid === '1' || $cid === '0' || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    $memberKind = in_array($memberKind, array(1, 2), true) ? $memberKind : 0;
    $insert = DB_query("INSERT INTO {$_TABLES['gift_retrieval']}
        (uid,campaign_id,source_id,member_kind,first_at) VALUES ($uid,$cid,$source,$memberKind,$now)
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
    $split = $changed !== 1 || $memberKind === 0 ? null
        : ($memberKind === 1 ? 'new_recipients' : 'existing_recipients');
    return gift_stats_finish(gift_stats_bump(gift_stats_day($now), $cid, $source, $metric, 1, $split));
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
    $now = (int) $now;
    return DB_query("DELETE FROM {$_TABLES['gift_stat_lifecycle']} WHERE registered_at < $cutoff", 1) !== false
        && DB_query("DELETE FROM {$_TABLES['gift_stat_touch']} WHERE expires_at <= $now", 1) !== false;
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
    require_once __DIR__ . '/domain.php';
    $channelCases = '';
    if ($group === 'channel') {
        foreach (gift_publication_formats() as $pair => $prefix) {
            list($network) = explode('/', $pair, 2);
            $channelCases .= " WHEN p.prefix='$prefix' THEN '$network'";
        }
    }
    $dims = array(
        'total' => array('0', '0', "''", ''),
        'campaign' => array('a.campaign_id', '0', "''", ' GROUP BY a.campaign_id'),
        'publication' => array('0', 'a.source_id', "''", ' GROUP BY a.source_id'),
        'channel' => array('0', '0', "CASE
            WHEN a.source_id=0 THEN 'direct'
            $channelCases
            ELSE 'unknown' END", ' GROUP BY channel'),
    );
    if (!isset($dims[$group])) {
        return array();
    }
    list($campaign, $source, $channel, $groups) = $dims[$group];
    $join = $group === 'channel' ? " LEFT JOIN {$_TABLES['gift_publication']} p ON p.id=a.source_id" : '';
    $extra = array('attributable_visits', 'visit_registrations', 'visit_confirmed',
        'visit_first_logins', 'new_recipients', 'existing_recipients');
    $has030 = !function_exists('gift_schema_has_030') || gift_schema_has_030();
    $sums = array();
    foreach ($extra as $name) {
        $sums[] = ($has030 ? "SUM(a.$name)" : '0') . " AS $name";
    }
    $has059 = function_exists('gift_schema_has_059') && gift_schema_has_059();
    foreach (gift_auth_metrics() as $name) {
        $sums[] = ($has059 ? "SUM(a.$name)" : '0') . " AS $name";
    }
    $extraFields = implode(',', $sums);
    $result = DB_query("SELECT $campaign AS campaign_id,$source AS source_id,$channel AS channel,
        SUM(a.landings) AS landings,SUM(a.registrations) AS registrations,
        SUM(a.confirmed) AS confirmed,SUM(a.first_logins) AS first_logins,
        SUM(a.unique_retrievals) AS unique_retrievals,SUM(a.repeat_retrievals) AS repeat_retrievals,
        SUM(a.confirmation_events) AS confirmation_events,SUM(a.first_login_events) AS first_login_events,
        $extraFields
        FROM {$_TABLES['gift_stat_daily']} a$join WHERE a.event_day BETWEEN "
        . gift_sql($from) . ' AND ' . gift_sql($to) . $groups
        . ' ORDER BY campaign_id,source_id,channel', 1);
    $rows = array();
    if ($result !== false) {
        while ($row = DB_fetchArray($result, false)) {
            foreach (array('landings', 'registrations', 'confirmed', 'first_logins', 'unique_retrievals',
                'repeat_retrievals', 'confirmation_events', 'first_login_events', 'attributable_visits',
                'visit_registrations', 'visit_confirmed', 'visit_first_logins', 'new_recipients', 'existing_recipients') as $key) {
                $row[$key] = (int) $row[$key];
            }
            foreach (gift_auth_metrics() as $name) {
                $row[$name] = $has059 ? (int) $row[$name] : null;
            }
            $row['confirmation_rate'] = $row['registrations'] > 0
                ? 100.0 * $row['confirmed'] / $row['registrations'] : null;
            $row['first_login_rate'] = $row['registrations'] > 0
                ? 100.0 * $row['first_logins'] / $row['registrations'] : null;
            $row['unknown_recipients'] = $row['unique_retrievals'] - $row['new_recipients'] - $row['existing_recipients'];
            $row['visit_registration_rate'] = $row['attributable_visits'] > 0
                ? 100.0 * $row['visit_registrations'] / $row['attributable_visits'] : null;
            $row['visit_confirmation_rate'] = $row['attributable_visits'] > 0
                ? 100.0 * $row['visit_confirmed'] / $row['attributable_visits'] : null;
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Record a qualified visit only when the browser presents an established first-party cookie.
 *
 * Each cookie/campaign/source combination starts at most one 30-day cohort.
 * A direct hit must never overwrite an active tracked selection.
 *
 * @param string $tokenHash Digest of the established browser token.
 * @param int|string $campaignId Actual campaign rendered.
 * @param int|string $sourceId Actual reference resolved, or zero for direct.
 * @param int $now When the qualifying visit occurred.
 * @return bool True upon commit.
 */
function gift_stats_touch($tokenHash, $campaignId, $sourceId, $now)
{
    global $_TABLES;
    if (!is_string($tokenHash) || !preg_match('/\A[a-f0-9]{64}\z/D', $tokenHash)) {
        return false;
    }
    $key = gift_sql($tokenHash);
    $cid = gift_stats_id($campaignId);
    $source = gift_stats_id($sourceId);
    $now = (int) $now;
    $end = $now + 2592000;
    if ($cid === '0' || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    // The selector holds the first row lock for all writes associated with this cookie.
    if (DB_query("INSERT INTO {$_TABLES['gift_touch']} (token_hash,source_id,campaign_id,expires_at)
        VALUES ($key,$source,$cid,$end) ON DUPLICATE KEY UPDATE token_hash=token_hash", 1) === false) {
        return gift_stats_finish(false);
    }
    $selector = DB_query("SELECT source_id,expires_at FROM {$_TABLES['gift_touch']} WHERE token_hash=$key FOR UPDATE", 1);
    $selected = $selector ? DB_fetchArray($selector, false) : false;
    if (!$selected) {
        return gift_stats_finish(false);
    }
    if ($source === '0' && (int) $selected['source_id'] > 0 && (int) $selected['expires_at'] > $now) {
        return gift_stats_finish(true);
    }
    $window = DB_query("SELECT expires_at FROM {$_TABLES['gift_stat_touch']}
        WHERE token_hash=$key AND campaign_id=$cid AND source_id=$source FOR UPDATE", 1);
    if ($window === false) {
        return gift_stats_finish(false);
    }
    $row = DB_fetchArray($window, false);
    if ($row && (int) $row['expires_at'] > $now) {
        $end = (int) $row['expires_at'];
    } else {
        $day = gift_stats_day($now);
        $sqlDay = gift_sql($day);
        if (DB_query("INSERT INTO {$_TABLES['gift_stat_touch']}
            (token_hash,campaign_id,source_id,visit_day,expires_at,claimed)
            VALUES ($key,$cid,$source,$sqlDay,$end,0)
            ON DUPLICATE KEY UPDATE visit_day=$sqlDay,expires_at=$end,claimed=0", 1) === false
            || !gift_stats_bump($day, $cid, $source, 'attributable_visits')) {
            return gift_stats_finish(false);
        }
    }
    return gift_stats_finish(DB_query("UPDATE {$_TABLES['gift_touch']}
        SET source_id=$source,campaign_id=$cid,expires_at=$end WHERE token_hash=$key", 1) !== false);
}

/**
 * Classify a unique recipient by the measured age of the native Geeklog account.
 *
 * @param mixed $regdate Native Geeklog registration date in site time.
 * @param int $now Actual first delivery instant.
 * @return int 0 unknown, 1 under 30 days since native registration, 2 existing.
 */
function gift_stats_recipient_kind($regdate, $now)
{
    if (!is_string($regdate)) {
        return 0;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $regdate, gift_timezone());
    if (!$date || $date->format('Y-m-d H:i:s') !== $regdate || $date->getTimestamp() > (int) $now) {
        return 0;
    }
    return (int) $now - $date->getTimestamp() < 2592000 ? 1 : 2;
}

/**
 * Check that an expiring browser token was issued by this installation.
 *
 * @param string $tokenHash Browser ID digest; never used for account access.
 * @param int $now Unix timestamp of the current visit.
 * @return bool True if a legacy or 0.3 cookie association remains unexpired.
 */
function gift_stats_browser_known($tokenHash, $now)
{
    global $_TABLES;
    if (!is_string($tokenHash) || !preg_match('/\A[a-f0-9]{64}\z/D', $tokenHash)) {
        return false;
    }
    $key = gift_sql($tokenHash);
    $now = (int) $now;
    $result = DB_query("SELECT 1 FROM {$_TABLES['gift_touch']} WHERE token_hash=$key AND expires_at>$now
        UNION ALL SELECT 1 FROM {$_TABLES['gift_stat_touch']} WHERE token_hash=$key AND expires_at>$now LIMIT 1", 1);
    return $result !== false && (bool) DB_fetchArray($result, false);
}
