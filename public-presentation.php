<?php
/**
 * Gift 0.5.0 | public-presentation.php
 * Shared theme-independent presentation for live pages and safe previews.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Know the language of the localized Gift fragment even under a theme that
 * renders the surrounding HTML document with another language.
 *
 * @return string BCP 47 language tag for available Gift presentation labels.
 */
function gift_public_language()
{
    return strpos(strtolower(COM_getLanguageName()), 'french') === 0 ? 'fr' : 'en';
}

/**
 * Load the localized presentation-only dictionary with an English fallback.
 *
 * @return array Labels for optional panel, previews and unavailable content.
 */
function gift_public_strings()
{
    $fallback = require __DIR__ . '/language/public-en.php';
    return gift_public_language() === 'fr'
        ? array_merge($fallback, require __DIR__ . '/language/public-fr.php') : $fallback;
}

/**
 * Load a versioned public stylesheet through the native Geeklog resource manager.
 *
 * @return void
 */
function gift_register_public_assets()
{
    global $_CONF, $_SCRIPTS;
    static $registered = false;
    if ($registered || !is_object($_SCRIPTS)) {
        return;
    }
    $version = plugin_chkVersion_gift();
    $path = rtrim($_CONF['path_html'], '/\\') . '/gift/css/public.css';
    if (is_file($path)) {
        $version .= '-' . filemtime($path);
    }
    // Use an absolute same-site URL: the legacy resource manager expects
    // filesystem existence for relative paths, which cannot carry ?v=.
    $url = rtrim($_CONF['site_url'], '/') . '/gift/css/public.css?v=' . rawurlencode($version);
    $registered = $_SCRIPTS->setCSSFile('gift-public', $url, false, array(), 150, 'plugin');
}

/**
 * Resolve an optional media/feedback value to a usable HTTP(S) URL, not markup.
 *
 * @param mixed $value Stored campaign value.
 * @return string Valid URL or empty string.
 */
function gift_public_url($value)
{
    if (!is_string($value) || !filter_var($value, FILTER_VALIDATE_URL)) {
        return '';
    }
    $parts = parse_url($value);
    return is_array($parts) && isset($parts['scheme'], $parts['host'])
        && in_array(strtolower($parts['scheme']), array('http', 'https'), true)
        && !isset($parts['user']) && !isset($parts['pass']) ? $value : '';
}

/**
 * Render one owned public template through Geeklog.
 *
 * @param string $file Fixed plugin-owned template basename.
 * @param array $values Already escaped text/attributes or trusted rendered fragments.
 * @return string Rendered theme-compatible fragment.
 */
function gift_public_template($file, array $values)
{
    $template = COM_newTemplate(CTL_plugin_templatePath('gift', 'public'));
    $template->set_file('gift_body', $file . '.thtml');
    $template->set_var($values);
    return $template->finish($template->parse('gift_result', 'gift_body'));
}

/**
 * Provide a simple readable native document without side blocks.
 *
 * @param string $body Rendered plugin fragment.
 * @param string $title Plain document title.
 * @param int $status HTTP status to pass to the native theme.
 * @return string Full Geeklog document.
 */
function gift_public_document($body, $title = 'Gift', $status = 200)
{
    gift_register_public_assets();
    return COM_createHTMLDocument($body, array(
        'pagetitle' => $title, 'what' => 'none', 'rightblock' => false, 'httpstatus' => $status
    ));
}

/**
 * Render an empty or error state without showing actions or campaign metadata.
 *
 * @param string $message Plain localized public status.
 * @param int $status Desired HTTP status.
 * @return string Full native document.
 */
function gift_public_message($message, $status = 200)
{
    return gift_public_document(gift_public_template('message', array(
        'message' => gift_h($message),
        'title' => 'Gift',
        'language' => gift_public_language(),
    )), 'Gift', $status);
}

/**
 * Render authorized delivery buttons or corresponding inert preview controls.
 *
 * @param array $campaign Current campaign data.
 * @param array $view Presentation context (target only on public page).
 * @param array $presentation Validated fields from the model.
 * @param array $base Existing core Gift dictionary.
 * @return string Safe rendered forms or preview buttons.
 */
function gift_public_files(array $campaign, array $view, array $presentation, array $base)
{
    $files = json_decode($campaign['resources'], true);
    if (!is_array($files) || !$files) {
        return '';
    }
    $preview = !empty($view['preview']);
    $token = $preview ? '' : SEC_createToken();
    $result = '';
    foreach ($files as $index => $filename) {
        // Invalid records cannot acquire a working form/button in public or preview.
        if (!is_string($filename) || !ctype_digit((string) $index)
            || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,149}\z/D', $filename)) {
            continue;
        }
        $label = $presentation['cta_members'] !== '' ? $presentation['cta_members'] : $base['retrieve'];
        $result .= gift_public_template('download', array(
            'preview' => $preview,
            'target' => !$preview && isset($view['target']) ? gift_h($view['target']) : '',
            'csrf_name' => !$preview ? gift_h(CSRF_TOKEN) : '',
            'csrf' => gift_h($token),
            'campaign_id' => (int) $campaign['id'],
            'file_index' => (int) $index,
            'label' => gift_h($label),
            'filename' => gift_h($filename),
        ));
    }
    return $result;
}

/**
 * Build CSS classes exclusively from the supported presentation presets.
 *
 * @param array $presentation Validated campaign presentation.
 * @return string Safe space-delimited class names.
 */
