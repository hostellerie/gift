<?php
/**
 * Gift 0.5.11 | tests/presentation.php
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
$baseExpected = array_replace($defaults, $data, array('accent' => 'teal'));
gift_presentation_expect(gift_presentation_validate($data) === $baseExpected
    && gift_presentation(array('presentation' => json_encode($data))) === $baseExpected,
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

$description = "Texte rédigé pour l'ancienne page.\nFormat littéral : {visible} et <description>.";
$independent = gift_presentation_validate(array(
    'guest_content' => 'Bienvenue {invité}', 'member_content' => "Merci, membre !\nMode texte.",
    'background' => 'warm', 'accent' => 'indigo', 'font' => 'serif',
    'content_width' => 'wide', 'spacing' => 'airy', 'radius' => 'round',
));
$serialized = gift_presentation_storage($independent);
gift_presentation_expect(gift_presentation($serialized) === $independent
    && gift_presentation_content($independent, 'guest', $description) === 'Bienvenue &#123;invité&#125;'
    && strpos(gift_presentation_content($independent, 'member', $description), 'Merci, membre !') === 0,
    'guest and member copy persist independently and braces remain inert');
gift_presentation_expect(gift_presentation_content($defaults, 'guest', $description)
    === "Texte rédigé pour l&#039;ancienne page.<br />\nFormat littéral : &#123;visible&#125; et &lt;description&gt;."
    && gift_presentation_content(array('guest_content' => ''), 'guest', $description) === '',
    'null inherits old plain content losslessly while explicit blank hides');
gift_presentation_expect(gift_presentation_validate(array('background' => '#f8f8f8')) === false
    && gift_presentation_validate(array('spacing' => '15px')) === false
    && gift_presentation_validate(array('guest_mode' => 'markdown')) === false
    && gift_presentation_validate(array('member_content' => str_repeat('é', 6001))) === false,
    'raw appearance values, unknown mode and oversized UTF-8 body rejected');
gift_presentation_expect(gift_presentation_validate(array('guest_content' => str_repeat('📦', 3000),
    'member_content' => str_repeat('📦', 3000))) === false,
    'encoded two-body TEXT budget enforced');
$nativeSystem = getenv('GIFT_NATIVE_SYSTEM');
if (!$nativeSystem) {
    gift_presentation_expect(gift_presentation_validate(array('guest_mode' => 'html',
        'guest_content' => '<p>Native filter required</p>')) === false
        && gift_presentation_content(array('guest_mode' => 'html', 'guest_content' => '<p>plain fallback</p>'),
            'guest', $description) === '&lt;p&gt;plain fallback&lt;/p&gt;',
        'absent filter fails closed without storing or rendering raw HTML');
} else {
    $_CONF = array('path_system' => $nativeSystem);
    $rich = '<h2>Premiers pas {visibles}</h2><div class="gift-callout">Un exemple</div>'
        . '<p class="external-theme" style="color: red"><a href="https://example.test/guide?lang=fr&amp;part=1">Lire</a>'
        . '<img src="https://example.test/image.jpg" alt="Paysage" /></p><blockquote>Citation</blockquote>';
    $clean = gift_presentation_clean_html($rich);
    gift_presentation_expect(is_string($clean) && strpos($clean, '<h2>Premiers pas') === 0
        && strpos($clean, 'class="gift-callout"') !== false && strpos($clean, 'external-theme') === false
        && strpos($clean, 'style=') === false && strpos($clean, 'alt="Paysage"') !== false
        && strpos($clean, 'https://example.test/guide?lang=fr&amp;part=1') !== false,
        'Core filter retains only editorial structure, trusted attributes and approved links/images');
    gift_presentation_expect(gift_presentation_clean_html($clean) === $clean
        && strpos(gift_presentation_clean_html($rich, true), 'href=') === false,
        'stored normalized markup is stable and preview links inert');
    $save = gift_presentation_validate(array('guest_mode' => 'html', 'guest_content' => $rich,
        'member_mode' => 'plain', 'member_content' => '<p>Texte et non HTML</p>'));
    $saved = gift_presentation(gift_presentation_storage($save));
    gift_presentation_expect($save !== false && $saved === $save
        && strpos(gift_presentation_content($saved, 'guest', $description), '&#123;visibles&#125;') !== false
        && gift_presentation_content($saved, 'member', $description) === '&lt;p&gt;Texte et non HTML&lt;/p&gt;',
        'HTML normalized on save and read while separate plain mode stays inert');
    $rejected = '<p><a href="/guide">Relative</a><img src="data:image/png;base64,AAAA" alt="Inline" /></p>'
        . '<iframe src="https://example.test/embed">Embedded guide</iframe>';
    $output = gift_presentation_clean_html($rejected);
    gift_presentation_expect(is_string($output) && strpos($output, 'href=') === false
        && strpos($output, '<img') === false && strpos($output, '<iframe') === false,
        'relative link, embedded image and iframe are not permitted');
    gift_presentation_expect(gift_presentation_validate(array('guest_mode' => 'html',
        'guest_content' => '<!-- No visible content -->')) === false,
        'invalid HTML-only content is not silently saved as an empty panel');
}

gift_presentation_expect(gift_presentation_defaults()['access_mode'] === 'reactivation'
    && gift_presentation_validate(array('access_mode' => 'bad')) === false
    && gift_presentation(gift_presentation_storage(gift_presentation_validate(array('access_mode' => 'acquisition'))))['access_mode'] === 'acquisition',
    'access priority defaults, validation and round trip');
