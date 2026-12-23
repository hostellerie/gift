<?php
/**
 * Gift for Geeklog 0.5.11
 * plugins/gift/auth.php
 *
 * Return to the selected gift after native account operations. This state is
 * independent of analytics; it never grants access to a protected resource.
 * Project author and distribution license are not declared in the source repository.
 *
 * @package Gift
 */

/** Build a site-owned route from a Gift reference, never from a return URL.
 *
 * @param string $reference A validated public publication reference, or empty for the default.
 * @param bool $portable Use the query fallback even if short links are configured.
 * @param bool $preview Build the short variant without asserting that server routing is configured.
 * @return string Absolute site URL for Gift.
 */
function gift_url($reference = '', $portable = false, $preview = false)
{
    global $_CONF;
    $base = rtrim($_CONF['site_url'], '/') . '/gift/';
    $reference = gift_parse_reference($reference);
    if ($reference === null || $reference === '') {
        return $base;
    }
    if (!$portable && ($preview || !empty(gift_options()['pretty_links']))) {
        return $base . $reference;
    }
    return $base . 'index.php?r=' . rawurlencode($reference);
}

/** Read an exact public route from the path or the portable query parameter.
 *
 * @param array $server Request server values.
 * @param array $query Raw query parameters.
 * @return string|null Reference, empty direct route, or null for invalid input.
 */
function gift_request_reference(array $server, array $query)
{
    global $_CONF;
    $path = isset($server['REQUEST_URI']) ? parse_url($server['REQUEST_URI'], PHP_URL_PATH) : null;
    $base = parse_url(rtrim($_CONF['site_url'], '/') . '/gift/', PHP_URL_PATH);
    if (is_string($path) && is_string($base)) {
        if ($path === rtrim($base, '/') || $path === $base || $path === $base . 'index.php') {
            // Some legacy servers set PATH_INFO for directory indexes.
            // On an explicit public URL it must not override the actual path.
            return gift_parse_reference(isset($query['r']) ? $query['r'] : '');
        }
        if (strpos($path, $base) === 0) {
            $segment = substr($path, strlen($base));
            if (strpos($segment, 'index.php/') === 0) {
                $segment = substr($segment, 10);
            }
            return gift_parse_reference($segment);
        }
    }
    if (isset($server['PATH_INFO']) && is_string($server['PATH_INFO']) && $server['PATH_INFO'] !== '') {
        return gift_parse_reference(substr($server['PATH_INFO'], 1));
    }
    return gift_parse_reference(isset($query['r']) ? $query['r'] : '');
}

/** Derive a site-specific host-only cookie name.
 *
 * @return string Navigation cookie name distinct from analytics and Core cookies.
 */
function gift_auth_cookie_name()
{
    return gift_cookie_name() . '_return';
}

/** Read only allowed navigation markers; no marker is an authentication credential.
 *
 * @return array|null Navigation stage and public reference.
 */
function gift_auth_state()
{
    $name = gift_auth_cookie_name();
    $value = isset($_COOKIE[$name]) ? $_COOKIE[$name] : null;
    if (!is_string($value) || !preg_match('/\A(login|signup|registered|pending|ready|verify|recover):(.*)\z/D', $value, $match)) {
        return null;
    }
    $reference = gift_parse_reference($match[2]);
    return $reference === null ? null : array('stage' => $match[1], 'reference' => $reference);
}

/** Write or remove the short-lived navigation cookie, never the analytics cookie.
 *
 * @param string $stage Known navigation marker, or empty to clear.
 * @param string $reference Validated public publication reference.
 * @param int $ttl Persistence in seconds, irrelevant when clearing.
 * @return bool Whether the cookie header was sent.
 */
function gift_auth_cookie($stage, $reference = '', $ttl = 1200)
{
    global $_CONF;
    $path = parse_url($_CONF['site_url'], PHP_URL_PATH);
    $path = is_string($path) ? rtrim($path, '/') . '/' : '/';
    $secure = parse_url($_CONF['site_url'], PHP_URL_SCHEME) === 'https';
    return SEC_setCookie(gift_auth_cookie_name(), $stage === '' ? '' : $stage . ':' . $reference,
        $stage === '' ? time() - 3600 : time() + $ttl, $path, '', $secure, 'Lax');
}

