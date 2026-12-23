<?php
/**
 * Gift 0.5.10 | presentation.php
 * Validate presentation-only campaign options and provide a safe legacy read model.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Supply defaults when a campaign predates presentation options.
 *
 * @return array Default landing-page presentation.
 */
function gift_presentation_base_defaults()
{
    return array(
        'design' => 'minimal',
        'palette' => 'slate',
        'subtitle' => '',
        'image_alt' => '',
        'thank_you' => '',
        'cta_guests' => '',
        'access_mode' => 'reactivation',
        'cta_members' => '',
        'feedback_label' => '',
        'feedback_url' => '',
    );
}

/**
 * Supply 0.5-only fields without overwriting the original presentation record.
 *
 * @return array Standard appearance; null content inherits the prior description.
 */
function gift_presentation_extended_defaults()
{
    return array(
        'guest_mode' => 'plain', 'guest_content' => null,
        'member_mode' => 'plain', 'member_content' => null,
        'background' => 'white', 'accent' => 'slate', 'font' => 'sans',
        'content_width' => 'standard', 'spacing' => 'standard', 'radius' => 'soft',
    );
}

/**
 * Supply defaults for both versions of the presentation model.
 *
 * @return array All presentation defaults.
 */
function gift_presentation_defaults()
{
    return gift_presentation_base_defaults() + gift_presentation_extended_defaults();
}

/**
 * Validate one line of UTF-8 text without silently deleting invalid characters.
 *
 * @param mixed $text Value submitted or loaded from JSON.
 * @param int $limit Maximum number of Unicode code points.
 * @return bool True for a valid bounded string (including an empty string).
 */
function gift_presentation_text_valid($text, $limit)
{
    return is_string($text) && strlen($text) <= $limit * 4
        && preg_match('/\A[^\p{Cc}\p{Zl}\p{Zp}]{0,' . (int) $limit . '}\z/usD', $text) === 1;
}

/**
 * Accept a browser link only when it is an absolute HTTP(S) URL without credentials.
 *
 * @param mixed $url URL submitted by a Gift administrator.
 * @return bool True for an empty or validated browser link.
 */
