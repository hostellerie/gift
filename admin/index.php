<?php
/**
 * Gift 0.6.2 | admin/index.php
 *
 * Native Gift administration entry point, protected by Gift ACL and CSRF.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
require_once dirname(dirname(dirname(__DIR__))) . '/lib-common.php';
if (!isset($_PLUGINS) || !in_array('gift', $_PLUGINS, true)) {
    http_response_code(404);
    exit;
}

require_once $_CONF['path'] . 'plugins/gift/runtime.php';
header('Cache-Control: private, no-store');
$t = gift_strings();
$giftLanguage = strtolower(COM_getLanguage());
$t += strpos($giftLanguage, 'french') === 0 ? array(
    'sync_members' => 'Synchronisation des membres', 'sync_total' => 'Comptes existants',
    'sync_eligible' => 'Comptes admissibles', 'sync_integrated' => 'Membres intégrés',
    'sync_cron_off' => 'Tâches planifiées désactivées', 'sync_cron_on' => 'Tâches planifiées configurées',
    'sync_continue' => 'Poursuivre la synchronisation (250 comptes maximum)',
    'sync_saved' => 'Lot traité.', 'sync_failed' => 'Synchronisation indisponible ou occupée. Réessayez.'
) : array(
    'sync_members' => 'Member synchronization', 'sync_total' => 'Existing accounts',
    'sync_eligible' => 'Eligible accounts', 'sync_integrated' => 'Integrated members',
    'sync_cron_off' => 'Scheduled tasks disabled', 'sync_cron_on' => 'Scheduled tasks configured',
    'sync_continue' => 'Continue synchronization (up to 250 accounts)',
    'sync_saved' => 'Batch processed.', 'sync_failed' => 'Synchronization unavailable or busy. Retry.'
);
if (!SEC_hasRights('gift.admin')) {
    http_response_code(403);
    echo COM_createHTMLDocument('<p>' . gift_h($t['denied']) . '</p>', array('pagetitle' => 'Gift'));
    exit;
}

$options = gift_options();
if (!$options) {
    http_response_code(503);
    echo COM_createHTMLDocument('<p>' . gift_h($t['upgrade_required']) . '</p>', array('pagetitle' => 'Gift'));
    exit;
}

require_once $_CONF['path'] . 'plugins/gift/auth.php';
require_once $_CONF['path'] . 'plugins/gift/stats.php';
require_once $_CONF['path'] . 'plugins/gift/presentation.php';
require_once $_CONF['path'] . 'plugins/gift/public-presentation.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/files.php';
require_once __DIR__ . '/actions.php';

$admin = $_CONF['site_admin_url'] . '/plugins/gift/index.php';
$configuration = $_CONF['site_admin_url'] . '/configuration.php';
$root = $_CONF['site_url'] . '/gift/';
$states = array('draft', 'scheduled', 'active', 'ended', 'archived');
$channels = array('facebook/post', 'facebook/reel', 'instagram/post', 'instagram/story', 'instagram/reel',
    'telegram/message', 'newsletter/newsletter', 'website/article');
$errors = array();
$success = isset($_GET['saved']) && is_string($_GET['saved']) ? $_GET['saved'] : '';
$feedbackKeys = array('sync_saved', 'sync_failed', 'saved', 'uploaded', 'deleted', 'current_saved');
$message = $success === '1' ? $t['saved'] : (in_array($success, $feedbackKeys, true) ? $t[$success] : '');
$op = '';
$sectionLabels = array('campaign' => 'campaigns', 'publication' => 'publications',
    'files' => 'nav_files', 'sync' => 'sync_members', 'reports' => 'reports', 'configuration' => 'native_configuration', 'help' => 'help');
$redirectAnchor = array('campaign' => 'campaign', 'publication' => 'publication', 'current' => 'campaign', 'settings' => 'campaign',
    'upload' => 'files', 'delete_file' => 'files');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!SEC_checkToken()) {
        http_response_code(403);
        echo COM_createHTMLDocument('<p>' . gift_h($t['denied']) . '</p>', array('pagetitle' => 'Gift'));
        exit;
    }
    $op = gift_admin_read($_POST, 'op', 20, $errors);
    if ($op === 'sync') {
        $feedback = gift_sb_ready() && gift_sb_batch() ? 'sync_saved' : 'sync_failed';
        COM_redirect($admin . '?section=sync&saved=' . $feedback . '#sync');
        exit;
    }
    $result = gift_admin_action($op, $_POST, $_FILES, $states, $errors);
    if ($result === null && isset($redirectAnchor[$op])) {
        $resultLabels = array('upload' => 'uploaded', 'delete_file' => 'deleted', 'current' => 'current_saved',
            'settings' => 'current_saved');
        $feedback = isset($resultLabels[$op]) ? $resultLabels[$op] : 'saved';
        COM_redirect($admin . '?section=' . $redirectAnchor[$op] . '&saved=' . $feedback . '#' . $redirectAnchor[$op]);
        exit;
    }
    $message = isset($t[$result]) ? $t[$result] : $t['invalid'];
    http_response_code(in_array($result, array('save_failed', 'storage_unavailable', 'file_delete_failed', 'upload_failed'), true) ? 503 : 400);
}

$sectionErrors = array();
$requested = gift_admin_read($_GET, 'section', 12, $sectionErrors);
$activeSection = 'campaign';
if (isset($redirectAnchor[$op])) {
    $activeSection = $redirectAnchor[$op];
} elseif (!$sectionErrors && $requested !== 'configuration' && isset($sectionLabels[$requested])) {
    $activeSection = $requested;
} elseif (isset($_GET['publication'])) {
    $activeSection = 'publication';
} elseif (isset($_GET['group']) || isset($_GET['from']) || isset($_GET['to'])) {
    $activeSection = 'reports';
}

$unicodeWarning = !gift_unicode_storage_ready() ? 'unicode_upgrade_required'
    : (!gift_unicode_connection_ready() ? 'unicode_connection_notice' : '');
$campaigns = gift_admin_rows("SELECT " . gift_unicode_select('gift_campaign') . " FROM {$_TABLES['gift_campaign']} ORDER BY id DESC");
$publications = gift_admin_rows("SELECT " . gift_unicode_select('gift_publication') . " FROM {$_TABLES['gift_publication']} ORDER BY id DESC");
if ($campaigns === null || $publications === null) {
    http_response_code(503);
    echo COM_createHTMLDocument('<p>' . gift_h($t['database_unavailable']) . '</p>', array('pagetitle' => 'Gift'));
    exit;
}
$choices = array(0 => $t['none']);
$labels = array(0 => $t['direct']);
$sourceChoices = array();
foreach ($campaigns as $row) {
    $choices[$row['id']] = $row['title'];
}
foreach ($publications as $row) {
    $labels[$row['id']] = $row['prefix'] . $row['id'];
}
foreach ($channels as $channel) {
    $sourceChoices[$channel] = $t[$channel];
}
$stateChoices = array();
foreach ($states as $state) {
    $stateChoices[$state] = $t[$state];
}
$reportGroups = array('total' => $t['total'], 'campaign' => $t['campaigns'],
    'publication' => $t['publications'], 'channel' => $t['channel']);

$preview = gift_campaign(gift_admin_query_id('preview'));
$previewMember = isset($_GET['audience']) && $_GET['audience'] === 'member';
// Keep the list, saved preview and editor separate. A rejected POST always returns to its editor.
$campaignEditor = $op === 'campaign' || (!$preview && (isset($_GET['campaign'])
    || (isset($_GET['new']) && $_GET['new'] === '1')));
$presentationReady = gift_presentation_sql_available();
$richPresentationReady = gift_presentation_rich_available();
$lookupErrors = array();
$campaignId = $op === 'campaign' ? gift_admin_id($_POST, 'id', $lookupErrors) : gift_admin_query_id('campaign');
$c = gift_campaign($campaignId);
$c = $c ?: array('id' => 0, 'title' => '', 'description' => '', 'resources' => '[]', 'image_url' => '',
    'starts_at' => null, 'ends_at' => null, 'state' => 'draft');
$savedResources = json_decode($c['resources'], true);
$savedResources = is_array($savedResources) ? array_values(array_filter($savedResources, 'is_string')) : array();
$selectedResources = $savedResources;
$campaignForm = array('id' => $c['id'], 'title' => $c['title'], 'description' => $c['description'],
    'image_url' => $c['image_url'], 'starts' => gift_admin_datetime($c['starts_at']),
    'ends' => gift_admin_datetime($c['ends_at']), 'state' => $c['state']);
if ($presentationReady) {
    $campaignForm += gift_presentation($c);
}
$newAudience = $richPresentationReady && (int) $campaignForm['id'] === 0 && $op !== 'campaign';
if ($newAudience) {
    // Old NULL values inherit their historic description. New campaigns start with
    // visible, empty editors (plain text without the native JavaScript adapter).
    $campaignForm['guest_content'] = '';
    $campaignForm['member_content'] = '';
}
if ($op === 'campaign') {
    // Failed requests may contain unfiltered markup, which must never enter the visual editor.
    $safeRefill = $_POST;
    foreach (array('guest', 'member') as $audience) {
        $modeKey = $audience . '_mode';
        $contentKey = $audience . '_content';
        $inheritKey = $audience . '_inherit';
        if (isset($safeRefill[$inheritKey]) && $safeRefill[$inheritKey] === '1') {
            $safeRefill[$modeKey] = 'plain';
            unset($safeRefill[$contentKey]);
            $campaignForm[$contentKey] = null;
        } elseif ((isset($safeRefill[$modeKey]) ? $safeRefill[$modeKey]
                : (isset($campaignForm[$modeKey]) ? $campaignForm[$modeKey] : 'plain')) === 'html'
            && isset($safeRefill[$contentKey]) && is_string($safeRefill[$contentKey])) {
            $clean = gift_presentation_clean_html($safeRefill[$contentKey]);
            if ($clean === false) {
                unset($safeRefill[$modeKey], $safeRefill[$contentKey]);
            } else {
                $safeRefill[$contentKey] = $clean;
            }
        } elseif (isset($safeRefill[$modeKey]) && $safeRefill[$modeKey] !== 'plain') {
            unset($safeRefill[$modeKey], $safeRefill[$contentKey]);
        }
    }
    $campaignForm = gift_admin_refill($campaignForm, $safeRefill);
    $resourceErrors = array();
    $submittedResources = gift_admin_campaign_resources($_POST, $resourceErrors);
    if (!$resourceErrors) {
        $selectedResources = $submittedResources;
    } else {
        // On a malformed payload, preserve the known saved selection rather than
        // implicitly presenting the campaign as empty on the next valid submission.
        $targetId = gift_admin_id($_POST, 'id', $resourceErrors);
        $target = $targetId > 0 ? gift_campaign($targetId) : null;
        $saved = $target ? json_decode($target['resources'], true) : null;
        $selectedResources = is_array($saved) ? array_values(array_filter($saved, 'is_string')) : $savedResources;
    }
}

$publicationAccessReady = gift_schema_has_0510();
$publicationForm = array('id' => 0, 'copy' => '', 'original_url' => '', 'enabled' => 1, 'access_mode' => 'inherit',
    'image_url' => '', 'image_alt' => '', 'published_at' => '', 'campaign' => 0, 'channel' => 'facebook/post');
$publicationId = $op === 'publication' ? gift_admin_id($_POST, 'id', $lookupErrors) : gift_admin_query_id('publication');
foreach ($publications as $row) {
    if ($publicationId === (int) $row['id']) {
        $publicationForm = array('id' => $row['id'], 'copy' => $row['copy'], 'original_url' => $row['original_url'],
            'enabled' => $row['enabled'], 'published_at' => gift_admin_datetime($row['published_at']),
            'campaign' => $row['campaign_id'], 'channel' => '',
            'access_mode' => isset($row['access_mode']) ? $row['access_mode'] : 'inherit',
            'image_url' => isset($row['image_url']) ? $row['image_url'] : '',
            'image_alt' => isset($row['image_alt']) ? $row['image_alt'] : '');
        break;
    }
}
if ($op === 'publication') {
    $publicationForm['enabled'] = isset($_POST['enabled']) && is_string($_POST['enabled']) ? 1 : 0;
    unset($_POST['enabled']);
    $publicationForm = gift_admin_refill($publicationForm, $_POST);
}

$currentCampaign = gift_campaign((int) $options['current_id']);
$directory = gift_admin_storage();
$files = gift_admin_files($directory);
$references = gift_admin_references($campaigns);

$reportErrors = array();
$group = gift_admin_read($_GET, 'group', 11, $reportErrors);
$group = $group === '' ? 'total' : $group;
$from = gift_admin_read($_GET, 'from', 10, $reportErrors);
$to = gift_admin_read($_GET, 'to', 10, $reportErrors);
$today = new DateTimeImmutable('today', gift_timezone());
if ($from === '' && $to === '' && !$reportErrors) {
    $from = $today->modify('-29 days')->format('Y-m-d');
    $to = $today->format('Y-m-d');
}
if (!isset($reportGroups[$group])) {
    $reportErrors['group'] = true;
}
if (!gift_admin_date($from)) {
    $reportErrors['from'] = true;
}
if (!gift_admin_date($to)) {
    $reportErrors['to'] = true;
}
if (!$reportErrors && $to < $from) {
    $reportErrors['to'] = true;
}
// Keep rejected input visible when the validation error was length/encoding.
$periodInput = gift_admin_refill(array('from' => $from, 'to' => $to, 'group' => $group), $_GET);
// The native Core scheduler can be disabled. An authorized dashboard view
// can also observe moderation changes and enforce individual-data retention.
$reportUpgrade = !gift_schema_has_030();
if ($activeSection === 'reports' && !$reportUpgrade && $_SERVER['REQUEST_METHOD'] === 'GET' && !$reportErrors) {
    gift_prune($options, time());
}
$report = $activeSection === 'reports' && !$reportUpgrade && !$reportErrors
    ? gift_stats_report($from, $to, $group) : null;

require_once $_CONF['path_system'] . 'lib-admin.php';
$actions = array();
// The campaign list and editor render their own contextual actions.
if ($activeSection === 'publication' && (int) $publicationForm['id'] > 0) {
    $actions[] = array('text' => $t['new_publication'], 'url' => $admin . '?section=publication#publication');
}
$actionMenu = $actions ? ADMIN_createMenu($actions, '') : '';

// Use Core's own gallery and authorization; Gift never exposes its private file library.
$imageGalleryUrl = '';
if (empty($_CONF['filemanager_disabled']) && (SEC_inGroup('Root') || SEC_inGroup('Filemanager Admin')
        || SEC_hasRights('filemanager.admin') || SEC_hasRights('story.edit') || SEC_hasRights('story.submit'))) {
    $imageGalleryUrl = rtrim($_CONF['site_url'], '/') . '/filemanager/index.php?Type=Image';
}
if (($activeSection === 'campaign' && $campaignEditor) || $activeSection === 'publication') {
    $_SCRIPTS->setJavaScriptFile('gift-image-picker', $_CONF['site_admin_url'] . '/plugins/gift/gift-admin-image.js?v='
        . rawurlencode(plugin_chkVersion_gift()), true);
}
$_SCRIPTS->setCSSFile('gift-admin', $_CONF['site_admin_url'] . '/plugins/gift/gift-admin.css?v='
    . rawurlencode(plugin_chkVersion_gift() . '-' . substr(sha1_file(__DIR__ . '/gift-admin.css'), 0, 12)));
if ($activeSection === 'campaign' && $campaignEditor && $richPresentationReady && function_exists('COM_setupAdvancedEditor')) {
    // The Core URL is site-relative even when admin has a custom directory or the site a URL prefix.
    $adminRelative = substr($_CONF['site_admin_url'], strlen(rtrim($_CONF['site_url'], '/')));
    if (strpos($_CONF['site_admin_url'], rtrim($_CONF['site_url'], '/') . '/') === 0) {
        COM_setupAdvancedEditor($adminRelative . '/plugins/gift/gift-admin-editor.js', 'gift.admin');
    }
} elseif ($activeSection === 'help') {
    $_SCRIPTS->setJavaScriptFile('gift-help', $_CONF['site_admin_url'] . '/plugins/gift/gift-admin-help.js?v='
        . rawurlencode(plugin_chkVersion_gift()), true);
}
$token = SEC_createToken();
ob_start();
require __DIR__ . '/view.php';
$body = ob_get_clean();
// The plugin dictionaries and content are UTF-8, even on legacy Core locales.
$body = gift_admin_html_charset($body, COM_getCharset());
echo COM_createHTMLDocument($body, array('pagetitle' => 'Gift'));
