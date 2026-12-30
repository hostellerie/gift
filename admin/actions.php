<?php
/**
 * Gift 0.7.0 | admin/actions.php
 *
 * Process validated administrative writes under native ACL and CSRF checks.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

if (!defined('VERSION') || !function_exists('gift_enabled')) {
    exit;
}

/**
 * Parse a checkbox with explicit accepted values and malformed input rejection.
 *
 * @param array  $input  Form data.
 * @param string $key    Field name.
 * @param array  $errors Field errors.
 * @return int One for checked, zero for unchecked or invalid.
 */
function gift_admin_checked(array $input, $key, array &$errors)
{
    if (!array_key_exists($key, $input)) {
        return 0;
    }
    if ($input[$key] !== '1' && $input[$key] !== 'on') {
        $errors[$key] = true;
        return 0;
    }
    return 1;
}

/**
 * Parse an optional or required site-local datetime supplied by a form.
 *
 * @param string $value     Submitted text.
 * @param string $key       Field name.
 * @param array  $errors    Field errors.
 * @param bool   $required  Whether blank is invalid.
 * @return int|null Seconds or null; any invalid value is flagged.
 */
function gift_admin_timestamp($value, $key, array &$errors, $required = false)
{
    if ($value === '' && !$required) {
        return null;
    }
    $time = gift_local_timestamp($value, gift_timezone());
    if ($time === null) {
        $errors[$key] = true;
    }
    return $time;
}

/**
 * Normalize the requested GET identifier for a non-mutating view or preview.
 *
 * @param string $field Request field.
 * @return int Positive identifier or zero.
 */
function gift_admin_query_id($field)
{
    $ignored = array();
    return gift_admin_id($_GET, $field, $ignored, true);
}

/**
 * Read the library picker or the legacy text field without discarding malformed selections.
 *
 * @param array $input Submitted fields.
 * @param array $errors Invalid field names.
 * @return array Selected private basenames; never persist this result if errors were flagged.
 */
function gift_admin_campaign_resources(array $input, array &$errors)
{
    if (!array_key_exists('resources_mode', $input)) {
        return array_values(array_unique(array_filter(array_map('trim',
            preg_split('/\R/u', gift_admin_read($input, 'resources', 3000, $errors))), 'strlen')));
    }
    // The first blank option is submitted by the form even with nothing selected.
    // Missing input or a scalar is not an instruction to erase existing filenames.
    if ($input['resources_mode'] !== 'library' || !isset($input['resources'])
        || !is_array($input['resources']) || !isset($input['resources'][0])
        || $input['resources'][0] !== '') {
        $errors['resources'] = true;
        return array();
    }
    $submitted = $input['resources'];
    if (array_keys($submitted) !== range(0, count($submitted) - 1) || count($submitted) > 16) {
        $errors['resources'] = true;
    }
    $resources = array();
    foreach (array_slice($submitted, 1) as $value) {
        if (!is_string($value) || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,149}\z/D', $value)
            || in_array($value, $resources, true)) {
            $errors['resources'] = true;
        } else {
            $resources[] = $value;
        }
    }
    return $resources;
}

/**
 * Validate and persist one campaign without partially saving invalid values.
 *
 * @param int   $id     Existing ID, or zero for a new campaign.
 * @param array $input  Submitted values.
 * @param array $states Accepted state names.
 * @param array $errors Invalid field names.
 * @return string|null Localized error key, or null on success.
 */
