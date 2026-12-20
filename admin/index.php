<?php
/** Gift campaign editing and reporting, protected by the native Gift permission. @package Gift */
require_once dirname(dirname(dirname(__DIR__))) . '/lib-common.php';
if (!isset($_PLUGINS) || !in_array('gift', $_PLUGINS, true)) {
    http_response_code(404);
    exit;
}
require_once $_CONF['path'] . 'plugins/gift/runtime.php';
header('Cache-Control: private, no-store');
$t = gift_strings();
if (!SEC_hasRights('gift.admin')) {
    http_response_code(403);
    echo COM_createHTMLDocument('<p>' . gift_h($t['denied']) . '</p>', array('pagetitle'=>'Gift'));
    exit;
}

/** Read a scalar input; invalid types and lengths cannot pass field validation. */
function gift_input(array $input, $key, $limit)
{
    if (!isset($input[$key]) || !is_string($input[$key])) {
        return '';
    }
    $value = trim($input[$key]);
    return strlen($value) <= $limit && preg_match('//u', $value) ? $value : '';
}

/** Accept only ordinary HTTP(S) URLs without embedded credentials. */
function gift_url($url)
{
    if ($url === '') {
        return true;
    }
    $parsed = parse_url($url);
    return filter_var($url, FILTER_VALIDATE_URL) && is_array($parsed)
        && isset($parsed['scheme'], $parsed['host']) && in_array(strtolower($parsed['scheme']), array('http', 'https'), true)
        && !isset($parsed['user']) && !isset($parsed['pass']);
}

/** Render null or a UTC-epoch date as an edit field in the configured time zone. */
function gift_datetime($timestamp, $format)
{
    if ($timestamp === null) {
        return '';
    }
    $d = new DateTimeImmutable('@' . (int) $timestamp);
    return $d->setTimezone(gift_timezone())->format($format);
}

/** Render an explicitly labelled HTML form field. */
function gift_field($label, $name, $value, $type)
{
    if ($type === 'textarea') {
        $input = '<textarea name="' . gift_h($name) . '" rows="4">' . gift_h($value) . '</textarea>';
    } else {
        $input = '<input type="' . gift_h($type) . '" name="' . gift_h($name) . '" value="' . gift_h($value) . '">';
    }
    return '<p><label>' . gift_h($label) . ' ' . $input . '</label></p>';
}

/** Render one labelled select element. */
function gift_select($label, $name, array $choices, $selected)
{
    $html = '<p><label>' . gift_h($label) . ' <select name="' . gift_h($name) . '">';
    foreach ($choices as $key => $title) {
        $html .= '<option value="' . gift_h($key) . '"' . ((string) $key === (string) $selected ? ' selected' : '') . '>'
            . gift_h($title) . '</option>';
    }
    return $html . '</select></label></p>';
}

/** Safely read a result list. */
function gift_rows($sql)
{
    $out = array();
    $res = DB_query($sql, 1);
    if ($res) {
        while ($row = DB_fetchArray($res, false)) {
            $out[] = $row;
        }
    }
    return $out;
}

$admin = $_CONF['site_admin_url'] . '/plugins/gift/index.php';
$root = $_CONF['site_url'] . '/gift/';
$states = array('draft', 'scheduled', 'active', 'ended', 'archived');
$channels = array('facebook/post','facebook/reel','instagram/post','instagram/story','instagram/reel',
    'telegram/message','newsletter/newsletter','website/article');
