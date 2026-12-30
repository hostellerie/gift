<?php
/**
 * Gift 0.7.0 | admin/view.php
 *
 * Render the admin controller's prepared campaigns, file library and reports.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
if (!defined('VERSION') || !isset($token, $campaignForm)) {
    exit;
}
?>
<div class="gift-admin" lang="<?php echo gift_h(gift_public_language()); ?>">
<h1>Gift</h1>
<nav class="plugin-admin-nav" aria-label="<?= gift_h($t['navigation']) ?>">
    <div class="plugin-admin-nav__primary">
    <?php foreach ($sectionLabels as $section => $label): ?>
        <?php if ($section === 'configuration'): ?>
        <form class="plugin-admin-nav__form" method="post" action="<?= gift_h($configuration) ?>">
            <input type="hidden" name="conf_group" value="gift">
            <button class="plugin-admin-nav__item" type="submit"><?= gift_h($t[$label]) ?></button>
        </form>
        <?php else: ?>
        <a class="plugin-admin-nav__item<?= $activeSection === $section ? ' is-active' : '' ?>"
           href="<?= gift_h($admin . '?section=' . $section . '#' . $section) ?>"<?= $activeSection === $section ? ' aria-current="page"' : '' ?>><?= gift_h($t[$label]) ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
    </div>
</nav>
<?= $actionMenu ?>
<?php if (!empty($unicodeWarning) && in_array($activeSection, array('campaign', 'publication'), true)): ?>
<p class="gift-admin__notice" role="status"><?= gift_h($t[$unicodeWarning]) ?></p>
<?php endif; ?>
<?php if ($message !== ''): ?>
<p class="gift-admin__notice<?= $_SERVER['REQUEST_METHOD'] === 'POST' ? ' gift-admin__notice--error' : '' ?>" role="<?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'alert' : 'status' ?>"><?= gift_h($message) ?></p>
<?php endif; ?>

<?php if ($activeSection === 'sync'): ?>
<section aria-labelledby="sync">
<h2 id="sync"><?= gift_h($t['sync_members']) ?></h2>
<?php $progress = gift_sb_progress(); ?>
<?php if ($progress): ?>
<dl>
<?php foreach (array('total', 'eligible', 'integrated') as $key): ?>
<dt><?= gift_h($t['sync_' . $key]) ?></dt><dd><?= (int) $progress[$key] ?></dd>
<?php endforeach; ?>
</dl>
<?php $percent = (int) $progress['eligible'] ? round(100 * $progress['integrated'] / $progress['eligible'], 1) : 100; ?>
<progress max="100" value="<?= gift_h($percent) ?>" aria-label="<?= gift_h($t['sync_members']) ?>"></progress>
<span><?= gift_h($percent) ?>%</span>
<?php else: ?>
<p><?= gift_h($t['sync_failed']) ?></p>
<?php endif; ?>
<p><?= gift_h($t[empty($_CONF['cron_schedule_interval']) ? 'sync_cron_off' : 'sync_cron_on']) ?></p>
<form method="post" action="<?= gift_h($admin) ?>">
<input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
<input type="hidden" name="op" value="sync">
<button class="gift-admin__button" type="submit"><?= gift_h($t['sync_continue']) ?></button>
</form>
</section>
<?php endif; ?>
<?php if ($activeSection === 'campaign'): ?>
<section aria-labelledby="campaign">
<div class="gift-admin__section-head">
    <h2 id="campaign" tabindex="-1"><?= gift_h($t['campaigns']) ?></h2>
    <?php if ($campaignEditor || $preview): ?>
    <a class="gift-admin__button" href="<?= gift_h($admin . '?section=campaign#campaign') ?>"><?= gift_h($t['admin_back_campaigns']) ?></a>
    <?php else: ?>
    <a class="gift-admin__button gift-admin__button--primary" href="<?= gift_h($admin . '?section=campaign&new=1#campaign-form') ?>"><?= gift_h($t['new_campaign']) ?></a>
    <?php endif; ?>
</div>
<?php if ($campaignEditor): ?>
<?php $formErrors = $op === 'campaign' ? $errors : array(); ?>
<h3 id="campaign-form" class="gift-admin__page-heading" tabindex="-1"><?= gift_h((int) $campaignForm['id'] > 0 ? $t['edit_campaign'] : $t['new_campaign']) ?></h3>
<?php if ($richPresentationReady): ?>
<aside class="gift-admin__ai">
    <div><strong><?= gift_h($t['help_ai_prompt']) ?></strong><p><?= gift_h($t['admin_ai_hint']) ?></p></div>
    <a class="gift-admin__button" target="_blank" rel="noopener" href="<?= gift_h($admin . '?section=help&prompt=1#help-ai-prompt') ?>"><?= gift_h($t['admin_open_prompt']) ?></a>
</aside>
<?php endif; ?>
<form class="gift-admin__form gift-admin__campaign-form" method="post" accept-charset="UTF-8" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="campaign">
    <input type="hidden" name="id" value="<?= gift_h($campaignForm['id']) ?>">
    <details class="gift-admin__panel" open>
        <summary><?= gift_h($t['admin_general']) ?></summary>
        <div class="gift-admin__panel-body gift-admin__grid">
            <?= gift_admin_field($t['title'], 'title', $campaignForm['title'], 'text', $formErrors, $t['invalid_value']) ?>
            <?php if ($presentationReady): ?>
            <?= gift_admin_field($t['subtitle'], 'subtitle', $campaignForm['subtitle'], 'text', $formErrors, $t['invalid_value']) ?>
            <?php endif; ?>
        </div>
    </details>
    <details class="gift-admin__panel" open>
        <summary><?= gift_h($t['admin_content']) ?></summary>
        <div class="gift-admin__panel-body">
            <?php if ($richPresentationReady): ?>
            <?php require __DIR__ . '/editor.php'; ?>
            <details class="gift-admin__advanced"<?= isset($formErrors['description']) ? ' open' : '' ?>>
                <summary><?= gift_h($t['admin_fallback']) ?></summary>
                <p><?= gift_h($t['admin_fallback_hint']) ?></p>
                <?= gift_admin_field($t['description_fallback'], 'description', $campaignForm['description'], 'textarea', $formErrors, $t['invalid_value']) ?>
            </details>
            <?php else: ?>
            <?= gift_admin_field($t['description'], 'description', $campaignForm['description'], 'textarea', $formErrors, $t['invalid_value']) ?>
            <?php endif; ?>
        </div>
    </details>
    <details class="gift-admin__panel" open>
        <summary><?= gift_h($t['admin_delivery']) ?></summary>
        <div class="gift-admin__panel-body">
    <fieldset class="gift-admin__resource-picker" aria-describedby="gift-resource-hint<?= isset($formErrors['resources']) ? ' gift-resource-error' : '' ?>">
        <legend><?= gift_h($t['library_selector']) ?></legend>
        <p id="gift-resource-hint"><?= gift_h($t['library_selector_help']) ?></p>
        <input type="hidden" name="resources_mode" value="library">
        <input type="hidden" name="resources[]" value="">
        <?php if (isset($formErrors['resources'])): ?>
        <p id="gift-resource-error"><?= gift_h($t['invalid_value']) ?></p>
        <?php endif; ?>
        <?php $resourceNames = array_values(array_unique(array_merge($selectedResources, array_map('strval', array_keys($files))))); ?>
        <?php if (!$resourceNames): ?>
        <p><?= gift_h($t['library_selector_empty']) ?></p>
        <?php endif; ?>
        <?php foreach ($resourceNames as $resourceName): ?>
        <div class="gift-admin__resource"><label>
            <input type="checkbox" name="resources[]" value="<?= gift_h($resourceName) ?>"<?= in_array($resourceName, $selectedResources, true) ? ' checked' : '' ?>>
            <code><?= gift_h($resourceName) ?></code>
            <?= isset($files[$resourceName]) || array_key_exists($resourceName, $files) ? '' : gift_h($t['library_selector_missing']) ?>
        </label></div>
        <?php endforeach; ?>
        <p><a href="<?= gift_h($admin . '?section=files#files') ?>"><?= gift_h($t['files']) ?></a></p>
    </fieldset>

            <?php if ($presentationReady): ?>
            <div class="gift-admin__grid">
                <?= gift_admin_select($t['access_mode'], 'access_mode', array('reactivation' => $t['access_reactivation'], 'acquisition' => $t['access_acquisition']), $campaignForm['access_mode'], $formErrors, $t['invalid_value']) ?>
                <p><?= gift_h($t['access_mode_help']) ?></p>
                <?php foreach (array('cta_guests', 'cta_members', 'thank_you', 'feedback_label', 'feedback_url') as $field): ?>
                <?= gift_admin_field($t[$field], $field, $campaignForm[$field], $field === 'feedback_url' ? 'url' : 'text', $formErrors, $t['invalid_value']) ?>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </details>
    <details class="gift-admin__panel" open>
        <summary><?= gift_h($t['admin_appearance']) ?></summary>
        <div class="gift-admin__panel-body gift-admin__grid">
            <?= gift_admin_image_picker($t['image'], $campaignForm['image_url'], isset($imageGalleryUrl) ? $imageGalleryUrl : '', $formErrors, $t) ?>
            <?php if ($presentationReady): ?>
            <?= gift_admin_field($t['image_alt'], 'image_alt', $campaignForm['image_alt'], 'text', $formErrors, $t['invalid_value']) ?>
            <?php if (isset($formErrors['presentation'])): ?><p class="gift-admin__field--wide gift-admin__error" role="alert"><?= gift_h($t['presentation_invalid']) ?></p><?php endif; ?>
            <?= gift_admin_select($t['design'], 'design', array('minimal' => $t['design_minimal'], 'editorial' => $t['design_editorial'], 'marketing' => $t['design_marketing']), $campaignForm['design'], $formErrors, $t['invalid_value']) ?>
            <?= gift_admin_select($t['palette'], 'palette', array('slate' => $t['palette_slate'], 'teal' => $t['palette_teal'], 'indigo' => $t['palette_indigo']), $campaignForm['palette'], $formErrors, $t['invalid_value']) ?>
            <?php if ($richPresentationReady): ?>
            <details class="gift-admin__advanced gift-admin__field--wide"<?= isset($formErrors['presentation']) ? ' open' : '' ?>>
                <summary><?= gift_h($t['admin_advanced_style']) ?></summary>
                <div class="gift-admin__grid">
                <?php foreach (array('background' => array('white','neutral','warm','light_blue'),
                    'accent' => array('slate','indigo','teal'), 'font' => array('sans','serif'),
                    'content_width' => array('narrow','standard','wide'), 'spacing' => array('compact','standard','airy'),
                    'radius' => array('square','soft','round')) as $field => $values): ?>
                <?php $picks = array(); foreach ($values as $value) { $picks[$value] = $t[$field . '_' . $value]; } ?>
                <?= gift_admin_select($t['appearance_' . $field], $field, $picks, $campaignForm[$field], $formErrors, $t['invalid_value']) ?>
                <?php endforeach; ?>
                </div>
            </details>
            <?php endif; ?>
            <p class="gift-admin__field--wide gift-admin__hint"><?= gift_h($t['presentation_help']) ?></p>
            <?php endif; ?>
        </div>
    </details>
    <details class="gift-admin__panel" open>
        <summary><?= gift_h($t['admin_availability']) ?></summary>
        <div class="gift-admin__panel-body gift-admin__grid">
            <?= gift_admin_field($t['start'], 'starts', $campaignForm['starts'], 'datetime-local', $formErrors, $t['invalid_value']) ?>
            <?= gift_admin_field($t['end'], 'ends', $campaignForm['ends'], 'datetime-local', $formErrors, $t['invalid_value']) ?>
            <?= gift_admin_select($t['state'], 'state', $stateChoices, $campaignForm['state'], $formErrors, $t['invalid_value']) ?>
        </div>
    </details>
    <div class="gift-admin__form-actions">
        <a class="gift-admin__button" href="<?= gift_h($admin . '?section=campaign#campaign') ?>"><?= gift_h($t['admin_back_campaigns']) ?></a>
        <button class="gift-admin__button gift-admin__button--primary" type="submit"><?= gift_h($t['save']) ?></button>
    </div>
</form>

<?php elseif ($preview): ?>
<section class="gift-admin__preview" aria-labelledby="campaign-preview">
    <h3 id="campaign-preview" tabindex="-1"><?= gift_h($t['preview'] . ': ' . $preview['title']) ?></h3>
    <p><?= gift_h($t['preview_explain']) ?></p>
    <p><a class="gift-admin__button gift-admin__button--primary" href="<?= gift_h($admin . '?section=campaign&campaign=' . $preview['id'] . '#campaign-form') ?>"><?= gift_h($t['edit']) ?></a></p>
    <div class="gift-admin__actions">
        <a href="<?= gift_h('?preview=' . $preview['id'] . '&audience=guest&section=campaign#campaign-preview') ?>"<?= !$previewMember ? ' aria-current="true"' : '' ?>><?= gift_h($t['preview_guest']) ?></a>
        <a href="<?= gift_h('?preview=' . $preview['id'] . '&audience=member&section=campaign#campaign-preview') ?>"<?= $previewMember ? ' aria-current="true"' : '' ?>><?= gift_h($t['preview_member']) ?></a>
    </div>
    <?= gift_render_public(array('campaign' => $preview, 'source' => null), array('preview' => true, 'member' => $previewMember)) ?>
</section>

<?php else: ?>
<details<?= !$campaigns ? ' open' : '' ?>>
    <summary><?= gift_h($t['admin_start']) ?></summary>
    <p><?= gift_h($t['admin_intro']) ?></p>
    <ol>
        <li><?= gift_h($t['admin_step_files']) ?></li>
        <li><?= gift_h($t['admin_step_campaign']) ?></li>
        <li><?= gift_h($t['admin_step_publish']) ?></li>
    </ol>
    <p><a href="<?= gift_h($admin . '?section=help#help') ?>"><?= gift_h($t['admin_full_help']) ?></a></p>
</details>
<div class="gift-admin__status">
    <div><p class="gift-admin__eyebrow"><?= gift_h($t['current']) ?></p>
    <strong><?= gift_h($currentCampaign ? $currentCampaign['title'] : $t['none']) ?></strong>
    <?php if ($currentCampaign): $currentStatus = gift_campaign_state($currentCampaign, time()); ?>
    <span class="gift-admin__badge gift-admin__badge--<?= gift_h($currentStatus) ?>"><?= gift_h($t[$currentStatus]) ?></span>
    <?php endif; ?>
    <p><a href="<?= gift_h($root) ?>"><?= gift_h($t['public_page']) ?></a></p></div>
    <?php if ((int) $options['current_id'] > 0): ?>
    <form method="post" accept-charset="UTF-8" action="<?= gift_h($admin) ?>">
        <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
        <input type="hidden" name="op" value="current">
        <input type="hidden" name="current" value="0">
        <button class="gift-admin__button" type="submit"><?= gift_h($t['current_clear']) ?></button>
    </form>
    <?php endif; ?>
</div>

<?php if (!$campaigns): ?><p><?= gift_h($t['admin_empty_campaigns']) ?></p><?php endif; ?>
<ul class="gift-admin__list gift-admin__campaign-list">
<?php foreach ($campaigns as $row): ?>
    <?php $status = gift_campaign_state($row, time()); $currentRow = (string) $row['id'] === (string) $options['current_id']; ?>
    <li class="gift-admin__card">
        <div class="gift-admin__campaign-name"><strong><?= gift_h($row['title']) ?></strong>
            <div><span class="gift-admin__badge gift-admin__badge--<?= gift_h($status) ?>"><?= gift_h($t[$status]) ?></span>
            <?php if ($currentRow): ?><span class="gift-admin__badge gift-admin__badge--current"><?= gift_h($t['current']) ?></span><?php endif; ?></div>
        </div>
        <div class="gift-admin__actions">
            <a href="<?= gift_h('?campaign=' . $row['id'] . '&section=campaign#campaign-form') ?>"><?= gift_h($t['edit']) ?></a>
            <a href="<?= gift_h('?preview=' . $row['id'] . '&section=campaign#campaign-preview') ?>"><?= gift_h($t['preview']) ?></a>
            <?php if (!$currentRow && in_array($status, array('active', 'scheduled'), true)): ?>
            <form method="post" accept-charset="UTF-8" action="<?= gift_h($admin) ?>">
                <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
                <input type="hidden" name="op" value="current">
                <input type="hidden" name="current" value="<?= gift_h($row['id']) ?>">
                <button class="gift-admin__button" type="submit"><?= gift_h($t['current_set']) ?></button>
            </form>
            <?php endif; ?>
        </div>
    </li>
<?php endforeach; ?>
</ul>

<?php endif; ?>
</section>

<?php elseif ($activeSection === 'publication'): ?>
<?php $accessChoices = array('inherit' => $t['access_inherit'], 'reactivation' => $t['access_reactivation'],
    'acquisition' => $t['access_acquisition'], 'balanced' => $t['access_balanced']);
if (!empty($emailReady)) { $accessChoices['email'] = $t['access_email']; } ?>
<section aria-labelledby="publication">
<h2 id="publication" tabindex="-1"><?= gift_h($t['publications']) ?></h2>
<?php if (!$publications): ?><p><?= gift_h($t['admin_empty_publications']) ?></p><?php endif; ?>
<p><?= gift_h(!empty($options['pretty_links']) ? $t['pretty_on'] : $t['pretty_off']) ?></p>
<ul>
<?php foreach ($publications as $row): ?>
    <?php $label = $labels[$row['id']];
        $pair = array_search($row['prefix'], gift_publication_formats(), true); ?>

    <li>
        <a href="<?= gift_h(gift_url($label)) ?>"><?= gift_h($label) ?></a>
        <code><?= gift_h(gift_url($label)) ?></code>
        <?php if ($pair !== false): ?><span><?= gift_h($t[$pair]) ?></span><?php endif; ?>
        <?php if ($publicationAccessReady): ?>
        <span><?= gift_h($accessChoices[isset($row['access_mode']) && isset($accessChoices[$row['access_mode']]) ? $row['access_mode'] : 'inherit']) ?></span>
        <?php endif; ?>
        <?php if (!empty($options['pretty_links'])): ?>
        <a href="<?= gift_h(gift_url($label, true)) ?>"><?= gift_h($t['portable_link']) ?></a>
        <?php endif; ?>
        |
        <a href="<?= gift_h('?publication=' . $row['id'] . '&section=publication#publication-form') ?>"><?= gift_h($t['edit']) ?></a>
    </li>
<?php endforeach; ?>
</ul>
<?php $formErrors = $op === 'publication' ? $errors : array(); ?>
<h3 id="publication-form" tabindex="-1"><?= gift_h((int) $publicationForm['id'] > 0 ? $t['edit_publication'] : $t['new_publication']) ?></h3>
<form class="gift-admin__form" method="post" accept-charset="UTF-8" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="publication">
    <input type="hidden" name="id" value="<?= gift_h($publicationForm['id']) ?>">
    <?php if ((int) $publicationForm['id'] === 0): ?>
    <?= gift_admin_select($t['campaigns'], 'campaign', $choices, $publicationForm['campaign'], $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_select($t['source'], 'channel', $sourceChoices, $publicationForm['channel'], $formErrors, $t['invalid_value']) ?>
    <?php endif; ?>
    <?php if ($publicationAccessReady): ?>
    <?= gift_admin_select($t['publication_access_mode'], 'access_mode', $accessChoices, $publicationForm['access_mode'], $formErrors, $t['invalid_value']) ?>
    <p><?= gift_h($t['publication_access_help']) ?></p>
    <?= gift_admin_image_picker($t['publication_image'], $publicationForm['image_url'], isset($imageGalleryUrl) ? $imageGalleryUrl : '', $formErrors, $t) ?>
    <?= gift_admin_field($t['image_alt'], 'image_alt', $publicationForm['image_alt'], 'text', $formErrors, $t['invalid_value']) ?>
    <p><?= gift_h($t['publication_image_help']) ?></p>
    <?php else: ?>
    <p><?= gift_h($t['upgrade_required']) ?></p>
    <?php endif; ?>
    <?= gift_admin_field($t['text'], 'copy', $publicationForm['copy'], 'textarea', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['url'], 'original_url', $publicationForm['original_url'], 'url', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['date'], 'published_at', $publicationForm['published_at'], 'datetime-local', $formErrors, $t['invalid_value']) ?>
    <p><label><input type="checkbox" name="enabled" value="1"<?= $publicationForm['enabled'] ? ' checked' : '' ?>> <?= gift_h($t['enabled']) ?></label></p>
    <p><button class="gift-admin__button gift-admin__button--primary" type="submit"><?= gift_h($t['save']) ?></button></p>
</form>
</section>

<?php elseif ($activeSection === 'files'): ?>
<section aria-labelledby="files">
<h2 id="files" tabindex="-1"><?= gift_h($t['files']) ?></h2>
<p><?= gift_h($t['file_help']) ?></p>
<form method="post" accept-charset="UTF-8" enctype="multipart/form-data" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="upload">
    <p><label><?= gift_h($t['file_pick']) ?> <input type="file" name="resource" required></label></p>
    <p><button class="gift-admin__button gift-admin__button--primary" type="submit"><?= gift_h($t['upload']) ?></button></p>
</form>
<ul>
<?php foreach ($files as $name => $size): ?>
    <li>
        <code><?= gift_h($name) ?></code>
        <?php if ($size !== null): ?>
        (<?= gift_h(sprintf($t['file_size'], $size)) ?>)
        <?php endif; ?>
        <?php if ($references === null || isset($references[$name])): ?>
        <span><?= gift_h($t['file_in_use']) ?></span>
        <?php else: ?>
        <form method="post" accept-charset="UTF-8" action="<?= gift_h($admin) ?>">
            <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
            <input type="hidden" name="op" value="delete_file">
            <input type="hidden" name="resource" value="<?= gift_h($name) ?>">
            <label><input type="checkbox" name="confirm_delete" value="1" required> <?= gift_h($t['confirm_file_delete']) ?></label>
            <button class="gift-admin__button gift-admin__button--danger" type="submit"><?= gift_h(sprintf($t['delete_file'], $name)) ?></button>
        </form>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
</section>

<?php elseif ($activeSection === 'help'): ?>
<?php require __DIR__ . '/help.php'; ?>

<?php elseif ($activeSection === 'reports'): ?>
<section aria-labelledby="reports">
<h2 id="reports" tabindex="-1"><?= gift_h($t['reports']) ?></h2>
<form class="gift-admin__filter" method="get" accept-charset="UTF-8" action="<?= gift_h($admin . '#reports') ?>">
    <input type="hidden" name="section" value="reports">
    <?= gift_admin_field($t['start'], 'from', $periodInput['from'], 'date', $reportErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['end'], 'to', $periodInput['to'], 'date', $reportErrors, $t['invalid_value']) ?>
    <?= gift_admin_select($t['report_group'], 'group', $reportGroups, $periodInput['group'], $reportErrors, $t['invalid_value']) ?>
    <p><button class="gift-admin__button gift-admin__button--primary" type="submit"><?= gift_h($t['filter']) ?></button></p>
</form>
<?php if (!$reportErrors): ?>
    <?php if ($reportUpgrade): ?>
    <p><?= gift_h($t['upgrade_required']) ?></p>
    <?php elseif (!is_array($report)): ?>
    <p><?= gift_h($t['database_unavailable']) ?></p>
    <?php else: ?>
    <p><?= gift_h($reportGroups[$group] . ': ' . $from . ' – ' . $to) ?></p>
    <?php
    if (!empty($emailReady)) {
        GiftEmail::report(strpos(strtolower(COM_getLanguage()),'french')===0,$from,$to,$labels);
    }
    $reportRows = array();
    foreach ($report as $row) {
        $name = $t['total'];
        if ($group === 'campaign') {
            $id = (int) $row['campaign_id'];
            $name = $id > 0 && isset($choices[$id]) ? $choices[$id] : $t['direct'];
        } elseif ($group === 'publication') {
            $id = (int) $row['source_id'];
            $name = isset($labels[$id]) ? $labels[$id] : $t['unknown'];
        } elseif ($group === 'channel') {
            $channel = $row['channel'];
            $name = isset($t['channel_' . $channel]) ? $t['channel_' . $channel] : $t['unknown'];
        }
        $reportRows[] = array($name, $row);
    }
    $reportTables = array(
        array('report_activity', 'report_activity_method', array(
            'landings' => 'visits', 'unique_retrievals' => 'unique', 'repeat_retrievals' => 'repeats',
            'new_recipients' => 'report_new_recipients', 'existing_recipients' => 'report_existing_recipients',
            'unknown_recipients' => 'report_unknown_recipients'), array()),
        array('report_registration_cohort', 'report_method', array(
            'registrations' => 'registrations', 'confirmed' => 'confirmed', 'first_logins' => 'first_logins'),
            array('confirmation_rate' => 'confirmation_rate', 'first_login_rate' => 'login_rate')),
        array('report_visit_cohort', 'report_visit_method', array(
            'attributable_visits' => 'report_qualifying_visits', 'visit_registrations' => 'registrations',
            'visit_confirmed' => 'confirmed', 'visit_first_logins' => 'first_logins'),
            array('visit_registration_rate' => 'report_visit_registration_rate',
                'visit_confirmation_rate' => 'report_visit_confirmation_rate')),
    );
    if (gift_schema_has_059()) {
        $reportTables[] = array('report_auth_actions', 'report_auth_method', array(
            'login_choices' => 'report_login_choices', 'recovery_choices' => 'report_recovery_choices',
            'signup_choices' => 'report_signup_choices', 'auth_returns' => 'report_auth_returns'), array());
    }
    ?>
    <?php foreach ($reportTables as $table): ?>
    <div class="gift-admin__scroll" role="region" aria-label="<?= gift_h($t[$table[0]]) ?>" tabindex="0">
    <table>
        <caption><?= gift_h($t[$table[0]]) ?></caption>
        <thead><tr><th scope="col"><?= gift_h($t['report_group']) ?></th>
        <?php foreach ($table[2] as $label): ?><th scope="col"><?= gift_h($t[$label]) ?></th><?php endforeach; ?>
        <?php foreach ($table[3] as $label): ?><th scope="col"><?= gift_h($t[$label]) ?></th><?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($reportRows as list($name, $row)): ?>
        <tr><th scope="row"><?= gift_h($name) ?></th>
        <?php foreach ($table[2] as $key => $label): ?><td><?= (int) $row[$key] ?></td><?php endforeach; ?>
        <?php foreach ($table[3] as $key => $label): ?>
        <td><?= $row[$key] === null ? '–' : gift_h(number_format($row[$key], 1, $t['decimal'], '') . '%') ?></td>
        <?php endforeach; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p><?= gift_h($t[$table[1]]) ?></p>
    <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>
</section>
<?php endif; ?>
</div>
