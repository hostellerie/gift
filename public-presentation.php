<?php
/**
 * Gift 0.7.0 | public-presentation.php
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
    return strpos(strtolower(COM_getLanguage()), 'french') === 0 ? 'fr' : 'en';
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
 * Resolve the featured image of the displayed gift, including a publication override.
 * @param array $offer The selected campaign and eligible source.
 * @return array Safe image URL and its matching plain alternative text.
 */
function gift_public_media(array $offer)
{
    $campaign = $offer['campaign'];
    $presentation = gift_presentation($campaign);
    $source = isset($offer['source']) ? $offer['source'] : null;
    if ($source && isset($source['campaign_id'], $source['image_url'])
        && (string) $source['campaign_id'] === (string) $campaign['id']) {
        $image = gift_public_url($source['image_url']);
        if ($image !== '') {
            return array('url' => $image, 'alt' => isset($source['image_alt']) && is_string($source['image_alt']) ? $source['image_alt'] : '');
        }
    }
    return array('url' => gift_public_url($campaign['image_url']),
        'alt' => isset($presentation['image_alt']) ? $presentation['image_alt'] : '');
}

/**
 * Produce escaped Open Graph tags for the selected public gift, not private resources.
 * @param array $offer The selected campaign and source.
 * @param string $target Absolute public gift reference.
 * @return string Head markup, empty when there is no featured image.
 */
function gift_public_share_head(array $offer, $target)
{
    $media = gift_public_media($offer);
    if ($media['url'] === '') {
        return '';
    }
    $values = array('og:title' => $offer['campaign']['title'], 'og:type' => 'website',
        'og:url' => gift_public_url($target), 'og:image' => $media['url'], 'og:image:alt' => $media['alt']);
    $html = '';
    foreach ($values as $property => $value) {
        if ($value !== '') {
            $html .= '<meta property="' . gift_h($property) . '" content="' . gift_h($value) . '">' . "\n";
        }
    }
    return $html;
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
 * Use the native theme layout by default; optionally omit both sidebar columns.
 *
 * @param string $body Rendered plugin fragment.
 * @param string $title Plain document title.
 * @param int $status HTTP status to pass to the native theme.
 * @param string $headerCode Trusted plugin-generated head markup.
 * @return string Full Geeklog document.
 */
function gift_public_document($body, $title = 'Gift', $status = 200, $headerCode = '')
{
    gift_register_public_assets();
    // Core defaults rightblock to -1, which delegates to show_right_blocks and may hide it.
    $information = array('pagetitle' => gift_h($title), 'httpstatus' => $status,
        'what' => 'menu', 'rightblock' => true);
    if ($headerCode !== '') {
        $information['headercode'] = $headerCode;
    }
    $c = config::get_instance();
    $settings = $c->group_exists('gift') ? $c->get_config('gift') : array();
    if (isset($settings['public_columns']) && in_array($settings['public_columns'], array(0, '0', false), true)) {
        $information['what'] = 'none';
        $information['rightblock'] = false;
        // Only public Gift content fills the space freed by both sidebars.
        $body = '<div class="gift-public--wide">' . $body . '</div>';
    }
    // Ask Core for both sides explicitly; block eligibility and theme visibility remain native.
    return COM_createHTMLDocument($body, $information);
}

/**
 * Render an error state without showing actions or campaign metadata.
 *
 * @param string $message Plain localized public status.
 * @param int $status Desired HTTP status.
 * @return string Full native document.
 */
function gift_public_message($message, $status = 200)
{
    $labels = gift_public_strings();
    return gift_public_document(gift_public_template('message', array(
        'message' => gift_h($message),
        'title' => gift_h($labels['empty_title']),
        'language' => gift_public_language(),
        'empty' => false, 'action' => false, 'action_url' => '', 'action_label' => '',
    )), $labels['empty_title'], $status);
}

/**
 * Resolve plain localized empty-page copy, ignoring malformed stored data.
 *
 * @param mixed $value Optional configured text.
 * @param string $fallback Language-specific default.
 * @param int $limit Maximum UTF-8 byte length.
 * @return string Valid plain text, not HTML.
 */
function gift_empty_text($value, $fallback, $limit)
{
    return is_string($value) && strlen($value) <= $limit && preg_match('//u', $value)
        && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $value)
        && trim($value) !== '' ? trim($value) : $fallback;
}

