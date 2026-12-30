<?php
/**
 * Gift 0.7.0 | subscribers.php
 * Native audience membership and optional email preference boundary.
 * Copyright attribution and distribution licence are not declared.
 * @package Gift
 */
if (!defined('VERSION')) {
    die('Geeklog bootstrap required');
}

/** Site-scoped audience table (UID 0 stores migration state).
 * @param bool $retry Reuse a table from an interrupted native upgrade.
 * @return string Native MySQL DDL.
 */
function gift_sb_sql($retry)
{
    global $_TABLES;
    return 'CREATE TABLE ' . ($retry ? 'IF NOT EXISTS ' : '') . $_TABLES['gift_subscriber'] . " (
        uid INT UNSIGNED PRIMARY KEY, excluded TINYINT UNSIGNED NOT NULL DEFAULT 0,
        email_hold TINYINT UNSIGNED NOT NULL DEFAULT 0, group_id INT UNSIGNED NOT NULL DEFAULT 0,
        marker CHAR(32) NOT NULL DEFAULT '', cursor_uid INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4";
}

/** Check the currently selected site's native upgrade status.
 * @return bool Whether the subscriber feature is enabled.
 */
function gift_sb_ready()
{
    global $_TABLES;
    return gift_enabled() && in_array(DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'"), array('0.6.0', '0.6.1', '0.6.2', '0.7.0'), true);
}

/** Serialize Gift assignment changes, including legacy MyISAM Core tables.
 * @param callable $work Bounded site-scoped mutation.
 * @return mixed Result, or false when locking fails.
 */
function gift_sb_locked($work)
{
    global $_DB_name, $_TABLES;
    $lock = 'gift-segment-' . substr(hash('sha256', $_DB_name . '|' . $_TABLES['groups']), 0, 32);
    $row = gift_row("SELECT GET_LOCK('$lock',2) AS acquired");
    if (!$row || (int) $row['acquired'] !== 1) {
        return false;
    }
    try {
        return $work();
    } finally {
        DB_query("SELECT RELEASE_LOCK('$lock')", 1);
    }
}

/** Resolve the owned native group, without taking over a same-name group.
 * @param bool $create Allow installer or scheduler to initialize the group.
 * @param bool $uninstall Permit ownership check when plugin is disabled.
 * @return array|null Verified group and opaque installation identity.
 */
function gift_sb_group($create = false, $uninstall = false)
{
    global $_TABLES;
    if (!$create && !$uninstall && !gift_sb_ready()) {
        return null;
    }
    $table = $_TABLES['gift_subscriber'];
    $state = gift_row("SELECT group_id,marker,cursor_uid FROM $table WHERE uid=0");
    if (!$state && $create) {
        if (function_exists('SEC_randomBytes')) {
            // A persistent non-secret site identity, not an authentication token.
            $bytes = SEC_randomBytes(16);
        } else {
            $strong = false;
            $bytes = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes(16, $strong) : false;
            if (!$strong) {
                $bytes = false;
            }
        }
        if (!is_string($bytes) || strlen($bytes) !== 16) {
            return null;
        }
        $marker = bin2hex($bytes);
        if (DB_query("INSERT INTO $table (uid,marker) VALUES (0,'$marker')", 1) === false) {
            return null;
        }
        $state = array('group_id' => 0, 'marker' => $marker, 'cursor_uid' => 0);
    }
    if (!$state || !preg_match('/\A[a-f0-9]{32}\z/D', $state['marker'])) {
        return null;
    }
    $label = 'Gift audience only; no privileges. [gift:' . $state['marker'] . ']';
    $groups = $_TABLES['groups'];
    $query = "SELECT grp_id,grp_descr,grp_gl_core,grp_default FROM $groups WHERE grp_name='Gift Subscribers'";
    $row = gift_row($query);
    $gid = (int) $state['group_id'];
    // Native auto-assign is deliberately off: it cannot apply Gift exclusions.
    if (!$row && $create && !$gid) {
        if (DB_query("INSERT INTO $groups (grp_name,grp_descr,grp_gl_core,grp_default)
            VALUES ('Gift Subscribers'," . gift_sql($label) . ",0,0)", 1) === false) {
            return null;
        }
        $row = gift_row($query);
    }
    if (!$row || $row['grp_descr'] !== $label || (int) $row['grp_gl_core'] || (int) $row['grp_default']
        || ($gid && $gid !== (int) $row['grp_id'])) {
        return null;
    }
    $verified = (int) $row['grp_id'];
    $rights = gift_row("SELECT
        EXISTS(SELECT 1 FROM {$_TABLES['access']} WHERE acc_grp_id=$verified) AS has_grants,
        EXISTS(SELECT 1 FROM {$_TABLES['group_assignments']} WHERE ug_grp_id=$verified
         OR (ug_main_grp_id=$verified AND ug_grp_id IS NOT NULL)) AS inherited");
    if (!$rights || (int) $rights['has_grants'] || (int) $rights['inherited']) {
        return null;
    }
    if (!$gid) {
        if (!$create || DB_query("UPDATE $table SET group_id=$verified WHERE uid=0 AND group_id=0", 1) === false) {
            return null;
        }
        $state['group_id'] = $verified;
    }
    return $state;
}

/** Apply direct Core group membership only to active, non-excluded native users.
 * @param int $gid Verified privilege-free native group ID.
 * @param int $after Exclusive lower bound.
 * @param int $last Inclusive upper bound.
 * @return bool Whether reconciliation succeeded.
 */
function gift_sb_reconcile($gid, $after, $last)
{
    global $_TABLES;
    $gid = (int) $gid;
    $after = max(1, (int) $after);
    $last = (int) $last;
    $active = (int) USER_ACCOUNT_ACTIVE;
    $users = $_TABLES['users'];
    $assign = $_TABLES['group_assignments'];
    $pref = $_TABLES['gift_subscriber'];
    return DB_query("DELETE a FROM $assign a LEFT JOIN $users u ON u.uid=a.ug_uid
        LEFT JOIN $pref p ON p.uid=a.ug_uid
        WHERE a.ug_main_grp_id=$gid AND a.ug_grp_id IS NULL AND a.ug_uid>$after AND a.ug_uid<=$last
            AND (u.uid IS NULL OR u.status<>$active OR COALESCE(p.excluded,0)=1)", 1) !== false
        && DB_query("INSERT INTO $assign (ug_main_grp_id,ug_uid)
        SELECT $gid,u.uid FROM $users u LEFT JOIN $pref p ON p.uid=u.uid
        WHERE u.uid>$after AND u.uid<=$last AND u.status=$active AND COALESCE(p.excluded,0)=0
            AND NOT EXISTS (SELECT 1 FROM $assign a WHERE a.ug_main_grp_id=$gid AND a.ug_uid=u.uid)", 1) !== false;
}

/** Create/resume the group and seed a bounded page; scheduler revisits previous ranges.
 * @return bool Whether group and migration cursor could be verified.
 */
function gift_sb_batch()
{
    return (bool) gift_sb_locked(function () {
        global $_TABLES;
        $group = gift_sb_group(true);
        if (!$group) {
            return false;
        }
        $cursor = max(1, (int) $group['cursor_uid']);
        $end = gift_row("SELECT MAX(page.uid) AS last_uid FROM
            (SELECT uid FROM {$_TABLES['users']} WHERE uid>$cursor ORDER BY uid LIMIT 250) page");
        if (!$end) {
            return false;
        }
        $last = (int) $end['last_uid'];
        return (!$last || gift_sb_reconcile($group['group_id'], $cursor, $last))
            && DB_query("UPDATE {$_TABLES['gift_subscriber']} SET cursor_uid=$last WHERE uid=0", 1) !== false;
    });
}

/** Reconcile one account on a native lifecycle callback without losing refusals.
 * @param int $uid Geeklog user ID.
 * @return void
 */
function gift_sb_sync($uid)
{
    if ($uid <= 1 || !gift_sb_ready()) {
        return;
    }
    gift_sb_locked(function () use ($uid) {
        $group = gift_sb_group();
        return $group ? gift_sb_reconcile($group['group_id'], $uid - 1, $uid) : false;
    });
}

/** Purge private Gift preference when Core deletes the account.
 * @param int $uid Deleted account.
 * @return void
 */
function gift_sb_forget($uid)
{
    if ($uid > 1 && gift_sb_ready()) {
        gift_sb_locked(function () use ($uid) {
            global $_TABLES;
            return DB_query("DELETE FROM {$_TABLES['gift_subscriber']} WHERE uid=" . (int) $uid, 1);
        });
    }
}

/** Read active-account audience state, not consent.
 * @param int $uid Native user ID.
 * @return array|null Explicit status or null when unavailable.
 */
function gift_sb_status($uid)
{
    global $_TABLES;
    $uid = (int) $uid;
    $group = $uid > 1 ? gift_sb_group() : null;
    if (!$group) {
        return null;
    }
    $gid = (int) $group['group_id'];
    $active = (int) USER_ACCOUNT_ACTIVE;
    $row = gift_row("SELECT COALESCE(p.excluded,0) AS excluded,COALESCE(p.email_hold,0) AS email_hold,
        EXISTS(SELECT 1 FROM {$_TABLES['group_assignments']} a
            WHERE a.ug_main_grp_id=$gid AND a.ug_uid=u.uid AND a.ug_grp_id IS NULL) AS assigned
        FROM {$_TABLES['users']} u LEFT JOIN {$_TABLES['gift_subscriber']} p ON p.uid=u.uid
        WHERE u.uid=$uid AND u.status=$active");
    return !$row ? null : array('segment_member' => !(int) $row['excluded'] && (bool) $row['assigned'],
        'segment_enabled' => !(int) $row['excluded'], 'email_held' => (bool) $row['email_hold']);
}

/** List bounded potential recipient IDs, never email or authorization.
 * @param int $after Exclusive UID cursor.
 * @param int $limit Maximum requested page size.
 * @return array|null IDs and next cursor, or null.
 */
function gift_sb_candidates($after, $limit)
{
    global $_TABLES;
    $group = gift_sb_group();
    if (!$group) {
        return null;
    }
    $gid = (int) $group['group_id'];
    $active = (int) USER_ACCOUNT_ACTIVE;
    $after = max(1, (int) $after);
    $limit = min(100, max(1, (int) $limit));
    $fetch = $limit + 1;
    $query = DB_query("SELECT u.uid FROM {$_TABLES['users']} u
        LEFT JOIN {$_TABLES['gift_subscriber']} p ON p.uid=u.uid
        WHERE u.uid>$after AND u.status=$active AND COALESCE(p.excluded,0)=0 AND COALESCE(p.email_hold,0)=0
            AND EXISTS (SELECT 1 FROM {$_TABLES['group_assignments']} a
                WHERE a.ug_main_grp_id=$gid AND a.ug_uid=u.uid AND a.ug_grp_id IS NULL)
        ORDER BY u.uid LIMIT $fetch", 1);
    if (!$query) {
        return null;
    }
    $ids = array();
    while ($row = DB_fetchArray($query, false)) {
        $ids[] = (int) $row['uid'];
    }
    $next = null;
    if (count($ids) > $limit) {
        array_pop($ids);
        $next = end($ids);
    }
    return array('member_ids' => $ids, 'next_after' => $next);
}

/** Read the publicly selected active campaign with a stable event identity.
 * @return array|null Minimal public campaign fields; null when no current gift.
 */
function gift_sb_campaign()
{
    $group = gift_sb_group();
    $options = $group ? gift_options() : null;
    $campaign = $options ? gift_campaign($options['current_id']) : null;
    if (!$campaign || gift_campaign_state($campaign, time()) !== 'active') {
        return null;
    }
    require_once __DIR__ . '/auth.php';
    $id = (int) $campaign['id'];
    return array('campaign_id' => $id, 'event_id' => 'gift:' . $group['marker'] . ':' . $id,
        'title' => $campaign['title'], 'url' => gift_url(),
        'starts_at' => $campaign['starts_at'] === null ? null : (int) $campaign['starts_at'],
        'ends_at' => $campaign['ends_at'] === null ? null : (int) $campaign['ends_at']);
}

/** Call an optional Hello v1 in-process communication preference provider.
 * @param string $action get or set.
 * @param int $uid Current authenticated member.
 * @param bool|null $allowed Explicit preference for set requests.
 * @return array|null Explicit category result or null if provider unavailable.
 */
function gift_sb_provider($action, $uid, $allowed = null)
{
    global $_PLUGINS;
    if (!is_array($_PLUGINS) || !in_array('hello', $_PLUGINS, true)
        || !function_exists('hello_gift_preferences_v1')) {
        return null;
    }
    try {
        $result = hello_gift_preferences_v1(array('version' => 1, 'action' => $action,
            'member_id' => $uid, 'category' => 'gift', 'subscribed' => $allowed));
    } catch (Exception $e) {
        return null;
    } catch (Throwable $e) {
        // PHP 7+ engine errors; PHP 5.6 can still parse the class name.
        return null;
    }
    return is_array($result) && array_key_exists('subscribed', $result)
        && (is_bool($result['subscribed']) || ($action === 'get' && $result['subscribed'] === null)) ? $result : null;
}

/** Validate the presentation's requested preference action.
 * @param mixed $action Submitted action name.
 * @param mixed $context Submitted fixed form context.
 * @return bool Whether the action belongs to that form.
 */
function gift_sb_form_action_allowed($action, $context)
{
    return ($context === 'gift' && in_array($action, array('subscribe', 'unsubscribe'), true))
        || ($context === 'account' && in_array($action, array('join', 'leave', 'subscribe', 'unsubscribe'), true));
}

/** Apply explicit current-member input; group rejoin does not reinstate old consent.
 * @param string $action join, leave, subscribe or unsubscribe.
 * @param int $uid Verified active member and Core request token owner.
 * @return bool Whether the action could be applied.
 */
function gift_sb_update($action, $uid)
{
    if (!in_array($action, array('join', 'leave', 'subscribe', 'unsubscribe'), true)
        || $uid <= 1 || $uid !== gift_active_member() || !gift_sb_ready()) {
        return false;
    }
    if ($action === 'subscribe' && gift_sb_provider('get', $uid) === null) {
        return false;
    }
    return (bool) gift_sb_locked(function () use ($action, $uid) {
        global $_TABLES;
        $group = gift_sb_group();
        if (!$group || $uid !== gift_active_member()) {
            return false;
        }
        $table = $_TABLES['gift_subscriber'];
        if ($action === 'subscribe') {
            $out = gift_sb_provider('set', $uid, true);
            $readback = $out && $out['subscribed'] === true ? gift_sb_provider('get', $uid) : null;
            if (!$readback || $readback['subscribed'] !== true || DB_query("INSERT INTO $table (uid,excluded,email_hold) VALUES ($uid,0,0)
                ON DUPLICATE KEY UPDATE excluded=0,email_hold=0", 1) === false) {
                return false;
            }
        } elseif ($action === 'leave' || $action === 'unsubscribe') {
            // Fail closed even if the provider disappears before processing the withdrawal.
            if (!gift_sb_withdraw_locked($uid, $group)) {
                return false;
            }
            gift_sb_provider('set', $uid, false);
            return true;
        } elseif (DB_query("UPDATE $table SET excluded=0 WHERE uid=$uid", 1) === false) {
            return false;
        }
        return gift_sb_reconcile($group['group_id'], $uid - 1, $uid);
    });
}

/** Persist a withdrawal and remove the native assignment under the site lock.
 * @param int $uid Verified site account ID.
 * @param array $group Verified owned group.
 * @return bool Whether the local segment was withdrawn.
 */
function gift_sb_withdraw_locked($uid, array $group)
{
    global $_TABLES;
    $uid = (int) $uid;
    $table = $_TABLES['gift_subscriber'];
    return DB_query("INSERT INTO $table (uid,excluded,email_hold)
        SELECT uid,1,1 FROM {$_TABLES['users']} WHERE uid=$uid AND uid>1
        ON DUPLICATE KEY UPDATE excluded=1,email_hold=1", 1) !== false
        && gift_sb_reconcile($group['group_id'], $uid - 1, $uid);
}

/** Accept Hello's already validated dedicated withdrawal in trusted same-site PHP.
 * @param int $uid Native account, possibly inactive.
 * @return bool Whether a trusted local provider and known account were verified.
 */
function gift_sb_provider_withdraw($uid)
{
    global $_PLUGINS, $_TABLES;
    $uid = (int) $uid;
    if ($uid <= 1 || !gift_sb_ready() || !is_array($_PLUGINS) || !in_array('hello', $_PLUGINS, true)
        || !function_exists('hello_gift_preferences_v1')) {
        return false;
    }
    return (bool) gift_sb_locked(function () use ($uid) {
        global $_TABLES;
        $group = gift_sb_group();
        $valid = gift_row("SELECT uid FROM {$_TABLES['users']} WHERE uid=$uid");
        return $group && $valid && gift_sb_withdraw_locked($uid, $group);
    });
}

/** Read aggregate synchronization progress without changing preferences.
 * @return array|null Aggregate active, eligible and integrated account counts.
 */
function gift_sb_progress()
{
    global $_TABLES;
    $group = gift_sb_group();
    if (!$group) {
        return null;
    }
    $gid = (int) $group['group_id'];
    $active = (int) USER_ACCOUNT_ACTIVE;
    return gift_row("SELECT COUNT(*) AS total,
        COALESCE(SUM(u.status=$active AND COALESCE(p.excluded,0)=0),0) AS eligible,
        COALESCE(SUM(u.status=$active AND COALESCE(p.excluded,0)=0 AND
            EXISTS(SELECT 1 FROM {$_TABLES['group_assignments']} a
                WHERE a.ug_main_grp_id=$gid AND a.ug_uid=u.uid AND a.ug_grp_id IS NULL)),0) AS integrated
        FROM {$_TABLES['users']} u LEFT JOIN {$_TABLES['gift_subscriber']} p ON p.uid=u.uid
        WHERE u.uid>1");
}
