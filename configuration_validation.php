<?php
/**
 * Gift 0.4.0 | configuration_validation.php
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
