<?php
require_once APP_PATH . '/views/partials/icons.php';

$tone = ['open' => 'active', 'addressed' => 'neutral', 'withdrawn' => 'rejected'];
?>

<div class="page-head">
  <div class="page-head__text">
    <h1>Cleanup Priorities</h1>
    <p>Tell organisers which areas<?= $district ? ' in ' . e($district) : '' ?> most need a cleanup, and why.</p>
  </div>
</div>

<div class="split">
  <div class="stack">
    <div class="panel">
      <?php if (!$priorities): ?>
        <div class="panel__body"><div class="empty-state">You have not posted a priority yet.</div></div>
      <?php else: ?>
        <table class="data-table">
          <thead><tr><th>Status</th><th>Area</th><th>Urgency</th><th>Posted</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($priorities as $p): ?>
              <tr>
                <td><span class="pill pill--<?= e($tone[$p['status']] ?? 'neutral') ?>"><?= e($statuses[$p['status']] ?? $p['status']) ?></span></td>
                <td>
                  <div class="cell-title"><?= e($p['area']) ?></div>
                  <div class="cell-sub"><?= e(str_limit((string) $p['reason'], 120)) ?></div>
                </td>
                <td><?= e($urgency[$p['urgency']] ?? $p['urgency']) ?></td>
                <td><?= e(format_date($p['created_at'])) ?></td>
                <td>
                  <?php if ($p['status'] === 'open'): ?>
                    <div class="cell-actions">
                      <form method="post" class="inline" action="<?= url('/gn/priorities/' . $p['id'] . '/status') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="addressed">
                        <button class="btn-mini btn-mini--approve">Mark addressed</button>
                      </form>
                      <form method="post" class="inline" action="<?= url('/gn/priorities/' . $p['id'] . '/status') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="status" value="withdrawn">
                        <button class="btn-mini btn-mini--danger" data-confirm="Withdraw this priority?">Withdraw</button>
                      </form>
                    </div>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>

  <div class="stack">
    <section class="panel">
      <div class="panel__head"><?= icon('plus') ?><h2>New Priority</h2></div>
      <div class="panel__body">
        <form method="post" action="<?= url('/gn/priorities') ?>" class="stack">
          <?= csrf_field() ?>
          <div class="field <?= has_error('area') ? 'field--invalid' : '' ?>">
            <label class="field__label" for="area">Area</label>
            <input class="field__input" id="area" name="area" maxlength="160" value="<?= old('area') ?>"
                   placeholder="e.g. Canal bank behind the market">
            <span class="field__error"><?= error_for('area') ?></span>
          </div>
          <div class="field <?= has_error('reason') ? 'field--invalid' : '' ?>">
            <label class="field__label" for="reason">Why it needs cleaning</label>
            <textarea class="field__textarea" id="reason" name="reason" maxlength="2000"
                      placeholder="Flood debris, blocked drains, standing water…"><?= old('reason') ?></textarea>
            <span class="field__error"><?= error_for('reason') ?></span>
          </div>
          <div class="field <?= has_error('urgency') ? 'field--invalid' : '' ?>">
            <label class="field__label" for="urgency">Urgency</label>
            <select class="field__select" id="urgency" name="urgency">
              <?php foreach ($urgency as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= old('urgency', 'medium') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <span class="field__error"><?= error_for('urgency') ?></span>
          </div>
          <button class="btn btn--primary" type="submit" style="align-self:flex-start">Post priority</button>
        </form>
      </div>
    </section>
  </div>
</div>
