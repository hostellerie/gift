<?php
/**
 * Gift 0.3.0 | admin/helpers.php
 *
 * Strict form parsing and presentation helpers for the Gift administration.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

if (!defined('VERSION') || !function_exists('gift_enabled')) {
    exit;
}

/**
 * Read a trimmed UTF-8 string or flag the field instead of silently erasing it.
 *
 * @param array  $input  Form data.
 * @param string $key    Field name.
 * @param int    $limit  Maximum bytes accepted.
 * @param array  $errors Field names to mark if validation fails.
 * @return string Field value, or an empty placeholder accompanied by an error.
 */
function gift_admin_read(array $input, $key, $limit, array &$errors)
{
    if (!array_key_exists($key, $input)) {
        return '';
    }
    if (!is_string($input[$key]) || !preg_match('//u', $input[$key])
        || strlen($input[$key]) > $limit || strpos($input[$key], "\0") !== false) {
        $errors[$key] = true;
        return '';
    }
    return trim($input[$key]);
}

/**
 * Read a canonical nonnegative integer; blank is allowed only when requested.
 *
 * @param array  $input  Form data.
 * @param string $key    Field name.
 * @param array  $errors Field names to mark if validation fails.
 * @param bool   $blank  Whether an omitted or empty value represents zero.
 * @return int Valid identifier or a zero placeholder.
 */
function gift_admin_id(array $input, $key, array &$errors, $blank = false)
{
    $value = gift_admin_read($input, $key, 20, $errors);
    if ($value === '' && $blank) {
        return 0;
    }
    if (!preg_match('/\A(?:0|[1-9][0-9]*)\z/D', $value)
        || filter_var($value, FILTER_VALIDATE_INT) === false) {
        $errors[$key] = true;
        return 0;
    }
    return (int) $value;
}

/**
 * Check an optional, ordinary HTTP(S) URL without credentials.
 *
 * @param string $url Submitted URL.
 * @return bool Whether the value is usable or deliberately blank.
 */
function gift_admin_valid_url($url)
{
    if ($url === '') {
        return true;
    }
    $parsed = parse_url($url);
    return filter_var($url, FILTER_VALIDATE_URL) && is_array($parsed)
        && isset($parsed['scheme'], $parsed['host'])
        && in_array(strtolower($parsed['scheme']), array('http', 'https'), true)
        && !isset($parsed['user']) && !isset($parsed['pass']);
}

/**
 * Refill the form from submitted values, including invalid-but-displayable text.
 *
 * @param array $stored Stored/default values keyed by form name.
 * @param array $input  Submitted values.
 * @return array Display values; invalid byte sequences are replaced when rendered.
 */
function gift_admin_refill(array $stored, array $input)
{
    foreach ($stored as $key => $default) {
        if (array_key_exists($key, $input) && is_string($input[$key])) {
            $stored[$key] = substr($input[$key], 0, 65536);
        } elseif (array_key_exists($key, $input)) {
            $stored[$key] = '';
        }
    }
    return $stored;
}

/**
 * Convert UTC seconds to an input value in the configured site time zone.
 *
 * @param int|string|null $timestamp Stored seconds, or null.
 * @return string Site-local HTML datetime value or empty string.
 */
function gift_admin_datetime($timestamp)
{
    if ($timestamp === null) {
        return '';
    }
    $date = new DateTimeImmutable('@' . (int) $timestamp);
    return $date->setTimezone(gift_timezone())->format('Y-m-d\TH:i');
}

/**
 * Render an explicitly labelled HTML form control.
 *
 * @param string $label Translated field label.
 * @param string $name  Form name.
 * @param mixed  $value Current display value.
 * @param string $type  Constant form control type.
 * @param array  $errors Invalid field names.
 * @param string $invalid Short translated validation message.
 * @return string Escaped HTML.
 */
function gift_admin_field($label, $name, $value, $type, array $errors, $invalid)
{
    $bad = isset($errors[$name]);
    $attr = ' name="' . gift_h($name) . '"' . ($bad ? ' aria-invalid="true"' : '');
    if ($type === 'textarea') {
        $input = '<textarea' . $attr . ' rows="4">' . gift_h($value) . '</textarea>';
    } else {
        // Invalid values cannot be rendered in native typed controls.
        $displayType = $bad ? 'text' : $type;
        $input = '<input type="' . gift_h($displayType) . '"' . $attr . ' value="' . gift_h($value) . '">';
    }
    $note = $bad ? ' <span>' . gift_h($invalid) . '</span>' : '';
    return '<p><label>' . gift_h($label) . ' ' . $input . '</label>' . $note . '</p>';
}

/**
 * Render a labelled select, preserving any rejected value visibly.
 *
 * @param string $label    Translated label.
 * @param string $name     Form name.
 * @param array  $choices  Valid values mapped to labels.
 * @param mixed  $selected Current selection.
 * @param array  $errors   Invalid field names.
 * @param string $invalid  Short translated validation message.
 * @return string Escaped HTML.
 */
function gift_admin_select($label, $name, array $choices, $selected, array $errors, $invalid)
{
    $bad = isset($errors[$name]);
    $html = '<p><label>' . gift_h($label) . ' <select name="' . gift_h($name) . '"'
        . ($bad ? ' aria-invalid="true"' : '') . '>';
    if ($bad && !array_key_exists($selected, $choices)) {
        $html .= '<option value="' . gift_h($selected) . '" selected>' . gift_h($selected) . '</option>';
    }
    foreach ($choices as $key => $title) {
        $html .= '<option value="' . gift_h($key) . '"' . ((string) $key === (string) $selected ? ' selected' : '') . '>'
            . gift_h($title) . '</option>';
    }
    $note = $bad ? ' <span>' . gift_h($invalid) . '</span>' : '';
    return $html . '</select></label>' . $note . '</p>';
}

/**
 * Fetch rows without disclosing database errors to the browser.
 *
 * @param string $sql Trusted statement prepared using Geeklog database escaping.
 * @return array|null Rows on success, or null on failure.
 */
function gift_admin_rows($sql)
{
    $result = DB_query($sql, 1);
    if (!$result) {
        return null;
    }
    $out = array();
    while ($row = DB_fetchArray($result, false)) {
        $out[] = $row;
    }
    return $out;
}

/**
 * Apply a validated Gift write using the site's database connection.
 *
 * @param string $sql Statement composed solely from validated/escaped fields.
 * @return bool Whether the database accepted the operation.
 */
function gift_admin_write($sql)
{
    return DB_query($sql, 1) && !DB_error();
}

/**
 * Validate a date without relying on local midnight (which can be skipped).
 *
 * @param string $value Input date.
 * @return bool Whether the date is valid ISO 8601 calendar text.
 */
function gift_admin_date($value)
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
    return $date && $date->format('Y-m-d') === $value;
}
