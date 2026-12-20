<?php
/**
 * Gift 0.4.0 | config_language.php
 * Labels for the native Geeklog configuration group, scoped to Gift.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

global $LANG_configsections, $LANG_confignames, $LANG_configsubgroups, $LANG_tab, $LANG_fs, $LANG_configselects, $_CONF;
$gift_french = isset($_CONF['language']) && strpos(strtolower($_CONF['language']), 'french') === 0;
$gift_parameters = $gift_french ? 'Paramètres Gift' : 'Gift configuration';
$LANG_configsections['gift'] = array('label' => 'Gift', 'title' => $gift_parameters);
$LANG_configsubgroups['gift'] = array('sg_main' => $gift_parameters);
$LANG_tab['gift'] = array('tab_main' => $gift_parameters);
$LANG_fs['gift'] = array('fs_main' => $gift_french ? 'Mesure et liens' : 'Measurement and links');
$LANG_confignames['gift'] = $gift_french ? array(
    'measure' => 'Activer la mesure de fréquentation',
    'retention_days' => 'Conservation des données individuelles (30 à 365 jours)',
    'pretty_links' => 'Utiliser les liens courts (configuration serveur requise)',
) : array(
    'measure' => 'Enable measurement',
    'retention_days' => 'Individual data retention (30–365 days)',
    'pretty_links' => 'Use short links (requires server routing)',
);
$LANG_configselects['gift'] = array(0 => $gift_french
    ? array('Oui' => 1, 'Non' => 0) : array('Yes' => 1, 'No' => 0));
unset($gift_french, $gift_parameters);
