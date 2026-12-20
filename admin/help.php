<?php
/**
 * Gift 0.4.0 | admin/help.php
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
    <details class="gift-admin__guide" id="help-ai-prompt">
        <summary><?= gift_h($t['help_ai_prompt']) ?></summary>
        <p><?= gift_h($t['help_ai_prompt_body']) ?></p>
        <p><label for="gift-ai-prompt"><?= gift_h($t['help_ai_prompt_copy']) ?></label></p>
        <textarea id="gift-ai-prompt" rows="18" cols="84" readonly><?= gift_h($t['help_ai_prompt_example']) ?></textarea>
    </details>
    <?php foreach (array('setup', 'create', 'schedule', 'publish', 'expire', 'measure', 'anonymous', 'signup', 'login', 'download', 'verify') as $topic): ?>
    <section class="gift-admin__guide" aria-labelledby="<?= gift_h('help-' . $topic) ?>">
        <h3 id="<?= gift_h('help-' . $topic) ?>"><?= gift_h($t['help_' . $topic]) ?></h3>
        <p><?= gift_h($t['help_' . $topic . '_body']) ?></p>
    </section>
    <?php endforeach; ?>
</section>