/** Check whether the requested native account action is supported.
 * @param string $kind Account action.
 * @return bool Whether permitted.
 */
function gift_auth_kind_allowed($kind)
{
    global $_CONF;
    return $kind === 'login' || $kind === 'recover'
        || ($kind === 'signup' && empty($_CONF['disable_new_user_registration']));
}

/** Carry the selected gift into a native account flow without handling passwords.
 *
 * @param string $kind Explicit login/signup choice or an unsupported value.
 * @param string $reference Validated public publication reference.
 * @return void Redirects and exits on a supported action.
 */
function gift_auth_begin($kind, $reference)
{
    global $_CONF;
    if (!gift_auth_kind_allowed($kind)) {
        return;
    }
    gift_auth_cookie($kind, $reference, $kind === 'recover' ? 172800 : 1200);
    $mode = $kind === 'signup' ? '?mode=new' : ($kind === 'recover' ? '?mode=getpassword' : '');
    COM_redirect(rtrim($_CONF['site_url'], '/') . '/users.php' . $mode);
}

/** Read a still-valid server-side return for one account.
 *
 * @param int $uid Native Geeklog user ID on creation, authentication or verified native password flow.
 * @return string|null Public publication reference or null when none is known.
 */
function gift_auth_saved($uid)
{
    global $_TABLES;
    if ($uid < 2 || empty($_TABLES['gift_return'])) {
        return null;
    }
    $row = gift_row("SELECT reference FROM {$_TABLES['gift_return']} WHERE uid=" . (int) $uid
        . ' AND expires_at >= ' . time());
    return $row && isset($row['reference']) ? gift_parse_reference($row['reference']) : null;
}

/** Preserve navigation at native local registration before approval, not as an analytical event.
 *
 * @param int $uid Newly assigned native Geeklog user ID.
 * @return void Stores at most one expiring navigation record and advances the browser marker.
 */
function gift_auth_capture_registration($uid)
{
    global $_TABLES;
    $state = gift_auth_state();
    if ($uid < 2 || !COM_isAnonUser() || empty($_TABLES['gift_return']) || !$state
        || $state['stage'] !== 'signup' || !isset($_SERVER['REQUEST_METHOD'], $_SERVER['SCRIPT_NAME'])
        || $_SERVER['REQUEST_METHOD'] !== 'POST' || basename($_SERVER['SCRIPT_NAME']) !== 'users.php'
        || !isset($_POST['mode']) || $_POST['mode'] !== 'create') {
        return;
    }
    $table = $_TABLES['gift_return'];
    DB_query("INSERT INTO $table (uid,reference,expires_at) VALUES (" . (int) $uid . ','
        . gift_sql($state['reference']) . ',' . (time() + 2592000)
        . ') ON DUPLICATE KEY UPDATE reference=VALUES(reference),expires_at=VALUES(expires_at)', 1);
    gift_auth_cookie('registered', $state['reference']);
}

/** Prepare a single return following successful native authentication.
 *
 * @param int $uid Authenticated account ID supplied by the native successful-login callback.
 * @return void Leaves Geeklog to finish issuing its session and login cookies.
 */
function gift_auth_mark_login($uid)
{
    if ($uid < 2) {
        return;
    }
    $state = gift_auth_state();
    $reference = $state && in_array($state['stage'], array('login', 'verify', 'recover'), true)
        ? $state['reference'] : gift_auth_saved($uid);
    if ($reference !== null) {
        gift_auth_cookie('ready', $reference, 300);
    }
}

/** Consume completed return state at the Gift page, not on a third-party redirect.
 *
 * @param string $reference Reference on the current Gift page.
 * @param int $uid Active account ID, or zero for a guest.
 * @return string Empty, pending-registration notice, or resumed authenticated navigation.
 */