function gift_admin_save_campaign($id, array $input, array $states, array &$errors)
{
    global $_CONF, $_TABLES;
    if (!gift_unicode_storage_ready()) {
        return 'unicode_upgrade_required';
    }
    $existing = $id > 0 ? gift_campaign($id) : false;
    if ($id > 0 && !$existing) {
        $errors['id'] = true;
    }
    if ($id > 0) {
        foreach (array('title', 'description', 'image_url', 'state', 'starts', 'ends', 'resources') as $key) {
            if (!array_key_exists($key, $input)) {
                $errors[$key] = true;
            }
        }
    }
    $title = gift_admin_read($input, 'title', 180, $errors);
    $description = gift_admin_read($input, 'description', 20000, $errors);
    $image = gift_admin_read($input, 'image_url', 500, $errors);
    $state = gift_admin_read($input, 'state', 12, $errors);
    $begins = gift_admin_timestamp(gift_admin_read($input, 'starts', 16, $errors), 'starts', $errors, $state === 'scheduled');
    $closes = gift_admin_timestamp(gift_admin_read($input, 'ends', 16, $errors), 'ends', $errors);
    $resources = gift_admin_campaign_resources($input, $errors);
    if ($title === '') {
        $errors['title'] = true;
    }
    if (!gift_admin_valid_url($image)) {
        $errors['image_url'] = true;
    }
    if (!in_array($state, $states, true)) {
        $errors['state'] = true;
    }
    if ($begins !== null && $closes !== null && $begins >= $closes) {
        $errors['ends'] = true;
    }
    if (count($resources) > 15 || ($state !== 'draft' && !$resources)) {
        $errors['resources'] = true;
    }
    $presentation = null;
    $presentationFields = array('design', 'palette', 'subtitle', 'cta_guests', 'cta_members',
        'feedback_label', 'feedback_url', 'image_alt', 'thank_you');
    $richFields = array('guest_mode', 'guest_content', 'member_mode', 'member_content',
        'background', 'accent', 'font', 'content_width', 'spacing', 'radius');
    $accessProvided = array_key_exists('access_mode', $input);
    $provided = array_intersect($presentationFields, array_keys($input));
    $providedRich = array_intersect(array_merge($richFields, array('guest_inherit', 'member_inherit')), array_keys($input));
    if (($provided || $accessProvided) && !gift_presentation_sql_available()) {
        return 'upgrade_required';
    }
    if ($providedRich && !gift_presentation_rich_available()) {
        return 'upgrade_required';
    }
    if (($provided && count($provided) !== count($presentationFields))
        || ($providedRich && array_diff($richFields, $providedRich))) {
        $errors['presentation'] = true;
    } elseif ($provided || $providedRich || $accessProvided || ($id === 0 && gift_presentation_sql_available())) {
        // A 0.4 or API form that omits all 0.5 fields must not reset an existing design or audience copy.
        $savedPresentation = gift_presentation($existing ?: array());
        $submitted = array_intersect_key($input, array_flip(array_merge($presentationFields, $richFields, array('access_mode'))));
        if ($providedRich) {
            foreach (array('guest', 'member') as $audience) {
                $inheritKey = $audience . '_inherit';
                if (isset($input[$inheritKey])) {
                    if ($input[$inheritKey] !== '1') {
                        $errors['presentation'] = true;
                    }
                    $submitted[$audience . '_mode'] = 'plain';
                    $submitted[$audience . '_content'] = null;
                }
            }
        }
        $validated = gift_presentation_validate($submitted + $savedPresentation);
        $presentation = $validated === false ? false : gift_presentation_storage($validated);
        if ($presentation === false) {
            $errors['presentation'] = true;
        }
    }
    if ($errors) {
        return 'invalid';
    }
    $lock = null;
    if ($resources) {
        $directory = gift_admin_storage();
        $lock = gift_admin_lock($directory);
        if (!$lock) {
            $errors['resources'] = true;
            return 'storage_unavailable';
        }
        foreach ($resources as $resource) {
            if (!gift_private_file($directory, $_CONF['path_html'], $resource)) {
                $errors['resources'] = true;
            }
        }
        if ($errors) {
            fclose($lock);
            return 'invalid';
        }
    }
    $fields = 'title=' . gift_unicode_sql($title) . ', description=' . gift_unicode_sql($description)
        . ', resources=' . gift_unicode_sql(json_encode($resources)) . ', image_url=' . gift_unicode_sql($image)
        . ', starts_at=' . ($begins === null ? 'NULL' : (string) $begins)
        . ', ends_at=' . ($closes === null ? 'NULL' : (string) $closes) . ', state=' . gift_unicode_sql($state);
    if (is_array($presentation)) {
        $fields .= ', presentation=' . gift_unicode_sql($presentation['presentation']);
        if (gift_presentation_rich_available()) {
            $fields .= ', presentation_v050=' . gift_unicode_sql($presentation['presentation_v050']);
        }
    }
    $sql = $id ? "UPDATE {$_TABLES['gift_campaign']} SET $fields WHERE id=$id"
        : "INSERT INTO {$_TABLES['gift_campaign']} SET $fields";
    $ok = gift_admin_write($sql);
    if ($lock) {
        fclose($lock);
    }
    return $ok ? null : 'save_failed';
}

/**
 * Validate and persist publication data, keeping established references intact.
 *
 * @param int   $id     Existing publication ID, or zero to create one.
 * @param array $input  Submitted values.
 * @param array $errors Invalid field names.
 * @return string|null Localized error key or null on success.
 */
