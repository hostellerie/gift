<?php
/**
 * Gift 0.5.11 | sql/statistics.php
 *
 * MySQL/MariaDB aggregate and lifecycle schema, owned by Gift alone.
 *
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Return DDL for durable aggregates, expiring bridges and the migration marker.
 *
 * @param bool $retry If true, allow already-created tables on migration retry.
 * @return array DDL statements for the currently configured site prefix.
 */
function gift_stats_install_sql($retry = false)
{
    global $_TABLES;
    $create = 'CREATE TABLE ' . ($retry ? 'IF NOT EXISTS ' : '');
    return array(
        "$create{$_TABLES['gift_stat_daily']} (
            event_day DATE NOT NULL,
            campaign_id INT UNSIGNED NOT NULL,
            source_id BIGINT UNSIGNED NOT NULL,
            landings BIGINT UNSIGNED NOT NULL DEFAULT 0,
            registrations BIGINT UNSIGNED NOT NULL DEFAULT 0,
            confirmed BIGINT UNSIGNED NOT NULL DEFAULT 0,
            first_logins BIGINT UNSIGNED NOT NULL DEFAULT 0,
            unique_retrievals BIGINT UNSIGNED NOT NULL DEFAULT 0,
            repeat_retrievals BIGINT UNSIGNED NOT NULL DEFAULT 0,
            confirmation_events BIGINT UNSIGNED NOT NULL DEFAULT 0,
            first_login_events BIGINT UNSIGNED NOT NULL DEFAULT 0,
            attributable_visits BIGINT UNSIGNED NOT NULL DEFAULT 0,
            visit_registrations BIGINT UNSIGNED NOT NULL DEFAULT 0,
            visit_confirmed BIGINT UNSIGNED NOT NULL DEFAULT 0,
            visit_first_logins BIGINT UNSIGNED NOT NULL DEFAULT 0,
            new_recipients BIGINT UNSIGNED NOT NULL DEFAULT 0,
            existing_recipients BIGINT UNSIGNED NOT NULL DEFAULT 0,
            login_choices BIGINT UNSIGNED NOT NULL DEFAULT 0,
            recovery_choices BIGINT UNSIGNED NOT NULL DEFAULT 0,
            signup_choices BIGINT UNSIGNED NOT NULL DEFAULT 0,
            auth_returns BIGINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (event_day,campaign_id,source_id)
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
        "$create{$_TABLES['gift_stat_lifecycle']} (
            uid INT UNSIGNED NOT NULL PRIMARY KEY,
            campaign_id INT UNSIGNED NOT NULL,
            source_id BIGINT UNSIGNED NOT NULL,
            cohort_day DATE NOT NULL,
            visit_day DATE NULL,
            registered_at BIGINT NOT NULL,
            confirmed_at BIGINT NULL,
            first_login_at BIGINT NULL,
            KEY gift_stat_registration (registered_at)
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
        "$create{$_TABLES['gift_stat_meta']} (
            id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
            seeded TINYINT UNSIGNED NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
    );
}

/**
 * Read each remaining legacy registration and preserve its observed activation.
 *
 * Gift 0.1 stored active-account evidence from either login or retrieval;
 * it did not establish the native confirmation instant or first login.
 * Preserve its activation on the registration cohort without inventing
 * either historic event day. The old schema did not store campaign on the
 * acquisition, so historical acquisition campaign is zero (unknown).
 *
 * @return bool True when all rows were imported.
 */