function gift_auth_consume($reference, $uid)
{
    global $_TABLES;
    $state = gift_auth_state();
    if (!$state || $state['reference'] !== $reference) {
        return '';
    }
    if ($uid && $state['stage'] === 'ready') {
        if (!empty($_TABLES['gift_return'])) {
            DB_query("DELETE FROM {$_TABLES['gift_return']} WHERE uid=" . (int) $uid, 1);
        }
        gift_auth_cookie('');
        return 'resumed';
    }
    if ($state['stage'] === 'pending') {
        gift_auth_cookie('');
        return 'pending';
    }
    return '';
}

/** Continue from known native success response paths; do not rewrite warnings or general pages.
 *
 * @return void In recognized contexts sets a navigation marker, or sends a site-owned redirect.
 */
function gift_auth_handle_landing()
{
    global $_CONF, $_TABLES;
    if (headers_sent() || !isset($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI'])
        || $_SERVER['REQUEST_METHOD'] !== 'GET') {
        return;
    }
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $base = parse_url(rtrim($_CONF['site_url'], '/') . '/', PHP_URL_PATH);
    if (!is_string($base) || !is_string($path)) {
        return;
    }
    $home = $path === $base || $path === rtrim($base, '/') || $path === $base . 'index.php';
    $users = $path === $base . 'users.php';
    $state = gift_auth_state();
    $mode = isset($_GET['mode']) && is_string($_GET['mode']) ? $_GET['mode'] : '';
    $msg = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
    // After native authentication the Core may choose the login referrer
    // rather than the homepage. Complete the return on the next ordinary
    // public HTML document, not in administration or on account/error forms.
    $admin = parse_url(rtrim($_CONF['site_admin_url'], '/') . '/', PHP_URL_PATH);
    $ordinary = ($home || strpos($path, $base) === 0) && !$users
        && strpos($path, $base . 'gift/') !== 0 && $path !== rtrim($base . 'gift/', '/')
        && (!is_string($admin) || ($path !== rtrim($admin, '/') && strpos($path, $admin) !== 0));
    if ($ordinary && $mode === '' && $msg === '' && $state && $state['stage'] === 'ready'
        && gift_active_member()) {
        COM_redirect(gift_url($state['reference']));
    }
    if (!$home && !$users) {
        return;
    }
    // A password setup page is not an account confirmation. Only associate a
    // valid native request with an existing Gift signup; never grant a session.
    if ($users && $mode === 'newpwd' && isset($_GET['uid'], $_GET['rid'])
        && is_string($_GET['uid']) && ctype_digit($_GET['uid']) && is_string($_GET['rid'])
        && strlen($_GET['rid']) === 16) {
        $uid = (int) $_GET['uid'];
        $reference = gift_auth_saved($uid);
        if ((!$state || $state['stage'] !== 'recover') && $reference !== null && DB_count($_TABLES['users'], array('uid', 'pwrequestid'),
                array($uid, $_GET['rid'])) == 1) {
            gift_auth_cookie('verify', $reference);
        }
        return;
    }
    if (!$state) {
        return;
    }
    if ($home && $state['stage'] === 'registered' && ($msg === '1' || $msg === '48')) {
        gift_auth_cookie('pending', $state['reference'], 300);
        COM_redirect(gift_url($state['reference']));
    }
    if ($users && $mode === '' && (($msg === '53' && $state['stage'] === 'verify')
            || ($msg === '503' && in_array($state['stage'], array('login', 'ready', 'verify'), true)))) {
        gift_auth_cookie('pending', $state['reference'], 300);
        COM_redirect(gift_url($state['reference']));
    }
}

/** Remove expired navigation records even when marketing measurement is off.
 *
 * @return void Deletes only expired Gift navigation state on scheduled maintenance.
 */
function gift_auth_prune()
{
    global $_TABLES;
    if (!empty($_TABLES['gift_return'])) {
        DB_query("DELETE FROM {$_TABLES['gift_return']} WHERE expires_at < " . time(), 1);
    }
}
