<?php
/**
 * Gift 0.6.2 | tests/admin_ui.php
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
    'access_mode' => 'reactivation', 'cta_guests' => '', 'cta_members' => '', 'thank_you' => '', 'feedback_label' => '',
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
$imageGalleryUrl = 'https://example.org/filemanager/index.php?Type=Image';
$op = 'campaign';
$errors = array('description' => true, 'presentation' => true);
ob_start();
require dirname(__DIR__) . '/admin/view.php';
$form = ob_get_clean();
gift_ui_check(strpos($form, 'gift-admin__campaign-list') === false
    && substr_count($form, '<form ') === 1
    && substr_count($form, '<details class="gift-admin__panel" open>') === 5, 'dedicated editor with five sections');
gift_ui_check(strpos($form, 'data-gift-gallery=') !== false && strpos($form, 'data-gift-image-preview') !== false, 'campaign native gallery chooser');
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

/** @return string Simulated Geeklog language after user preference resolution. */
function COM_getLanguage()
{
    return isset($GLOBALS['_CONF']['language']) ? $GLOBALS['_CONF']['language'] : 'english';
}

/** @return string Simulated Core document charset. */
function COM_getCharset()
{
    return $GLOBALS['gift_test_charset'];
}
$GLOBALS['gift_test_charset'] = 'UTF-8';
$_CONF = array('language' => 'french_utf-8');
require dirname(__DIR__) . '/config_language.php';
gift_ui_check($LANG_tab['gift']['tab_main'] === 'Paramètres Gift'
    && strpos($LANG_confignames['gift']['retention_days'], 'données') !== false,
    'UTF-8 native French configuration labels');
$GLOBALS['gift_test_charset'] = 'iso-8859-1';
gift_ui_check(gift_config_text('Paramètres Gift') === "Param\xe8tres Gift"
    && gift_config_text('données individuelles (30 à 365 jours)') === "donn\xe9es individuelles (30 \xe0 365 jours)",
    'legacy French configuration labels retain accents');
$fr = require dirname(__DIR__) . '/language/fr.php';
gift_ui_check(strpos(gift_config_text($fr['config_tooltip_measure']), "r\xe8gles") !== false,
    'legacy French native tooltip retains accents');
gift_ui_check(gift_config_text('30–365') === '30&ndash;365',
    'unrepresentable punctuation remains an HTML entity in legacy configuration');
$css = file_get_contents(dirname(__DIR__) . '/admin/gift-admin.css');
gift_ui_check(strpos($css, 'prefers-color-scheme') === false && strpos($css, 'background: transparent;') !== false,
    'administration does not switch theme based on browser dark preference');

$activeSection = 'publication';
$publicationAccessReady = true;
$publications = array();
$publicationForm = array('id' => 0, 'copy' => '', 'original_url' => '', 'enabled' => 1,
    'published_at' => '', 'campaign' => 1, 'channel' => 'facebook/post', 'access_mode' => 'balanced',
    'image_url' => 'https://example.org/image.png', 'image_alt' => 'Image');
$choices = array(1 => 'Gift');
$sourceChoices = array('facebook/post' => 'Facebook');
$op = '';
ob_start();
require dirname(__DIR__) . '/admin/view.php';
$publicationHtml = ob_get_clean();
gift_ui_check(strpos($publicationHtml, 'name="access_mode"') !== false
    && strpos($publicationHtml, 'value="balanced" selected') !== false
    && strpos($publicationHtml, 'name="image_url"') !== false
    && strpos($publicationHtml, 'https://example.org/image.png') !== false
    && strpos($publicationHtml, 'name="image_alt"') !== false
    && strpos($publicationHtml, 'data-gift-gallery=') !== false
    && strpos($publicationHtml, 'data-gift-image-preview') !== false, 'publication override and image fields');
