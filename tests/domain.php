<?php
/**
 * Gift 0.7.0 | tests/domain.php
 * Campaign rule regression tests, without the Geeklog runtime.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
require dirname(__DIR__) . '/domain.php';
/**
 * Compare a result with an expected fixture and fail on a mismatch.
 *
 * @param string $label Test name.
 * @param mixed $want Expected result.
 * @param mixed $got Actual result.
 * @return void
 */
function gift_expect($label, $want, $got)
{
    if ($want !== $got) {
        throw new RuntimeException($label . ': ' . var_export($got, true));
    }
    echo 'PASS ', $label, PHP_EOL;
}
gift_expect('direct', '', gift_parse_reference(''));
gift_expect('classified publication', 'fbp15', gift_parse_reference('fbp15'));
gift_expect('no numeric campaign routes', null, gift_parse_reference('15'));
gift_expect('leading zero reserved', null, gift_parse_reference('fbp015'));
gift_expect('invalid input type', null, gift_parse_reference(array('fbp15')));
gift_expect('format prefix', 'igs', gift_publication_prefix('instagram', 'story'));
gift_expect('unknown format', null, gift_publication_prefix('facebook', 'unsupported'));
gift_expect('LinkedIn post', 'lip', gift_publication_prefix('linkedin', 'post'));
gift_expect('X thread', 'xtf', gift_publication_prefix('x', 'thread'));
$catalog = gift_publication_formats();
gift_expect('distinct permanent codes', count($catalog), count(array_unique($catalog)));
foreach ($catalog as $pair=>$code) {
    gift_expect($pair, $code.'12', gift_parse_reference($code.'12'));
}
$zone = new DateTimeZone('Europe/Paris');
gift_expect('local time', 1798797600, gift_local_timestamp('2027-01-01T11:00', $zone));
gift_expect('spring gap', null, gift_local_timestamp('2027-03-28T02:30', $zone));
gift_expect('autumn ambiguity', null, gift_local_timestamp('2027-10-31T02:30', $zone));
gift_expect('invalid calendar day', null, gift_local_timestamp('2027-02-30T12:00', $zone));
$c = array('state' => 'scheduled', 'starts_at' => 100, 'ends_at' => 200);
$d = array('state' => 'active', 'starts_at' => null, 'ends_at' => null);
$p = array('enabled' => 1, 'id' => 10);
gift_expect('opening boundary', 'active', gift_campaign_state($c, 100));
gift_expect('closing boundary', 'ended', gift_campaign_state($c, 200));
gift_expect('scheduled and unavailable', 'scheduled', gift_campaign_state($c, 99));
gift_expect('active publication', array('source' => $p, 'campaign' => $c), array_reverse(gift_select_offer($p, $c, $d, 100), true));
gift_expect('expired but attributed fallback', array('campaign' => $d, 'source' => $p), gift_select_offer($p, $c, $d, 200));
gift_expect('not yet public, no attribution', array('campaign' => $d, 'source' => null), gift_select_offer($p, $c, $d, 99));
$p['enabled'] = 0;
gift_expect('disabled attribution', array('campaign' => $d, 'source' => null), gift_select_offer($p, $c, $d, 200));
gift_expect('no offer', array('campaign' => null, 'source' => null), gift_select_offer(null, null, null, 200));
gift_expect('no traversal', null, gift_private_file(__DIR__, __DIR__ . '/..', '../domain.php'));
gift_expect('inside web root rejected', null, gift_private_file(__DIR__, __DIR__ . '/..', 'domain.php'));
gift_expect('outside web root permitted', realpath(__DIR__ . '/../domain.php'), gift_private_file(__DIR__ . '/..', __DIR__, 'domain.php'));
