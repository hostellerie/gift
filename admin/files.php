<?php
/**
 * Gift 0.5.10 | admin/files.php
 *
 * Private resource storage. No filename is overwritten silently, and resources
 * already selected in a campaign cannot be removed from this screen.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

if (!defined('VERSION') || !function_exists('gift_enabled')) {
    exit;
}

/**
 * Resolve and optionally provision the installation's private storage folder.
 *
 * @param bool $create Whether a missing child directory can be created.
 * @return string|null Validated canonical directory outside the site's public root.
 */
function gift_admin_storage($create = false)
{
    global $_CONF;
    $path = gift_resource_directory();
    $public = realpath($_CONF['path_html']);
    $parent = realpath(dirname($path));
    if (!$parent || !$public || $parent === $public || strpos($parent, $public . DIRECTORY_SEPARATOR) === 0) {
        return null;
    }
    if (is_link($path)) {
        return null;
    }
    if (!is_dir($path) && $create && !@mkdir($path, 0700) && !is_dir($path)) {
        return null;
    }
    $real = realpath($path);
    return $real !== false && is_dir($real) && !is_link($path) && dirname($real) === $parent ? $real : null;
}

/**
 * Serialize writes involving campaign references and the resource library.
 *
 * @param string|null $directory Validated private directory.
 * @return resource|false Locked file handle; close it promptly to release.
 */
function gift_admin_lock($directory)
{
    if ($directory === null) {
        return false;
    }
    $path = $directory . DIRECTORY_SEPARATOR . '.gift.lock';
    if (is_link($path)) {
        return false;
    }
    $handle = @fopen($path, 'c');
    if ($handle && flock($handle, LOCK_EX)) {
        @chmod($path, 0600);
        return $handle;
    }
    if ($handle) {
        fclose($handle);
    }
    return false;
}

/**
 * Store one verified HTTP upload in a private directory without overwriting.
 *
 * @param string|null $directory Validated path.
 * @param array      $file      Entry in the PHP upload array.
 * @return string|null Localized error key on failure, null on success.
 */
function gift_admin_upload($directory, array $file)
{
    if ($directory === null) {
        return 'storage_unavailable';
    }
    if (!isset($file['error'], $file['tmp_name'], $file['name'], $file['size'])
        || $file['error'] !== UPLOAD_ERR_OK || !is_string($file['tmp_name'])
        || !is_string($file['name']) || !is_int($file['size'])
        || !is_uploaded_file($file['tmp_name']) || $file['size'] <= 0 || $file['size'] > 32 * 1024 * 1024) {
        return 'upload_invalid';
    }
    if (!preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,149}\z/D', $file['name'])) {
        return 'file_invalid_name';
    }
    $dest = $directory . DIRECTORY_SEPARATOR . $file['name'];
    if (file_exists($dest) || is_link($dest)) {
        return 'file_exists';
    }
    $tmp = tempnam($directory, '.gift-upload-');
    if ($tmp === false) {
        return 'upload_failed';
    }
    if (dirname($tmp) !== $directory || !move_uploaded_file($file['tmp_name'], $tmp)
        || !chmod($tmp, 0600) || !link($tmp, $dest)) {
        @unlink($tmp);
        return 'upload_failed';
    }
    @unlink($tmp);
    return null;
}

/**
 * Build the set of immutable filenames currently linked to any campaign.
 *
 * @param array $campaigns Campaign records.
 * @return array|null Set of filenames, or null when references cannot be verified.
 */
function gift_admin_references(array $campaigns)
{
    $references = array();
    foreach ($campaigns as $row) {
        $resources = json_decode($row['resources'], true);
        if (!is_array($resources)) {
            // Refuse library deletion if stored references cannot be verified.
            return null;
        }
        foreach ($resources as $resource) {
            if (!is_string($resource)) {
                return null;
            }
            $references[$resource] = true;
        }
    }
    return $references;
}

/**
 * Remove an unused, currently visible private resource.
 *
 * @param string|null $directory  Validated path.
 * @param string      $name       Requested filename.
 * @param array|null  $references Verified set of existing references.
 * @return string|null Localized error key on failure, null on success.
 */
function gift_admin_delete_file($directory, $name, $references)
{
    global $_CONF;
    if ($directory === null || $references === null) {
        return 'storage_unavailable';
    }
    $path = gift_private_file($directory, $_CONF['path_html'], $name);
    if (!$path) {
        return 'file_invalid_name';
    }
    if (isset($references[$name])) {
        return 'file_in_use';
    }
    return unlink($path) ? null : 'file_delete_failed';
}

/**
 * List regular, accessible resources visible to the Gift delivery controller.
 *
 * @param string|null $directory Validated path.
 * @return array Map of filenames to nullable byte counts.
 */
function gift_admin_files($directory)
{
    global $_CONF;
    $files = array();
    if ($directory === null || !is_readable($directory)) {
        return $files;
    }
    $names = scandir($directory);
    if ($names === false) {
        return $files;
    }
    foreach ($names as $name) {
        $path = gift_private_file($directory, $_CONF['path_html'], $name);
        if ($path) {
            $size = filesize($path);
            $files[$name] = $size === false ? null : $size;
        }
    }
    return $files;
}
