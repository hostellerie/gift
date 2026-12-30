<?php
/**
 * Gift 0.7.0 | upgrade.php
 * Native additive migrations from the 0.1.0 development schema.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Create the installation-scoped continuation table with no foreign account data.
 *
 * @param bool $retry Use IF NOT EXISTS during an interrupted upgrade.
 * @return string CREATE TABLE statement for the mapped table.
 */
function gift_return_sql($retry)
{
    global $_TABLES;
    return 'CREATE TABLE ' . ($retry ? 'IF NOT EXISTS ' : '') . $_TABLES['gift_return'] . " (
        uid INT UNSIGNED NOT NULL PRIMARY KEY,
        reference VARCHAR(24) NOT NULL DEFAULT '',
        expires_at BIGINT NOT NULL,
        KEY gift_return_expiry (expires_at)
    ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
}

/**
 * Migrate schema, native settings, permissions, and legacy statistics.
 * Only native upgrade runs DDL; the version is written last.
 *
 * @return bool True if upgraded or already on the 0.2.0 schema.
 */
function gift_upgrade_020()
{
    global $_TABLES, $_DB_table_prefix;
    $database = DB_getItem('information_schema.SCHEMATA', 'SCHEMA_NAME', 'SCHEMA_NAME = DATABASE()');
    $lock = 'gift-upgrade-' . substr(hash('sha256', $database . '|' . $_DB_table_prefix), 0, 32);
    $result = DB_query("SELECT GET_LOCK('$lock', 5) AS acquired", 1);
    $row = $result ? DB_fetchArray($result, false) : false;
    if (!$row || (int) $row['acquired'] !== 1) {
        return false;
    }
    try {
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name = 'gift'");
        if ($version === '0.2.0') {
            return true;
        }
        if ($version !== '0.1.0' || !plugin_compatible_with_this_version_gift('gift')) {
            return false;
        }
        $queries = array(gift_return_sql(true));
        $touch = DB_escapeString($_TABLES['gift_touch']);
        $check = DB_query("SELECT COUNT(*) AS found_column FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$touch' AND COLUMN_NAME='campaign_id'", 1);
        $column = $check ? DB_fetchArray($check, false) : false;
        if (!$column) {
            return false;
        }
        if ((int) $column['found_column'] === 0) {
            $queries[] = "ALTER TABLE {$_TABLES['gift_touch']} ADD campaign_id INT UNSIGNED NOT NULL DEFAULT 0";
        }
        foreach ($queries as $query) {
            if (!DB_query($query, 1)) {
                return false;
            }
        }
        if (!plugin_load_configuration_gift('gift')) {
            return false;
        }
        if (!DB_query("INSERT INTO {$_TABLES['features']} (ft_name, ft_descr)
                SELECT 'config.gift.tab_main', 'Configure Gift' FROM DUAL
                WHERE NOT EXISTS (SELECT 1 FROM {$_TABLES['features']} WHERE ft_name = 'config.gift.tab_main')", 1)
            || !DB_query("INSERT INTO {$_TABLES['access']} (acc_ft_id, acc_grp_id)
                SELECT f.ft_id, g.grp_id FROM {$_TABLES['features']} f
                JOIN {$_TABLES['groups']} g ON g.grp_name='Gift Admin'
                WHERE f.ft_name='config.gift.tab_main'
                AND NOT EXISTS (SELECT 1 FROM {$_TABLES['access']} a WHERE a.acc_ft_id=f.ft_id AND a.acc_grp_id=g.grp_id)", 1)) {
            return false;
        }
        require_once __DIR__ . '/runtime.php';
        require_once __DIR__ . '/sql/statistics.php';
        if (!gift_stats_migrate()) {
            return false;
        }
        return (bool) DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='0.2.0'
            WHERE pi_name='gift' AND pi_version='0.1.0'", 1);
    } finally {
        DB_query("SELECT RELEASE_LOCK('$lock')", 1);
    }
}


/**
 * Migrate the active site's durable metrics without rewriting other installations.
 *
 * The 0.2 bridge remains read/delivery-compatible while this site's native
 * update is pending. Only publish 0.3 in Geeklog after its schema is verified.
 *
 * @return bool Whether this site has the verified 0.3 schema and version.
 */
function gift_upgrade_030()
{
    global $_TABLES, $_DB_table_prefix;
    if (!plugin_compatible_with_this_version_gift('gift')) {
        return false;
    }
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
    if ($version === '0.1.0' && !gift_upgrade_020()) {
        // A concurrent native update may already have completed the legacy step.
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if ($version !== '0.2.0' && $version !== '0.3.0') {
            return false;
        }
    } elseif ($version !== '0.1.0' && $version !== '0.2.0' && $version !== '0.3.0') {
        return false;
    }
    require_once __DIR__ . '/runtime.php';
    require_once __DIR__ . '/sql/statistics.php';
    $database = DB_getItem('information_schema.SCHEMATA', 'SCHEMA_NAME', 'SCHEMA_NAME = DATABASE()');
    if (!is_string($database) || $database === '') {
        return false;
    }
    $lock = 'gift-upgrade-' . substr(hash('sha256', $database . '|' . $_DB_table_prefix), 0, 32);
    $result = DB_query("SELECT GET_LOCK('$lock', 5) AS acquired", 1);
    $row = $result ? DB_fetchArray($result, false) : false;
    if (!$row || (int) $row['acquired'] !== 1) {
        return false;
    }
    try {
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if ($version === '0.3.0') {
            return gift_schema_columns_present('0.3.0');
        }
        if ($version !== '0.2.0' || !gift_schema_columns_present('0.2.0')
            || !gift_stats_upgrade_030() || !gift_schema_columns_present('0.3.0')) {
            return false;
        }
        if (DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='0.3.0'
            WHERE pi_name='gift' AND pi_version='0.2.0'", 1) === false) {
            return false;
        }
        return DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'") === '0.3.0';
    } finally {
        DB_query("SELECT RELEASE_LOCK('$lock')", 1);
    }
}

/**
 * Add presentation storage and publish 0.4 only after this site's schema is complete.
 *
 * Older supported schema steps are applied first; 0.3 settings, campaign rows
 * and statistics are never overwritten. Interrupted DDL is safe to retry.
 *
 * @return bool True only when this site has the verified 0.4.0 structure and version.
 */
function gift_upgrade_040()
{
    global $_TABLES, $_DB_table_prefix;
    if (!plugin_compatible_with_this_version_gift('gift')) {
        return false;
    }
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
    if ($version === '0.1.0' || $version === '0.2.0') {
        if (!gift_upgrade_030()) {
            $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
            if ($version !== '0.3.0' && $version !== '0.4.0') {
                return false;
            }
        }
    } elseif ($version !== '0.3.0' && $version !== '0.4.0') {
        return false;
    }
    require_once __DIR__ . '/runtime.php';
    $database = DB_getItem('information_schema.SCHEMATA', 'SCHEMA_NAME', 'SCHEMA_NAME = DATABASE()');
    if (!is_string($database) || $database === '') {
        return false;
    }
    $lock = 'gift-upgrade-' . substr(hash('sha256', $database . '|' . $_DB_table_prefix), 0, 32);
    $result = DB_query("SELECT GET_LOCK('$lock', 5) AS acquired", 1);
    $row = $result ? DB_fetchArray($result, false) : false;
    if (!$row || (int) $row['acquired'] !== 1) {
        return false;
    }
    try {
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if ($version === '0.4.0') {
            return gift_schema_columns_present('0.4.0');
        }
        if ($version !== '0.3.0' || !gift_schema_columns_present('0.3.0')) {
            return false;
        }
        if (!gift_presentation_column_present()) {
            // A conflicting pre-existing column is not replaced or coerced.
            if (DB_query("ALTER TABLE {$_TABLES['gift_campaign']} ADD COLUMN presentation TEXT NULL", 1) === false) {
                return false;
            }
        }
        if (!gift_schema_columns_present('0.4.0')
            || DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='0.4.0'
                WHERE pi_name='gift' AND pi_version='0.3.0'", 1) === false) {
            return false;
        }
        return DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'") === '0.4.0';
    } finally {
        DB_query("SELECT RELEASE_LOCK('$lock')", 1);
    }
}

/**
 * Add the 0.5 presentation fields without rewriting legacy text or measurements.
 *
 * Preserve the campaign's original description and presentation JSON exactly.
 * A NULL extension is the lossless legacy sentinel, interpreted in the reader.
 *
 * @return bool True only after this site verifies its 0.5 structure and marker.
 */
function gift_upgrade_050()
{
    global $_TABLES, $_DB_table_prefix;
    if (!plugin_compatible_with_this_version_gift('gift')) {
        return false;
    }
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
    if (in_array($version, array('0.1.0', '0.2.0', '0.3.0'), true)) {
        if (!gift_upgrade_040()) {
            $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
            if ($version !== '0.4.0' && $version !== '0.5.0') {
                return false;
            }
        }
    } elseif ($version !== '0.4.0' && $version !== '0.5.0') {
        return false;
    }
    require_once __DIR__ . '/runtime.php';
    $database = DB_getItem('information_schema.SCHEMATA', 'SCHEMA_NAME', 'SCHEMA_NAME = DATABASE()');
    if (!is_string($database) || $database === '') {
        return false;
    }
    $lock = 'gift-upgrade-' . substr(hash('sha256', $database . '|' . $_DB_table_prefix), 0, 32);
    $result = DB_query("SELECT GET_LOCK('$lock', 5) AS acquired", 1);
    $row = $result ? DB_fetchArray($result, false) : false;
    if (!$row || (int) $row['acquired'] !== 1) {
        return false;
    }
    try {
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if ($version === '0.5.0') {
            return gift_schema_columns_present('0.5.0');
        }
        if ($version !== '0.4.0' || !gift_schema_columns_present('0.4.0')) {
            return false;
        }
        if (!gift_presentation_column_present('presentation_v050')
            && DB_query("ALTER TABLE {$_TABLES['gift_campaign']}
                ADD COLUMN presentation_v050 TEXT NULL", 1) === false) {
            return false;
        }
        if (!gift_schema_columns_present('0.5.0')
            || DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='0.5.0'
                WHERE pi_name='gift' AND pi_version='0.4.0'", 1) === false) {
            return false;
        }
        return DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'") === '0.5.0';
    } finally {
        DB_query("SELECT RELEASE_LOCK('$lock')", 1);
    }
}

/**
 * Convert only the two Gift content tables using their declared source charsets.
 * MODIFY preserves TEXT/VARCHAR types; CONVERT TABLE could widen TEXT columns.
 * Retry safely after a partial migration; do not modify Core or statistics tables.
 *
 * @return bool True after all mapped text columns are verified as utf8mb4.
 */
function gift_upgrade_unicode()
{
    global $_TABLES;
    if (gift_unicode_storage_ready(true)) {
        return true;
    }
    // Refuse rather than truncate a legacy TEXT value whose converted bytes exceed TEXT capacity.
    foreach (gift_unicode_columns() as $table => $fields) {
        $oversize = array();
        foreach ($fields as $column => $definition) {
            if (strpos($definition, 'TEXT ') === 0) {
                $oversize[] = 'OCTET_LENGTH(CONVERT(' . $column . ' USING utf8mb4)) > 65535';
            }
        }
        $row = gift_row("SELECT COUNT(*) AS oversized FROM {$_TABLES[$table]} WHERE " . implode(' OR ', $oversize));
        if (!$row || (int) $row['oversized'] !== 0) {
            return false;
        }
    }
    foreach (gift_unicode_columns() as $table => $fields) {
        $alter = array('DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        foreach ($fields as $column => $definition) {
            // Insert the charset after the type, preserving original nullability/defaults.
            $parts = explode(' ', $definition, 2);
            $alter[] = 'MODIFY ' . $column . ' ' . $parts[0]
                . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ' . $parts[1];
        }
        if (DB_query("ALTER TABLE {$_TABLES[$table]} " . implode(', ', $alter), 1) === false) {
            return false;
        }
    }
    return gift_unicode_storage_ready(true);
}

/** Add missing aggregate navigation columns; safe to retry under upgrade lock.
 * @return bool Whether the columns were added or already exist.
 */
function gift_upgrade_auth_metrics()
{
    global $_TABLES;
    $table = $_TABLES['gift_stat_daily'];
    $missing = array_fill_keys(gift_auth_metrics(), true);
    $result = DB_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=" . gift_sql($table), 1);
    if ($result === false) {
        return false;
    }
    while ($row = DB_fetchArray($result, false)) {
        unset($missing[$row['COLUMN_NAME']]);
    }
    $alter = array();
    foreach ($missing as $name => $unused) {
        $alter[] = "ADD COLUMN $name BIGINT UNSIGNED NOT NULL DEFAULT 0";
    }
    return !$alter || DB_query("ALTER TABLE $table " . implode(', ', $alter), 1) !== false;
}

/**
 * Add publication access and optional featured image without rewriting existing publications.
 * @return bool Whether all columns exist or were added successfully.
 */
function gift_upgrade_publication_access()
{
    global $_TABLES;
    $table = $_TABLES['gift_publication'];
    $missing = array('access_mode' => "VARCHAR(12) NOT NULL DEFAULT 'inherit'",
        'image_url' => "VARCHAR(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''",
        'image_alt' => "VARCHAR(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''");
    $result = DB_query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME="
        . gift_sql($table), 1);
    if ($result === false) {
        return false;
    }
    while ($row = DB_fetchArray($result, false)) {
        unset($missing[$row['COLUMN_NAME']]);
    }
    $alter = array();
    foreach ($missing as $name => $definition) {
        $alter[] = "ADD COLUMN $name $definition";
    }
    return !$alter || DB_query("ALTER TABLE $table " . implode(', ', $alter), 1) !== false;
}

/**
 * Add native settings and migrate Gift content to full Unicode when requested.
 *
 * Keep 0.5.0 usable during a staggered upgrade; register the new configuration
 * only within the selected site and publish the new version last.
 *
 * @param string $target Target version, 0.5.1 through 0.5.11 (additive configuration and Unicode storage).
 * @return bool True when the native configuration and schema are verified.
 */
function gift_upgrade_051($target = '0.5.1')
{
    global $_TABLES, $_DB_table_prefix;
    if (!in_array($target, array('0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11'), true)) {
        return false;
    }
    if (!plugin_compatible_with_this_version_gift('gift')) {
        return false;
    }
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
    if (in_array($version, array('0.1.0', '0.2.0', '0.3.0', '0.4.0'), true) && !gift_upgrade_050()) {
        return false;
    }
    require_once __DIR__ . '/runtime.php';
    $database = DB_getItem('information_schema.SCHEMATA', 'SCHEMA_NAME', 'SCHEMA_NAME = DATABASE()');
    if (!is_string($database) || $database === '') {
        return false;
    }
    $lock = 'gift-upgrade-' . substr(hash('sha256', $database . '|' . $_DB_table_prefix), 0, 32);
    $result = DB_query("SELECT GET_LOCK('$lock', 5) AS acquired", 1);
    $row = $result ? DB_fetchArray($result, false) : false;
    if (!$row || (int) $row['acquired'] !== 1) {
        return false;
    }
    try {
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if (!in_array($version, array('0.5.0', '0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11'), true)
            || version_compare($version, $target, '>')
            || !gift_schema_columns_present($version) || !plugin_load_configuration_gift('gift')
            || (version_compare($target, '0.5.5', '>=') && !gift_upgrade_unicode())) {
            return false;
        }
        if (in_array($target, array('0.5.9', '0.5.10', '0.5.11'), true) && !gift_upgrade_auth_metrics()) {
            return false;
        }
        if (in_array($target, array('0.5.10', '0.5.11'), true) && !gift_upgrade_publication_access()) {
            return false;
        }
        if (in_array($target, array('0.5.9', '0.5.10', '0.5.11'), true) && !gift_schema_columns_present($target)) {
            return false;
        }
        if ($version !== $target && DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='$target'
                WHERE pi_name='gift' AND pi_version='$version'", 1) === false) {
            return false;
        }
        return DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'") === $target;
    } finally {
        DB_query("SELECT RELEASE_LOCK('$lock')", 1);
    }
}

/** Install the new site-local segment independently of normal Gift delivery.
 * @return bool Whether the verified 0.6.0 schema was registered.
 */
function gift_upgrade_060()
{
    global $_TABLES;
    if (!plugin_compatible_with_this_version_gift('gift')) {
        return false;
    }
    require_once __DIR__ . '/runtime.php';
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
    if ($version !== '0.6.0' && !gift_upgrade_051('0.5.11')) {
        return false;
    }
    $applied = gift_sb_locked(function () {
        global $_TABLES;
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if ($version !== '0.5.11' && $version !== '0.6.0') {
            return false;
        }
        if (DB_query(gift_sb_sql(true), 1) === false || !gift_schema_columns_present('0.6.0')) {
            return false;
        }
        return $version === '0.6.0' || DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='0.6.0'
            WHERE pi_name='gift' AND pi_version='0.5.11'", 1) !== false;
    });
    if (!$applied || DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'") !== '0.6.0') {
        return false;
    }
    if (!gift_sb_batch()) {
        COM_errorLog('Gift: subscriber group pending; verify ownership and privileges before retrying.');
    }
    return true;
}

/** Install expiring email grants without altering subscriber data.
 * @return bool Whether the verified current schema and version are registered.
 */
function gift_upgrade_070()
{
    global $_TABLES;
    require_once __DIR__ . '/runtime.php';
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
    if (!in_array($version, array('0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) && !gift_upgrade_060()) {
        return false;
    }
    return (bool) gift_sb_locked(function () {
        global $_TABLES;
        $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'");
        if (!in_array($version, array('0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) || !gift_schema_columns_present('0.6.2')
            || DB_query(GiftEmail::ddl(),1)===false || !gift_schema_columns_present('0.7.0')) {
            return false;
        }
        return $version === '0.7.0' || DB_query("UPDATE {$_TABLES['plugins']} SET pi_version='0.7.0'
            WHERE pi_name='gift' AND pi_version='$version'", 1) !== false;
    });
}