$options = gift_options();
if (!$options) {
    http_response_code(503);
    exit;
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $op = gift_input($_POST, 'op', 20);
    $id = (int) gift_input($_POST, 'id', 18);
    $sql = null;
    if (!SEC_checkToken()) {
        http_response_code(403);
        echo COM_createHTMLDocument('<p>' . gift_h($t['denied']) . '</p>');
        exit;
    }
    if ($op === 'campaign' && (!$id || gift_campaign($id))) {
        $title = gift_input($_POST, 'title', 180);
        $description = gift_input($_POST, 'description', 20000);
        $image = gift_input($_POST, 'image_url', 500);
        $state = gift_input($_POST, 'state', 12);
        $start = gift_input($_POST, 'starts', 16);
        $end = gift_input($_POST, 'ends', 16);
        $begins = $start === '' ? null : gift_local_timestamp($start, gift_timezone());
        $closes = $end === '' ? null : gift_local_timestamp($end, gift_timezone());
        $resources = array_values(array_unique(array_filter(array_map('trim',
            preg_split('/\R/u', gift_input($_POST, 'resources', 3000))), 'strlen')));
        $valid = count($resources) <= 15 && ($state === 'draft' || count($resources) > 0);
        foreach ($resources as $resource) {
            if (!gift_private_file(gift_resource_directory(), $_CONF['path_html'], $resource)) {
                $valid = false;
            }
        }
        if ($valid && $title !== '' && gift_url($image) && in_array($state, $states, true)
            && ($start === '' || $begins !== null) && ($end === '' || $closes !== null)
            && ($state !== 'scheduled' || $begins !== null)
            && ($begins === null || $closes === null || $begins < $closes)) {
            $fields = 'title=' . gift_sql($title) . ', description=' . gift_sql($description)
                . ', resources=' . gift_sql(json_encode($resources)) . ', image_url=' . gift_sql($image)
                . ', starts_at=' . ($begins === null ? 'NULL' : (string) $begins)
                . ', ends_at=' . ($closes === null ? 'NULL' : (string) $closes) . ', state=' . gift_sql($state);
            $sql = $id ? "UPDATE {$_TABLES['gift_campaign']} SET $fields WHERE id=$id"
                : "INSERT INTO {$_TABLES['gift_campaign']} SET $fields";
        }
    } elseif ($op === 'publication') {
        $cid = (int) gift_input($_POST, 'campaign', 18);
        $copy = gift_input($_POST, 'copy', 30000);
        $url = gift_input($_POST, 'original_url', 500);
        $date = gift_input($_POST, 'published_at', 16);
        $when = $date === '' ? null : gift_local_timestamp($date, gift_timezone());
        $channel = gift_input($_POST, 'channel', 30);
        $parts = explode('/', $channel, 2);
        $prefix = count($parts) === 2 ? gift_publication_prefix($parts[0], $parts[1]) : null;
        $enabled = isset($_POST['enabled']) ? 1 : 0;
        if (gift_url($url) && ($date === '' || $when !== null)) {
            $fields = 'copy=' . gift_sql($copy) . ', original_url=' . gift_sql($url) . ', enabled=' . $enabled
                . ', published_at=' . ($when === null ? 'NULL' : (string) $when);
            if ($id > 0) {
                // Once a label is issued, its prefix and original campaign are not editable.
                $sql = "UPDATE {$_TABLES['gift_publication']} SET $fields WHERE id=$id";
            } elseif ($prefix && gift_campaign($cid)) {
                $sql = "INSERT INTO {$_TABLES['gift_publication']} SET $fields, campaign_id=$cid, prefix=" . gift_sql($prefix);
            }
        }
    } elseif ($op === 'settings') {
        $current = (int) gift_input($_POST, 'current', 18);
        $measure = isset($_POST['measure']) ? 1 : 0;
        $days = (int) gift_input($_POST, 'retention', 3);
        if (($current === 0 || gift_campaign($current)) && $days >= 30 && $days <= 365) {
            $sql = "UPDATE {$_TABLES['gift_options']} SET current_id=$current,
                measure=$measure, retention_days=$days WHERE id=1";
        }
    }
    if ($sql === null || !DB_query($sql, 1) || DB_error()) {
        $message = $t['invalid'];
        http_response_code(400);
    } else {
        COM_redirect($admin . '?saved=1#' . $op);
        exit;
    }
}
if (isset($_GET['saved'])) {
    $message = $t['saved'];
}
gift_prune($options, time());
$token = SEC_createToken();
$form = '<form method="post" action="' . gift_h($admin) . '"><input type="hidden" name="' . CSRF_TOKEN
    . '" value="' . gift_h($token) . '">';