function gift_presentation_feedback_url_valid($url)
{
    if ($url === '') {
        return true;
    }
    if (!is_string($url) || strlen($url) > 1024
        || preg_match('~[\x00-\x20\x7f\\\\]~', $url)
        || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $parts = parse_url($url);
    return is_array($parts) && !empty($parts['host']) && !empty($parts['scheme'])
        && in_array(strtolower($parts['scheme']), array('http', 'https'), true)
        && !array_key_exists('user', $parts) && !array_key_exists('pass', $parts)
        && (!isset($parts['port']) || $parts['port'] > 0);
}

/**
 * Return the restricted editorial elements supported by the native filter.
 *
 * @return array Trusted tag names (no forms, embeds, SVG or scripting).
 */
function gift_presentation_tags()
{
    return array('p', 'br', 'hr', 'h2', 'h3', 'h4', 'strong', 'b', 'em', 'i',
        'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'div', 'span', 'a', 'img');
}

/**
 * Return whether one audience's editorial input is valid UTF-8 and within budget.
 *
 * @param mixed $content Raw or normalized editorial content.
 * @return bool True for bounded UTF-8 with ordinary text-formatting controls.
 */
function gift_presentation_content_valid($content)
{
    return is_string($content) && strlen($content) <= 12000
        && preg_match('//u', $content) === 1
        && preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $content) === 0;
}

/**
 * Escape as HTML text or attribute and protect literal Geeklog template syntax.
 *
 * @param string $text Plain editorial text or a validated attribute.
 * @return string Browser-visible plain text, never a template directive.
 */
function gift_presentation_escape($text)
{
    return str_replace(array('{', '}'), array('&#123;', '&#125;'),
        htmlspecialchars((string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

/**
 * Render finalized native filter tags with a second, fixed attribute allowlist.
 *
 * @param string $element The finalized native filter element name.
 * @param array|int $attributes Native-filtered attributes, or 0 on a closing tag.
 * @param bool $preview Whether valid links should be displayed but inert.
 * @return string Safe tag output for the given phase.
 */
function gift_presentation_html_element($element, $attributes, $preview)
{
    if (!in_array($element, gift_presentation_tags(), true)) {
        return '';
    }
    $void = in_array($element, array('img', 'br', 'hr'), true);
    if (!is_array($attributes)) {
        return $void ? '' : '</' . $element . '>';
    }
    $output = '';
    if ($element === 'a' && !$preview && isset($attributes['href'])) {
        $url = html_entity_decode($attributes['href'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($url !== '' && gift_presentation_feedback_url_valid($url)) {
            $output = ' href="' . gift_presentation_escape($url) . '"';
        }
    } elseif ($element === 'img') {
        $url = isset($attributes['src'])
            ? html_entity_decode($attributes['src'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        if ($url === '' || !gift_presentation_feedback_url_valid($url)) {
            return '';
        }
        $alt = isset($attributes['alt'])
            ? html_entity_decode($attributes['alt'], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        $output = ' src="' . gift_presentation_escape($url) . '" alt="'
            . gift_presentation_escape(gift_presentation_text_valid($alt, 180) ? $alt : '')
            . '" loading="lazy" referrerpolicy="no-referrer"';
    } elseif (($element === 'p' || $element === 'div') && isset($attributes['class'])
        && $attributes['class'] === 'gift-callout') {
        $output = ' class="gift-callout"';
    }
    return '<' . $element . $output . ($void ? ' />' : '>');
}

/**
 * Hook used by the Core's installed HTML parser for public editorial markup.
 *
 * @param string $element Filtered tag name.
 * @param array|int $attributes Filtered attribute array or closing indicator.
 * @return string Safe serialized element.
 */
function gift_presentation_html_public_tag($element, $attributes = 0)
{
    return gift_presentation_html_element($element, $attributes, false);
}

/**
 * Hook used by the Core's installed HTML parser for an inert admin preview.
 *
 * @param string $element Filtered tag name.
 * @param array|int $attributes Filtered attribute array or closing indicator.
 * @return string Safe serialized element with no link target.
 */
function gift_presentation_html_preview_tag($element, $attributes = 0)
{
    return gift_presentation_html_element($element, $attributes, true);
}

/**
 * Filter editorial HTML through Geeklog's bundled htmLawed with a fixed policy.
 *
 * The generic COM_checkHTML path may skip filtering for privileged users; this
 * policy never does. If this standard helper is unavailable, reject HTML saves
 * and readers fall back to safe plain output.
 *
 * @param mixed $content Raw UTF-8 fragment (not a whole document).
 * @param bool $preview Remove interactive link targets from the preview.
 * @return string|false Filtered bounded HTML, or false if it cannot be accepted.
 */
function gift_presentation_clean_html($content, $preview = false)
{
    global $_CONF;
    if (!gift_presentation_content_valid($content)) {
        return false;
    }
    if ($content === '') {
        return '';
    }
    if (!function_exists('htmLawed') && !empty($_CONF['path_system'])) {
        $path = rtrim($_CONF['path_system'], '/\\') . '/classes/htmLawed/htmLawed.php';
        if (is_readable($path)) {
            require_once $path;
        }
    }
    if (!function_exists('htmLawed')) {
        return false;
    }
    $config = array(
        'safe' => 1, 'elements' => implode(', ', gift_presentation_tags()),
        'deny_attribute' => '* -href -src -alt -class',
        'schemes' => 'href: http, https; src: http, https; *: !',
        'comment' => 1, 'cdata' => 1, 'keep_bad' => 0, 'balance' => 1,
        'hook_tag' => $preview ? 'gift_presentation_html_preview_tag' : 'gift_presentation_html_public_tag',
    );
    $clean = htmLawed($content, $config);
    return gift_presentation_content_valid($clean) ? $clean : false;
}

/**
 * Normalize a flat POST payload or decoded JSON, rejecting any invalid known field.
 *
 * Missing fields use backwards-compatible defaults. Explicitly null content
 * inherits the saved plain description; an empty string intentionally hides it.
 * No database writes occur here.
 *
 * @param array $input Values keyed by presentation field name.
 * @return array|false Normalized options, or false when any field is invalid.
 */
function gift_presentation_validate(array $input)
{
    $values = gift_presentation_defaults();
    $enums = array(
        'access_mode' => array('reactivation', 'acquisition'),
        'design' => array('minimal', 'editorial', 'marketing'),
        'palette' => array('slate', 'teal', 'indigo'),
        'guest_mode' => array('plain', 'html'),
        'member_mode' => array('plain', 'html'),
        'background' => array('white', 'neutral', 'warm', 'light_blue'),
        'accent' => array('slate', 'teal', 'indigo'),
        'font' => array('serif', 'sans'),
        'content_width' => array('narrow', 'standard', 'wide'),
        'spacing' => array('compact', 'standard', 'airy'),
        'radius' => array('square', 'soft', 'round'),
    );
    foreach ($enums as $key => $allowed) {
        if (array_key_exists($key, $input)) {
            if (!in_array($input[$key], $allowed, true)) {
                return false;
            }
            $values[$key] = $input[$key];
        }
    }
    if (!array_key_exists('accent', $input)) {
        $values['accent'] = $values['palette'];
    }
    $limits = array('subtitle' => 220, 'image_alt' => 180, 'thank_you' => 300,
        'cta_guests' => 80, 'cta_members' => 80, 'feedback_label' => 80);
    foreach ($limits as $key => $limit) {
        if (array_key_exists($key, $input)) {
            if (!gift_presentation_text_valid($input[$key], $limit)) {
                return false;
            }
            $values[$key] = trim($input[$key], ' ');
        }
    }
    if (array_key_exists('feedback_url', $input)) {
        if (!gift_presentation_feedback_url_valid($input['feedback_url'])) {
            return false;
        }
        $values['feedback_url'] = $input['feedback_url'];
    }
    foreach (array('guest', 'member') as $audience) {
        $key = $audience . '_content';
        if (!array_key_exists($key, $input) || $input[$key] === null) {
            continue;
        }
        $text = $input[$key];
        if (!gift_presentation_content_valid($text)) {
            return false;
        }
        $normalized = $values[$audience . '_mode'] === 'html'
            ? gift_presentation_clean_html($text) : $text;
        if ($normalized === false || ($values[$audience . '_mode'] === 'html'
            && trim($text) !== '' && trim($normalized) === '')) {
            return false;
        }
        $values[$key] = $normalized;
    }
    return gift_presentation_storage($values) !== false ? $values : false;
}

/**
 * Serialize validated presentation using two backwards-compatible SQL fields.
 *
 * Keep ASCII-safe JSON for installations whose DB connection uses utf8 rather
 * than utf8mb4. Refuse values exceeding the two TEXT columns' byte capacity.
 *
 * @param array $validated Options already returned by the validator.
 * @return array|false Named JSON strings or false on encoding/length failure.
 */
function gift_presentation_storage(array $validated)
{
    $base = json_encode(array_intersect_key($validated, gift_presentation_base_defaults()));
    $extra = json_encode(array_intersect_key($validated, gift_presentation_extended_defaults()));
    if ($base === false || $extra === false || strlen($base) > 8192 || strlen($extra) > 60000) {
        return false;
    }
    return array('presentation' => $base, 'presentation_v050' => $extra);
}

/**
 * Read safe presentation with independent defaults for old and new storage.
 *
 * Older versions, incomplete migrations and malformed data never enable
 * new rich content fields. The database is not changed during reading.
 *
 * @param array $campaign Campaign with optional base and extended JSON.
 * @return array Validated presentation options.
 */
function gift_presentation(array $campaign)
{
    $runtime = function_exists('gift_schema_state');
    if ($runtime && !gift_presentation_sql_available()) {
        return gift_presentation_defaults();
    }
    $base = array();
    if (isset($campaign['presentation']) && is_string($campaign['presentation'])
        && strlen($campaign['presentation']) <= 8192) {
        $decoded = json_decode($campaign['presentation'], true);
        if (is_array($decoded)) {
            $base = array_intersect_key($decoded, gift_presentation_base_defaults());
        }
    }
    $values = gift_presentation_validate($base);
    if ($values === false) {
        $base = array();
        $values = gift_presentation_defaults();
    }
    if ((!$runtime || gift_presentation_rich_available()) && isset($campaign['presentation_v050'])
        && is_string($campaign['presentation_v050']) && strlen($campaign['presentation_v050']) <= 60000) {
        $extra = json_decode($campaign['presentation_v050'], true);
        if (is_array($extra)) {
            $combined = gift_presentation_validate($base + array_intersect_key($extra, gift_presentation_extended_defaults()));
            if ($combined !== false) {
                return $combined;
            }
        }
    }
    return $values;
}

/**
 * Output one independently edited audience fragment with no raw template code.
 *
 * @param array $presentation Validated campaign presentation or preview options.
 * @param string $audience 'guest' or 'member'.
 * @param string $legacyDescription Original campaign description, always plain.
 * @param bool $preview Disable interactive link targets during previews.
 * @return string Safe HTML with legacy whitespace preserved via line breaks.
 */
function gift_presentation_content(array $presentation, $audience, $legacyDescription, $preview = false)
{
    $key = $audience . '_content';
    if (!in_array($audience, array('guest', 'member'), true) || !isset($presentation[$key])
        || !gift_presentation_content_valid($presentation[$key])) {
        return nl2br(gift_presentation_escape($legacyDescription));
    }
    $text = $presentation[$key];
    if (isset($presentation[$audience . '_mode']) && $presentation[$audience . '_mode'] === 'html') {
        $result = gift_presentation_clean_html($text, $preview);
        if ($result !== false) {
            return str_replace(array('{', '}'), array('&#123;', '&#125;'), $result);
        }
    }
    return nl2br(gift_presentation_escape($text));
}

/**
 * Permit base presentation editing on installed and verified 0.4 or 0.5.
 *
 * @return bool True when presentation storage may be used for base writes.
 */
function gift_presentation_sql_available()
{
    return function_exists('gift_schema_state')
        && in_array(gift_schema_state(), array('current', 'legacy_040'), true);
}

/**
 * Permit rich design/content writes only on fully upgraded installations.
 *
 * @return bool True only on verified 0.5 sites.
 */
function gift_presentation_rich_available()
{
    return function_exists('gift_schema_state') && gift_schema_state() === 'current';
}
