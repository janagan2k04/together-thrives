<?php
/**
 * The requester writes their appeal's outcome (FULL-SYSTEM-PLAN Phase 2).
 * The first publish closes the request as fulfilled and tells every donor;
 * later ones edit the text. Drawn only on an approved request.
 */
if (!in_array($request['status'], [REQUEST_OPEN, REQUEST_FULFILLED], true) || $request['deleted_at'] !== null) {
    return;
}
?>
<section class="panel" id="outcome">
  <div class="panel__head"><?= icon('file-check') ?><h2>Outcome</h2>
    <?php if ($outcome): ?><small>Published <?= e(format_date($outcome['published_at'])) ?></small><?php endif; ?></div>
  <div class="panel__body">
    <?php if (!$outcome): ?>
      <p class="muted" style="margin-bottom:var(--s-4)">
        When the appeal is over, tell donors what it achieved. Publishing closes the request to new donations.
      </p>
    <?php endif; ?>
    <form method="post" action="<?= url('/my/donations/' . $request['id'] . '/impact') ?>" class="stack">
      <?= csrf_field() ?>
      <div class="field <?= has_error('summary') ? 'field--invalid' : '' ?>">
        <label class="field__label" for="summary">What the donations achieved</label>
        <textarea class="field__textarea" id="summary" name="summary" maxlength="2000"
                  placeholder="What was distributed, to whom, and what changed…"><?= old('summary', $outcome['summary'] ?? '') ?></textarea>
        <span class="field__error"><?= error_for('summary') ?></span>
      </div>
      <div class="field <?= has_error('families_helped') ? 'field--invalid' : '' ?>">
        <label class="field__label" for="families_helped">Families helped <small>(optional)</small></label>
        <input class="field__input" id="families_helped" name="families_helped" type="number" min="0"
               value="<?= old('families_helped', (string) ($outcome['families_helped'] ?? '')) ?>">
        <span class="field__error"><?= error_for('families_helped') ?></span>
      </div>
      <button class="btn btn--primary" type="submit" style="align-self:flex-start"
              <?= $outcome ? '' : 'data-confirm="Publish the outcome? The request closes to new donations and every donor is told."' ?>>
        <?= $outcome ? 'Update outcome' : 'Publish outcome' ?>
      </button>
    </form>
  </div>
</section>
