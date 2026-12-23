<?php
/**
 * Gift for Geeklog 0.5.11
 * tests/auth.php
 *
 * Navigation regressions with isolated native adapter doubles.
 * Project author and distribution license are not declared in the source repository.
 *
 * @package Gift
 */
require dirname(__DIR__) . '/domain.php';
require dirname(__DIR__) . '/auth.php';

$_CONF = array('site_url'=>'https://gift.example/site','site_admin_url'=>'https://gift.example/site/admin');
$_TABLES = array('gift_return'=>'qa_gift_return', 'users'=>'qa_users');
$pretty = false;
$active = 0;
$cookie = null;
$record = null;
$queries = array();
$secretValid = false;

/** Return the options fixture.
 * @return array Options visible to the navigation layer.
 */
function gift_options() { return array('pretty_links'=>$GLOBALS['pretty']); }

/** Return a fixed name stub for the analytics cookie.
 * @return string Isolated test cookie name.
 */
function gift_cookie_name() { return 'qa'; }

/** Return one optional navigation row for database tests.
 * @param string $sql Query captured for inspection.
 * @return array|null Navigation fixture.
 */
function gift_row($sql) { $GLOBALS['queries'][] = $sql; return $GLOBALS['record']; }

/** Quote the allowlisted reference fixture.
 * @param string $value Already validated public reference.
 * @return string Quoted fixture.
 */
function gift_sql($value) { return "'" . $value . "'"; }

/** Capture database side effects.
 * @param string $sql SQL statement.
 * @param int $ignored Native optional ignore-errors flag.
 * @return bool Simulated success.
 */
function DB_query($sql, $ignored = 0) { $GLOBALS['queries'][] = $sql; return true; }

/** Emulate native validation of a password request.
 * @param string $table The user's table name.
 * @param array $keys Query keys.
 * @param array $values Query values.
 * @return int Matching fixture rows.
 */
function DB_count($table, $keys, $values) { return $GLOBALS['secretValid'] ? 1 : 0; }

/** Emulate an active native account.
 * @return int Active fixture UID or zero.
 */
function gift_active_member() { return $GLOBALS['active']; }

/** Mimic native anonymous state.
 * @return bool True without an active fixture account.
 */
function COM_isAnonUser() { return !$GLOBALS['active']; }

/** Capture cookie metadata without writing HTTP state.
 * @param string $name Cookie name.
 * @param string $value Cookie value.
 * @param int $expiry Absolute expiration.
 * @param string $path Cookie path.
 * @param string $domain Cookie host scope.
 * @param bool $secure Whether transport must be HTTPS.
 * @param string $sameSite SameSite value.
 * @return bool Simulated cookie success.
 */
function SEC_setCookie($name, $value, $expiry, $path, $domain, $secure, $sameSite)
{
    $GLOBALS['cookie'] = array($name,$value,$path,$domain,$secure,$sameSite);
    return true;
}

/** Capture a native redirect instead of terminating the runner.
 * @param string $url URL passed into the native redirect helper.
 * @return void Throws to replace Core exit.
 */
function COM_redirect($url) { throw new RuntimeException($url); }

/** Assert exact fixture equality.
 * @param string $name Scenario description.
 * @param mixed $expected Expected fixture value.
 * @param mixed $actual Calculated value.
 * @return void Throws when the expectation fails.
 */
function auth_expect($name, $expected, $actual)
{
    if ($expected !== $actual) {
        throw new RuntimeException($name . ': ' . var_export($actual, true));
    }
}

/** Invoke the landing hook and return its observed redirect, if any.
 * @param string $path Request path.
 * @param array $query Test query parameters.
 * @return string|null Redirect target.
 */
function auth_landing($path, array $query = array())
{
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = $path;
    $_GET = $query;
    try {
        gift_auth_handle_landing();
    } catch (RuntimeException $redirect) {
        return $redirect->getMessage();
    }
    return null;
}

