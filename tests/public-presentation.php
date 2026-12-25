<?php
/**
 * Gift 0.6.2 | tests/public-presentation.php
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
$activeFixtureUid = 0;
$contentCalls = array();
$resourceCalls = array();
$_SCRIPTS = new GiftPresentationResourceStub();
$fixtureConfig = array();

/** Native configuration fixture for the document options. */
class config
{
    /** @return config Native singleton stand-in. */
    public static function get_instance()
    {
        return new self();
    }
    /**
     * @param string $group Native configuration group.
     * @return bool Whether the group is installed.
     */
    public function group_exists($group)
    {
        return $group === 'gift';
    }
    /**
     * @param string $group Native configuration group.
     * @return array Current fixture settings.
     */
    public function get_config($group)
    {
        return $GLOBALS['fixtureConfig'];
    }
}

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
 * @return string Core language filename fixture after user preference resolution.
 */
function COM_getLanguage()
{
    return $GLOBALS['fixtureLanguage'];
}

/**
 * @return string Fixed plugin version fixture.
 */
function plugin_chkVersion_gift()
{
    return '0.5.11';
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
        'register'=>'Sign up', 'signin'=>'Sign in', 'retrieve'=>'Download',
        'gift_signin'=>'Sign in to my account', 'gift_recover'=>'Recover account', 'gift_recover_help'=>'Use your existing account.');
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
 * @return int Fixture active native member, or zero for guest/inactive user.
 */
function gift_active_member()
{
    return $GLOBALS['activeFixtureUid'];
}

/** Return the current member's fixture audience status.
 * @param int $uid Current test account.
 * @return array|null Audience state.
 */
function gift_sb_status($uid)
{
    return $GLOBALS['fixtureSubscriberStatus'];
}

/** Simulate a compatible optional Hello provider.
 * @param string $action Requested operation.
 * @param int $uid Native member.
 * @return array|null Scoped provider state.
 */
function gift_sb_provider($action, $uid)
{
    return $GLOBALS['fixtureSubscriberProvider'];
}

/**
 * Capture sanitization context and return fixed representative renderer values.
 * The real sanitized-format contract is exercised in tests/presentation.php.
 *
 * @param array $presentation Stored fixture.
 * @param string $audience Guest or member.
 * @param string $legacyDescription Legacy fallback description.
 * @param bool $preview Whether controls must be inert.
 * @return string Fixed safe HTML fixture.
 */