/**
 * Resolve the public empty state without creating download or tracking actions.
 *
 * @param array $options Native site configuration.
 * @param bool $preview Whether actions must be inert.
 * @return array Resolved title, message and safe optional link.
 */
function gift_public_empty_settings(array $options, $preview = false)
{
    global $_CONF;
    $labels = gift_public_strings();
    $url = isset($options['empty_action_url']) ? gift_public_url(trim(is_string($options['empty_action_url'])
        ? $options['empty_action_url'] : '')) : '';
    if ($url === '') {
        $url = gift_public_url(rtrim($_CONF['site_url'], '/') . '/');
    }
    $enabled = !array_key_exists('empty_action_enabled', $options)
        || in_array($options['empty_action_enabled'], array(1, '1', true), true);
    return array(
        'title' => gift_empty_text(isset($options['empty_title']) ? $options['empty_title'] : '', $labels['empty_title'], 160),
        'message' => gift_empty_text(isset($options['empty_message']) ? $options['empty_message'] : '', $labels['empty_message'], 1000),
        'action_label' => gift_empty_text(isset($options['empty_action_label']) ? $options['empty_action_label'] : '', $labels['empty_action_label'], 100),
        'action_url' => !$preview && $enabled ? $url : '',
    );
}

/**
 * Render the localized, configurable empty-state fragment, with safe text and URL.
 *
 * @param array $settings Resolved empty-state settings.
 * @return string Rendered public fragment.
 */
function gift_public_empty_fragment(array $settings)
{
    return gift_public_template('message', array(
        'language' => gift_public_language(), 'empty' => true,
        'title' => gift_h($settings['title']), 'message' => gift_h($settings['message']),
        'action' => $settings['action_url'] !== '', 'action_url' => gift_h($settings['action_url']),
        'action_label' => gift_h($settings['action_label']),
    ));
}

/**
 * Render the empty page as a native document, distinct from error responses.
 *
 * @param array $options Resolved installation settings.
 * @return string Complete document.
 */
function gift_public_unavailable(array $options)
{
    $settings = gift_public_empty_settings($options);
    return gift_public_document(gift_public_empty_fragment($settings), $settings['title']);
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
    $valid = array();
    foreach ($files as $index => $filename) {
        // Invalid records cannot acquire a working form/button in public or preview.
        if (!is_string($filename) || !ctype_digit((string) $index)
            || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,149}\z/D', $filename)) {
            continue;
        }
        $valid[$index] = true;
    }
    if (!$valid) {
        return '';
    }
    $preview = !empty($view['preview']);
    $token = $preview ? '' : SEC_createToken();
    $result = '';
    $position = 0;
    $total = count($valid);
    foreach ($valid as $index => $unused) {
        ++$position;
        $label = $presentation['cta_members'] !== '' ? $presentation['cta_members'] : $base['retrieve'];
        if ($total > 1) {
            $label .= ' (' . $position . '/' . $total . ')';
        }
        $result .= gift_public_template('download', array(
            'preview' => $preview,
            'target' => !$preview && isset($view['target']) ? gift_h($view['target']) : '',
            'csrf_name' => !$preview ? gift_h(CSRF_TOKEN) : '',
            'csrf' => gift_h($token),
            'campaign_id' => (int) $campaign['id'],
            'file_index' => (int) $index,
            'label' => gift_h($label),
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
        return gift_public_empty_fragment(gift_public_empty_settings(
            isset($view['options']) && is_array($view['options']) ? $view['options'] : array(), $preview));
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
    $accessMode = $presentation['access_mode'];
    if (!empty($offer['source']['access_mode'])
        && in_array($offer['source']['access_mode'], array('reactivation', 'acquisition', 'balanced'), true)) {
        $accessMode = $offer['source']['access_mode'];
    }
    $acquisition = $signup && $accessMode === 'acquisition';
    $balanced = $signup && $accessMode === 'balanced';
    $primaryLabel = $acquisition ? $presentation['cta_guests'] : '';
    $media = gift_public_media($offer);
    $image = $media['url'];
    $imageAlt = $media['alt'];
    $thanks = !empty($presentation['thank_you']) ? $presentation['thank_you'] : $labels['thanks'];
    $primary = $files;
    if ($login) {
        $action = $acquisition ? 'signup' : 'login';
        $actionLabel = $acquisition ? $base['register'] : $base['gift_signin'];
        $primary = gift_public_template('primary-action', array(
            'preview' => $preview,
            'href' => gift_h($target . $separator . 'start=' . $action),
            'label' => gift_h($primaryLabel !== '' ? $primaryLabel : $actionLabel),
        ));
        if ($balanced) {
            $primary .= gift_public_template('primary-action', array(
                'preview' => $preview,
                'href' => gift_h($target . $separator . 'start=signup'),
                'label' => gift_h($base['register']),
            ));
        }
    }
    if ($login && !$preview && isset($offer['source']['access_mode']) && $offer['source']['access_mode']==='email'
        && GiftEmail::ready() && strpos($target,'https://')===0) {
        $primary = GiftEmail::form($target,gift_public_language()==='fr').'<p><a href="'
            .gift_h($target.$separator.'start=login').'">'.gift_h($base['signin']).'</a></p>';
    }
    $earlyAction = $design === 'marketing' && $primary !== '' && (!$member || $memberContent === '');

    $accountActions = $login ? gift_public_template('account-actions', array(
        'preview' => $preview,
        'account_actions' => $login,
        'secondary_action' => $signup && !$balanced,
        'secondary_link' => gift_h($target . $separator . 'start=' . ($acquisition ? 'login' : 'signup')),
        'secondary_label' => gift_h($acquisition ? $base['signin'] : $base['register']),
        'recovery_link' => gift_h($target . $separator . 'start=recover'),
        'recovery_label' => gift_h($base['gift_recover']),
        'recovery_help' => gift_h($base['gift_recover_help']),
    )) : '';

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
        'subscription_panel' => $member && !$preview && isset($view['subscription_panel']) ? $view['subscription_panel'] : '',
        'account_actions_html' => $accountActions,
        'member_without_file' => $member && $files === '',
        'member_without_file_notice' => gift_h($labels['no_download']),
        'show_thanks' => $member && $files !== '',
        'thanks' => gift_h($thanks),
        'feedback' => gift_h($feedback),
        'feedback_help' => gift_h($labels['feedback_help']),
        'feedback_label' => gift_h($feedbackLabel),
    ));
}

