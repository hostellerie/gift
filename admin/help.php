<?php
/**
 * Gift 0.5.10 | admin/help.php
 * Installed, localized help for operating Gift without reading its source.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
if (!defined('VERSION') || !isset($token, $campaignForm)) {
    exit;
}
?>
<section aria-labelledby="help">
    <h2 id="help" tabindex="-1"><?= gift_h($t['help']) ?></h2>
    <p><?= gift_h($t['admin_intro']) ?></p>
    <details class="gift-admin__guide" id="help-ai-prompt"<?= isset($_GET['prompt']) && $_GET['prompt'] === '1' ? ' open' : '' ?>>
        <summary><?= gift_h($t['help_ai_prompt']) ?></summary>
        <p><?= gift_h($t['help_ai_prompt_body']) ?></p>
        <p><label for="gift-ai-prompt"><?= gift_h($t['help_ai_prompt_copy']) ?></label></p>
        <textarea id="gift-ai-prompt" rows="18" cols="84" readonly><?= gift_h($t['help_ai_prompt_example']) ?></textarea>
        <p><button type="button" id="gift-copy-prompt" hidden
            data-copy-success="<?= gift_h($t['help_copy_success']) ?>"
            data-copy-fallback="<?= gift_h($t['help_copy_fallback']) ?>"><?= gift_h($t['help_copy_button']) ?></button></p>
        <p id="gift-copy-status" role="status" aria-live="polite"></p>
    </details>
    <section class="gift-admin__guide" aria-labelledby="help-layout">
        <h3 id="help-layout"><?= gift_h($t['help_layout']) ?></h3>
        <ol>
        <?php foreach (array('write', 'style', 'review') as $step): ?>
            <li><?= gift_h($t['help_layout_' . $step]) ?></li>
        <?php endforeach; ?>
        </ol>
    </section>
    <section class="gift-admin__guide" aria-labelledby="help-example">
        <h3 id="help-example"><?= gift_h($t['help_example']) ?></h3>
        <dl>
        <?php foreach (array('setup', 'guest', 'member', 'check') as $part): ?>
            <dt><?= gift_h($t['help_example_' . $part]) ?></dt>
            <dd><?= gift_h($t['help_example_' . $part . '_body']) ?></dd>
        <?php endforeach; ?>
        </dl>
    </section>
    <?php foreach (array('setup', 'create', 'schedule', 'publish', 'expire', 'measure', 'anonymous', 'signup', 'login', 'download', 'verify') as $topic): ?>
    <section class="gift-admin__guide" aria-labelledby="<?= gift_h('help-' . $topic) ?>">
        <h3 id="<?= gift_h('help-' . $topic) ?>"><?= gift_h($t['help_' . $topic]) ?></h3>
        <p><?= gift_h($t['help_' . $topic . '_body']) ?></p>
    </section>
    <?php endforeach; ?>
</section>