function gift_presentation_content(array $presentation, $audience, $legacyDescription, $preview = false)
{
    $GLOBALS['contentCalls'][] = array($audience, $legacyDescription, $preview);
    if ($audience === 'guest') {
        return '<p>' . gift_h($legacyDescription) . '</p>';
    }
    return '<h2>Private instructions</h2><a'
        . ($preview ? '' : ' href="https://info.example/guide"') . '>Detailed guide</a>';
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
        'access_mode' => 'acquisition', 'design' => 'marketing', 'palette' => 'teal', 'subtitle' => 'A clear <subtitle>',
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
presentation_expect("<p>Line 1\nLine 2</p>", $v['guest_content']);
presentation_expect('', $v['member_content']);
presentation_expect(array(array('guest', "Line 1\nLine 2", false)), $contentCalls);
presentation_expect('gift-style--background-white gift-style--font-sans gift-style--content-width-standard'
    . ' gift-style--spacing-standard gift-style--radius-soft', $v['style_classes']);
presentation_expect('teal', $v['palette']);
presentation_expect('Useful &lt;Guide&gt;', $v['title']);
presentation_expect('Cover of &quot;Guide&quot;', $v['image_alt']);
$cta = json_decode($v['early_primary'], true);
presentation_expect('Get the guide', $cta['values']['label']);
presentation_expect('https://gift.example/base/gift/fbp8?start=signup', $cta['values']['href']);
$account = json_decode($v['account_actions_html'], true)['values'];
presentation_expect(true, $account['secondary_action']);
presentation_expect('https://gift.example/base/gift/fbp8?start=login', $account['secondary_link']);
presentation_expect('https://gift.example/base/gift/fbp8?start=recover', $account['recovery_link']);
presentation_expect(true, $v['pending']);
presentation_expect('', $v['body_primary']);
presentation_expect(0, $csrfCreated);
$offer['campaign']['presentation_fixture']['access_mode'] = 'reactivation';
$reactivate = json_decode(gift_render_public($offer, array('anonymous' => true, 'can_register' => true,
    'target' => 'https://gift.example/base/gift/fbp8')), true)['values'];
presentation_expect('Sign in to my account', json_decode($reactivate['early_primary'], true)['values']['label']);
presentation_expect('https://gift.example/base/gift/fbp8?start=signup',
    json_decode($reactivate['account_actions_html'], true)['values']['secondary_link']);

$preview = json_decode(gift_render_public($offer, array('preview' => true, 'member' => true)), true);
presentation_expect(true, $preview['values']['preview']);
presentation_expect('h2', $preview['values']['heading']);
presentation_expect('<h2>Private instructions</h2><a>Detailed guide</a>', $preview['values']['member_content']);
presentation_expect('', $preview['values']['early_primary']);
$mock = json_decode($preview['values']['body_primary'], true);
presentation_expect('', $mock['values']['target']);
presentation_expect('', $mock['values']['csrf']);
presentation_expect(false, isset($mock['values']['filename']));
presentation_expect('Get the PDF', $mock['values']['label']);
presentation_expect(0, $csrfCreated);

$inactive = json_decode(gift_render_public($offer, array('member' => true,
    'target' => 'https://gift.example/base/gift/fbp8')), true);
presentation_expect('', $inactive['values']['member_content']);
presentation_expect('', $inactive['values']['body_primary']);
presentation_expect(0, $csrfCreated);

$activeFixtureUid = 14;
$member = json_decode(gift_render_public($offer, array('member' => true,
    'target' => 'https://gift.example/base/gift/index.php?r=fbp8')), true);
presentation_expect('<h2>Private instructions</h2><a href="https://info.example/guide">Detailed guide</a>',
    $member['values']['member_content']);
presentation_expect('', $member['values']['early_primary']);
$live = json_decode($member['values']['body_primary'], true);
presentation_expect('Get the PDF', $live['values']['label']);
presentation_expect(false, isset($live['values']['filename']));
$multi = gift_public_files(array('id' => 7, 'resources' => '["first.pdf","../unsafe","second.zip"]'),
    array('preview' => true), array('cta_members' => ''), array('retrieve' => 'Récupérer votre cadeau'));
presentation_expect(false, strpos($multi, 'first.pdf'));
presentation_expect(false, strpos($multi, 'second.zip'));
$multi = str_replace('\\/', '/', $multi); // JSON fixture escapes slashes.
presentation_expect(true, strpos($multi, '(1/2)') !== false && strpos($multi, '(2/2)') !== false);
presentation_expect(true, strpos($multi, '"file_index":0') !== false && strpos($multi, '"file_index":2') !== false);
$template = file_get_contents(dirname(__DIR__) . '/templates/default/public/download.thtml');
presentation_expect(false, strpos($template, '{filename}'));
presentation_expect('secret-test-token', $live['values']['csrf']);
presentation_expect(1, $csrfCreated);
presentation_expect('https://feedback.example/form', $member['values']['feedback']);
presentation_expect('Thanks &lt;for downloading&gt;', $member['values']['thanks']);

$offer['campaign']['presentation_fixture']['feedback_url'] = 'javascript://feedback.example/rejected';
$offer['campaign']['presentation_fixture']['design'] = '<unsafe>';
$offer['campaign']['presentation_fixture']['palette'] = 'not-a-choice';
$offer['campaign']['presentation_fixture']['background'] = 'light_blue';
$offer['campaign']['presentation_fixture']['accent'] = 'indigo';
$offer['campaign']['presentation_fixture']['content_width'] = 'narrow';
$offer['campaign']['presentation_fixture']['font'] = array('invalid');
$offer['campaign']['presentation_fixture']['spacing'] = 'airy';
$offer['campaign']['presentation_fixture']['radius'] = 'invalid';
$member = json_decode(gift_render_public($offer, array('member' => true, 'target' => 'https://gift.example')), true);
presentation_expect('', $member['values']['feedback']);
presentation_expect('minimal', $member['values']['design']);
presentation_expect('indigo', $member['values']['palette']);
presentation_expect('gift-style--background-light-blue gift-style--font-sans gift-style--content-width-narrow'
    . ' gift-style--spacing-airy gift-style--radius-soft', $member['values']['style_classes']);
presentation_expect('', gift_public_url('https://user:pass@example.org/'));
presentation_expect('', gift_public_url('data:text/html,unsafe'));
presentation_expect('https://image.example/cover.png', gift_public_url('https://image.example/cover.png'));

$_CONF['disable_new_user_registration'] = 1;
$mockGuest = json_decode(gift_render_public($offer, array('preview' => true, 'member' => false)), true);
presentation_expect(false, json_decode($mockGuest['values']['account_actions_html'], true)['values']['secondary_action']);
$mockLogin = json_decode($mockGuest['values']['body_primary'], true);
presentation_expect(true, $mockLogin['values']['preview']);
presentation_expect('?start=login', $mockLogin['values']['href']);

$doc = gift_public_document('content', 'Gift');
presentation_expect('menu', $doc['documentOptions']['what']);
presentation_expect(true, $doc['documentOptions']['rightblock']);
presentation_expect('content', $doc['body']);
presentation_expect(array(array('gift-public', 'https://gift.example/base/gift/css/public.css?v=0.5.11')), $resourceCalls);
$fixtureConfig = array('public_columns' => 0);
$focused = gift_public_document('content', 'Gift');
presentation_expect('none', $focused['documentOptions']['what']);
presentation_expect(false, $focused['documentOptions']['rightblock']);
presentation_expect('<div class="gift-public--wide">content</div>', $focused['body']);
$fixtureConfig = array('public_columns' => '1');
$native = gift_public_document('content', 'Gift');
presentation_expect('menu', $native['documentOptions']['what']);
presentation_expect(true, $native['documentOptions']['rightblock']);
presentation_expect('content', $native['body']);
$fixtureLanguage = 'french_utf-8';
presentation_expect('fr', gift_public_language());
$fr = json_decode(gift_render_public($offer, array('preview' => true)), true);
presentation_expect('fr', $fr['values']['language']);
presentation_expect('Donner un avis (facultatif)', gift_public_strings()['feedback']);
$empty = gift_public_unavailable(array());
$emptyValues = json_decode($empty['body'], true)['values'];
presentation_expect('Nos cadeaux', $emptyValues['title']);
presentation_expect('Retour à l’accueil', $emptyValues['action_label']);
presentation_expect('https://gift.example/base/', $emptyValues['action_url']);
presentation_expect(true, $emptyValues['empty']);
presentation_expect(true, $emptyValues['action']);
$custom = gift_public_unavailable(array('empty_title' => '<Guide>', 'empty_message' => '<script>unsafe</script>',
    'empty_action_label' => 'Voir la newsletter', 'empty_action_url' => 'https://example.org/news'));
$values = json_decode($custom['body'], true)['values'];
presentation_expect('&lt;Guide&gt;', $values['title']);
presentation_expect('&lt;Guide&gt;', $custom['documentOptions']['pagetitle']);
presentation_expect('&lt;script&gt;unsafe&lt;/script&gt;', $values['message']);
presentation_expect('https://example.org/news', $values['action_url']);
presentation_expect('', gift_public_empty_settings(array('empty_action_enabled' => 0))['action_url']);
presentation_expect('', gift_public_empty_settings(array(), true)['action_url']);
presentation_expect('https://gift.example/base/', gift_public_empty_settings(array('empty_action_url' => 'javascript:alert(1)'))['action_url']);
presentation_expect('https://gift.example/base/', gift_public_empty_settings(array('empty_action_url' => 'https://user:pass@example.org/'))['action_url']);
$error = gift_public_message('Denied', 403);
$values = json_decode($error['body'], true)['values'];
presentation_expect(false, $values['action']);
presentation_expect(false, $values['empty']);
presentation_expect(403, $error['documentOptions']['httpstatus']);
$css = file_get_contents(dirname(__DIR__) . '/public_html/css/public.css');
presentation_expect(false, strpos($css, '--gift-padding: var(--gift-padding)'));
presentation_expect(true, strpos($css, '--gift-padding: clamp(1.25rem, 4vw, 2.5rem)') !== false);
presentation_expect(true, strpos($css, ".gift-page .gift-page__head {\n    text-align: start;") !== false);
presentation_expect(true, strpos($css, 'justify-content: flex-start;') !== false);
presentation_expect(true, strpos($css, ".gift-page--message .gift-page__head {\n    text-align: center;") !== false);
presentation_expect(true, strpos($css, ".gift-public--wide > .gift-page:not(.gift-page--message) {\n    --gift-panel-width: 100%;\n    max-inline-size: 100%;") !== false);
presentation_expect(false, strpos($css, '--gift-copy-width: 100%'));
foreach (array('58ch', '66ch', '70ch') as $width) {
    presentation_expect(true, strpos($css, '--gift-copy-width: ' . $width . ';') !== false);
}
presentation_expect(true, strpos($css, ".gift-page .gift-page__body {\n    max-inline-size: var(--gift-copy-width);") !== false);
presentation_expect(true, strpos($css, ".gift-public--wide > .gift-page:not(.gift-page--message) .gift-page__intro {\n    max-inline-size: var(--gift-copy-width);") !== false);
echo 'Public presentation checks passed.' . PHP_EOL;

$frPublic = require dirname(__DIR__) . '/language/fr.php';
$enPublic = require dirname(__DIR__) . '/language/en.php';
presentation_expect('Récupérer votre cadeau', $frPublic['retrieve']);
presentation_expect('Retrieve your gift', $enPublic['retrieve']);
presentation_expect(false, stripos($frPublic['member'], 'newsletter'));
presentation_expect(false, stripos($enPublic['member'], 'newsletter'));

// The public gift page never exposes internal group controls; unavailable providers show nothing.
$activeFixtureUid = 12;
$fixtureSubscriberStatus = array('segment_enabled' => true, 'email_held' => false);
$fixtureSubscriberProvider = null;
$target = 'https://gift.example/base/gift/';
$before = $csrfCreated;
presentation_expect('', gift_public_subscription_panel(12, $target));
presentation_expect($before, $csrfCreated);
$account = json_decode(gift_account_preferences_panel(12, $target), true);
presentation_expect('account-preferences.thtml', $account['file']);
presentation_expect('leave', $account['values']['segment_action']);
presentation_expect('', $account['values']['email_panel']);
presentation_expect('', gift_account_preferences_panel(13, $target));

$fixtureSubscriberProvider = array('subscribed' => false);
$email = json_decode(gift_public_subscription_panel(12, $target), true);
presentation_expect('subscriptions.thtml', $email['file']);
presentation_expect('subscribe', $email['values']['email_action']);
presentation_expect('M’informer des prochains cadeaux', $email['values']['email_action_label']);
presentation_expect('gift', $email['values']['context']);
presentation_expect(false, isset($email['values']['segment_action']));
$fixtureSubscriberProvider = array('subscribed' => true);
$email = json_decode(gift_public_subscription_panel(12, $target), true);
presentation_expect('unsubscribe', $email['values']['email_action']);
presentation_expect(true, $email['values']['subscribed']);

$fixtureSubscriberStatus['email_held'] = true;
$email = json_decode(gift_public_subscription_panel(12, $target), true);
presentation_expect('subscribe', $email['values']['email_action']);
$account = json_decode(gift_account_preferences_panel(12, $target), true);
presentation_expect('account', json_decode($account['values']['email_panel'], true)['values']['context']);
$activeFixtureUid = 0;
presentation_expect('', gift_public_subscription_panel(12, $target));
presentation_expect('', gift_account_preferences_panel(12, $target));
$markup = file_get_contents(dirname(__DIR__) . '/templates/default/public/subscriptions.thtml');
presentation_expect(false, strpos($markup, 'segment_'));
presentation_expect(true, strpos($markup, 'gift_preference_context') !== false);
echo "Gift member preference presentation checks passed.\n";