/** Render only an optional email announcement preference, never audience-group internals.
 * @param int $uid Authenticated member.
 * @param string $target Canonical Gift form URL.
 * @param bool $account Whether rendered in native account settings.
 * @return string Escaped preference form or empty when no compatible provider is available.
 */
function gift_public_subscription_panel($uid, $target, $account = false)
{
    if ($uid < 2 || $uid !== gift_active_member()) {
        return '';
    }
    $status = gift_sb_status($uid);
    if (!$status) {
        return '';
    }
    $provider = gift_sb_provider('get', $uid);
    if ($provider === null) {
        return '';
    }
    $labels = gift_public_strings();
    $subscribed = $status['segment_enabled'] && !$status['email_held']
        && $provider['subscribed'] === true;
    return gift_public_template('subscriptions', array(
        'title' => gift_h($labels['email_title']),
        'email_message' => gift_h($labels[$subscribed ? 'email_on' : 'email_intro']),
        'email_action' => $subscribed ? 'unsubscribe' : 'subscribe',
        'email_action_label' => gift_h($labels[$subscribed ? 'email_unsubscribe' : 'email_subscribe']),
        'subscribed' => $subscribed,
        'context' => $account ? 'account' : 'gift',
        'target' => gift_h($target),
        'token_name' => gift_h(CSRF_TOKEN),
        'token' => gift_h(SEC_createToken()),
    ));
}

/** Render the separate audience preference in native account settings.
 * @param int $uid Authenticated member whose own profile is being edited.
 * @param string $target Canonical Gift form URL.
 * @return string Localized member preference markup or empty for unavailable accounts.
 */
function gift_account_preferences_panel($uid, $target)
{
    if ($uid < 2 || $uid !== gift_active_member()) {
        return '';
    }
    $status = gift_sb_status($uid);
    if (!$status) {
        return '';
    }
    $labels = gift_public_strings();
    $enabled = $status['segment_enabled'];
    return gift_public_template('account-preferences', array(
        'title' => gift_h($labels['segment_title']),
        'segment_status' => gift_h($labels[$enabled ? 'segment_on' : 'segment_off']),
        'segment_action' => $enabled ? 'leave' : 'join',
        'segment_action_label' => gift_h($labels[$enabled ? 'segment_leave' : 'segment_join']),
        'target' => gift_h($target),
        'token_name' => gift_h(CSRF_TOKEN),
        'token' => gift_h(SEC_createToken()),
        'email_panel' => gift_public_subscription_panel($uid, $target, true),
    ));
}