$save = '<p><button type="submit">' . gift_h($t['save']) . '</button></p></form>';
$campaigns = gift_rows("SELECT * FROM {$_TABLES['gift_campaign']} ORDER BY id DESC");
$publications = gift_rows("SELECT * FROM {$_TABLES['gift_publication']} ORDER BY id DESC");
$choices = array(0 => $t['none']);
$labels = array(0 => $t['direct']);
$sourceChoices = array();
foreach ($publications as $p) {
    $labels[$p['id']] = $p['prefix'] . $p['id'];
}
foreach ($channels as $channel) {
    $sourceChoices[$channel] = $channel;
}
$stateChoices = array();
foreach ($states as $state) {
    $stateChoices[$state] = $t[$state];
}
$body = '<h1>Gift</h1><p><a href="' . gift_h($root) . '">' . gift_h($root) . '</a></p><p role="status">' . gift_h($message) . '</p>';
$body .= '<h2 id="campaign">' . gift_h($t['campaigns']) . '</h2><ul>';
foreach ($campaigns as $row) {
    $choices[$row['id']] = $row['title'];
    $body .= '<li>' . gift_h($row['title']) . ' (' . gift_h($t[gift_campaign_state($row, time())]) . ') '
        . '<a href="?campaign=' . (int) $row['id'] . '#campaign">' . gift_h($t['edit']) . '</a> · '
        . '<a href="?preview=' . (int) $row['id'] . '#campaign">' . gift_h($t['preview']) . '</a></li>';
}
$body .= '</ul>';
$preview = gift_campaign((int) gift_input($_GET, 'preview', 18));
if ($preview) {
    $body .= '<section><h3>' . gift_h($preview['title']) . '</h3>';
    if ($preview['image_url'] !== '') {
        $body .= '<img alt="" style="max-width:100%;height:auto" src="' . gift_h($preview['image_url']) . '">';
    }
    $body .= '<p>' . nl2br(gift_h($preview['description'])) . '</p></section>';
}
$c = gift_campaign((int) gift_input($_GET, 'campaign', 18));
$c = $c ?: array('id'=>0, 'title'=>'', 'description'=>'', 'resources'=>'[]', 'image_url'=>'',
    'starts_at'=>null, 'ends_at'=>null, 'state'=>'draft');
$body .= $form . '<input type="hidden" name="op" value="campaign"><input type="hidden" name="id" value="' . (int) $c['id'] . '">'
    . gift_field($t['title'], 'title', $c['title'], 'text')
    . gift_field($t['description'], 'description', $c['description'], 'textarea')
    . '<p><code>' . gift_h(gift_resource_directory()) . '</code></p>'
    . gift_field($t['resources'], 'resources', implode(PHP_EOL, (array) json_decode($c['resources'], true)), 'textarea')
    . gift_field($t['image'], 'image_url', $c['image_url'], 'url')
    . gift_field($t['start'], 'starts', gift_datetime($c['starts_at'], 'Y-m-d\TH:i'), 'datetime-local')
    . gift_field($t['end'], 'ends', gift_datetime($c['ends_at'], 'Y-m-d\TH:i'), 'datetime-local')
    . gift_select($t['state'], 'state', $stateChoices, $c['state']) . $save;
$body .= '<h2 id="publication">' . gift_h($t['publications']) . '</h2><ul>';
$p = array('id'=>0, 'copy'=>'', 'original_url'=>'', 'enabled'=>1, 'published_at'=>null);
$publicationId = (int) gift_input($_GET, 'publication', 18);
foreach ($publications as $row) {
    $label = $labels[$row['id']];
    $url = $root . 'index.php?r=' . rawurlencode($label);
    $pretty = $root . $label;
    $body .= '<li><a href="' . gift_h($url) . '">' . gift_h($label) . '</a> <code>' . gift_h($pretty) . '</code>'
        . ' · <a href="?publication=' . (int) $row['id'] . '#publication">' . gift_h($t['edit']) . '</a></li>';
    if ($publicationId === (int) $row['id']) {
        $p = $row;
    }
}
$body .= '</ul>' . $form . '<input type="hidden" name="op" value="publication"><input type="hidden" name="id" value="' . (int) $p['id'] . '">';
if (!$p['id']) {
    $body .= gift_select($t['campaigns'], 'campaign', $choices, 0)
        . gift_select($t['source'], 'channel', $sourceChoices, 'facebook/post');
}
$body .= gift_field($t['text'], 'copy', $p['copy'], 'textarea') . gift_field($t['url'], 'original_url', $p['original_url'], 'url')
    . gift_field($t['date'], 'published_at', gift_datetime($p['published_at'], 'Y-m-d\TH:i'), 'datetime-local')
    . '<p><label><input type="checkbox" name="enabled"' . ($p['enabled'] ? ' checked' : '') . '> ' . gift_h($t['enabled']) . '</label></p>' . $save;
