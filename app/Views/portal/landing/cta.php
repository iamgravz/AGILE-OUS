<?php /** @var bool $showJoinLink The closing strip (css/site.css). */ ?>
<div class="contact-strip home-cta">
    <div>
        <h2 class="contact-strip__title" id="home-cta">Be part of AGILE</h2>
        <p>General membership is always open to BSIT students of the PUP Open University System.</p>
    </div>
    <div class="home-cta__actions">
        <?php if ($showJoinLink) : ?><a class="home-cta__link" href="#how-to-join">See how to join</a><?php endif; ?>
        <a class="btn btn--gold" href="<?= e(route('apply')) ?>">Apply for membership</a>
    </div>
</div>
