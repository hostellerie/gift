<?php
/** Gift runtime services; entered only after Geeklog bootstrap. @package Gift */
if (!defined('VERSION')) {
    die('Geeklog bootstrap required');
}
require_once __DIR__ . '/domain.php';

/** Fail closed when disabled or not installed. */
function gift_enabled()
{
    global $_PLUGINS;
    return is_array($_PLUGINS) && in_array('gift', $_PLUGINS, true);
}

/** Return one associative row, tolerating absent data but not exposing SQL errors. */
function gift_row($sql)
{
    $result = DB_query($sql, 1);
    return $result ? (DB_fetchArray($result, false) ?: null) : null;
}

/** Quote a string via the Geeklog DB abstraction. */
function gift_sql($value)
{
    return "'" . DB_escapeString($value) . "'";
}

/** Encode a value for HTML text and double-quoted attributes. */
function gift_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Read the singleton configuration for the installation. */
function gift_options()
{
    global $_TABLES;
    return gift_row("SELECT * FROM {$_TABLES['gift_options']} WHERE id = 1");
}

/** Use the configured site time zone, falling back to Geeklog's process default. */
function gift_timezone()
{
    global $_CONF;
    return new DateTimeZone(!empty($_CONF['timezone']) ? $_CONF['timezone'] : date_default_timezone_get());
}

/** Retrieve campaign by its internal integer ID. */
function gift_campaign($id)
{
    global $_TABLES;
    $id = (int) $id;
    return $id > 0 ? gift_row("SELECT * FROM {$_TABLES['gift_campaign']} WHERE id = $id") : null;
}

/** Find a publication only when its non-secret label matches both ID and prefix. */
function gift_publication($reference)
{
    global $_TABLES;
    if (!preg_match('/\A([a-z]+)([1-9][0-9]{0,17})\z/D', $reference, $match)) {
        return null;
    }
    $prefix = gift_sql($match[1]);
    $id = $match[2];
    return gift_row("SELECT * FROM {$_TABLES['gift_publication']} WHERE id = $id AND prefix = $prefix");
}

/** Return the site-specific cookie name; distinguish sites sharing a host. */
function gift_cookie_name()
{
    global $_CONF, $_DB_table_prefix;
    return 'gift_' . substr(hash('sha256', $_CONF['site_url'] . '|' . $_DB_table_prefix), 0, 16);
}

/** Respect site measurement opt-in and browser privacy signals. */
function gift_measures($options)
{
    return !empty($options['measure']) && empty($_SERVER['HTTP_SEC_GPC'])
        && (!isset($_SERVER['HTTP_DNT']) || $_SERVER['HTTP_DNT'] !== '1');
}

