<?php
/**
 * Gift 0.5.10 | config_language.php
 * Labels for the native Geeklog configuration group, scoped to Gift.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Prepare trusted UTF-8 configuration translations for native Core templates.
 *
 * Core inserts these labels and tooltips as markup, outside the Gift admin
 * renderer. Decode characters representable in the legacy document charset;
 * keep HTML entities for other characters. No optional PHP extension needed.
 *
 * @param string $text Trusted localized label or tooltip.
 * @return string Text suitable for the Core document charset.
 */
function gift_config_text($text)
{
    $charset = function_exists('COM_getCharset') ? strtolower(COM_getCharset()) : 'utf-8';
    if ($charset === 'utf-8' || $charset === 'utf8') {
        return $text;
    }
    $encoded = htmlentities($text, ENT_NOQUOTES, 'UTF-8');
    $legacy = array('iso-8859-1' => 'ISO-8859-1', 'iso-8859-15' => 'ISO-8859-15',
        'windows-1252' => 'Windows-1252', 'cp1252' => 'Windows-1252');
    return isset($legacy[$charset])
        ? html_entity_decode($encoded, ENT_NOQUOTES, $legacy[$charset]) : $encoded;
}

global $LANG_configsections, $LANG_confignames, $LANG_configsubgroups, $LANG_tab, $LANG_fs, $LANG_configselects, $_CONF;
$gift_french = isset($_CONF['language']) && strpos(strtolower($_CONF['language']), 'french') === 0;
$gift_parameters = gift_config_text($gift_french ? 'Paramètres Gift' : 'Gift configuration');
$LANG_configsections['gift'] = array('label' => 'Gift', 'title' => $gift_parameters);
$LANG_configsubgroups['gift'] = array('sg_main' => $gift_parameters);
$LANG_tab['gift'] = array('tab_main' => $gift_parameters);
$LANG_fs['gift'] = array_map('gift_config_text', array('fs_main' => $gift_french ? 'Mesure, liens et affichage' : 'Measurement, links and display',
    'fs_empty' => $gift_french ? 'Page sans cadeau actif' : 'Page without an active gift'));
$LANG_confignames['gift'] = array_map('gift_config_text', $gift_french ? array(
    'measure' => 'Activer la mesure de fréquentation',
    'retention_days' => 'Conservation des données individuelles (30 à 365 jours)',
    'pretty_links' => 'Utiliser les liens courts (configuration serveur requise)',
    'public_columns' => 'Afficher les colonnes latérales du site',
    'empty_title' => 'Titre de la page',
    'empty_message' => 'Message affiché',
    'empty_action_enabled' => 'Afficher un bouton',
    'empty_action_label' => 'Libellé du bouton',
    'empty_action_url' => 'URL du bouton (facultative)',
) : array(
    'measure' => 'Enable measurement',
    'retention_days' => 'Individual data retention (30 to 365 days)',
    'pretty_links' => 'Use short links (requires server routing)',
    'public_columns' => 'Show the site’s sidebar columns',
    'empty_title' => 'Page title',
    'empty_message' => 'Displayed message',
    'empty_action_enabled' => 'Show a button',
    'empty_action_label' => 'Button label',
    'empty_action_url' => 'Button URL (optional)',
));
$LANG_configselects['gift'] = array(0 => $gift_french
    ? array('Oui' => 1, 'Non' => 0) : array('Yes' => 1, 'No' => 0));
unset($gift_french, $gift_parameters);
