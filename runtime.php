<?php
/**
 * Gift 0.7.0 | runtime.php
 * Native campaign, protected delivery, measurement and retention services.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
if (!defined('VERSION')) {
    die('Geeklog bootstrap required');
}
require_once __DIR__ . '/sql/email.php';
require_once __DIR__ . '/domain.php';
require_once __DIR__ . '/stats.php';
require_once __DIR__ . '/presentation.php';
require_once __DIR__ . '/subscribers.php';

/**
 * Read the active installation's exact schema readiness without running repairs.
 *
 * Verified 0.4 sites keep their existing presentation and measurements under
 * shared source. Verified 0.3 preserves measurements; 0.2 keeps delivery only.
 * 0.5 rich content requires its verified storage. Unknown/incomplete fails closed.
 *
 * @return string 'current', 'legacy_040', 'legacy_030', 'legacy' or 'unavailable'.
 */
function gift_schema_state()
{
    global $_PLUGINS, $_TABLES, $_DB_dbms, $_DB_name, $_CONF;
    static $readiness = array();
    if ($_DB_dbms !== 'mysql' || !is_array($_PLUGINS) || !in_array('gift', $_PLUGINS, true)
        || empty($_TABLES['plugins'])) {
        return 'unavailable';
    }
    $key = $_DB_name . '|' . $_TABLES['plugins'] . '|' . $_CONF['site_url'];
    if (isset($readiness[$key])) {
        return $readiness[$key];
    }
    $readiness[$key] = 'unavailable';
    $version = DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name = 'gift'");
    if (!in_array($version, array('0.2.0', '0.3.0', '0.4.0', '0.5.0', '0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true)) {
        return $readiness[$key];
    }

    if (gift_schema_columns_present($version)) {
        $states = array('0.7.0' => 'current', '0.6.2' => 'current', '0.6.1' => 'current', '0.6.0' => 'current', '0.5.11' => 'current', '0.5.10' => 'current', '0.5.9' => 'current', '0.5.8' => 'current', '0.5.7' => 'current', '0.5.6' => 'current', '0.5.5' => 'current', '0.5.4' => 'current', '0.5.3' => 'current', '0.5.2' => 'current', '0.5.1' => 'current', '0.5.0' => 'current', '0.4.0' => 'legacy_040',
            '0.3.0' => 'legacy_030', '0.2.0' => 'legacy');
        $readiness[$key] = $states[$version];
    }
    return $readiness[$key];
}

/**
 * Validate structure through metadata only, avoiding SQL against absent tables.
 *
 * @param string $version Supported persisted version (0.2.0 through 0.6.2).
 * @return bool Whether every required column in the mapped site schema exists.
 */
function gift_schema_columns_present($version)
{
    global $_TABLES;
    if (!in_array($version, array('0.2.0', '0.3.0', '0.4.0', '0.5.0', '0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true)) {
        return false;
    }
    $columns = array(
        'gift_campaign' => array('id', 'title', 'description', 'resources', 'image_url', 'starts_at', 'ends_at', 'state'),
        'gift_publication' => array('id', 'campaign_id', 'prefix', 'copy', 'original_url', 'published_at', 'enabled'),
        'gift_options' => array('id', 'current_id', 'measure', 'retention_days'),
        'gift_acquisition' => array('uid', 'source_id', 'captured_at', 'confirmed_at'),
        'gift_retrieval' => array('uid', 'campaign_id', 'source_id', 'member_kind', 'first_at', 'repeats'),
        'gift_return' => array('uid', 'reference', 'expires_at'),
        'gift_touch' => array('token_hash', 'source_id', 'campaign_id', 'expires_at'),
        'gift_visit' => array('event_day', 'source_id', 'campaign_id', 'hits'),
        'gift_stat_daily' => array('event_day', 'campaign_id', 'source_id', 'landings', 'registrations',
            'confirmed', 'first_logins', 'unique_retrievals', 'repeat_retrievals', 'confirmation_events',
            'first_login_events'),
        'gift_stat_lifecycle' => array('uid', 'campaign_id', 'source_id', 'cohort_day', 'registered_at',
            'confirmed_at', 'first_login_at'),
        'gift_stat_meta' => array('id', 'seeded'),
    );
    if ($version !== '0.2.0') {
        $columns['gift_stat_daily'] = array_merge($columns['gift_stat_daily'], array(
            'attributable_visits', 'visit_registrations', 'visit_confirmed', 'visit_first_logins',
            'new_recipients', 'existing_recipients',
        ));
        $columns['gift_stat_lifecycle'][] = 'visit_day';
        $columns['gift_stat_touch'] = array('token_hash', 'campaign_id', 'source_id', 'visit_day', 'expires_at', 'claimed');
    }
    if (in_array($version, array('0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true)) {
        $columns['gift_stat_daily'] = array_merge($columns['gift_stat_daily'], gift_auth_metrics());
    }
    if (in_array($version, array('0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true)) {
        $columns['gift_publication'] = array_merge($columns['gift_publication'], array('access_mode', 'image_url', 'image_alt'));
    }
    if (in_array($version, array('0.6.0', '0.6.1', '0.6.2', '0.7.0'), true)) {
        $columns['gift_subscriber'] = array('uid', 'excluded', 'email_hold', 'group_id', 'marker', 'cursor_uid');
    }
    if ($version==='0.7.0') {
        $columns['gift_email'] = array('k','expires','hits','uid','binding','day_key','cid','pid','requests','sent','redeemed','deliveries');
    }
    $conditions = array();
    $required = 0;
    foreach ($columns as $table => $fields) {
        if (empty($_TABLES[$table])) {
            return false;
        }
        $conditions[] = '(TABLE_NAME=' . gift_sql($_TABLES[$table]) . ' AND COLUMN_NAME IN ('
            . implode(',', array_map('gift_sql', $fields)) . '))';
        $required += count($fields);
    }
    $check = gift_row('SELECT COUNT(*) AS found FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ('
        . implode(' OR ', $conditions) . ')');
    return $check && (int) $check['found'] === $required
        && (!in_array($version, array('0.4.0', '0.5.0', '0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) || gift_presentation_column_present())
        && (!in_array($version, array('0.5.0', '0.5.1', '0.5.2', '0.5.3', '0.5.4', '0.5.5', '0.5.6', '0.5.7', '0.5.8', '0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true) || gift_presentation_column_present('presentation_v050'));
}

/**
 * Verify the exact storage contract for a presentation column.
 *
 * @param string $column 'presentation' (0.4) or 'presentation_v050' (0.5).
 * @return bool True only for a nullable TEXT column in the mapped campaign table.
 */
function gift_presentation_column_present($column = 'presentation')
{
    global $_TABLES;
    if (!in_array($column, array('presentation', 'presentation_v050'), true)
        || empty($_TABLES['gift_campaign'])) {
        return false;
    }
    $actual = gift_row('SELECT DATA_TYPE AS field_type, IS_NULLABLE AS nullable
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='
        . gift_sql($_TABLES['gift_campaign']) . ' AND COLUMN_NAME=' . gift_sql($column));
    return $actual && $actual['field_type'] === 'text' && $actual['nullable'] === 'YES';
}

/**
 * Allow current installations and the documented staggered compatibility windows.
 *
 * @return bool Whether existing protected delivery and account flow are safe.
 */
function gift_enabled()
{
    return gift_schema_state() !== 'unavailable';
}

/** Require a verified 0.5.9 schema before navigation measurement.
 * @return bool Whether the new metrics are installed.
 */
function gift_schema_has_059()
{
    global $_TABLES;
    return gift_schema_state() === 'current'
        && in_array(DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'"), array('0.5.9', '0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true);
}

/**
 * Require verified publication access storage before allowing overrides.
 * @return bool Whether the publication mode column is installed.
 */
function gift_schema_has_0510()
{
    global $_TABLES;
    return gift_schema_state() === 'current'
        && in_array(DB_getItem($_TABLES['plugins'], 'pi_version', "pi_name='gift'"), array('0.5.10', '0.5.11', '0.6.0', '0.6.1', '0.6.2', '0.7.0'), true);
}

/**
 * Require at least a verified 0.3 schema before measurement.
 *
 * @return bool Whether 0.3 statistics may run on this installation.
 */
function gift_schema_has_030()
{
    return in_array(gift_schema_state(), array('current', 'legacy_040', 'legacy_030'), true);
}

/**
 * Return one associative row, tolerating absent data but not exposing SQL errors.
 *
 * @param string $sql Single SELECT built with trusted table mapping and values quoted through Gift.
 * @return array|null
 */
function gift_row($sql)
{
    $result = DB_query($sql, 1);
    return $result ? (DB_fetchArray($result, false) ?: null) : null;
}

/**
 * Quote a string via the Geeklog DB abstraction.
 *
 * @param string $value Text to escape using the active Geeklog database connection.
 * @return string
 */
function gift_sql($value)
{
    return "'" . DB_escapeString($value) . "'";
}

/**
 * Text columns owned by Gift, with their exact native types and defaults.
 *
 * @return array Trusted table keys, column names and definitions.
 */
function gift_unicode_columns()
{
    return array(
        'gift_campaign' => array('title' => 'VARCHAR(180) NOT NULL', 'description' => 'TEXT NOT NULL',
            'resources' => 'TEXT NOT NULL', 'presentation' => 'TEXT NULL', 'presentation_v050' => 'TEXT NULL',
            'image_url' => "VARCHAR(500) NOT NULL DEFAULT ''", 'state' => 'VARCHAR(12) NOT NULL'),
        'gift_publication' => array('prefix' => 'CHAR(3) NOT NULL', 'copy' => 'TEXT NOT NULL',
            'original_url' => "VARCHAR(500) NOT NULL DEFAULT ''"),
    );
}

/**
 * Verify the character set of every Gift text column for this site.
 *
 * @param bool $refresh Ignore the request-local cache after DDL.
 * @return bool True only when every expected column uses full UTF-8.
 */
function gift_unicode_storage_ready($refresh = false)
{
    global $_TABLES, $_DB_name, $_CONF;
    static $cache = array();
    $key = $_DB_name . '|' . $_TABLES['gift_campaign'] . '|' . $_TABLES['gift_publication'] . '|' . $_CONF['site_url'];
    if (!$refresh && isset($cache[$key])) {
        return $cache[$key];
    }
    if ($version==='0.7.0') {
        $columns['gift_email'] = array('k','expires','hits','uid','binding','day_key','cid','pid','requests','sent','redeemed','deliveries');
    }
    $conditions = array();
    $count = 0;
    foreach (gift_unicode_columns() as $table => $fields) {
        $conditions[] = '(TABLE_NAME=' . gift_sql($_TABLES[$table]) . ' AND COLUMN_NAME IN ('
            . implode(',', array_map('gift_sql', array_keys($fields))) . '))';
        $count += count($fields);
    }
    $row = gift_row("SELECT COUNT(*) AS found FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA=DATABASE() AND CHARACTER_SET_NAME='utf8mb4' AND (" . implode(' OR ', $conditions) . ')');
    return $cache[$key] = $row && (int) $row['found'] === $count;
}

/**
 * Determine whether Core's session also supports native four-byte Unicode.
 *
 * @return bool True when client, connection and result charsets are utf8mb4.
 */
function gift_unicode_connection_ready()
{
    $row = gift_row('SELECT @@character_set_client AS client_charset, @@character_set_connection AS connection_charset,
        @@character_set_results AS results_charset');
    return $row && $row['client_charset'] === 'utf8mb4'
        && $row['connection_charset'] === 'utf8mb4' && $row['results_charset'] === 'utf8mb4';
}

/**
 * Transport verified UTF-8 as ASCII SQL syntax rather than through Core's charset.
 * Only use for Gift's verified utf8mb4 text columns.
 *
 * @param string $value Valid UTF-8 bytes.
 * @return string SQL expression yielding a utf8mb4 value, including empty text.
 */
function gift_unicode_sql($value)
{
    return "CONVERT(X'" . bin2hex($value) . "' USING utf8mb4)";
}

/**
 * Select Gift text as binary UTF-8 bytes, avoiding connection result conversion.
 * Legacy staggered sites retain their original read path before migration.
 *
 * @param string $table Trusted table key (gift_campaign or gift_publication).
 * @return string SQL projection, with original field names.
 */
function gift_unicode_select($table)
{
    if (!gift_unicode_storage_ready()) {
        return '*';
    }
    $utf8 = gift_unicode_columns();
    if ($table === 'gift_campaign') {
        $numeric = array('id', 'starts_at', 'ends_at');
    } elseif ($table === 'gift_publication') {
        $numeric = array('id', 'campaign_id', 'published_at', 'enabled');
        if (gift_schema_has_0510()) {
            $numeric[] = 'access_mode';
            $numeric[] = 'CAST(image_url AS BINARY) AS image_url';
            $numeric[] = 'CAST(image_alt AS BINARY) AS image_alt';
        }
    } else {
        return '*';
    }
    foreach (array_keys($utf8[$table]) as $column) {
        $numeric[] = 'CAST(' . $column . ' AS BINARY) AS ' . $column;
    }
    return implode(',', $numeric);
}

/**
 * Encode a value for HTML text and double-quoted attributes.
 *
 * @param mixed $value Value output as text or a quoted attribute.
 * @return string
 */
function gift_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Read the singleton configuration for the installation.
 *
 * @return array|null
 */
function gift_options()
{
    global $_TABLES;
    if (!gift_enabled()) {
        return null;
    }
    $options = gift_row("SELECT * FROM {$_TABLES['gift_options']} WHERE id = 1");
    if (!$options) {
        return null;
    }
    $config = config::get_instance()->get_config('gift');
    if (is_array($config)) {
        $options['measure'] = isset($config['measure']) && (int) $config['measure'] === 1 ? 1 : 0;
        $options['retention_days'] = isset($config['retention_days'])
            ? min(365, max(30, (int) $config['retention_days'])) : 90;
        $options['pretty_links'] = isset($config['pretty_links']) && (int) $config['pretty_links'] === 1;
        foreach (array('empty_title', 'empty_message', 'empty_action_enabled', 'empty_action_label', 'empty_action_url') as $key) {
            if (array_key_exists($key, $config)) {
                $options[$key] = $config[$key];
            }
        }
    } else {
        $options['measure'] = 0;
        $options['pretty_links'] = false;
    }
    return $options;
}

/**
 * Use the configured site time zone, falling back to Geeklog's process default.
 *
 * @return DateTimeZone
 */
function gift_timezone()
{
    global $_CONF;
    return new DateTimeZone(!empty($_CONF['timezone']) ? $_CONF['timezone'] : date_default_timezone_get());
}

/**
 * Retrieve campaign by its internal integer ID.
 *
 * @param int|string $id Campaign identifier from the mapped schema.
 * @return array|null
 */
function gift_campaign($id)
{
    global $_TABLES;
    $id = (int) $id;
    return $id > 0 ? gift_row("SELECT " . gift_unicode_select('gift_campaign') . " FROM {$_TABLES['gift_campaign']} WHERE id = $id") : null;
}

/**
 * Find a publication only when its non-secret label matches both ID and prefix.
 *
 * @param string $reference Canonical channel prefix plus numeric label.
 * @return array|null
 */
function gift_publication($reference)
{
    global $_TABLES;
    if (!preg_match('/\A([a-z]+)([1-9][0-9]{0,17})\z/D', $reference, $match)) {
        return null;
    }
    $prefix = gift_sql($match[1]);
    $id = $match[2];
    return gift_row("SELECT " . gift_unicode_select('gift_publication') . " FROM {$_TABLES['gift_publication']} WHERE id = $id AND prefix = $prefix");
}

/**
 * Return the site-specific cookie name; distinguish sites sharing a host.
 *
 * @return string
 */
function gift_cookie_name()
{
    global $_CONF, $_DB_table_prefix;
    return 'gift_' . substr(hash('sha256', $_CONF['site_url'] . '|' . $_DB_table_prefix), 0, 16);
}

/**
 * Respect site measurement opt-in and browser privacy signals.
 *
 * @param array|null $options Site options; absent settings disable measurement.
 * @return bool
 */
function gift_measures($options)
{
    return gift_schema_has_030() && !empty($options['measure']) && empty($_SERVER['HTTP_SEC_GPC'])
        && (!isset($_SERVER['HTTP_DNT']) || $_SERVER['HTTP_DNT'] !== '1');
}

/**
 * Resolve a browser touch by its expiring, random first-party token.
 *
 * @param int $now Unix timestamp for the expiry check.
 * @return array|null
 */
function gift_touch($now)
{
    global $_TABLES;
    $name = gift_cookie_name();
    if (!isset($_COOKIE[$name]) || !is_string($_COOKIE[$name])
        || !preg_match('/\A[0-9a-f]{48}\z/D', $_COOKIE[$name])) {
        return null;
    }
    $key = gift_sql(hash('sha256', $_COOKIE[$name]));
    return gift_row("SELECT token_hash, source_id, campaign_id FROM {$_TABLES['gift_touch']}
        WHERE token_hash = $key AND expires_at > " . (int) $now);
}

/** Record a permitted aggregate account navigation event, never personal data.
 * @param array|null $options Site measurement options.
 * @param array $offer Resolved campaign and source.
 * @param int $now Event timestamp.
 * @param string $metric Aggregate event name.
 * @return void
 */
function gift_record_auth_action($options, $offer, $now, $metric)
{
    if (!gift_measures($options) || !gift_schema_has_059() || empty($offer['campaign'])
        || !in_array($metric, gift_auth_metrics(), true)) {
        return;
    }
    $agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
    if ($agent === '' || preg_match('/bot|crawler|spider|preview|facebookexternalhit|slack|telegram/i', $agent)
        || isset($_SERVER['HTTP_SEC_PURPOSE']) || isset($_SERVER['HTTP_PURPOSE'])) {
        return;
    }
    gift_stats_bump(gift_stats_day($now), $offer['campaign']['id'],
        $offer['source'] ? $offer['source']['id'] : 0, $metric);
}

/**
 * Count a landing and issue one qualifying first-party acquisition window per source.
 *
 * @param array $options Site measurement settings.
 * @param array $offer Resolved campaign and publication.
 * @param int $now Request timestamp.
 * @param bool $anonymous Whether this visitor has no authenticated account.
 * @return void
 */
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
    gift_stats_landing($source, $cid, $now);
    if (!$anonymous) {
        return;
    }
    $name = gift_cookie_name();
    $previous = isset($_COOKIE[$name]) && is_string($_COOKIE[$name])
        && preg_match('/\A[0-9a-f]{48}\z/D', $_COOKIE[$name]) ? $_COOKIE[$name] : null;
    try {
        if ($previous !== null && gift_stats_browser_known(hash('sha256', $previous), $now)) {
            $token = $previous;
        } else {
            $bytes = function_exists('random_bytes') ? random_bytes(24) : false;
            if ($bytes === false && function_exists('openssl_random_pseudo_bytes')) {
                $bytes = openssl_random_pseudo_bytes(24, $strong);
                if (!$strong) {
                    return;
                }
            }
            if ($bytes === false) {
                return;
            }
            $token = bin2hex($bytes);
        }
    } catch (Exception $error) {
        return;
    }
    $path = parse_url($_CONF['site_url'], PHP_URL_PATH);
    $path = is_string($path) && $path !== '' ? rtrim($path, '/') . '/' : '/';
    $secure = parse_url($_CONF['site_url'], PHP_URL_SCHEME) === 'https';
    if (setcookie($name, $token, $now + 2592000, $path, '', $secure, true)) {
        gift_stats_touch(hash('sha256', $token), $cid, $source, $now);
    }
}

/**
 * Persist the touch on UID once, only during anonymous native registration.
 *
 * @param int $uid Native UID assigned during signup.
 * @return void
 */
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
    gift_stats_register($uid, $touch['source_id'], $touch['campaign_id'], $time, $touch['token_hash']);
}

/**
 * Observe the actual Geeklog Active status, not receipt of an email.
 *
 * @param int $uid Geeklog account UID.
 * @return bool True when the active account was successfully processed.
 */
function gift_confirm_registration($uid)
{
    global $_TABLES;
    if (!gift_enabled() || $uid <= 1 || !gift_measures(gift_options())) {
        return false;
    }
    $state = DB_getItem($_TABLES['users'], 'status', 'uid = ' . (int) $uid);
    return (int) $state === USER_ACCOUNT_ACTIVE && gift_stats_confirm((int) $uid, time());
}

/**
 * Observe an active authenticated session separately from account status.
 *
 * @param int $uid Authenticated Geeklog account UID.
 * @return void
 */
function gift_record_first_login($uid)
{
    global $_TABLES;
    if (!gift_enabled() || $uid <= 1 || !gift_measures(gift_options())) {
        return;
    }
    $state = DB_getItem($_TABLES['users'], 'status', 'uid = ' . (int) $uid);
    if ((int) $state === USER_ACCOUNT_ACTIVE) {
        $time = time();
        gift_stats_confirm((int) $uid, $time);
        gift_stats_first_login((int) $uid, $time);
    }
}

/**
 * Return a member's UID only when Geeklog considers the account active.
 *
 * @return int
 */
function gift_active_member()
{
    global $_USER, $_TABLES;
    $uid = !COM_isAnonUser() && isset($_USER['uid']) ? (int) $_USER['uid'] : 0;
    return $uid > 1 && (int) DB_getItem($_TABLES['users'], 'status', 'uid = ' . $uid) === USER_ACCOUNT_ACTIVE
        ? $uid : 0;
}

/**
 * Count one authorized resource request per member/campaign and distinguish repeats.
 *
 * @param array $options Site measurement settings.
 * @param array $offer Resolved campaign and publication for this delivery.
 * @param int $uid Active member authorized to receive this resource.
 * @param int $now Request timestamp.
 * @return void
 */
function gift_record_retrieval($options, $offer, $uid, $now)
{
    if (!gift_measures($options)) {
        return;
    }
    gift_confirm_registration((int) $uid);
    $cid = (int) $offer['campaign']['id'];
    $source = $offer['source'] ? (int) $offer['source']['id'] : 0;
    global $_TABLES;
    $regdate = DB_getItem($_TABLES['users'], 'regdate', 'uid = ' . (int) $uid);
    $memberKind = gift_stats_recipient_kind($regdate, $now);
    gift_stats_retrieval((int) $uid, $cid, $source, $now, $memberKind);
}

/**
 * Purge expired touches and account-level counters after the site's retention window.
 *
 * @param array $options Validated retention and measurement settings.
 * @param int $now Unix timestamp for the retention boundary.
 * @return void
 */
function gift_prune($options, $now)
{
    global $_TABLES;
    $days = min(365, max(30, (int) $options['retention_days']));
    $cutoff = $now - 86400 * $days;
    $pending = $now - 2592000;
    if (!empty($options['measure'])) {
        // Native moderator approval writes the account status directly, without a plugin callback.
        $rows = DB_query("SELECT a.uid FROM {$_TABLES['gift_acquisition']} a
            JOIN {$_TABLES['users']} u ON u.uid = a.uid
            WHERE a.confirmed_at IS NULL AND a.captured_at >= $pending AND u.status = " . USER_ACCOUNT_ACTIVE
            . ' ORDER BY a.captured_at LIMIT 250', 1);
        if ($rows) {
            while ($row = DB_fetchArray($rows, false)) {
                gift_stats_confirm((int) $row['uid'], $now);
            }
        }
    }
    DB_query("DELETE FROM {$_TABLES['gift_return']} WHERE expires_at <= $now", 1);
    DB_query("DELETE FROM {$_TABLES['gift_touch']} WHERE expires_at <= $now", 1);
    gift_stats_prune($options, $now);
    DB_query("DELETE FROM {$_TABLES['gift_acquisition']}
        WHERE confirmed_at < $cutoff OR (confirmed_at IS NULL AND captured_at < $pending)", 1);
    DB_query("DELETE FROM {$_TABLES['gift_retrieval']} WHERE first_at < $cutoff", 1);
}

/**
 * Compute the private operator-managed resource folder per installation.
 *
 * @return string
 */
function gift_resource_directory()
{
    global $_CONF, $_DB_table_prefix;
    return rtrim($_CONF['path_data'], '/') . '/gift-'
        . substr(hash('sha256', $_CONF['site_url'] . '|' . $_DB_table_prefix), 0, 16);
}

/**
 * Return one plugin-owned translation dictionary without touching Core globals.
 *
 * @return array
 */
function gift_strings()
{
    return require __DIR__ . '/language/' .
        (strpos(strtolower(COM_getLanguage()), 'french') === 0 ? 'fr.php' : 'en.php');
}