/** Resolve a browser touch by its expiring, random first-party token. */
function gift_touch($now)
{
    global $_TABLES;
    $name = gift_cookie_name();
    if (!isset($_COOKIE[$name]) || !is_string($_COOKIE[$name])
        || !preg_match('/\A[0-9a-f]{48}\z/D', $_COOKIE[$name])) {
        return null;
    }
    $key = gift_sql(hash('sha256', $_COOKIE[$name]));
    return gift_row("SELECT token_hash, source_id FROM {$_TABLES['gift_touch']}
        WHERE token_hash = $key AND expires_at > " . (int) $now);
}

/** Count one eligible landing request and remember its last eligible source for 30 days. */
function gift_record_landing($options, $offer, $now, $anonymous)
{
    global $_CONF, $_TABLES;
    if (!gift_measures($options) || empty($offer['campaign']) || headers_sent()) {
        return;
    }
    $agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    if ($agent === '' || preg_match('/bot|crawler|spider|preview|facebookexternalhit|slack|telegram/i', $agent)
        || isset($_SERVER['HTTP_SEC_PURPOSE']) || isset($_SERVER['HTTP_PURPOSE'])) {
        return;
    }
    $cid = (int) $offer['campaign']['id'];
    $source = $offer['source'] ? (int) $offer['source']['id'] : 0;
    $time = new DateTimeImmutable('@' . $now);
    $day = gift_sql($time->setTimezone(gift_timezone())->format('Y-m-d'));
    DB_query("INSERT INTO {$_TABLES['gift_visit']} (event_day, source_id, campaign_id, hits)
        VALUES ($day, $source, $cid, 1) ON DUPLICATE KEY UPDATE hits = hits + 1", 1);
    if (!$anonymous || ($source === 0 && gift_touch($now))) {
        return;
    }
    $bytes = false;
    try {
        if (function_exists('random_bytes')) {
            $bytes = random_bytes(24);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes(24, $strong);
            if (!$strong) {
                $bytes = false;
            }
        }
    } catch (Exception $error) {
        return;
    }
    if ($bytes === false) {
        return;
    }
    $token = bin2hex($bytes);
    $hash = gift_sql(hash('sha256', $token));
    $expiry = $now + 2592000;
    DB_query("INSERT INTO {$_TABLES['gift_touch']} (token_hash, source_id, expires_at)
        VALUES ($hash, $source, $expiry)", 1);
    if (!DB_error()) {
        $path = parse_url($_CONF['site_url'], PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? rtrim($path, '/') . '/' : '/';
        $secure = parse_url($_CONF['site_url'], PHP_URL_SCHEME) === 'https';
        // setcookie's options array (SameSite) is unavailable on PHP 5.6.
        setcookie(gift_cookie_name(), $token, $expiry, $path, '', $secure, true);
    }
}

/** Persist the touch on UID once, only during anonymous native registration. */
function gift_capture_registration($uid)
{
    global $_TABLES;
    if (!gift_enabled() || $uid <= 1 || !COM_isAnonUser() || !gift_measures(gift_options())
        || !isset($_SERVER['SCRIPT_NAME']) || basename($_SERVER['SCRIPT_NAME']) !== 'users.php'
        || !isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $time = time();
    $touch = gift_touch($time);
    if (!$touch) {
        return;
    }
    $source = (int) $touch['source_id'];
    DB_query("INSERT IGNORE INTO {$_TABLES['gift_acquisition']} (uid, source_id, captured_at)
        VALUES ($uid, $source, $time)", 1);
    $hash = gift_sql($touch['token_hash']);
    DB_query("DELETE FROM {$_TABLES['gift_touch']} WHERE token_hash = $hash", 1);
}

/** Count an eligible new account once after first active authenticated access. */
function gift_confirm_registration($uid)
{
    global $_TABLES;
    if (!gift_enabled() || $uid <= 1 || !gift_measures(gift_options())) {
        return;
    }
    $state = DB_getItem($_TABLES['users'], 'status', 'uid = ' . $uid);
    if ((int) $state !== USER_ACCOUNT_ACTIVE) {
        return;
    }
    $now = time();
    $cutoff = $now - 2592000;
    DB_query("UPDATE {$_TABLES['gift_acquisition']} SET confirmed_at = $now
        WHERE uid = $uid AND confirmed_at IS NULL AND captured_at >= $cutoff", 1);
}

/** Return a member's UID only when Geeklog considers the account active. */
function gift_active_member()
{
    global $_USER, $_TABLES;
    $uid = !COM_isAnonUser() && isset($_USER['uid']) ? (int) $_USER['uid'] : 0;
    return $uid > 1 && (int) DB_getItem($_TABLES['users'], 'status', 'uid = ' . $uid) === USER_ACCOUNT_ACTIVE
        ? $uid : 0;
}

/** Count one authorized resource request per member/campaign and distinguish repeats. */
function gift_record_retrieval($options, $offer, $uid, $now)
{
    global $_TABLES;
    if (!gift_measures($options)) {
        return;
    }
    gift_confirm_registration($uid);
    $cid = (int) $offer['campaign']['id'];
    $source = $offer['source'] ? (int) $offer['source']['id'] : 0;
    $cutoff = $now - 2592000;
    $recent = (int) DB_getItem($_TABLES['gift_acquisition'], 'COUNT(*)',
        "uid = $uid AND confirmed_at IS NOT NULL AND captured_at >= $cutoff");
    DB_query("INSERT INTO {$_TABLES['gift_retrieval']}
        (uid, campaign_id, source_id, member_kind, first_at)
        VALUES ($uid, $cid, $source, $recent, $now)
        ON DUPLICATE KEY UPDATE repeats = repeats + 1", 1);
}

/** Purge expired touches and account-level counters after the site's retention window. */
function gift_prune($options, $now)
{
    global $_TABLES;
    $days = min(365, max(30, (int) $options['retention_days']));
    $cutoff = $now - 86400 * $days;
    $pending = $now - 2592000;
    $time = new DateTimeImmutable('@' . $cutoff);
    $day = gift_sql($time->setTimezone(gift_timezone())->format('Y-m-d'));
    DB_query("DELETE FROM {$_TABLES['gift_touch']} WHERE expires_at <= $now", 1);
    DB_query("DELETE FROM {$_TABLES['gift_acquisition']}
        WHERE confirmed_at < $cutoff OR (confirmed_at IS NULL AND captured_at < $pending)", 1);
    DB_query("DELETE FROM {$_TABLES['gift_retrieval']} WHERE first_at < $cutoff", 1);
    DB_query("DELETE FROM {$_TABLES['gift_visit']} WHERE event_day < $day", 1);
}

/** Compute the private operator-managed resource folder per installation. */
function gift_resource_directory()
{
    global $_CONF, $_DB_table_prefix;
    return rtrim($_CONF['path_data'], '/') . '/gift-'
        . substr(hash('sha256', $_CONF['site_url'] . '|' . $_DB_table_prefix), 0, 16);
}

/** Return one plugin-owned translation dictionary without touching Core globals. */
function gift_strings()
{
    return require __DIR__ . '/language/' .
        (strpos(strtolower(COM_getLanguageName()), 'french') === 0 ? 'fr.php' : 'en.php');
}
