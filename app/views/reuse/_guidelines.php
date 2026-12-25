<?php
$cooldownWeeks = \Models\Reuse\DistributionCooldown::WEEKS;
?>
<aside>
  <div class="guide-card">
    <div class="guide-card__head"><?= icon('help-circle') ?> Donation Guidelines</div>
    <ul>
      <li>Only list items that are clean, safe and reusable.</li>
      <li>Add clear photos and an honest description of the condition.</li>
      <li>An administrator approves the listing before anyone else can see it.</li>
      <li>You can chat with requesters through in-app messaging.</li>
    </ul>

    <div class="guide-note">
      <strong><?= icon('leaf') ?> Fair distribution</strong>
      <p>How the platform decides who gets an item when several people ask:</p>
      <ol class="guide-rules">
        <li>
          <strong>One request per person, per item.</strong>
          Asking twice does not improve anyone's chances.
        </li>
        <li>
          <strong>A <?= e($cooldownWeeks) ?>-week cooldown on the category.</strong>
          After receiving an item, that member cannot request the same category
          again until the cooldown ends, so the next household gets a turn.
        </li>
        <li>
          <strong>Disaster-affected requests come first.</strong>
          They are shown at the top of your queue.
        </li>
        <li>
          <strong>You read the proof and you choose.</strong>
          A disaster-affected requester attaches a Grama Niladhari letter.
          Open it from your request queue before you select a recipient.
        </li>
        <li>
          <strong>You cannot request your own listing</strong>, or one that is
          reserved, already donated or withdrawn.
        </li>
      </ol>
      <p>The final choice is still yours - these rules decide who may ask.</p>
    </div>
  </div>
</aside>
