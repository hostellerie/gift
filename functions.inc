<?php
/**
 * Gift 0.7.0 | functions.inc
 * Native Geeklog callbacks and per-installation table registration.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

if (!defined('VERSION')) {
    die('Geeklog bootstrap required');
}
require_once __DIR__ . '/autoinstall.php';
require_once __DIR__ . '/config_language.php';

global $_TABLES, $_DB_table_prefix;
foreach (plugin_autoinstall_gift('gift')['tables'] as $gift_table) {
    $_TABLES[$gift_table] = $_DB_table_prefix . $gift_table;
}
unset($gift_table);

/**
 * Return the package version for the native plugin editor.
 *
 * @return string Current Gift code version.
 */
function plugin_chkVersion_gift()
{
    $metadata = plugin_autoinstall_gift('gift');
    return $metadata['info']['pi_version'];
}

/**
 * Upgrade only the selected installation, never sibling sites on shared code.
 *
 * @return bool Whether the installation is now on the current schema.
 */
function plugin_upgrade_gift()
{
    require_once __DIR__ . '/upgrade.php';
    return gift_upgrade_070();
}

/**
 * Give Geeklog its native schema and permissions uninstall list.
 *
 * @return array Owned items; private resource files are deliberately preserved.
 */
function plugin_autouninstall_gift()
{
    $metadata = plugin_autoinstall_gift('gift');
    global $_TABLES;
    $groups = array_keys($metadata['groups']);
    require_once __DIR__ . '/runtime.php';
    if (in_array(DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'"), array('0.6.0', '0.6.1', '0.6.2', '0.7.0'), true)
        && gift_schema_columns_present('0.6.0') && gift_sb_group(false, true)) {
        $groups[] = 'Gift Subscribers';
    }
    return array('tables' => $metadata['tables'], 'groups' => $groups,
        'features' => array_keys($metadata['features']), 'php_blocks' => array(), 'vars' => array());
}

/**
 * Add the campaign editor to the native Admin menu only for authorized users.
 *
 * @return array Native menu descriptor, or an empty array if not permitted.
 */
function plugin_getadminoption_gift()
{
    global $_CONF;
    return SEC_hasRights('gift.admin')
        ? array('Gift', $_CONF['site_admin_url'] . '/plugins/gift/index.php', '')
        : array();
}

/**
 * Discover Gift in Geeklog Command & Control with its regular admin permission.
 *
 * @return array|false Native label, administration URL and icon URL, or false when unauthorized.
 */
function plugin_cclabel_gift()
{
    global $_CONF;
    if (!SEC_hasRights('gift.admin')) {
        return false;
    }
    $admin = $_CONF['site_admin_url'] . '/plugins/gift/';
    return array('Gift', $admin . 'index.php', $admin . 'gift-admin.svg');
}

/**
 * Provide translated inline help for the native Gift settings.
 *
 * @param string $id Native Configuration field identifier.
 * @return string Localized tooltip text, or empty for an unknown setting.
 */
function plugin_getconfigtooltip_gift($id)
{
    if (!in_array($id, array('measure', 'retention_days', 'pretty_links', 'public_columns', 'empty_title', 'empty_message',
        'empty_action_enabled', 'empty_action_label', 'empty_action_url'), true)) {
        return '';
    }
    require_once __DIR__ . '/runtime.php';
    $strings = gift_strings();
    return gift_config_text($strings['config_tooltip_' . $id]);
}

/**
 * Capture an eligible anonymous signup and its delivery return state.
 *
 * @param int $uid Geeklog UID allocated by the native signup.
 * @return void
 */
function plugin_user_create_gift($uid)
{
    require_once __DIR__ . '/runtime.php';
    if (gift_enabled()) {
        require_once __DIR__ . '/auth.php';
        gift_sb_sync((int) $uid);
        gift_capture_registration((int) $uid);
        gift_auth_capture_registration((int) $uid);
    }
}

/**
 * Observe a native account transition without implying a first sign-in.
 *
 * @param int $uid Updated Geeklog account UID.
 * @return void
 */
function plugin_user_changed_gift($uid)
{
    require_once __DIR__ . '/runtime.php';
    gift_sb_sync((int) $uid);
    gift_confirm_registration((int) $uid);
}

/**
 * Observe activation and first active native login, then resume the gift flow.
 *
 * @param int $uid Authenticated Geeklog account UID.
 * @return void
 */
function plugin_user_login_gift($uid)
{
    require_once __DIR__ . '/runtime.php';
    if (gift_enabled()) {
        require_once __DIR__ . '/auth.php';
        $uid = (int) $uid;
        gift_sb_sync($uid);
        gift_record_first_login($uid);
        gift_auth_mark_login($uid);
    }
}

/**
 * Resume a Gift-initiated browser flow only on the allowed Core landing routes.
 *
 * @return string No header markup; the continuation may issue a local redirect.
 */
function plugin_getheadercode_gift()
{
    require_once __DIR__ . '/runtime.php';
    if (gift_enabled()) {
        require_once __DIR__ . '/auth.php';
        gift_auth_handle_landing();
    }
    return '';
}

/** Render Gift audience and optional email preferences in native account settings.
 * @param int $uid Account being edited by Geeklog.
 * @return string Preferences for the current active member only.
 */
function plugin_profileblocksedit_gift($uid)
{
    require_once __DIR__ . '/runtime.php';
    if (!gift_enabled() || (int) $uid < 2 || (int) $uid !== gift_active_member()) {
        return '';
    }
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/public-presentation.php';
    return gift_account_preferences_panel((int) $uid, gift_url());
}

/**
 * Remove account-linked data but retain non-identifying statistical totals.
 *
 * @param int $uid UID Geeklog is deleting.
 * @return void
 */
function plugin_user_delete_gift($uid)
{
    global $_TABLES;
    require_once __DIR__ . '/runtime.php';
    $uid = (int) $uid;
    if ($uid <= 1 || !gift_enabled()) {
        return;
    }
    DB_query("DELETE FROM {$_TABLES['gift_acquisition']} WHERE uid = $uid", 1);
    DB_query("DELETE FROM {$_TABLES['gift_retrieval']} WHERE uid = $uid", 1);
    DB_query("DELETE FROM {$_TABLES['gift_return']} WHERE uid = $uid", 1);
    gift_stats_forget($uid);
    gift_sb_forget($uid);
    if ($uid>1 && GiftEmail::ready()) {
        DB_query("DELETE FROM {$_TABLES['gift_email']} WHERE uid=".(int)$uid,1);
    }
}

/**
 * Apply retention and observe newly active signups on the native cron schedule.
 *
 * @return void
 */
function plugin_runScheduledTask_gift()
{
    require_once __DIR__ . '/runtime.php';
    if (GiftEmail::ready()) { GiftEmail::prune(); }
    if (gift_sb_ready()) {
        gift_sb_batch();
    }
    $options = gift_options();
    if ($options && gift_schema_has_030()) {
        gift_prune($options, time());
    } elseif ($options) {
        require_once __DIR__ . '/auth.php';
        gift_auth_prune();
    }
}

/** Private in-process interoperability contract; never register as a web service.
 * @param array $request Version and action; optional keyset pagination.
 * @return array|null Application result, or null when unsupported/unavailable.
 */
function gift_subscriptions_v1(array $request)
{
    require_once __DIR__ . '/runtime.php';
    if (!isset($request['version'], $request['action']) || $request['version'] !== 1) {
        return null;
    }
    if ($request['action'] === 'active_public_campaign') {
        return gift_sb_campaign();
    }
    if ($request['action'] === 'candidate_member_ids') {
        return gift_sb_candidates(isset($request['after']) ? $request['after'] : 1,
            isset($request['limit']) ? $request['limit'] : 100);
    }
    if ($request['action'] === 'record_email_withdrawal' && isset($request['member_id'])
        && is_int($request['member_id'])) {
        return array('applied' => gift_sb_provider_withdraw($request['member_id']));
    }
    $uid = gift_active_member();
    if (!$uid) {
        return null;
    }
    if ($request['action'] === 'get_segment_membership') {
        return gift_sb_status($uid);
    }
    if ($request['action'] === 'set_segment_membership' && isset($request['member'])
        && is_bool($request['member']) && isset($_SERVER['REQUEST_METHOD'])
        && $_SERVER['REQUEST_METHOD'] === 'POST' && SEC_checkToken()) {
        return array('applied' => gift_sb_update($request['member'] ? 'join' : 'leave', $uid));
    }
    return null;
}
