<?php
/**
 * Gift 0.5.10 | domain.php
 * Campaign rules independent of Geeklog and the database.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

/**
 * Return the publication label, an empty direct route, or null for malformed input.
 *
 * @param mixed $value Untrusted path segment or query parameter.
 * @return string|null
 */
function gift_parse_reference($value)
{
    if (!is_string($value)) {
        return null;
    }
    if ($value === '') {
        return '';
    }
    return preg_match('/\A(?:fbp|fbr|igp|igs|igr|tgm|nl|art)[1-9][0-9]{0,17}\z/D', $value)
        ? $value : null;
}

/**
 * Resolve the supported publication prefix for a channel/format pair.
 *
 * @param string $channel Curated publication channel.
 * @param string $format Publication format for that channel.
 * @return string|null
 */
function gift_publication_prefix($channel, $format)
{
    $prefixes = array(
        'facebook/post' => 'fbp', 'facebook/reel' => 'fbr',
        'instagram/post' => 'igp', 'instagram/story' => 'igs', 'instagram/reel' => 'igr',
        'telegram/message' => 'tgm', 'newsletter/newsletter' => 'nl', 'website/article' => 'art',
    );
    $key = $channel . '/' . $format;
    return isset($prefixes[$key]) ? $prefixes[$key] : null;
}

/**
 * Parse a site-local HTML datetime value; reject invalid and DST-ambiguous times.
 *
 * @param mixed $value Exact local date/time, without a timezone suffix.
 * @param DateTimeZone $zone Configured site timezone.
 * @return int|null
 */
function gift_local_timestamp($value, DateTimeZone $zone)
{
    if (!is_string($value)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, $zone);
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        return null;
    }
    $time = $date->getTimestamp();
    $transitions = $zone->getTransitions($time - 172800, $time + 172800);
    if ($transitions !== false) {
        $previous = null;
        foreach ($transitions as $transition) {
            $offset = $transition['offset'];
            $change = $transition['ts'];
            if ($previous !== null && $previous > $offset) {
                $delta = $previous - $offset;
                if ($time >= $change - $delta && $time < $change + $delta) {
                    return null;
                }
            }
            $previous = $offset;
        }
    }
    return $time;
}

/**
 * Resolve effective state using inclusive opening and exclusive closing.
 *
 * @param array $campaign Stored campaign with state, start and end fields.
 * @param int $now Unix timestamp at which to evaluate the offer.
 * @return string
 */
function gift_campaign_state(array $campaign, $now)
{
    $state = $campaign['state'];
    if ($state !== 'scheduled' && $state !== 'active') {
        return $state;
    }
    if ($campaign['ends_at'] !== null && $now >= (int) $campaign['ends_at']) {
        return 'ended';
    }
    if ($campaign['starts_at'] !== null && $now < (int) $campaign['starts_at']) {
        return 'scheduled';
    }
    return 'active';
}

/**
 * Choose the deliverable campaign while preserving an eligible original source.
 *
 * @param array|null $publication Original publication, if found.
 * @param array|null $associated Campaign assigned to that publication.
 * @param array|null $default Site default campaign.
 * @param int $now Unix timestamp for campaign eligibility.
 * @return array
 */
function gift_select_offer($publication, $associated, $default, $now)
{
    $offer = array('campaign' => null, 'source' => null);
    if ($publication && $publication['enabled'] && $associated) {
        $state = gift_campaign_state($associated, $now);
        if ($state === 'active') {
            return array('campaign' => $associated, 'source' => $publication);
        }
        if ($state === 'ended' || $state === 'archived') {
            $offer['source'] = $publication;
        }
    }
    if ($default && gift_campaign_state($default, $now) === 'active') {
        $offer['campaign'] = $default;
    }
    return $offer;
}

/**
 * Resolve an ordinary filename only inside a configured directory outside the web root.
 *
 * @param string $directory The per-site private Gift directory.
 * @param string $public The canonical web root to exclude.
 * @param mixed $name Untrusted resource basename.
 * @return string|null
 */
function gift_private_file($directory, $public, $name)
{
    if (!is_string($name) || !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9_.-]{0,149}\z/D', $name)) {
        return null;
    }
    $base = realpath($directory);
    $web = realpath($public);
    if ($base === false || $web === false || !is_dir($base)
        || $base === $web || strpos($base, $web . DIRECTORY_SEPARATOR) === 0) {
        return null;
    }
    $candidate = $base . DIRECTORY_SEPARATOR . $name;
    $path = realpath($candidate);
    if ($path === false || is_link($candidate) || dirname($path) !== $base
        || !is_file($path) || !is_readable($path)) {
        return null;
    }
    return $path;
}