function gift_admin_save_publication($id, array $input, array &$errors)
{
    global $_TABLES;
    if (!gift_unicode_storage_ready()) {
        return 'unicode_upgrade_required';
    }
    if ($id > 0) {
        foreach (array('copy', 'original_url', 'published_at') as $key) {
            if (!array_key_exists($key, $input)) {
                $errors[$key] = true;
            }
        }
    }
    $copy = gift_admin_read($input, 'copy', 30000, $errors);
    $url = gift_admin_read($input, 'original_url', 500, $errors);
    $when = gift_admin_timestamp(gift_admin_read($input, 'published_at', 16, $errors), 'published_at', $errors);
    $enabled = gift_admin_checked($input, 'enabled', $errors);
    $mode = null;
    if (array_key_exists('access_mode', $input)) {
        if (!gift_schema_has_0510() || ($input['access_mode']==='email' && !GiftEmail::ready())) {
            return 'upgrade_required';
        }
        if (!in_array($input['access_mode'], array('inherit', 'reactivation', 'acquisition', 'balanced', 'email'), true)) {
            $errors['access_mode'] = true;
        } else {
            $mode = $input['access_mode'];
        }
    }
    $imageFields = array();
    foreach (array('image_url' => 500, 'image_alt' => 720) as $key => $limit) {
        if (!array_key_exists($key, $input)) {
            continue;
        }
        if (!gift_schema_has_0510()) {
            return 'upgrade_required';
        }
        $value = gift_admin_read($input, $key, $limit, $errors);
        if (($key === 'image_url' && !gift_admin_valid_url($value))
            || ($key === 'image_alt' && !gift_presentation_text_valid($value, 180))) {
            $errors[$key] = true;
        }
        $imageFields[$key] = $value;
    }
    if (!gift_admin_valid_url($url)) {
        $errors['original_url'] = true;
    }
    $cid = 0;
    $prefix = null;
    if ($id > 0) {
        if (!gift_row("SELECT id FROM {$_TABLES['gift_publication']} WHERE id=$id")) {
            $errors['id'] = true;
        }
        // Restrict edits to presentation and enablement; never relabel an issued link.
        if (array_key_exists('campaign', $input) || array_key_exists('channel', $input)) {
            $errors['id'] = true;
        }
    } else {
        $cid = gift_admin_id($input, 'campaign', $errors);
        if ($cid === 0 || !gift_campaign($cid)) {
            $errors['campaign'] = true;
        }
        $channel = explode('/', gift_admin_read($input, 'channel', 30, $errors), 2);
        $prefix = count($channel) === 2 ? gift_publication_prefix($channel[0], $channel[1]) : null;
        if ($prefix === null) {
            $errors['channel'] = true;
        }
    }
    if ($errors) {
        return 'invalid';
    }
    $fields = 'copy=' . gift_unicode_sql($copy) . ', original_url=' . gift_unicode_sql($url) . ', enabled=' . $enabled
        . ', published_at=' . ($when === null ? 'NULL' : (string) $when);
    if ($mode !== null) {
        $fields .= ', access_mode=' . gift_sql($mode);
    }
    foreach ($imageFields as $key => $value) {
        $fields .= ', ' . $key . '=' . gift_unicode_sql($value);
    }
    $sql = $id ? "UPDATE {$_TABLES['gift_publication']} SET $fields WHERE id=$id"
        : "INSERT INTO {$_TABLES['gift_publication']} SET $fields, campaign_id=$cid, prefix=" . gift_unicode_sql($prefix);
    return gift_admin_write($sql) ? null : 'save_failed';
}

/**
 * Process the allowed POST action after the controller verified ACL and CSRF.
 *
 * @param string $op      Action name, parsed as plain text.
 * @param array  $input   Submitted values.
 * @param array  $uploads PHP file upload values.
 * @param array  $states  Accepted state names.
 * @param array  $errors  Invalid field names.
 * @return string|null Localized error key or null on success.
 */
function gift_admin_action($op, array $input, array $uploads, array $states, array &$errors)
{
    global $_TABLES;
    if ($op === 'campaign' || $op === 'publication') {
        $id = gift_admin_id($input, 'id', $errors);
        return $op === 'campaign'
            ? gift_admin_save_campaign($id, $input, $states, $errors)
            : gift_admin_save_publication($id, $input, $errors);
    }
    if ($op === 'current' || $op === 'settings') {
        $current = gift_admin_id($input, 'current', $errors);
        if ($errors) {
            return 'invalid';
        }
        if ($current > 0) {
            $candidate = gift_campaign($current);
            if (!$candidate || !in_array(gift_campaign_state($candidate, time()), array('active', 'scheduled'), true)) {
                return 'current_invalid';
            }
        }
        return gift_admin_write("UPDATE {$_TABLES['gift_options']} SET current_id=$current WHERE id=1") ? null : 'save_failed';
    }
    if ($op === 'upload' || $op === 'delete_file') {
        $directory = gift_admin_storage($op === 'upload');
        $lock = gift_admin_lock($directory);
        if (!$lock) {
            return 'storage_unavailable';
        }
        if ($op === 'upload') {
            $file = isset($uploads['resource']) && is_array($uploads['resource']) ? $uploads['resource'] : array();
            $error = gift_admin_upload($directory, $file);
        } else {
            if (!gift_admin_checked($input, 'confirm_delete', $errors)) {
                fclose($lock);
                return 'confirm_file_delete';
            }
            $name = gift_admin_read($input, 'resource', 150, $errors);
            $rows = !$errors && $name !== '' ? gift_admin_rows("SELECT " . (gift_unicode_storage_ready() ? 'CAST(resources AS BINARY) AS resources' : 'resources')
                . " FROM {$_TABLES['gift_campaign']}") : null;
            $error = $errors || $name === '' ? 'file_invalid_name'
                : gift_admin_delete_file($directory, $name, $rows === null ? null : gift_admin_references($rows));
        }
        fclose($lock);
        return $error;
    }
    return 'invalid';
}
