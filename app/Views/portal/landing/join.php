<?php
/**
 * How to join: numbered steps on one line (css/site.css).
 *
 * @var \App\Core\View $this
 * @var list<array{title: string, text: string}> $joinSteps
 */
?>
<section class="home-block" id="how-to-join" aria-labelledby="home-join">
    <h2 class="home-block__title" id="home-join">How to join</h2>
    <ol class="process__list" data-join>
        <?php foreach ($joinSteps as $step) : ?>
            <li><b><?= e($step['title']) ?></b><span><?= e($step['text']) ?></span></li>
        <?php endforeach; ?>
    </ol>
</section>
