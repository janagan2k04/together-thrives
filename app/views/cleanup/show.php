<?php
require_once APP_PATH . '/views/partials/icons.php';

use Models\Cleanup\CleanupEvent;
use Models\Cleanup\EventRegistration;
use Models\Organization;

$ev        = $event;
$spotsLeft = max(0, (int) $ev['volunteer_limit'] - (int) $ev['registered']);
$multiDay  = CleanupEvent::isMultiDay($ev);
$hours     = rtrim(rtrim((string) $ev['duration_hours'], '0'), '.');

$orgType = Organization::TYPES[$ev['org_type']] ?? 'Organisation';
$orgSub  = $orgType . ($ev['organiser_verified'] ? ' · Verified' : '');
?>

<div class="cl-page">

<a class="back-link" href="<?= url('/cleanup') ?>"><?= icon('arrow-left') ?>Back to Campaigns</a>

<div class="cl-head">
  <div class="cl-head__text">
    <h1><?= e($ev['title']) ?></h1>
    <p>Organised by <?= e($ev['organiser']) ?> · <?= e($ev['district']) ?></p>
  </div>
  <div class="cl-head__actions">
    <span class="cl-status cl-status--<?= e(CleanupEvent::statusTone($ev['status'])) ?>">
      <?= e(CleanupEvent::statusLabel($ev['status'])) ?>
    </span>
    <span class="cl-status cl-status--neutral"><?= e(CleanupEvent::categoryLabel($ev['category'])) ?></span>
  </div>
</div>