auth_expect('portable route on subdirectory', 'https://gift.example/site/gift/index.php?r=fbp9', gift_url('fbp9'));
$pretty = true;
auth_expect('pretty route configured', 'https://gift.example/site/gift/fbp9', gift_url('fbp9'));
auth_expect('portable link stays available', 'https://gift.example/site/gift/index.php?r=fbp9', gift_url('fbp9', true));
auth_expect('invalid returned reference cannot direct off-site', 'https://gift.example/site/gift/', gift_url('https://other.invalid/'));
auth_expect('path overrides query', 'fbp9', gift_request_reference(array('REQUEST_URI'=>'/site/gift/fbp9?r=fbr1'), array('r'=>'fbr1')));
auth_expect('PATH_INFO route', 'nl7', gift_request_reference(array('REQUEST_URI'=>'/site/gift/index.php/nl7'), array()));
auth_expect('query route', 'fbr1', gift_request_reference(array('REQUEST_URI'=>'/site/gift/index.php?r=fbr1'), array('r'=>'fbr1')));
auth_expect('native directory index with legacy PATH_INFO', '', gift_request_reference(array('REQUEST_URI'=>'/site/gift/', 'PATH_INFO'=>'/gift/'), array()));
auth_expect('explicit index route precedes generated PATH_INFO', 'igp3', gift_request_reference(array('REQUEST_URI'=>'/site/gift/index.php?r=igp3', 'PATH_INFO'=>'/gift/'), array('r'=>'igp3')));
auth_expect('malformed inputs', null, gift_request_reference(array('REQUEST_URI'=>'/site/gift/index.php'), array('r'=>array('fbp9'))));
$_COOKIE['qa_return'] = 'signup:fbp9';
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['SCRIPT_NAME'] = '/site/users.php';
$_POST['mode'] = 'create';
gift_auth_capture_registration(3);
auth_expect('registration creates its own row', 1, count($queries));
auth_expect('first-party registration marker', array('qa_return','registered:fbp9','/site/','',true,'Lax'), $cookie);
$_COOKIE['qa_return'] = 'registered:fbp9';
auth_expect('do not hide native mail errors', null, auth_landing('/site/index.php', array('msg'=>'85')));
auth_expect('pending approval return', 'https://gift.example/site/gift/fbp9', auth_landing('/site/index.php', array('msg'=>'48')));
auth_expect('pending notice state', 'pending:fbp9', $cookie[1]);
$_COOKIE = array();
$record = array('reference'=>'fbp9');
gift_auth_mark_login(3);
auth_expect('cross-browser return is read by UID after login', 'ready:fbp9', $cookie[1]);
$_COOKIE['qa_return'] = 'ready:fbp9';
auth_expect('guest is not considered authenticated', null, auth_landing('/site/index.php'));
$active = 3;
auth_expect('admin navigations not interrupted', null, auth_landing('/site/admin/index.php'));
auth_expect('authenticated redirect from native homepage', 'https://gift.example/site/gift/fbp9', auth_landing('/site/index.php'));
auth_expect('authenticated redirect after native referer choice', 'https://gift.example/site/gift/fbp9', auth_landing('/site/article.php'));
auth_expect('consume recognized return only at selected Gift', '', gift_auth_consume('fbr1', 3));
auth_expect('consume at selected Gift', 'resumed', gift_auth_consume('fbp9', 3));
auth_expect('completion clears cookie', '', $cookie[1]);
$active = 0;
$_COOKIE = array();
auth_landing('/site/users.php', array('mode'=>'newpwd','uid'=>'3','rid'=>'fixture123456789'));
auth_expect('unverified password request does not set navigation', '', $cookie[1]);
$secretValid = true;
auth_landing('/site/users.php', array('mode'=>'newpwd','uid'=>'3','rid'=>'fixture123456789'));
auth_expect('verified native form establishes continuation only', 'verify:fbp9', $cookie[1]);
$_COOKIE['qa_return'] = 'verify:fbp9';
auth_expect('return after native set-password success', 'https://gift.example/site/gift/fbp9', auth_landing('/site/users.php', array('msg'=>'53')));
$_COOKIE = array();
try {
    gift_auth_begin('recover', 'nl7');
    throw new LogicException('Expected recovery redirect');
} catch (RuntimeException $redirect) {
    auth_expect('native password recovery route', 'https://gift.example/site/users.php?mode=getpassword', $redirect->getMessage());
}
auth_expect('recovery cookie', 'recover:nl7', $cookie[1]);
$_COOKIE['qa_return'] = 'recover:nl7';
auth_landing('/site/users.php', array('mode'=>'newpwd','uid'=>'3','rid'=>'fixture123456789'));
auth_expect('existing recovery takes precedence over old signup', 'recover:nl7', $cookie[1]);
auth_expect('native password success remains visible', null, auth_landing('/site/users.php', array('msg'=>'53')));
gift_auth_mark_login(3);
auth_expect('recovery returns to original gift', 'ready:nl7', $cookie[1]);
$_CONF['disable_new_user_registration'] = 1;
auth_expect('registration disabled', false, gift_auth_kind_allowed('signup'));
auth_expect('recovery remains available', true, gift_auth_kind_allowed('recover'));
echo "Gift navigation tests passed.\n";
