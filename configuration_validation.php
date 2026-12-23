<?php
/**
 * Gift 0.5.11 | configuration_validation.php
 * Validate and reject invalid values in the native Geeklog configuration.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
global $_CONF_VALIDATE;
$_CONF_VALIDATE['gift']['measure'] = array('rule' => 'boolean');
$_CONF_VALIDATE['gift']['retention_days'] = array(
    array('rule' => array('comparison', '>=', 30)), array('rule' => array('comparison', '<=', 365)),
    array('rule' => array('custom', '/\A[0-9]{2,3}\z/D')),
);
$_CONF_VALIDATE['gift']['pretty_links'] = array('rule' => 'boolean');
$_CONF_VALIDATE['gift']['public_columns'] = array('rule' => 'boolean');

$_CONF_VALIDATE['gift']['empty_action_enabled'] = array('rule' => 'boolean');
$_CONF_VALIDATE['gift']['empty_title'] = array('rule' => array('custom', '/\A[^\x00-\x1f\x7f]{0,160}\z/Ds'));
$_CONF_VALIDATE['gift']['empty_message'] = array('rule' => array('custom', '/\A[^\x00-\x08\x0b\x0c\x0e-\x1f\x7f]{0,1000}\z/Ds'));
$_CONF_VALIDATE['gift']['empty_action_label'] = array('rule' => array('custom', '/\A[^\x00-\x1f\x7f]{0,100}\z/Ds'));
$_CONF_VALIDATE['gift']['empty_action_url'] = array('rule' => array('custom', '~\A(?:https?://[^\s<>"]{1,2000})?\z~iD'));
