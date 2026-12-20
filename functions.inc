<?php
/** Native Geeklog lifecycle hooks for Gift. @package Gift */

if (!defined('VERSION')) {
    die('Geeklog bootstrap required');
}
require_once __DIR__ . '/autoinstall.php';

global $_TABLES, $_DB_table_prefix;
foreach (plugin_autoinstall_gift('gift')['tables'] as $gift_table) {
    $_TABLES[$gift_table] = $_DB_table_prefix . $gift_table;
}
unset($gift_table);

/** Return the package version for the native plugin editor. */
function plugin_chkVersion_gift()
{
    $metadata = plugin_autoinstall_gift('gift');
    return $metadata['info']['pi_version'];
}

/** Report nothing to migrate for a matching version; reject unknown schema paths. */
function plugin_upgrade_gift()
{
    global $_TABLES;
    return DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name = 'gift'") === plugin_chkVersion_gift();
}

/** Let Geeklog remove the owned schema and ACL; site-managed resource files remain. */
function plugin_autouninstall_gift()
{
    $metadata = plugin_autoinstall_gift('gift');
    return array('tables' => $metadata['tables'], 'groups' => array_keys($metadata['groups']),
        'features' => array_keys($metadata['features']), 'php_blocks' => array(), 'vars' => array());
}

/** Add the campaign editor to the native Admin menu for authorized users. */
function plugin_getadminoption_gift()
{
    global $_CONF;
    return SEC_hasRights('gift.admin')
        ? array('Gift', $_CONF['site_admin_url'] . '/plugins/gift/index.php', '')
        : array();
}

/** Capture the eligible source at native account creation, before confirmation. */
function plugin_user_create_gift($uid)
{
    require_once __DIR__ . '/runtime.php';
    gift_capture_registration((int) $uid);
}

/** Finalize pending registration only on an active native account's authenticated login. */
function plugin_user_login_gift($uid)
{
    require_once __DIR__ . '/runtime.php';
    gift_confirm_registration((int) $uid);
}

/** Remove directly linked measurement records when Geeklog removes an account. */
function plugin_user_delete_gift($uid)
{
    global $_TABLES;
    $uid = (int) $uid;
    DB_query("DELETE FROM {$_TABLES['gift_acquisition']} WHERE uid = $uid", 1);
    DB_query("DELETE FROM {$_TABLES['gift_retrieval']} WHERE uid = $uid", 1);
}

/** Apply retention through the native scheduled callback, without a new daemon. */
function plugin_runScheduledTask_gift()
{
    require_once __DIR__ . '/runtime.php';
    $options = gift_options();
    if ($options) {
        gift_prune($options, time());
    }
}
