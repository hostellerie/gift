<?php
/**
 * Gift 0.7.0 | autoinstall.php
 * Native installer metadata, access mappings, preflight and configuration.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Describe Gift tables and native administrative permissions.
 *
 * @param string $pi_name Plugin identifier from the native installer.
 * @return array Installation metadata for the Gift plugin.
 */
function plugin_autoinstall_gift($pi_name)
{
    return array(
        'info' => array('pi_name' => 'gift', 'pi_display_name' => 'Gift',
            'pi_version' => '0.7.0', 'pi_gl_version' => '2.2.2',
            'pi_homepage' => 'https://github.com/hostellerie/gift'),
        'groups' => array('Gift Admin' => 'Administer Gift campaigns and reporting'),
        'features' => array('gift.admin' => 'Manage Gift campaigns and reporting',
            'config.gift.tab_main' => 'Configure Gift'),
        'mappings' => array('gift.admin' => array('Gift Admin'), 'config.gift.tab_main' => array('Gift Admin')),
        'tables' => array('gift_campaign', 'gift_publication', 'gift_options',
            'gift_visit', 'gift_touch', 'gift_acquisition', 'gift_retrieval', 'gift_return',
            'gift_stat_daily', 'gift_stat_lifecycle', 'gift_stat_meta', 'gift_stat_touch', 'gift_subscriber', 'gift_email'),
    );
}

/**
 * Reject incompatible sites or residual schema before Geeklog starts DDL.
 *
 * @param string $pi_name Plugin identifier from the native installer.
 * @return bool True if versions and database checks permit installation.
 */
function plugin_compatible_with_this_version_gift($pi_name)
{
    global $_DB_dbms, $_DB_table_prefix, $_TABLES;
    if (!defined('VERSION') || !version_compare(VERSION, '2.2.2', '>=')
        || !version_compare(PHP_VERSION, '5.6.40', '>=') || $_DB_dbms !== 'mysql') {
        return false;
    }
    if (DB_count($_TABLES['plugins'], 'pi_name', 'gift') > 0) {
        return true;
    }
    $metadata = plugin_autoinstall_gift('gift');
    $names = array();
    foreach ($metadata['tables'] as $table) {
        $names[] = "'" . DB_escapeString($_DB_table_prefix . $table) . "'";
    }
    $result = DB_query("SELECT COUNT(*) AS residue FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (" . implode(',', $names) . ")", 1);
    $row = $result ? DB_fetchArray($result, false) : false;
    if (!$row || (int) $row['residue'] !== 0
        || DB_count($_TABLES['groups'], 'grp_name', 'Gift Admin') > 0
        || (DB_count($_TABLES['features'], 'ft_name', 'gift.admin') > 0
            || DB_count($_TABLES['features'], 'ft_name', 'config.gift.tab_main') > 0)) {
        COM_errorLog('Gift: existing table or permission data, or the database inventory could not be verified. Back up and inspect the site before retrying.');
        return false;
    }
    return true;
}

/**
 * Seed the unique site-wide default campaign slot.
 *
 * @param string $pi_name Plugin identifier from the native installer.
 * @return bool True if Gift's initial options row was created.
 */
function plugin_postinstall_gift($pi_name)
{
    global $_TABLES;
    DB_query("INSERT INTO {$_TABLES['gift_options']} (id, current_id, measure, retention_days)
        VALUES (1, 0, 0, 90)", 1);
    if (DB_error()) {
        return false;
    }
    require_once __DIR__ . '/runtime.php';
    if (!gift_sb_batch()) {
        COM_errorLog('Gift: subscriber group pending; verify ownership and privileges before retrying.');
    }
    return true;
}

/**
 * Register native settings, transferring legacy values only when absent.
 *
 * @param string $pi_name Plugin identifier from the native installer.
 * @return bool True if the complete configuration group exists.
 */
function plugin_load_configuration_gift($pi_name)
{
    global $_TABLES;
    $c = config::get_instance();
    if ($c->group_exists('gift')) {
        $values = $c->get_config('gift');
        if (is_array($values) && array_key_exists('measure', $values)
            && array_key_exists('retention_days', $values) && array_key_exists('pretty_links', $values) && array_key_exists('public_columns', $values)
            && gift_empty_configuration_ready($values)) {
            return true;
        }
    }
    $res = DB_query("SELECT measure, retention_days FROM {$_TABLES['gift_options']} WHERE id=1", 1);
    $old = $res ? DB_fetchArray($res, false) : null;
    $entries = array(
        array('sg_main', null, 'subgroup', null, 0),
        array('tab_main', null, 'tab', null, 0),
        array('fs_main', null, 'fieldset', null, 0),
        array('measure', empty($old['measure']) ? 0 : 1, 'select', 0, 10),
        array('retention_days', $old ? min(365, max(30, (int) $old['retention_days'])) : 90, 'text', null, 20),
        array('pretty_links', 0, 'select', 0, 30),
        array('public_columns', 1, 'select', 0, 35),
        array('fs_empty', null, 'fieldset', null, 40, 1),
        array('empty_title', '', 'text', null, 50, 1),
        array('empty_message', '', 'text', null, 60, 1),
        array('empty_action_enabled', 1, 'select', 0, 70, 1),
        array('empty_action_label', '', 'text', null, 80, 1),
        array('empty_action_url', '', 'text', null, 90, 1),
    );
    foreach ($entries as $entry) {
        $key = DB_escapeString($entry[0]);
        $existing = DB_query("SELECT name FROM {$_TABLES['conf_values']} WHERE group_name='gift' AND name='$key'", 1);
        if (!$existing) {
            return false;
        }
        if (DB_numRows($existing) === 0) {
            $c->add($entry[0], $entry[1], $entry[2], 0, isset($entry[5]) ? $entry[5] : 0, $entry[3], $entry[4], true, 'gift', 0);
        }
    }
    $c->initConfig();
    $values = $c->get_config('gift');
    return is_array($values) && array_key_exists('measure', $values)
        && array_key_exists('retention_days', $values) && array_key_exists('pretty_links', $values) && array_key_exists('public_columns', $values)
        && gift_empty_configuration_ready($values);
}

/**
 * Check that every new public empty-state setting exists without changing values.
 *
 * @param array $values Native configuration values.
 * @return bool Whether the empty-state settings are installed.
 */
function gift_empty_configuration_ready(array $values)
{
    foreach (array('empty_title', 'empty_message', 'empty_action_enabled', 'empty_action_label', 'empty_action_url') as $key) {
        if (!array_key_exists($key, $values)) {
            return false;
        }
    }
    return true;
}
