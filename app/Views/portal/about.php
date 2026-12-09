<?php
/**
 * About AGILE: who the guild is, its Article II vision, mission and objectives, and the people who lead it (css/site.css).
 *
 * @var \App\Core\View $this
 * @var string $mission one commitment per line (Constitution, Article II Section 2)
 * @var string $vision
 * @var string $objectives one objective per line (Article II Section 3)
 * @var list<array<string, mixed>> $committees
 * @var array{members: int, committees: int, officers: int, open: int} $facts
 * @var array{executive: list<array<string, string>>, council: list<array<string, string>>, heads: list<array<string, string>>} $officers
 */
$objectives ??= '';
// A setting with several lines is a list; one line is a paragraph.
$lines = static fn (string $text): array => array_values(array_filter(array_map('trim', preg_split('/\R/', $text) ?: []), static fn (string $l): bool => $l !== ''));
$missionLines = $lines($mission);
$objectiveLines = $lines($objectives);
$initials = static fn (string $name): string => implode('', array_map(static fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)), array_slice(preg_split('/\s+/', trim($name)) ?: [], 0, 2)));
$person = static function (array $officer, bool $lead = false) use ($initials): string {
    $committee = $officer['committee'] !== '' && $officer['committee'] !== \App\Services\ElectedOfficerService::COUNCIL ? $officer['committee'] : '';

    // A photo only when its owner chose to show it (OfficerPhotoService); the name beside it says who it is, so alt is empty.
    $face = $officer['photo'] !== null
        ? '<img class="officer__initials officer__photo" src="' . e($officer['photo']) . '" alt="" width="' . ($lead ? 72 : 48) . '" height="' . ($lead ? 72 : 48) . '" loading="lazy">'
        : '<span class="officer__initials" aria-hidden="true">' . e($initials($officer['name'])) . '</span>';

    return '<li class="officer' . ($lead ? ' officer--lead' : '') . '">' . $face
        . '<span class="officer__text"><b class="officer__name">' . e($officer['name']) . '</b><span class="officer__title">' . e($officer['title']) . '</span>'
        . ($committee !== '' ? '<span class="officer__committee">' . e($committee) . '</span>' : '') . '</span></li>';
};?>
<?php $this->start('title') ?>About<?php $this->end() ?>
<?php $this->start('description') ?><?= e($vision !== '' ? $vision : ($missionLines[0] ?? '')) ?><?php $this->end() ?>
<?php $this->start('hero') ?>
<?= $this->partial('portal/_masthead', [
    'kicker' => 'About AGILE',
    'title' => 'Academic Guild of IT Learners and Experts',
    'lead' => 'The BSIT student organization of the PUP Open University System: we learn together, build together, and look after each other.',
    'note' => "{$facts['members']} members, {$facts['committees']} standing committees and {$facts['officers']} officers this term. Based at NALLRC, PUP Sta. Mesa, Manila.",
]) ?>
<?php $this->end() ?>

<?php if ($vision !== '') : ?>
    <section class="statement" aria-labelledby="vision">
        <h2 class="directory__heading" id="vision">Our vision</h2>
        <blockquote class="statement__text"><?= e($vision) ?></blockquote>
    </section>
<?php endif; ?>

<div class="pillars">
    <section aria-labelledby="mission">
        <h2 class="directory__heading" id="mission">Our mission</h2>
        <?php if (count($missionLines) > 1) : ?>
            <p class="pillars__intro">The Organization commits to:</p>
            <ol class="numbered"><?php foreach ($missionLines as $line) : ?><li><?= e($line) ?></li><?php endforeach; ?></ol>
        <?php else : ?>
            <p><?= e($mission) ?></p>
        <?php endif; ?>
    </section>
    <section class="pillars__side" aria-labelledby="what-we-do">
        <h2 class="directory__heading" id="what-we-do">What AGILE does</h2>
        <dl class="duties">
            <div><dt>Membership</dt><dd>Member records, digital IDs and certificates for BSIT-OU students.</dd></div>
            <div><dt>Recruitment</dt><dd>Committee positions through applications, interviews and decisions.</dd></div>
            <div><dt>Student welfare</dt><dd>A confidential way to ask for help.</dd></div>
            <div><dt>News and events</dt><dd>Announcements, activities and The Source Code.</dd></div>
        </dl>
    </section>
</div>

<?php if ($objectiveLines !== []) : ?>
    <section class="objectives" aria-labelledby="objectives">
        <h2 class="directory__heading" id="objectives">Objectives</h2>
        <ol class="objectives__list">
            <?php foreach ($objectiveLines as $line) : ?><li><?= e($line) ?></li><?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>

<section class="people" aria-labelledby="officers">
    <div class="people__head">
        <h2 class="people__title" id="officers">The people behind AGILE</h2>
        <a class="people__link" href="<?= e(route('committees')) ?>">Meet the committees <?= icon('arrow-right') ?></a>
    </div>
    <?php if ($officers['executive'] === [] && $officers['council'] === [] && $officers['heads'] === []) : ?>
        <p class="directory__empty">The officer list appears here once appointments are approved.</p>
    <?php else : ?>
        <?php foreach (['executive' => 'Executive Board', 'council' => 'Year-Level Council', 'heads' => 'Committee Heads'] as $group => $label) : ?>
            <?php if ($officers[$group] !== []) : ?>
                <h3 class="directory__heading"><?= e($label) ?></h3>
                <ul class="officers" role="list">
                    <?php foreach ($officers[$group] as $index => $officer) : ?><?= $person($officer, $group === 'executive' && $index === 0 && $officer['title'] === 'President') ?><?php endforeach; ?>
                </ul>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<section class="contact-strip" aria-labelledby="reach-us">
    <div>
        <h2 id="reach-us" class="contact-strip__title">Visit or write to AGILE</h2>
        <p><strong>Address:</strong> <?= e(config('app.address')) ?></p>
        <p><strong>Email:</strong> <a href="mailto:<?= e(org_contact_email()) ?>"><?= e(org_contact_email()) ?></a></p>
    </div>
    <a class="btn btn--dark" href="<?= e(route('apply')) ?>">Become a member</a>
</section>