function gift_public_style_classes(array $presentation)
{
    $choices = array(
        'background' => array('white', 'neutral', 'warm', 'light_blue'),
        'font' => array('sans', 'serif'),
        'content_width' => array('standard', 'narrow', 'wide'),
        'spacing' => array('standard', 'compact', 'airy'),
        'radius' => array('soft', 'square', 'round'),
    );
    $classes = array();
    foreach ($choices as $key => $options) {
        // Default values keep the wrapping and typography of existing campaigns.
        $value = isset($presentation[$key]) && in_array($presentation[$key], $options, true)
            ? $presentation[$key] : $options[0];
        $classes[] = 'gift-style--' . str_replace('_', '-', $key) . '-' . str_replace('_', '-', $value);
    }
    return implode(' ', $classes);
}

/**
 * Render the same campaign template in public and admin preview contexts.
 *
 * @param array $offer Selected campaign and attribution context.
 * @param array $view Flags: preview, member, anonymous, can_register, navigation, target.
 * @return string A semantic fragment. Preview never builds actions, creates a token or counts a visit.
 */
function gift_render_public(array $offer, array $view = array())
{
    global $_CONF;
    $campaign = $offer['campaign'];
    $base = gift_strings();
    $labels = gift_public_strings();
    $preview = !empty($view['preview']);
    $member = !empty($view['member']) && ($preview || gift_active_member() > 0);
    gift_register_public_assets();
    if (!$campaign) {
        return gift_public_template('message', array(
            'title' => 'Gift', 'message' => gift_h($base['unavailable']),
            'language' => gift_public_language(),
        ));
    }
    $presentation = gift_presentation($campaign);
    $design = in_array($presentation['design'], array('minimal', 'editorial', 'marketing'), true)
        ? $presentation['design'] : 'minimal';
    $accent = !empty($presentation['accent']) ? $presentation['accent'] : $presentation['palette'];
    $palette = in_array($accent, array('slate', 'teal', 'indigo'), true) ? $accent : 'slate';
    $guestContent = gift_presentation_content($presentation, 'guest', $campaign['description'], $preview);
    $memberContent = $member ? gift_presentation_content($presentation, 'member', '', $preview) : '';
    $anonymous = $preview ? !$member : !empty($view['anonymous']);
    $canRegister = isset($view['can_register']) ? !empty($view['can_register'])
        : empty($_CONF['disable_new_user_registration']);
    $signup = $anonymous && $canRegister;
    $login = $anonymous;
    $target = !$preview && isset($view['target']) ? $view['target'] : '';
    $separator = strpos($target, '?') === false ? '?' : '&';
    $files = $member ? gift_public_files($campaign, $view, $presentation, $base) : '';
    $feedback = $files !== '' ? gift_public_url($presentation['feedback_url']) : '';
    $feedbackLabel = $presentation['feedback_label'] !== '' ? $presentation['feedback_label'] : $labels['feedback'];
    $primaryLabel = $presentation['cta_guests'];
    $image = gift_public_url($campaign['image_url']);
    $imageAlt = isset($presentation['image_alt']) ? $presentation['image_alt'] : '';
    $thanks = !empty($presentation['thank_you']) ? $presentation['thank_you'] : $labels['thanks'];
    $primary = $files;
    if ($login) {
        $action = $signup ? 'signup' : 'login';
        $actionLabel = $signup ? $base['register'] : $base['signin'];
        $primary = gift_public_template('primary-action', array(
            'preview' => $preview,
            'href' => gift_h($target . $separator . 'start=' . $action),
            'label' => gift_h($primaryLabel !== '' ? $primaryLabel : $actionLabel),
        ));
    }
    $earlyAction = $design === 'marketing' && $primary !== '' && (!$member || $memberContent === '');

    return gift_public_template('campaign', array(
        'preview' => $preview,
        'language' => gift_public_language(),
        'preview_notice' => gift_h($labels['preview_notice']),
        'design' => $design,
        'palette' => $palette,
        'style_classes' => gift_public_style_classes($presentation),
        // Preview is embedded beneath the administration H1.
        'heading' => $preview ? 'h2' : 'h1',
        'heading_id' => 'gift-' . ($preview ? 'preview-' : 'title-') . (int) $campaign['id'],
        'title' => gift_h($campaign['title']),
        'show_subtitle' => $presentation['subtitle'] !== '',
        'subtitle' => gift_h($presentation['subtitle']),
        'guest_content' => $guestContent,
        'member_content' => $memberContent,
        'has_image_class' => $image === '' ? '' : 'gift-page__hero--with-media',
        'image' => gift_h($image),
        'image_alt' => gift_h($imageAlt),
        'pending' => !$preview && isset($view['navigation']) && $view['navigation'] === 'pending',
        'pending_label' => gift_h($base['return_pending']),
        'member_notice' => gift_h($base['member']),
        'guest' => !$member,
        'early_primary' => $earlyAction ? $primary : '',
        'body_primary' => !$earlyAction ? $primary : '',
        'secondary_login' => $login && $signup,
        'login_link' => gift_h($target . $separator . 'start=login'),
        'login_label' => gift_h($base['signin']),
        'member_without_file' => $member && $files === '',
        'member_without_file_notice' => gift_h($labels['no_download']),
        'show_thanks' => $member && $files !== '',
        'thanks' => gift_h($thanks),
        'feedback' => gift_h($feedback),
        'feedback_help' => gift_h($labels['feedback_help']),
        'feedback_label' => gift_h($feedbackLabel),
    ));
}
