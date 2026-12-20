<?php
/**
 * Gift 0.4.0 | tests/public-presentation.php
 * Tests renderer values and native API boundaries without a live Geeklog site.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */

require dirname(__DIR__) . '/public-presentation.php';

$_CONF = array('site_url' => 'https://gift.example/base', 'path_html' => '/not-mounted',
    'disable_new_user_registration' => 0);
define('CSRF_TOKEN', '_glsectoken');
$fixtureLanguage = 'english_utf-8';
$csrfCreated = 0;
$resourceCalls = array();
$_SCRIPTS = new GiftPresentationResourceStub();

/** Record native resource registrations without output or network access. */
class GiftPresentationResourceStub
{
    /**
     * @param string $name Resource name.
     * @param string $url Versioned asset URL.
     * @param bool $constant Geeklog grouping flag.
     * @param array $attributes Optional attributes.
     * @param int $priority Native resource priority.
     * @param string $type Resource type.
     * @return bool Always accepts the fixture asset.
     */
    public function setCSSFile($name, $url, $constant, $attributes, $priority, $type)
    {
        $GLOBALS['resourceCalls'][] = array($name, $url);
        return true;
    }
}

/** Capture template values, not actual rendered HTML. */
class GiftPresentationTemplateStub
{
    /** @var array Captured template values. */
    private $data = array();
    /**
     * @param string $slot Slot name.
     * @param string $file Template file.
     * @return void
     */
    public function set_file($slot, $file)
    {
        $this->data['file'] = $file;
    }
    /**
     * @param array $values Template inputs.
     * @return void
     */
    public function set_var($values)
    {
        $this->data['values'] = $values;
    }
    /**
     * @param string $target Result variable.
     * @param string $slot Template slot.
     * @return string Fixture output.
     */
    public function parse($target, $slot)
    {
        return json_encode($this->data);
    }
    /**
     * @param string $data Rendered content.
     * @return string Data passed through.
     */
    public function finish($data)
    {
        return $data;
    }
}

/**
 * @return string Core locale fixture.
 */
function COM_getLanguageName()
{
    return $GLOBALS['fixtureLanguage'];
}

/**
 * @return string Fixed plugin version fixture.
 */
function plugin_chkVersion_gift()
{
    return '0.4.0';
}

/**
 * @param string $plugin Native plugin name.
 * @param string $area Plugin area.
 * @return array Candidate template paths.
 */
function CTL_plugin_templatePath($plugin, $area)
{
    return array($plugin . '/' . $area);
}

/**
 * @param array $root Native template path list.
 * @return GiftPresentationTemplateStub Captures all supplied values.
 */
function COM_newTemplate($root)
{
    return new GiftPresentationTemplateStub();
}

/**
 * @param string $body Rendered HTML fragment.
 * @param array $options Native document parameters.
 * @return array Captured call.
 */
function COM_createHTMLDocument($body, $options)
{
    return array('body' => $body, 'documentOptions' => $options);
}

/**
 * @return string Fixture CSRF token.
 */
function SEC_createToken()
{
    ++$GLOBALS['csrfCreated'];
    return 'secret-test-token';
}

/**
 * @param string $value Plain value.
 * @return string Escaped fixture.
 */
