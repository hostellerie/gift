<?php
/**
 * Gift 0.4.0 | presentation.php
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
function gift_presentation_defaults()
{
    return array(
        'design' => 'minimal',
        'palette' => 'slate',
        'subtitle' => '',
        'image_alt' => '',
        'thank_you' => '',
        'cta_guests' => '',
        'cta_members' => '',
        'feedback_label' => '',
        'feedback_url' => '',
    );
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
 * Normalize a flat POST payload or decoded JSON, rejecting any invalid known field.
 *
 * Missing fields use backwards-compatible defaults. When saving an existing
 * campaign, the caller supplies the complete presentation form (or does not
 * write the presentation at all). This routine performs no database writes.
 *
 * @param array $input Values keyed by presentation field name.
 * @return array|false Normalized options, or false when any field is invalid.
 */
function gift_presentation_validate(array $input)
{
    $values = gift_presentation_defaults();
    $enums = array(
        'design' => array('minimal', 'editorial', 'marketing'),
        'palette' => array('slate', 'teal', 'indigo'),
    );
    foreach ($enums as $key => $allowed) {
        if (array_key_exists($key, $input)) {
            if (!in_array($input[$key], $allowed, true)) {
                return false;
            }
            $values[$key] = $input[$key];
        }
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
    return $values;
}

/**
 * Read validated presentation from a campaign without changing the stored model.
 *
 * A pre-0.4 campaign or malformed imported data uses the minimal safe defaults.
 *
 * @param array $campaign Resolved campaign row including optional presentation JSON.
 * @return array Safe presentation options.
 */
function gift_presentation(array $campaign)
{
    if ((function_exists('gift_schema_state') && !gift_presentation_sql_available())
        || !isset($campaign['presentation']) || !is_string($campaign['presentation'])
        || $campaign['presentation'] === '' || strlen($campaign['presentation']) > 8192) {
        return gift_presentation_defaults();
    }
    $input = json_decode($campaign['presentation'], true);
    $values = is_array($input) ? gift_presentation_validate($input) : false;
    return $values !== false ? $values : gift_presentation_defaults();
}

/**
 * Permit presentation writes only on an installed, structurally verified 0.4 site.
 *
 * @return bool True when the presentation storage column may be used for writes.
 */
function gift_presentation_sql_available()
{
    return function_exists('gift_schema_state') && gift_schema_state() === 'current';
}
