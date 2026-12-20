<?php
/**
 * Gift 0.5.0 | tests/admin_ui.php
 * Render isolated campaign list and editor fixtures without Geeklog services.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
define('VERSION', '2.2.3');
define('CSRF_TOKEN', 'gift-test-token');

/** @return bool Isolated bootstrap guard. */
function gift_enabled()
{
    return true;
}
/**
 * Escape fixture values.
 * @param mixed $value HTML value.
 * @return string Escaped value.
 */
function gift_h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
/** @return string Fixture locale. */
function gift_public_language()
{
    return 'en';
}
/**
 * Validate a rendered interface condition.
 * @param bool $condition Expected condition.
 * @param string $label Test name.
 * @return void
 */
function gift_ui_check($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo 'PASS ', $label, PHP_EOL;
}
require dirname(__DIR__) . '/admin/helpers.php';
require dirname(__DIR__) . '/domain.php';
$t = require dirname(__DIR__) . '/language/en.php';
$token = 'fixture';
$sectionLabels = array('campaign' => 'campaigns');
$activeSection = 'campaign';
$admin = '/admin/plugins/gift/index.php';
$configuration = '/admin/configuration.php';
$root = '/gift/';
$actionMenu = $message = $op = '';
$_SERVER['REQUEST_METHOD'] = 'GET';
$campaignEditor = false;
$preview = null;
$campaigns = array(array('id' => 1, 'title' => 'Gift <unsafe>', 'state' => 'active',
    'starts_at' => null, 'ends_at' => null));
$currentCampaign = $campaigns[0];
$options = array('current_id' => 1);
$presentationReady = $richPresentationReady = $newAudience = true;
$campaignForm = array('id' => 0, 'title' => 'New gift', 'description' => 'Fallback',
    'image_url' => '', 'starts' => '', 'ends' => '', 'state' => 'draft',
    'design' => 'minimal', 'palette' => 'slate', 'subtitle' => '', 'image_alt' => '',
    'cta_guests' => '', 'cta_members' => '', 'thank_you' => '', 'feedback_label' => '',
    'feedback_url' => '', 'background' => 'white', 'accent' => 'slate', 'font' => 'sans',
    'content_width' => 'standard', 'spacing' => 'standard', 'radius' => 'soft',
    'guest_mode' => 'plain', 'guest_content' => 'hello',
    'member_mode' => 'plain', 'member_content' => 'private');
$selectedResources = array('a.pdf');
$files = array('a.pdf' => 123);
$stateChoices = array('draft' => 'Draft', 'active' => 'Active');
$errors = array();
ob_start();
require dirname(__DIR__) . '/admin/view.php';
$list = ob_get_clean();
gift_ui_check(strpos($list, 'new=1#campaign-form') !== false
    && strpos($list, 'Gift &lt;unsafe&gt;') !== false
    && strpos($list, 'gift-admin__campaign-form') === false, 'compact list, escaped titles and explicit creation');
$campaignEditor = true;
$op = 'campaign';
$errors = array('description' => true, 'presentation' => true);
ob_start();
require dirname(__DIR__) . '/admin/view.php';
$form = ob_get_clean();
gift_ui_check(strpos($form, 'gift-admin__campaign-list') === false
    && substr_count($form, '<form ') === 1
    && substr_count($form, '<details class="gift-admin__panel" open>') === 5, 'dedicated editor with five sections');
foreach (array_keys($campaignForm) as $field) {
    gift_ui_check(substr_count($form, 'name="' . $field . '"') === 1, 'preserve field ' . $field);
}
gift_ui_check(substr_count($form, 'name="resources[]"') === 2
    && strpos($form, 'value="a.pdf" checked') !== false, 'preserve selected private files and sentinel');
gift_ui_check(strpos($form, 'class="gift-admin__advanced" open') !== false
    && strpos($form, 'class="gift-admin__advanced gift-admin__field--wide" open') !== false,
    'expand advanced groups with validation errors');
$html = '<p>Été — 🎁 &amp;</p>';
gift_ui_check(gift_admin_html_charset($html, 'UTF-8') === $html, 'UTF-8 unchanged');
gift_ui_check(gift_admin_html_charset($html, 'iso-8859-1') ===
    '<p>&#201;t&#233; &#8212; &#127873; &amp;</p>', 'legacy charset preserves accents, punctuation and emoji');
