<?php /** The public top header. */ ?>
    <header class="site-header">
        <div class="container site-header__inner">
            <a class="brand" href="/">
                <img class="brand__logo" src="<?= e(asset('img/logo-small.png')) ?>" alt="" width="48" height="48">
                <span class="brand__text">
                    <span class="brand__name">AGILE-OUS</span>
                    <span class="brand__tag">PUP Open University System</span>
                </span>
            </a>
            <div class="site-header__tools">
                <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-controls="site-nav" aria-expanded="false" aria-label="Menu">
                    <?= icon('menu') ?>
                </button>
            </div>
            <nav id="site-nav" class="site-nav" aria-label="Main">
                <ul class="site-nav__list">
                    <?php foreach (config('menu.public', []) as $item) : ?>
                        <li>
                            <a class="site-nav__link" href="<?= e($item['url']) ?>"<?= is_current_path($item['url']) ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="site-nav__auth">
                    <?php if (current_user_id() === null) : ?>
                        <a class="site-nav__login" href="/login"><?= icon('user') ?>Member log in</a>
                        <a class="btn btn--cta" href="/apply">Apply</a>
                    <?php else : ?>
                        <a class="btn btn--cta" href="/dashboard">Dashboard</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
