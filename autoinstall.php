<?php
/** Gift installation metadata and compatibility hooks. @package Gift */

/** Describe the tables and native administrative permissions. */
function plugin_autoinstall_gift($pi_name)
{
    return array(
        'info' => array('pi_name' => 'gift', 'pi_display_name' => 'Gift',
            'pi_version' => '0.1.0', 'pi_gl_version' => '2.2.2',
            'pi_homepage' => 'https://github.com/hostellerie/gift'),
        'groups' => array('Gift Admin' => 'Administer Gift campaigns and reporting'),
        'features' => array('gift.admin' => 'Manage Gift campaigns and reporting'),
        'mappings' => array('gift.admin' => array('Gift Admin')),
        'tables' => array('gift_campaign', 'gift_publication', 'gift_options',
            'gift_visit', 'gift_touch', 'gift_acquisition', 'gift_retrieval'),
    );
}

/** Reject incompatible cores and unowned residual schema before Geeklog starts DDL. */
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
        || DB_count($_TABLES['features'], 'ft_name', 'gift.admin') > 0) {
        COM_errorLog('Gift: existing table or permission data, or the database inventory could not be verified. Back up and inspect the site before retrying.');
        return false;
    }
    return true;
}

/** Seed the unique site-wide default slot without enabling measurement. */
function plugin_postinstall_gift($pi_name)
{
    global $_TABLES;
    DB_query("INSERT INTO {$_TABLES['gift_options']} (id, current_id, measure, retention_days)
        VALUES (1, 0, 0, 90)", 1);
    return !DB_error();
}
