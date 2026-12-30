<?php
/**
 * Gift 0.7.0 | tests/schema-status.php
 * Check runtime compatibility and schema scope with a metadata-only DB stub.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

define('VERSION', '2.2.3b2');
require_once dirname(__DIR__) . '/autoinstall.php';
require_once dirname(__DIR__) . '/runtime.php';

/**
 * Return the selected test installation's registered version.
 *
 * @param string $table Site-prefixed plugin table.
 * @param string $column Column requested by the application.
 * @param string $where Requested Gift row restriction.
 * @return string The fixed fixture version.
 */
function DB_getItem($table, $column, $where)
{
    return $GLOBALS['fixture_versions'][$table];
}

/**
 * Escape known test table names without needing a database connection.
 *
 * @param string $value Text to quote in the runtime metadata query.
 * @return string Escaped text.
 */
function DB_escapeString($value)
{
    return str_replace("'", "''", $value);
}

/**
 * Emulate column introspection and reject non-metadata queries.
 *
 * @param string $sql Metadata SQL to inspect.
 * @param int $quiet Core quiet-error flag.
 * @return array Single result with the fixture's actual column count.
 */
function DB_query($sql, $quiet)
{
    global $_TABLES;
    if (strpos($sql, 'information_schema.COLUMNS') === false) {
        throw new RuntimeException('Unexpected runtime write or table read: ' . $sql);
    }
    ++$GLOBALS['fixture_schema_queries'];
    foreach ($GLOBALS['fixture_prefixes'] as $prefix) {
        if (strpos($_TABLES['plugins'], $prefix) === 0 || strpos($sql, "'" . $prefix . "gift_") === false) {
            continue;
        }
        throw new RuntimeException('Metadata query crossed site scope: ' . $prefix);
    }
    if (strpos($sql, "COLUMN_NAME='presentation") !== false) {
        return array('field_type' => 'text',
            'nullable' => strpos($_TABLES['plugins'], 'malformed_') === 0 ? 'NO' : 'YES');
    }
    preg_match_all('/COLUMN_NAME IN \(([^)]*)\)/', $sql, $groups);
    $count = 0;
    foreach ($groups[1] as $group) {
        $count += count(explode(',', $group));
    }
    if (strpos($_TABLES['plugins'], 'incomplete_') === 0) {
        --$count;
    }
    return array('found' => $count);
}

/**
 * Return the metadata row from the stub.
 *
 * @param array $result Stub result row.
 * @param bool $both Whether both numeric and associative keys were requested.
 * @return array Fixture result.
 */
function DB_fetchArray($result, $both)
{
    return $result;
}

/**
 * Configure one test site's Core context and check its runtime decisions.
 *
 * @param string $prefix Test site table prefix.
 * @param string $version Version currently registered in the plugin table.
 * @param string $expected Expected readiness state.
 * @return void Throws if the runtime decision is inconsistent.
 */
function gift_check_schema($prefix, $version, $expected)
{
    global $_DB_dbms, $_DB_name, $_TABLES, $_CONF, $_PLUGINS;
    $_DB_dbms = 'mysql';
    $_DB_name = 'test_shared';
    $_PLUGINS = array('gift');
    $_CONF = array('site_url' => 'http://localhost/' . $prefix);
    $_TABLES = array('plugins' => $prefix . 'plugins');
    foreach (plugin_autoinstall_gift('gift')['tables'] as $table) {
        $_TABLES[$table] = $prefix . $table;
    }
    $GLOBALS['fixture_versions'][$_TABLES['plugins']] = $version;
    $before = $GLOBALS['fixture_schema_queries'];
    if (gift_schema_state() !== $expected || gift_enabled() !== ($expected !== 'unavailable')
        || gift_schema_has_059() !== (in_array($version, array('0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) && $expected === 'current')
        || gift_schema_has_0510() !== (in_array($version, array('0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) && $expected === 'current')
        || gift_schema_has_030() !== in_array($expected, array('current', 'legacy_040', 'legacy_030'), true)
        || gift_measures(array('measure' => 1)) !== in_array($expected, array('current', 'legacy_040', 'legacy_030'), true)
        || gift_presentation_sql_available() !== in_array($expected, array('current', 'legacy_040'), true)
        || gift_presentation_rich_available() !== ($expected === 'current')
        || gift_presentation(array('presentation' => '{"design":"marketing"}',
            'presentation_v050' => '{"guest_content":"New"}'))['design']
            !== (in_array($expected, array('current', 'legacy_040'), true) ? 'marketing' : 'minimal')
        || gift_presentation(array('presentation_v050' => '{"guest_content":"New"}'))['guest_content']
            !== ($expected === 'current' ? 'New' : null)) {
        throw new RuntimeException('Unexpected Gift result for ' . $prefix . $version);
    }
    $used = $GLOBALS['fixture_schema_queries'] - $before;
    $countExpected = in_array($version, array('0.5.0', '0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) ? ($expected === 'unavailable' ? 2 : 3)
        : ($version === '0.4.0' ? 2 : (in_array($version, array('0.2.0', '0.3.0'), true) ? 1 : 0));
    if ($used !== $countExpected) {
        throw new RuntimeException('Unexpected/repeated metadata check for ' . $version);
    }
}

$GLOBALS['fixture_schema_queries'] = 0;
$GLOBALS['fixture_prefixes'] = array('current_', 'current51_', 'current52_', 'current53_', 'current54_', 'current55_', 'current56_', 'current57_', 'legacy040_', 'alpha_', 'bravo_', 'incomplete_', 'malformed_', 'ahead_', 'old_');
gift_check_schema('current_', '0.5.0', 'current');
gift_check_schema('current51_', '0.5.1', 'current');
gift_check_schema('current52_', '0.5.2', 'current');
gift_check_schema('current53_', '0.5.3', 'current');
gift_check_schema('current54_', '0.5.4', 'current');
gift_check_schema('current55_', '0.5.5', 'current');
gift_check_schema('current56_', '0.5.6', 'current');
gift_check_schema('current57_', '0.5.7', 'current');
gift_check_schema('current58_', '0.5.8', 'current');
gift_check_schema('current59_', '0.5.9', 'current');
gift_check_schema('current510_', '0.5.10', 'current');
gift_check_schema('current511_', '0.5.11', 'current');
gift_check_schema('legacy040_', '0.4.0', 'legacy_040');
gift_check_schema('alpha_', '0.3.0', 'legacy_030');
gift_check_schema('bravo_', '0.2.0', 'legacy');
gift_check_schema('incomplete_', '0.3.0', 'unavailable');
gift_check_schema('malformed_', '0.5.0', 'unavailable');
gift_check_schema('fresh_060_', '0.6.0', 'current');
gift_check_schema('fresh_061_', '0.6.1', 'current');
gift_check_schema('fresh_062_', '0.6.2', 'current');
gift_check_schema('fresh_070_', '0.7.0', 'current');
// The admin calls this independent charset check without a version argument.
set_error_handler(function ($severity, $message) {
    throw new RuntimeException($message);
}, E_WARNING | E_NOTICE);
try {
    if (!gift_unicode_storage_ready(true) || !gift_unicode_storage_ready()) {
        throw new RuntimeException('Administration charset check failed');
    }
} finally {
    restore_error_handler();
}
gift_check_schema('ahead_', '0.8.0', 'unavailable');
gift_check_schema('old_', '0.1.0', 'unavailable');
echo "Gift schema and site scope checks passed.\n";
