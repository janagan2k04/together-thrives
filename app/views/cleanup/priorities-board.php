<?php
require_once APP_PATH . '/views/partials/icons.php';

$tone = ['high' => 'rejected', 'medium' => 'pending', 'low' => 'neutral'];
?>

<a class="back-link" href="<?= url('/org/cleanup') ?>"><?= icon('arrow-left') ?>Back to My Cleanup Campaigns</a>

<div class="page-head">
  <div class="page-head__text">
    <h1>Cleanup Priorities</h1>
    <p>Areas Grama Niladhari officers have asked to be cleaned, and dengue-risk districts an administrator has flagged.</p>
  </div>
  <div class="page-head__actions">
    <a class="btn btn--primary" href="<?= url('/org/cleanup/create') ?>">Create Campaign</a>
  </div>
</div>

<form class="filters" method="get" action="<?= url('/org/cleanup/priorities') ?>">
  <select name="city" onchange="this.form.submit()">
    <option value="">All Districts</option>
    <?php foreach ($cities as $c): ?>
      <option value="<?= e($c['id']) ?>" <?= (int) $city === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
</form>

<div class="panel">
  <div class="panel__head"><?= icon('map-pin') ?><h2>From Grama Niladhari officers</h2></div>
  <?php if (!$priorities): ?>
    <div class="panel__body"><div class="empty-state">No open priority<?= $city ? ' in this district' : '' ?>.</div></div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Area</th><th>District</th><th>Urgency</th><th>Posted by</th></tr></thead>
      <tbody>
        <?php foreach ($priorities as $p): ?>
          <tr>
            <td>
              <div class="cell-title"><?= e($p['area']) ?></div>
              <div class="cell-sub"><?= nl2br(e($p['reason'])) ?></div>
            </td>
            <td><?= e($p['district']) ?></td>
            <td><span class="pill pill--<?= e($tone[$p['urgency']] ?? 'neutral') ?>"><?= e($urgency[$p['urgency']] ?? $p['urgency']) ?></span></td>
            <td>
              <?= e($p['officer']) ?>
              <?php if ($p['gn_division']): ?><div class="cell-sub"><?= e($p['gn_division']) ?></div><?php endif; ?>
              <div class="cell-sub"><?= e(time_ago($p['created_at'])) ?></div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="panel" style="margin-top:var(--s-5)">
  <div class="panel__head"><?= icon('bug') ?><h2>Dengue cleanup recommendations</h2></div>
  <?php if (!$recommendations): ?>
    <div class="panel__body"><div class="empty-state">No recommendation from an administrator in the last 60 days.</div></div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>District</th><th>Recommendation</th><th>Risk</th><th>Reported</th></tr></thead>
      <tbody>
        <?php foreach ($recommendations as $r): ?>
          <tr>
            <td>
              <?= e($r['district']) ?>
              <?php if ($r['address']): ?><div class="cell-sub"><?= e($r['address']) ?></div><?php endif; ?>
            </td>
            <td><?= nl2br(e($r['recommendation'])) ?></td>
            <td><span class="pill pill--<?= $r['risk_level'] === 'high' ? 'rejected' : ($r['risk_level'] === 'medium' ? 'pending' : 'neutral') ?>"><?= e(ucfirst($r['risk_level'])) ?></span></td>
            <td><?= e(format_date($r['reported_on'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
