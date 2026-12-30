<?php
/**
 * Gift for Geeklog 0.7.0
 * public_html/index.php (installed as public_html/gift/index.php)
 *
 * Public landing and member-only delivery controller; uses native Geeklog accounts.
 * Project author and distribution license are not declared in the source repository.
 *
 * @package Gift
 */
require_once dirname(__DIR__) . '/lib-common.php';

if (!isset($_PLUGINS) || !in_array('gift', $_PLUGINS, true)) {
    http_response_code(404);
    exit;
}
require_once $_CONF['path'] . 'plugins/gift/runtime.php';
require_once $_CONF['path'] . 'plugins/gift/auth.php';
require_once $_CONF['path'] . 'plugins/gift/public-presentation.php';
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
$strings = gift_strings();
if (!gift_enabled()) {
    http_response_code(503);
    echo gift_public_message($strings['upgrade_required'], 503);
    exit;
}
$reference = gift_request_reference($_SERVER, $_GET);
if ($reference === null) {
    http_response_code(404);
    echo gift_public_message($strings['not_found'], 404);
    exit;
}
$now = time();
$options = gift_options();
$publication = $reference !== '' ? gift_publication($reference) : null;
$associated = $publication ? gift_campaign($publication['campaign_id']) : null;
$default = $options ? gift_campaign($options['current_id']) : null;
$offer = gift_select_offer($publication, $associated, $default, $now);
$campaign = $offer['campaign'];
$uid = gift_active_member();
$files = $campaign ? json_decode($campaign['resources'], true) : null;
$files = is_array($files) ? $files : array();
$target = gift_url($reference);
if (isset($_GET['gift_pass']) || isset($_POST['gift_pass']) || isset($_POST['gift_email'])) {
    GiftEmail::handle(array(
        'enabled'=>GiftEmail::ready() && isset($offer['source']['access_mode']) && $offer['source']['access_mode']==='email',
        'cid'=>$campaign ? (int)$campaign['id'] : 0, 'pid'=>$offer['source'] ? (int)$offer['source']['id'] : 0,
        'url'=>gift_url($reference,true), 'files'=>$files, 'fr'=>gift_public_language()==='fr',
        'measure'=>gift_measures($options), 'day'=>gift_stats_day($now), 'offer'=>$offer, 'options'=>$options,
    ));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$uid || !SEC_checkToken()) {
        http_response_code(403);
        echo gift_public_message($strings['denied'], 403);
        exit;
    }
    if (array_key_exists('gift_subscriber_action', $_POST)) {
        $action = $_POST['gift_subscriber_action'];
        $context = isset($_POST['gift_preference_context']) ? $_POST['gift_preference_context'] : 'gift';
        if (!gift_sb_form_action_allowed($action, $context) || !gift_sb_update($action, $uid)) {
            http_response_code(403);
            echo gift_public_message($strings['denied'], 403);
            exit;
        }
        $return = $context === 'account' ? rtrim($_CONF['site_url'], '/') . '/usersettings.php' : $target;
        header('Location: ' . $return, true, 303);
        exit;
    }
    $cid = isset($_POST['campaign']) && is_string($_POST['campaign']) ? $_POST['campaign'] : '';
    $item = isset($_POST['file']) && is_string($_POST['file']) ? $_POST['file'] : '';
    $file = $campaign && $cid === (string) $campaign['id'] && ctype_digit($item) && isset($files[(int) $item])
        ? gift_private_file(gift_resource_directory(), $_CONF['path_html'], $files[(int) $item]) : null;
    $handle = $file ? @fopen($file, 'rb') : false;
    if (!$handle) {
        http_response_code(404);
        echo gift_public_message($strings['not_found'], 404);
        exit;
    }
    gift_record_retrieval($options, $offer, $uid, $now);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . basename($file) . '"');
    header('X-Content-Type-Options: nosniff');
    fpassthru($handle);
    fclose($handle);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
$navigation = '';
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$uid && COM_isAnonUser() && $campaign && isset($_GET['start']) && is_string($_GET['start'])) {
        $kind = $_GET['start'];
        if (gift_auth_kind_allowed($kind)) {
            $metrics = array('login' => 'login_choices', 'recover' => 'recovery_choices', 'signup' => 'signup_choices');
            gift_record_auth_action($options, $offer, $now, $metrics[$kind]);
            gift_auth_begin($kind, $reference);
        }
    }
    $state = gift_auth_state();
    if ($uid && $reference === '' && $state && $state['stage'] === 'ready' && $state['reference'] !== '') {
        COM_redirect(gift_url($state['reference']));
    }
    $navigation = gift_auth_consume($reference, $uid);
    if ($navigation === 'resumed') {
        gift_record_auth_action($options, $offer, $now, 'auth_returns');
    }
    if ($navigation === '') {
        gift_record_landing($options, $offer, $now, COM_isAnonUser());
    }
}
$subscriptionPanel = $campaign && $uid && $_SERVER['REQUEST_METHOD'] === 'GET'
    ? gift_public_subscription_panel($uid, $target) : '';
if (!$campaign) {
    echo gift_public_unavailable(is_array($options) ? $options : array());
    exit;
}
echo gift_public_document(gift_render_public($offer, array(
    'member' => $uid > 0,
    'anonymous' => COM_isAnonUser(),
    'can_register' => empty($_CONF['disable_new_user_registration']),
    'target' => $target,
    'navigation' => $navigation,
    'subscription_panel' => $subscriptionPanel,
)), $campaign['title'], 200, gift_public_share_head($offer, $target));
