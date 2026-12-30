<?php
require_once APP_PATH . '/views/partials/icons.php';

$states = \Models\Reuse\ItemRequest::STATUSES;
$backTo = (int) $item['donor_id'] === $meId
    ? '/my/reuse/' . $item['id'] . '/requests'
    : '/my/activities';
?>

<div class="reuse-page">

  <a class="item-back" href="<?= url($backTo) ?>">
    <?= icon('arrow-left') ?> Back
  </a>

  <div class="page-header">
    <div>
      <h1>Messages</h1>
      <p class="page-header__sub">
        About <a href="<?= url('/reuse/' . $item['id']) ?>"><?= e($item['title']) ?></a>
        <?php if ($other): ?>
          &nbsp;·&nbsp; with <?= e($other['full_name']) ?>
        <?php endif; ?>
        &nbsp;·&nbsp;
        <span class="badge <?= $request['status'] === 'selected' ? 'badge--success' : ($request['status'] === 'pending' ? 'badge--pending' : 'badge--neutral') ?>">
          <?= e($states[$request['status']] ?? $request['status']) ?>
        </span>
      </p>
    </div>
    <div class="page-header__spacer"></div>
    <a class="btn btn--outline" href="<?= url('/reuse/requests/' . $request['id'] . '/messages') ?>"
       data-keep-draft title="Check for new messages"><?= icon('refresh') ?>Refresh</a>
  </div>

  <div class="card chat-card">
    <div class="chat__log" data-scroll-end>
      <?php if (!$messages): ?>
        <div class="empty-state">
          <strong>No messages yet</strong>
          <p>Agree a time and a place for the handover. Only the two of you can read this.</p>
        </div>
      <?php else: ?>
        <?php foreach ($messages as $m): ?>
          <?php $mine = (int) $m['sender_id'] === $meId; ?>
          <div class="bubble<?= $mine ? ' bubble--mine' : '' ?>">
            <div class="bubble__text"><?= e($m['body']) ?></div>
            <span class="bubble__when">
              <?= e($mine ? 'You' : $m['sender_name']) ?> · <?= e(time_ago($m['created_at'])) ?>
            </span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <?php if (has_error('body')): ?>
      <p class="chat__error"><?= error_for('body') ?></p>
    <?php endif; ?>
    <form class="chat__compose" method="post" action="<?= url('/reuse/requests/' . $request['id'] . '/messages') ?>">
      <?= csrf_field() ?>
      <textarea id="body" name="body" rows="1" maxlength="2000" data-draft aria-label="Your message"
                placeholder="Your message, e.g. I can be at the pickup point on Saturday morning - does 10am suit?"><?= old('body') ?></textarea>
      <button class="btn btn--primary" type="submit">Send</button>
    </form>
  </div>
</div>