function gift_stats_import_acquisitions()
{
    global $_TABLES;
    $result = DB_query("SELECT uid,source_id,captured_at,confirmed_at FROM {$_TABLES['gift_acquisition']} ORDER BY uid", 1);
    if ($result === false) {
        return false;
    }
    while ($row = DB_fetchArray($result, false)) {
        $uid = gift_stats_id($row['uid']);
        $source = gift_stats_id($row['source_id']);
        $captured = (int) $row['captured_at'];
        $seen = $row['confirmed_at'] !== null;
        $confirmed = $seen ? (string) (int) $row['confirmed_at'] : 'NULL';
        $day = gift_stats_day($captured);
        $date = gift_sql($day);
        $insert = DB_query("INSERT INTO {$_TABLES['gift_stat_lifecycle']}
            (uid,campaign_id,source_id,registered_at,cohort_day,confirmed_at)
            VALUES ($uid,0,$source,$captured,$date,$confirmed)
            ON DUPLICATE KEY UPDATE uid=uid", 1);
        if ($insert === false || !gift_stats_bump($day, 0, $source, 'registrations', 1, 'confirmed', $seen ? 1 : 0)) {
            return false;
        }
    }
    return true;
}

/**
 * Preserve legacy landing and retrieval counters still retained by 0.1.
 *
 * Individual repeat timestamps were not stored. Import those counts into the
 * original retrieval date only, not as evidence of repeat dates.
 *
 * @return bool True on successful import.
 */
function gift_stats_import_usage()
{
    global $_TABLES;
    $visits = DB_query("SELECT event_day,campaign_id,source_id,hits FROM {$_TABLES['gift_visit']}
        ORDER BY event_day,campaign_id,source_id", 1);
    if ($visits === false) {
        return false;
    }
    while ($row = DB_fetchArray($visits, false)) {
        if (!gift_stats_bump($row['event_day'], $row['campaign_id'], $row['source_id'], 'landings', $row['hits'])) {
            return false;
        }
    }
    $retrievals = DB_query("SELECT campaign_id,source_id,first_at,repeats FROM {$_TABLES['gift_retrieval']} ORDER BY first_at", 1);
    if ($retrievals === false) {
        return false;
    }
    while ($row = DB_fetchArray($retrievals, false)) {
        if (!gift_stats_bump(gift_stats_day($row['first_at']), $row['campaign_id'], $row['source_id'],
            'unique_retrievals', 1, 'repeat_retrievals', $row['repeats'])) {
            return false;
        }
    }
    return true;
}

/**
 * Add the separate reporting schema and migrate remaining legacy measurements once.
 *
 * Run during the native schema upgrade before re-enabling public Gift traffic.
 * Table creation can be retried; import and completed marker share one transaction.
 *
 * @return bool True on successful migration or if the import already completed.
 */
function gift_stats_migrate()
{
    global $_TABLES;
    require_once dirname(__DIR__) . '/stats.php';
    foreach (gift_stats_install_sql(true) as $ddl) {
        if (DB_query($ddl, 1) === false) {
            return false;
        }
    }
    if (DB_query("INSERT IGNORE INTO {$_TABLES['gift_stat_meta']} (id,seeded) VALUES (1,0)", 1) === false
        || DB_query('START TRANSACTION', 1) === false) {
        return false;
    }
    $result = DB_query("SELECT seeded FROM {$_TABLES['gift_stat_meta']} WHERE id=1 FOR UPDATE", 1);
    $meta = $result !== false ? DB_fetchArray($result, false) : false;
    if (!$meta) {
        return gift_stats_finish(false);
    }
    if ((int) $meta['seeded'] === 1) {
        return gift_stats_finish(true);
    }
    return gift_stats_finish(gift_stats_import_acquisitions() && gift_stats_import_usage()
        && DB_query("UPDATE {$_TABLES['gift_stat_meta']} SET seeded=1 WHERE id=1", 1) !== false);
}

/**
 * Build the schema for individual expiring visits; daily totals live elsewhere.
 *
 * @param bool $retry Permit already-created tables when a migration is resumed.
 * @return string MySQL/MariaDB CREATE TABLE statement.
 */
function gift_stats_touch_sql($retry)
{
    global $_TABLES;
    return 'CREATE TABLE ' . ($retry ? 'IF NOT EXISTS ' : '') . $_TABLES['gift_stat_touch'] . " (
        token_hash CHAR(64) NOT NULL,
        campaign_id INT UNSIGNED NOT NULL,
        source_id BIGINT UNSIGNED NOT NULL,
        visit_day DATE NOT NULL,
        expires_at BIGINT NOT NULL,
        claimed TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (token_hash,campaign_id,source_id),
        KEY gift_stat_touch_expiry (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
}

/**
 * Add missing 0.3 fields idempotently; old counters remain unchanged.
 *
 * The native upgrade caller serializes DDL and only writes the version after
 * all requested upgrades succeed. Historical visits cannot be reconstructed.
 *
 * @return bool True if every additive change is present.
 */
function gift_stats_upgrade_030()
{
    global $_TABLES;
    if (DB_query(gift_stats_touch_sql(true), 1) === false) {
        return false;
    }
    $maps = array(
        'gift_stat_daily' => array_fill_keys(array('attributable_visits', 'visit_registrations',
            'visit_confirmed', 'visit_first_logins', 'new_recipients', 'existing_recipients'),
            'BIGINT UNSIGNED NOT NULL DEFAULT 0'),
        'gift_stat_lifecycle' => array('visit_day' => 'DATE NULL'),
    );
    foreach ($maps as $key => $columns) {
        $table = $_TABLES[$key];
        $result = DB_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . gift_sql($table), 1);
        if ($result === false) {
            return false;
        }
        while ($row = DB_fetchArray($result, false)) {
            unset($columns[$row['COLUMN_NAME']]);
        }
        if ($columns) {
            $alter = array();
            foreach ($columns as $column => $type) {
                $alter[] = "ADD COLUMN $column $type";
            }
            if (DB_query("ALTER TABLE $table " . implode(', ', $alter), 1) === false) {
                return false;
            }
        }
    }
    return true;
}