<div class="split">
  <div class="stack">

    <?php if (!empty($ev['cover_image'])): ?>
      <img class="cl-cover" src="<?= url('/cleanup/image/' . $ev['id']) ?>"
           alt="<?= e($ev['title']) ?>">
    <?php endif; ?>

    <?php if ($impact): ?>
      <section class="panel">
        <div class="panel__head"><?= icon('file-check') ?><h2>Campaign outcome</h2>
          <small>Published <?= e(format_date($impact['published_at'])) ?></small></div>
        <div class="panel__body">
          <p style="font-size:var(--fs-base);color:var(--ink-2)"><?= nl2br(e($impact['summary'])) ?></p>
          <dl class="kv" style="margin-top:var(--s-4)">
            <div><dt>Volunteers who took part</dt><dd><?= e($impact['volunteers_attended']) ?></dd></div>
            <?php if ((float) $impact['total_waste_kg'] > 0): ?>
              <div><dt>Waste weighed</dt><dd><?= e(rtrim(rtrim(number_format((float) $impact['total_waste_kg'], 2), '0'), '.')) ?> kg</dd></div>
            <?php endif; ?>
          </dl>
        </div>
      </section>
    <?php endif; ?>

    <?php if ($photos): ?>
      <section class="panel">
        <div class="panel__head"><?= icon('eye') ?><h2>Photos</h2></div>
        <div class="panel__body">
          <div class="review-photos">
            <?php foreach ($photos as $ph): ?>
              <figure style="margin:0">
                <a href="<?= url('/cleanup/photo/' . $ph['id']) ?>" target="_blank" rel="noopener">
                  <img src="<?= url('/cleanup/photo/' . $ph['id']) ?>"
                       alt="<?= e(\Models\Cleanup\EventPhoto::TYPES[$ph['photo_type']]) ?> the campaign">
                </a>
                <figcaption><small><?= e(\Models\Cleanup\EventPhoto::TYPES[$ph['photo_type']]) ?></small></figcaption>
              </figure>
            <?php endforeach; ?>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel__head"><?= icon('file-text') ?><h2>About this campaign</h2></div>
      <div class="panel__body">
        <p style="font-size:var(--fs-base);color:var(--ink-2)"><?= e($ev['description']) ?></p>

        <dl class="kv" style="margin-top:var(--s-5)">
          <div><dt><?= $multiDay ? 'Dates' : 'Date' ?></dt><dd><?= e(CleanupEvent::dateRange($ev)) ?></dd></div>
          <div><dt>Time</dt>
            <dd><?= e(date('g:i A', strtotime($ev['start_time']))) ?> -
                <?= e(date('g:i A', strtotime($ev['end_time']))) ?>
                <?= $multiDay ? ', each day' : '' ?></dd></div>
          <div><dt>Meeting point</dt><dd><?= e($ev['meeting_point']) ?></dd></div>
          <div><dt>Duration</dt><dd><?= e($hours) ?> hours<?= $multiDay ? ' a day' : '' ?></dd></div>
          <?php if ($ev['equipment_provided']): ?>
            <div><dt>Equipment provided</dt><dd><?= e($ev['equipment_provided']) ?></dd></div>
          <?php endif; ?>
        </dl>
      </div>
    </section>

    <?php if (!empty($ev['waste_plan'])): ?>
      <section class="panel">
        <div class="panel__head"><?= icon('recycle') ?><h2>Waste management plan</h2></div>
        <div class="panel__body">
          <p style="font-size:var(--fs-sm);color:var(--ink-2)"><?= e($ev['waste_plan']) ?></p>
        </div>
      </section>
    <?php endif; ?>

    <?php if (!empty($waste)): ?>
      <section class="panel">
        <div class="panel__head"><?= icon('bar-chart') ?><h2>Waste reports</h2></div>
        <div class="panel__body">
          <ul class="cl-records">
            <?php foreach ($waste as $w): ?>
              <?php $wStatus = $w['disposal_status'] ?: 'pending'; ?>
              <li>
                <div class="row-between">
                  <span class="badge badge--<?= e(\Models\Cleanup\WasteRecord::TONES[$wStatus] ?? 'neutral') ?>">
                    <?= e(\Models\Cleanup\WasteRecord::DISPOSAL[$wStatus] ?? $wStatus) ?>
                  </span>
                  <small><?= e(format_date($w['created_at'])) ?></small>
                </div>
                <p><?= e(\Models\Cleanup\WasteRecord::line($w)) ?></p>
                <?php if (!empty($wastePhotos[(int) $w['id']])): ?>
                  <div class="review-photos cl-waste-photos">
                    <?php foreach ($wastePhotos[(int) $w['id']] as $wp): ?>
                      <a href="<?= url('/cleanup/waste-photo/' . $wp['id']) ?>" target="_blank" rel="noopener">
                        <img src="<?= url('/cleanup/waste-photo/' . $wp['id']) ?>" alt="Waste report photo">
                      </a>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel__head"><?= icon('shield-check') ?><h2>Safety guidelines</h2></div>
      <div class="panel__body">
        <p style="font-size:var(--fs-sm);color:var(--ink-2)"><?= e($ev['safety_guidelines']) ?></p>
        <p class="muted" style="margin-top:var(--s-3)">
          You receive these guidelines, weather alerts and emergency instructions by notification
          before and during the campaign.
        </p>
      </div>
    </section>

    <section class="panel">
      <div class="panel__head"><?= icon('users') ?><h2>Volunteer places</h2></div>
      <div class="panel__body">
        <p class="cl-progress-note">
          <?= e($ev['registered']) ?> of <?= e($ev['volunteer_limit']) ?> places taken ·
          <strong><?= e($spotsLeft) ?> left</strong>
        </p>
      </div>
    </section>
  </div>

  <div class="stack">
    <section class="panel">
      <div class="panel__head"><?= icon('building') ?><h2>Organiser</h2></div>
      <div class="panel__body">
        <strong style="display:block;font-size:var(--fs-base);color:var(--ink)"><?= e($ev['organiser']) ?></strong>
        <small style="color:var(--muted-3)"><?= e($orgSub) ?></small>

        <?php if ($confirmedBy): ?>
          <p class="cl-note cl-note--green" style="margin-top:var(--s-3)">
            Confirmed by the Grama Niladhari of <?= e($confirmedBy['gn_division']) ?>
            on <?= e(format_date($ev['gn_confirmed_at'])) ?>.
          </p>
        <?php endif; ?>

        <?php if ($ev['disaster_report']): ?>
          <dl class="kv kv--single" style="margin-top:var(--s-4)">
            <div><dt>Related disaster report</dt><dd><?= e($ev['disaster_report']) ?></dd></div>
          </dl>
        <?php endif; ?>

        <div style="margin-top:var(--s-4);display:grid;gap:var(--s-2)">
          <?php if ($ev['status'] === EVENT_COMPLETED): ?>
            <a class="btn btn--outline btn--block" href="<?= url('/cleanup/' . $ev['id'] . '/feedback') ?>">
              Give Feedback
            </a>
          <?php elseif (!is_logged_in()): ?>
            <a class="btn btn--primary btn--block" href="<?= url('/login') ?>">Sign in to Join</a>
          <?php elseif ($joined): ?>
            <?php
              [$regText, $regTone] = match (true) {
                  $myAttendance && $myAttendance['checked_in_at'] !== null
                      => ['Checked in on the day', 'green'],
                  $myRegistration['status'] === 'confirmed'
                      => ['Confirmed by the organiser', 'green'],
                  default
                      => ['Waiting for the organiser to confirm your place', 'amber'],
              };
            ?>
            <?php $myDays = EventRegistration::unpackDates($myRegistration['attend_dates'] ?? null); ?>
            <div class="cl-note cl-note--<?= e($regTone) ?>">
              <strong>You are registered</strong>
              <p><?= e($regText) ?>. Registered <?= e(time_ago($myRegistration['created_at'])) ?>.</p>
              <?php if ($myDays): ?>
                <p>Coming on <?= e(implode(', ', array_map('format_date', $myDays))) ?>.</p>
              <?php endif; ?>
            </div>
            <?php if ($groupId): ?>
              <a class="btn btn--outline btn--block" href="<?= url('/messages/' . $groupId) ?>">Open group chat</a>
            <?php endif; ?>
            <a class="btn btn--outline btn--block" href="<?= url('/my/activities') ?>">
              See my registrations
            </a>
            <?php if (!$myAttendance || $myAttendance['checked_in_at'] === null): ?>
              <form method="post" action="<?= url('/cleanup/' . $ev['id'] . '/leave') ?>">
                <?= csrf_field() ?>
                <button class="btn btn--danger btn--block"
                        data-confirm="Leave this campaign? Your place is given back to the organiser.">
                  Leave Campaign
                </button>
              </form>
            <?php endif; ?>
          <?php elseif (role_is(ROLE_COMMUNITY)): ?>
            <a class="btn btn--primary btn--block" href="<?= url('/cleanup/' . $ev['id'] . '/join') ?>">Join Campaign</a>
          <?php else: ?>
            <button class="btn btn--outline btn--block" type="button" disabled>
              Volunteering is for community accounts
            </button>
          <?php endif; ?>

          <a class="btn btn--ghost btn--block" href="<?= url('/organizations') ?>">View Organiser Profile</a>
        </div>
      </div>
    </section>

    <section class="panel">
      <div class="panel__head"><?= icon('clipboard') ?><h2>What to bring</h2></div>
      <div class="panel__body">
        <ul class="cl-bullets">
          <li>Gloves and closed footwear</li>
          <li>Reusable water bottle</li>
          <li>Sun protection / cap</li>
          <li>Personal medication if any</li>
        </ul>
      </div>
    </section>

    <section class="panel">
      <div class="panel__head"><?= icon('bar-chart') ?><h2>Campaign reach</h2></div>
      <div class="panel__body">
        <div class="mini-list">
          <div><span>Registered</span><span><?= e($ev['registered']) ?></span></div>
          <div><span>Checked in</span><span><?= e($ev['checked_in']) ?></span></div>
          <div><span>Feedback received</span><span><?= e($ev['feedback']) ?></span></div>
        </div>
      </div>
    </section>
  </div>
</div>

</div>
