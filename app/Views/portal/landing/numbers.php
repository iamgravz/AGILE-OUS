<?php /** @var list<array{label: string, value: int}> $numbers A maroon strip under the photo (css/site.css). */ ?>
<section class="fact-strip" aria-label="AGILE in numbers">
    <dl class="fact-strip__list" data-numbers>
        <?php foreach ($numbers as $number) : ?>
            <div class="fact-strip__item">
                <dt><?= e($number['label']) ?></dt>
                <dd data-count="<?= e($number['value']) ?>"><?= e($number['value']) ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
</section>