function gift_h($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * @return array Subset of the existing language dictionary.
 */
function gift_strings()
{
    return array('unavailable'=>'Unavailable', 'return_pending'=>'Pending', 'member'=>'Membership',
        'register'=>'Sign up', 'signin'=>'Sign in', 'retrieve'=>'Download');
}

/**
 * @param array $campaign Source campaign.
 * @return array Stored settings fixture, deliberately includes malformed presentation values.
 */
function gift_presentation(array $campaign)
{
    return $campaign['presentation_fixture'];
}

/**
 * @param mixed $expected Expected fixture.
 * @param mixed $actual Observed fixture.
 * @return void Throws if the expectations differ.
 */
function presentation_expect($expected, $actual)
{
    if ($expected !== $actual) {
        throw new RuntimeException('Presentation expectation did not match: ' . var_export($actual, true));
    }
}

$campaign = array(
    'id' => 17, 'title' => 'Useful <Guide>', 'description' => "Line 1\nLine 2",
    'resources' => '["guide.pdf","../forbidden"]',
    'image_url' => 'https://image.example/cover.png',
    'presentation_fixture' => array(
        'design' => 'marketing', 'palette' => 'teal', 'subtitle' => 'A clear <subtitle>',
        'image_alt' => 'Cover of "Guide"', 'cta_guests' => 'Get the guide',
        'cta_members' => 'Get the PDF', 'feedback_url' => 'https://feedback.example/form', 'feedback_label' => '',
        'thank_you' => 'Thanks <for downloading>',
    ),
);
$offer = array('campaign' => $campaign, 'source' => null);

$guest = json_decode(gift_render_public($offer, array('anonymous' => true, 'can_register' => true,
    'target' => 'https://gift.example/base/gift/fbp8', 'navigation' => 'pending')), true);
presentation_expect('campaign.thtml', $guest['file']);
$v = $guest['values'];
presentation_expect('h1', $v['heading']);
presentation_expect('en', $v['language']);
presentation_expect('Useful &lt;Guide&gt;', $v['title']);
presentation_expect('Cover of &quot;Guide&quot;', $v['image_alt']);
$cta = json_decode($v['early_primary'], true);
presentation_expect('Get the guide', $cta['values']['label']);
presentation_expect('https://gift.example/base/gift/fbp8?start=signup', $cta['values']['href']);
presentation_expect(true, $v['secondary_login']);
presentation_expect(true, $v['pending']);
presentation_expect('', $v['body_primary']);
presentation_expect(0, $csrfCreated);

$preview = json_decode(gift_render_public($offer, array('preview' => true, 'member' => true)), true);
presentation_expect(true, $preview['values']['preview']);
presentation_expect('h2', $preview['values']['heading']);
$mock = json_decode($preview['values']['early_primary'], true);
presentation_expect('', $mock['values']['target']);
presentation_expect('', $mock['values']['csrf']);
presentation_expect('guide.pdf', $mock['values']['filename']);
presentation_expect(0, $csrfCreated);

$member = json_decode(gift_render_public($offer, array('member' => true,
    'target' => 'https://gift.example/base/gift/index.php?r=fbp8')), true);
$live = json_decode($member['values']['early_primary'], true);
presentation_expect('Get the PDF', $live['values']['label']);
presentation_expect('secret-test-token', $live['values']['csrf']);
presentation_expect(1, $csrfCreated);
presentation_expect('https://feedback.example/form', $member['values']['feedback']);
presentation_expect('Thanks &lt;for downloading&gt;', $member['values']['thanks']);

$offer['campaign']['presentation_fixture']['feedback_url'] = 'javascript://feedback.example/rejected';
$offer['campaign']['presentation_fixture']['design'] = '<unsafe>';
$offer['campaign']['presentation_fixture']['palette'] = 'not-a-choice';
$member = json_decode(gift_render_public($offer, array('member' => true, 'target' => 'https://gift.example')), true);
presentation_expect('', $member['values']['feedback']);
presentation_expect('minimal', $member['values']['design']);
presentation_expect('slate', $member['values']['palette']);
presentation_expect('', gift_public_url('https://user:pass@example.org/'));
presentation_expect('', gift_public_url('data:text/html,unsafe'));
presentation_expect('https://image.example/cover.png', gift_public_url('https://image.example/cover.png'));

$_CONF['disable_new_user_registration'] = 1;
$mockGuest = json_decode(gift_render_public($offer, array('preview' => true, 'member' => false)), true);
presentation_expect(false, $mockGuest['values']['secondary_login']);
$mockLogin = json_decode($mockGuest['values']['body_primary'], true);
presentation_expect(true, $mockLogin['values']['preview']);
presentation_expect('?start=login', $mockLogin['values']['href']);

$doc = gift_public_document('content', 'Gift');
presentation_expect('none', $doc['documentOptions']['what']);
presentation_expect(false, $doc['documentOptions']['rightblock']);
presentation_expect(array(array('gift-public', 'https://gift.example/base/gift/css/public.css?v=0.4.0')), $resourceCalls);
$fixtureLanguage = 'french_utf-8';
presentation_expect('fr', gift_public_language());
$fr = json_decode(gift_render_public($offer, array('preview' => true)), true);
presentation_expect('fr', $fr['values']['language']);
presentation_expect('Donner un avis (facultatif)', gift_public_strings()['feedback']);
echo 'Public presentation checks passed.' . PHP_EOL;
