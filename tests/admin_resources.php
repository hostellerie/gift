<?php
/**
 * Gift 0.5.10 | tests/admin_resources.php
 *
 * Campaign library picker contract checks, independent of Geeklog services.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

define('VERSION', '2.2.3');

/**
 * Stand in for the plugin bootstrap guard for pure form parsing tests.
 *
 * @return bool Always true in this isolated test.
 */
function gift_enabled()
{
    return true;
}

require dirname(__DIR__) . '/admin/helpers.php';
require dirname(__DIR__) . '/admin/actions.php';
$tests = array(
    array('legacy text', array('resources' => "b.zip\na.pdf\nb.zip"), array('b.zip', 'a.pdf'), false),
    array('explicit empty selection', array('resources_mode' => 'library', 'resources' => array('')), array(), false),
    array('selection in form order', array('resources_mode' => 'library', 'resources' => array('', 'b.zip', 'a.pdf')),
        array('b.zip', 'a.pdf'), false),
    array('numeric filename', array('resources_mode' => 'library', 'resources' => array('', '0')), array('0'), false),
    array('missing values', array('resources_mode' => 'library'), array(), true),
    array('scalar instead of array', array('resources_mode' => 'library', 'resources' => 'a.pdf'), array(), true),
    array('missing intent sentinel', array('resources_mode' => 'library', 'resources' => array('a.pdf')), array(), true),
    array('unknown form mode', array('resources_mode' => 'unknown', 'resources' => array('')), array(), true),
    array('nested values', array('resources_mode' => 'library', 'resources' => array('', array('a.pdf'))), array(), true),
    array('unexpected key', array('resources_mode' => 'library', 'resources' => array(0 => '', 3 => 'a.pdf')), array('a.pdf'), true),
    array('duplicate values', array('resources_mode' => 'library', 'resources' => array('', 'a.pdf', 'a.pdf')), array('a.pdf'), true),
    array('unusable filename', array('resources_mode' => 'library', 'resources' => array('', 'a b.pdf')), array(), true),
    array('empty filename not accepted as an option', array('resources_mode' => 'library', 'resources' => array('', '')), array(), true),
);
$names = array_map('strval', range(1, 16));
$tests[] = array('maximum 15 files', array('resources_mode' => 'library', 'resources' => array_merge(array(''), $names)),
    $names, true);
foreach ($tests as list($label, $input, $expected, $shouldFail)) {
    $errors = array();
    if (gift_admin_campaign_resources($input, $errors) !== $expected || isset($errors['resources']) !== $shouldFail) {
        throw new RuntimeException('Failure: ' . $label);
    }
    echo 'PASS ', $label, PHP_EOL;
}
