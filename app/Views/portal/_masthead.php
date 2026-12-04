<?php
/**
 * The opening of a public page (css/site.css): a cream band under the maroon header, with the page's name in a gold
 * tab, a large title, a short lead and, optionally, one line of status with a link. No figure boxes.
 *
 * @var string $kicker the page's name, such as "Committees"
 * @var string $title
 * @var string $lead (optional)
 * @var string $note (optional) one plain sentence, such as how many slots are open
 * @var array{0: string, 1: string}|null $action (optional) [label, url] after the note
 */
$lead ??= '';
$note ??= '';
$action ??= null;
?>
<section class="masthead">
    <div class="container masthead__inner">
        <p class="masthead__kicker"><?= e($kicker) ?></p>
        <h1 class="masthead__title"><?= e($title) ?></h1>
        <?php if ($lead !== '') : ?><p class="masthead__lead"><?= e($lead) ?></p><?php endif; ?>
        <?php if ($note !== '' || $action !== null) : ?>
            <p class="masthead__note">
                <?= e($note) ?>
                <?php if ($action !== null) : ?><a href="<?= e($action[1]) ?>"><?= e($action[0]) ?> <?= icon('arrow-right') ?></a><?php endif; ?>
            </p>
        <?php endif; ?>
    </div>
</section>