$body .= '<h2 id="settings">' . gift_h($t['settings']) . '</h2>' . $form . '<input type="hidden" name="op" value="settings">'
    . gift_select($t['current'], 'current', $choices, $options['current_id'])
    . '<p><label><input type="checkbox" name="measure"' . ($options['measure'] ? ' checked' : '') . '> ' . gift_h($t['tracking']) . '</label></p>'
    . gift_field($t['retention'], 'retention', $options['retention_days'], 'number') . $save;

$zone = gift_timezone();
$today = new DateTimeImmutable('today', $zone);
$from = gift_input($_GET, 'from', 10);
$to = gift_input($_GET, 'to', 10);
$begin = gift_local_timestamp($from . 'T00:00', $zone);
$last = gift_local_timestamp($to . 'T00:00', $zone);
if ($begin === null || $last === null || $last < $begin || $last - $begin > 86400 * 366) {
    $first = $today->modify('-29 days');
    $begin = $first->getTimestamp();
    $last = $today->getTimestamp();
    $from = $first->format('Y-m-d');
    $to = $today->format('Y-m-d');
}
$end = (new DateTimeImmutable('@' . $last))->setTimezone($zone)->modify('+1 day')->getTimestamp();
$dayRange = ' BETWEEN ' . gift_sql($from) . ' AND ' . gift_sql($to);
$body .= '<h2 id="reports">' . gift_h($t['reports']) . '</h2><form method="get" action="' . gift_h($admin) . '#reports">'
    . gift_field($t['start'], 'from', $from, 'date') . gift_field($t['end'], 'to', $to, 'date')
    . '<button type="submit">' . gift_h($t['filter']) . '</button></form>';
$reports = array(
    array('visits', "SELECT source_id,campaign_id,SUM(hits) AS num FROM {$_TABLES['gift_visit']}
        WHERE event_day $dayRange GROUP BY source_id,campaign_id"),
    array('confirmed', "SELECT source_id,0 AS campaign_id,COUNT(*) AS num FROM {$_TABLES['gift_acquisition']}
        WHERE confirmed_at >= $begin AND confirmed_at < $end GROUP BY source_id"),
    array('unique', "SELECT source_id,campaign_id,COUNT(*) AS num FROM {$_TABLES['gift_retrieval']}
        WHERE first_at >= $begin AND first_at < $end GROUP BY source_id,campaign_id"),
    array('existing', "SELECT source_id,campaign_id,COUNT(*) AS num FROM {$_TABLES['gift_retrieval']}
        WHERE member_kind=0 AND first_at >= $begin AND first_at < $end GROUP BY source_id,campaign_id"),
);
foreach ($reports as $report) {
    $body .= '<h3>' . gift_h($t[$report[0]]) . '</h3><ul>';
    foreach (gift_rows($report[1]) as $row) {
        $source = isset($labels[$row['source_id']]) ? $labels[$row['source_id']] : $t['direct'];
        $delivered = isset($choices[$row['campaign_id']]) && $row['campaign_id'] ? ' · ' . $choices[$row['campaign_id']] : '';
        $body .= '<li>' . gift_h($source . $delivered) . ': ' . (int) $row['num'] . '</li>';
    }
    $body .= '</ul>';
}
echo COM_createHTMLDocument($body, array('pagetitle' => 'Gift'));
