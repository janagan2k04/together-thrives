<?php
require_once APP_PATH . '/views/partials/icons.php';
?>

<div class="page-head">
  <div class="page-head__text">
    <h1>Confirm Campaigns</h1>
    <p>Approved cleanup campaigns in your district. Confirm the ones you can vouch for.</p>
  </div>
</div>

<div class="panel">
  <?php if (!$hasCity): ?>
    <div class="panel__body"><div class="empty-state">Your profile has no district, so there is nothing to confirm.</div></div>
  <?php elseif (!$campaigns): ?>
    <div class="panel__body"><div class="empty-state">No approved campaign in your district yet.</div></div>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>Campaign</th><th>Date</th><th>Meeting point</th><th>Confirmation</th></tr></thead>
      <tbody>
        <?php foreach ($campaigns as $c): ?>
          <tr>
            <td>
              <div class="cell-title"><?= e($c['title']) ?></div>
              <div class="cell-sub"><?= e($c['org_name']) ?> &middot; <?= e(ucfirst($c['status'])) ?></div>
            </td>
            <td><?= e(format_date($c['event_date'])) ?><?= $c['event_end_date'] ? ' - ' . e(format_date($c['event_end_date'])) : '' ?></td>
            <td><?= e($c['meeting_point']) ?></td>
            <td>
              <?php if ($c['gn_confirmed_by']): ?>
                <span class="pill pill--active">Confirmed</span>
                <div class="cell-sub"><?= e($c['confirmed_by_name']) ?> &middot; <?= e(format_date($c['gn_confirmed_at'])) ?></div>
              <?php else: ?>
                <form method="post" class="inline" action="<?= url('/gn/cleanup/' . $c['id'] . '/confirm') ?>">
                  <?= csrf_field() ?>
                  <button class="btn-mini btn-mini--approve" data-confirm="Confirm this campaign? The organiser is told and the campaign page shows it.">Confirm</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
