<?php
/**
 * Gift 0.4.0 | tests/presentation.php
 * Exercise backwards-compatible presentation parsing and strict form boundaries.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
require dirname(__DIR__) . '/presentation.php';

/**
 * Stop the test process on a failed presentation invariant.
 *
 * @param bool $condition Expected condition.
 * @param string $label Test name.
 * @return void
 */
function gift_presentation_expect($condition, $label)
{
    if (!$condition) {
        throw new RuntimeException($label);
    }
    echo 'PASS ', $label, PHP_EOL;
}

$defaults = gift_presentation_defaults();
gift_presentation_expect($defaults['design'] === 'minimal' && $defaults['palette'] === 'slate'
    && gift_presentation(array()) === $defaults
    && gift_presentation(array('presentation' => null)) === $defaults,
    'legacy campaign remains minimal');
gift_presentation_expect(gift_presentation(array('presentation' => 'malformed')) === $defaults,
    'malformed storage uses safe read-only fallback');
$subtitle = str_repeat('é', 219) . '📦';
$data = array(
    'design' => 'editorial', 'palette' => 'teal', 'subtitle' => $subtitle,
    'image_alt' => 'Un carnet de voyage posé sur une table', 'thank_you' => 'Merci pour votre confiance !',
    'cta_guests' => 'Connectez-vous pour accéder au cadeau',
    'cta_members' => 'Télécharger le guide', 'feedback_label' => 'Votre avis',
    'feedback_url' => 'https://example.test/avis?campaign=guide&lang=fr#form',
);
gift_presentation_expect(gift_presentation_validate($data) === $data
    && gift_presentation(array('presentation' => json_encode($data))) === $data,
    'all options survive a valid Unicode JSON round-trip');
gift_presentation_expect(gift_presentation_validate(array('subtitle' => $subtitle . 'x')) === false
    && gift_presentation_validate(array('cta_members' => str_repeat('x', 81))) === false
    && gift_presentation_validate(array('image_alt' => str_repeat('é', 181))) === false
    && gift_presentation_validate(array('thank_you' => str_repeat('é', 301))) === false,
    'Unicode and call-to-action limits enforced');
foreach (array(
    array('design' => array('marketing')), array('design' => 'undefined'),
    array('palette' => '#ff0000'), array('feedback_label' => null),
    array('cta_guests' => "Multiline\nbutton"), array('subtitle' => "\xff"),
) as $invalid) {
    gift_presentation_expect(gift_presentation_validate($invalid) === false, 'invalid type, choice or encoding rejected');
}
foreach (array(
    '//example.test/feedback', 'ftp://example.test/feedback', 'https://test@example.test/path',
    'https://example.test:0/path', 'https://example.test\\path',
    "https://example.test/path\n", 'https://example.test/' . str_repeat('x', 1024),
) as $invalid) {
    gift_presentation_expect(gift_presentation_validate(array('feedback_url' => $invalid)) === false,
        'invalid external feedback URL rejected');
}
$corrupt = json_encode(array('design' => 'marketing', 'feedback_url' => 'not-a-url'));
gift_presentation_expect(gift_presentation(array('presentation' => $corrupt)) === $defaults,
    'invalid stored feedback cannot become an active link');
