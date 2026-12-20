<?php
/** Permanent public Gift landing page and member-only download controller. @package Gift */
require_once dirname(__DIR__) . '/lib-common.php';

if (!isset($_PLUGINS) || !in_array('gift', $_PLUGINS, true)) {
    http_response_code(404);
    exit;
}
require_once $_CONF['path'] . 'plugins/gift/runtime.php';
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
$strings = gift_strings();
$input = isset($_GET['r']) ? $_GET['r'] : '';
if (isset($_SERVER['PATH_INFO'])) {
    $input = substr($_SERVER['PATH_INFO'], 1);
} elseif (!isset($_GET['r']) && isset($_SERVER['REQUEST_URI'])) {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $base = parse_url($_CONF['site_url'] . '/gift/', PHP_URL_PATH);
    if (is_string($path) && strpos($path, $base) === 0 && $path !== $base . 'index.php') {
        $input = substr($path, strlen($base));
    }
}
$reference = gift_parse_reference($input);
if ($reference === null) {
    http_response_code(404);
    echo COM_createHTMLDocument('<p>' . gift_h($strings['not_found']) . '</p>');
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
$root = $_CONF['site_url'] . '/gift/';
$target = $root . ($reference === '' ? '' : 'index.php?r=' . rawurlencode($reference));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$uid || !SEC_checkToken()) {
        http_response_code(403);
        echo COM_createHTMLDocument('<p>' . gift_h($strings['denied']) . '</p>');
        exit;
    }
    $cid = isset($_POST['campaign']) && is_string($_POST['campaign']) ? $_POST['campaign'] : '';
    $item = isset($_POST['file']) && is_string($_POST['file']) ? $_POST['file'] : '';
    $file = $campaign && $cid === (string) $campaign['id'] && ctype_digit($item) && isset($files[(int) $item])
        ? gift_private_file(gift_resource_directory(), $_CONF['path_html'], $files[(int) $item]) : null;
    $handle = $file ? @fopen($file, 'rb') : false;
    if (!$handle) {
        http_response_code(404);
        echo COM_createHTMLDocument('<p>' . gift_h($strings['not_found']) . '</p>');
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
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    gift_record_landing($options, $offer, $now, COM_isAnonUser());
}
if (!$campaign) {
    echo COM_createHTMLDocument('<p>' . gift_h($strings['unavailable']) . '</p>', array('pagetitle' => 'Gift'));
    exit;
}
$body = '<section><h1>' . gift_h($campaign['title']) . '</h1>';
if ($campaign['image_url'] !== '') {
    $body .= '<img alt="" style="max-width:100%;height:auto" src="' . gift_h($campaign['image_url']) . '">';
}
$body .= '<p>' . nl2br(gift_h($campaign['description'])) . '</p>';
if (!$uid) {
    $body .= '<p>' . gift_h($strings['member']) . '</p>';
    if (COM_isAnonUser() && empty($_CONF['disable_new_user_registration'])) {
        $body .= '<p><a href="' . gift_h($_CONF['site_url'] . '/users.php?mode=new') . '">' . gift_h($strings['register']) . '</a></p>';
    }
    if (COM_isAnonUser()) {
        $body .= '<p><a href="' . gift_h($_CONF['site_url'] . '/users.php') . '">' . gift_h($strings['signin']) . '</a></p>';
    }
} else {
    $token = SEC_createToken();
    foreach ($files as $index => $filename) {
        $body .= '<form method="post" action="' . gift_h($target) . '">'
            . '<input type="hidden" name="' . CSRF_TOKEN . '" value="' . gift_h($token) . '">'
            . '<input type="hidden" name="campaign" value="' . (int) $campaign['id'] . '">'
            . '<button type="submit" name="file" value="' . $index . '">'
            . gift_h($strings['retrieve'] . ': ' . $filename) . '</button></form>';
    }
}
echo COM_createHTMLDocument($body . '</section>', array('pagetitle' => $campaign['title']));
