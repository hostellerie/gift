<?php
/**
 * Gift 0.3.0 | admin/view.php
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
<div class="gift-admin">
<h1>Gift</h1>
<nav class="plugin-admin-nav" aria-label="<?= gift_h($t['navigation']) ?>">
    <div class="plugin-admin-nav__primary">
    <?php foreach ($sectionLabels as $section => $label): ?>
        <a class="plugin-admin-nav__item<?= $activeSection === $section ? ' is-active' : '' ?>"
           href="<?= gift_h($admin . '?section=' . $section . '#' . $section) ?>"<?= $activeSection === $section ? ' aria-current="page"' : '' ?>><?= gift_h($t[$label]) ?></a>
    <?php endforeach; ?>
        <form class="plugin-admin-nav__form" method="post" action="<?= gift_h($configuration) ?>">
            <input type="hidden" name="conf_group" value="gift">
            <button class="plugin-admin-nav__item" type="submit"><?= gift_h($t['native_configuration']) ?></button>
        </form>
    </div>
</nav>
<?= $actionMenu ?>
<?php if ($message !== ''): ?>
<p role="<?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'alert' : 'status' ?>"><?= gift_h($message) ?></p>
<?php endif; ?>

<?php if ($activeSection === 'campaign'): ?>
<section aria-labelledby="campaign">
<h2 id="campaign" tabindex="-1"><?= gift_h($t['campaigns']) ?></h2>
<details>
    <summary><?= gift_h($t['admin_start']) ?></summary>
    <p><?= gift_h($t['admin_intro']) ?></p>
    <ol>
        <li><?= gift_h($t['admin_step_files']) ?></li>
        <li><?= gift_h($t['admin_step_campaign']) ?></li>
        <li><?= gift_h($t['admin_step_publish']) ?></li>
    </ol>
</details>
<p><?= gift_h($t['current'] . ': ' . (isset($choices[$options['current_id']]) ? $choices[$options['current_id']] : $t['none'])) ?></p>
<?php if (!$campaigns): ?><p><?= gift_h($t['admin_empty_campaigns']) ?></p><?php endif; ?>
<ul>
<?php foreach ($campaigns as $row): ?>
    <li>
        <?= gift_h($row['title']) ?> (<?= gift_h($t[gift_campaign_state($row, time())]) ?>)
        <a href="<?= gift_h('?campaign=' . $row['id'] . '&section=campaign#campaign') ?>"><?= gift_h($t['edit']) ?></a> |
        <a href="<?= gift_h('?preview=' . $row['id'] . '&section=campaign#campaign') ?>"><?= gift_h($t['preview']) ?></a>
    </li>
<?php endforeach; ?>
</ul>
<?php if ($preview): ?>
<section>
    <h3><?= gift_h($t['preview'] . ': ' . $preview['title']) ?></h3>
    <?php if ($preview['image_url'] !== ''): ?>
    <img alt="" style="max-width:100%;height:auto" src="<?= gift_h($preview['image_url']) ?>">
    <?php endif; ?>
    <p><?= nl2br(gift_h($preview['description'])) ?></p>
</section>
<?php endif; ?>
<?php $formErrors = $op === 'campaign' ? $errors : array(); ?>
<form method="post" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="campaign">
    <input type="hidden" name="id" value="<?= gift_h($campaignForm['id']) ?>">
    <?= gift_admin_field($t['title'], 'title', $campaignForm['title'], 'text', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['description'], 'description', $campaignForm['description'], 'textarea', $formErrors, $t['invalid_value']) ?>
    <fieldset aria-describedby="gift-resource-hint<?= isset($formErrors['resources']) ? ' gift-resource-error' : '' ?>">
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
    <?= gift_admin_field($t['image'], 'image_url', $campaignForm['image_url'], 'url', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['start'], 'starts', $campaignForm['starts'], 'datetime-local', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['end'], 'ends', $campaignForm['ends'], 'datetime-local', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_select($t['state'], 'state', $stateChoices, $campaignForm['state'], $formErrors, $t['invalid_value']) ?>
    <p><button type="submit"><?= gift_h($t['save']) ?></button></p>
</form>
</section>

<?php elseif ($activeSection === 'publication'): ?>
<section aria-labelledby="publication">
<h2 id="publication" tabindex="-1"><?= gift_h($t['publications']) ?></h2>
<?php if (!$publications): ?><p><?= gift_h($t['admin_empty_publications']) ?></p><?php endif; ?>
<p><?= gift_h(!empty($options['pretty_links']) ? $t['pretty_on'] : $t['pretty_off']) ?></p>
<ul>
<?php foreach ($publications as $row): ?>
    <?php $label = $labels[$row['id']]; ?>
    <li>
        <a href="<?= gift_h(gift_url($label)) ?>"><?= gift_h($label) ?></a>
        <code><?= gift_h(gift_url($label)) ?></code>
        <?php if (!empty($options['pretty_links'])): ?>
        <a href="<?= gift_h(gift_url($label, true)) ?>"><?= gift_h($t['portable_link']) ?></a>
        <?php endif; ?>
        |
        <a href="<?= gift_h('?publication=' . $row['id'] . '&section=publication#publication') ?>"><?= gift_h($t['edit']) ?></a>
    </li>
<?php endforeach; ?>
</ul>
<?php $formErrors = $op === 'publication' ? $errors : array(); ?>
<form method="post" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="publication">
    <input type="hidden" name="id" value="<?= gift_h($publicationForm['id']) ?>">
    <?php if ((int) $publicationForm['id'] === 0): ?>
    <?= gift_admin_select($t['campaigns'], 'campaign', $choices, $publicationForm['campaign'], $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_select($t['source'], 'channel', $sourceChoices, $publicationForm['channel'], $formErrors, $t['invalid_value']) ?>
    <?php endif; ?>
    <?= gift_admin_field($t['text'], 'copy', $publicationForm['copy'], 'textarea', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['url'], 'original_url', $publicationForm['original_url'], 'url', $formErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['date'], 'published_at', $publicationForm['published_at'], 'datetime-local', $formErrors, $t['invalid_value']) ?>
    <p><label><input type="checkbox" name="enabled" value="1"<?= $publicationForm['enabled'] ? ' checked' : '' ?>> <?= gift_h($t['enabled']) ?></label></p>
    <p><button type="submit"><?= gift_h($t['save']) ?></button></p>
</form>
</section>

<?php elseif ($activeSection === 'files'): ?>
<section aria-labelledby="files">
<h2 id="files" tabindex="-1"><?= gift_h($t['files']) ?></h2>
<p><?= gift_h($t['file_help']) ?></p>
<form method="post" enctype="multipart/form-data" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="upload">
    <p><label><?= gift_h($t['file_pick']) ?> <input type="file" name="resource" required></label></p>
    <p><button type="submit"><?= gift_h($t['upload']) ?></button></p>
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
        <form method="post" action="<?= gift_h($admin) ?>">
            <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
            <input type="hidden" name="op" value="delete_file">
            <input type="hidden" name="resource" value="<?= gift_h($name) ?>">
            <label><input type="checkbox" name="confirm_delete" value="1" required> <?= gift_h($t['confirm_file_delete']) ?></label>
            <button type="submit"><?= gift_h(sprintf($t['delete_file'], $name)) ?></button>
        </form>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
</section>

<?php elseif ($activeSection === 'settings'): ?>
<section aria-labelledby="settings">
<h2 id="settings" tabindex="-1"><?= gift_h($t['settings']) ?></h2>
<?php $formErrors = $op === 'settings' ? $errors : array(); ?>
<form method="post" action="<?= gift_h($admin) ?>">
    <input type="hidden" name="<?= gift_h(CSRF_TOKEN) ?>" value="<?= gift_h($token) ?>">
    <input type="hidden" name="op" value="settings">
    <?= gift_admin_select($t['current'], 'current', $choices, $current, $formErrors, $t['invalid_value']) ?>
    <p><button type="submit"><?= gift_h($t['save']) ?></button></p>
</form>
</section>

<?php elseif ($activeSection === 'reports'): ?>
<section aria-labelledby="reports">
<h2 id="reports" tabindex="-1"><?= gift_h($t['reports']) ?></h2>
<form method="get" action="<?= gift_h($admin . '#reports') ?>">
    <input type="hidden" name="section" value="reports">
    <?= gift_admin_field($t['start'], 'from', $periodInput['from'], 'date', $reportErrors, $t['invalid_value']) ?>
    <?= gift_admin_field($t['end'], 'to', $periodInput['to'], 'date', $reportErrors, $t['invalid_value']) ?>
    <?= gift_admin_select($t['report_group'], 'group', $reportGroups, $periodInput['group'], $reportErrors, $t['invalid_value']) ?>
    <p><button type="submit"><?= gift_h($t['filter']) ?></button></p>
</form>
<?php if (!$reportErrors): ?>
    <?php if ($reportUpgrade): ?>
    <p><?= gift_h($t['upgrade_required']) ?></p>
    <?php elseif (!is_array($report)): ?>
    <p><?= gift_h($t['database_unavailable']) ?></p>
    <?php else: ?>
    <p><?= gift_h($reportGroups[$group] . ': ' . $from . ' – ' . $to) ?></p>
    <?php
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
