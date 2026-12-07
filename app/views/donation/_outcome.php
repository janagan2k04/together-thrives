<?php
/**
 * A request's published outcome, as donors and the public read it
 * (FULL-SYSTEM-PLAN Phase 2). `$outcome` is the donation_impacts row or null;
 * `$request` the request. What was received is read from the request's own
 * rows, never retyped, so the two cannot disagree.
 */
if (!$outcome) {
    return;
}
?>
<section class="panel">
  <div class="panel__head"><?= icon('file-check') ?><h2>Outcome</h2>
    <small>Published <?= e(format_date($outcome['published_at'])) ?></small></div>
  <div class="panel__body">
    <p style="font-size:var(--fs-base);color:var(--ink-2)"><?= nl2br(e($outcome['summary'])) ?></p>
    <dl class="kv" style="margin-top:var(--s-4)">
      <?php if ($outcome['families_helped'] !== null): ?>
        <div><dt>Families helped</dt><dd><?= e(number_format((int) $outcome['families_helped'])) ?></dd></div>
      <?php endif; ?>
      <?php if ($request['request_type'] === 'funds'): ?>
        <div><dt>Raised</dt><dd><?= e(format_money($request['collected_amount'])) ?></dd></div>
      <?php endif; ?>
    </dl>
  </div>
</section>
