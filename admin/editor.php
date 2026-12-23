<?php
/**
 * Gift 0.5.10 | admin/editor.php
 * Accessible guest and member copy fields; the Geeklog Advanced Editor is optional.
 * Copyright attribution and distribution licence are not declared in this repository.
 *
 * @package Gift
 */
if (!defined('VERSION') || !isset($campaignForm, $richPresentationReady) || !$richPresentationReady) {
    exit;
}
?>
<fieldset class="gift-admin__editor">
    <legend><?= gift_h($t['audience_content']) ?></legend>
    <p><?= gift_h($t['audience_content_help']) ?></p>
    <?php foreach (array('guest', 'member') as $audience): ?>
    <?php $id = 'gift-' . $audience;
          $mode = $campaignForm[$audience . '_mode'] === 'html' ? 'html' : 'plain';
          $content = $campaignForm[$audience . '_content']; ?>
    <fieldset class="gift-admin__audience" data-gift-editor="<?= gift_h($id) ?>"<?= $newAudience ? ' data-gift-prefer-visual' : '' ?>>
        <legend><?= gift_h($t['audience_' . $audience]) ?></legend>
        <p class="gift-admin__inherit"><label><input type="checkbox" name="<?= gift_h($audience . '_inherit') ?>" value="1"<?= $content === null ? ' checked' : '' ?>> <?= gift_h($t['audience_inherit_' . $audience]) ?></label></p>
        <p id="<?= gift_h($id . '-hint') ?>"><?= gift_h($t['audience_' . $audience . '_help']) ?></p>
        <input id="<?= gift_h($id . '-mode') ?>" type="hidden" name="<?= gift_h($audience . '_mode') ?>" value="<?= gift_h($mode) ?>">
        <div data-gift-format-controls hidden>
            <p class="gift-admin__editor-format"><label for="<?= gift_h($id . '-format') ?>"><?= gift_h($t['audience_format']) ?></label>
            <select id="<?= gift_h($id . '-format') ?>">
                <option value="plain"<?= $mode === 'plain' ? ' selected' : '' ?>><?= gift_h($t['audience_plain']) ?></option>
                <option value="html"<?= $mode === 'html' ? ' selected' : '' ?>><?= gift_h($t['audience_formatted']) ?></option>
            </select></p>
        </div>
        <p data-gift-plain-control>
            <label for="<?= gift_h($id . '-content') ?>"><?= gift_h($t['audience_' . $audience . '_text']) ?></label>
            <textarea id="<?= gift_h($id . '-content') ?>" name="<?= gift_h($audience . '_content') ?>"
                      rows="7" aria-describedby="<?= gift_h($id . '-hint') ?>"<?= $mode === 'html' ? ' readonly' : '' ?>><?= gift_h($content === null ? '' : $content) ?></textarea>
            <?php if ($mode === 'html'): ?>
            <span data-gift-format-unavailable><?= gift_h($t['audience_format_unavailable']) ?></span>
            <?php endif; ?>
        </p>
        <div data-gift-rich-control hidden>
            <label for="<?= gift_h($id . '-visual') ?>"><?= gift_h($t['audience_' . $audience . '_text']) ?></label>
            <textarea id="<?= gift_h($id . '-visual') ?>" rows="10" aria-describedby="<?= gift_h($id . '-hint') ?>"></textarea>
        </div>
    </fieldset>
    <?php endforeach; ?>
</fieldset>
