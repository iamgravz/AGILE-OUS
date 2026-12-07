<?php /** The public top header. */ ?>
    <header class="site-header">
        <div class="container site-header__inner">
            <a class="brand" href="/">
                <img class="brand__logo" src="<?= e(asset('img/logo-small.png')) ?>" alt="" width="48" height="48">
                <span class="brand__text">
                    <span class="brand__name">AGILE-OUS</span>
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
                        <?php if (isset($item['children'])) : ?>
                            <?php $here = array_filter($item['children'], static fn (array $child): bool => is_current_path($child['url'])) !== []; ?>
                            <li class="site-nav__group">
                                <?php /* A disclosure: opens and closes without JavaScript; app.js closes it on Escape or a click outside. */ ?>
                                <details class="nav-menu" data-nav-menu>
                                    <summary class="site-nav__link nav-menu__toggle<?= $here ? ' is-current' : '' ?>"><?= e($item['label']) ?><?= icon('chevron-down', 'nav-menu__caret') ?></summary>
                                    <ul class="nav-menu__list">
                                        <?php foreach ($item['children'] as $child) : ?>
                                            <li>
                                                <a class="nav-menu__link" href="<?= e($child['url']) ?>"<?= is_current_path($child['url']) ? ' aria-current="page"' : '' ?>>
                                                    <span class="nav-menu__label"><?= e($child['label']) ?></span>
                                                    <span class="nav-menu__note"><?= e($child['note']) ?></span>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </details>
                            </li>
                        <?php else : ?>
                            <li>
                                <a class="site-nav__link" href="<?= e($item['url']) ?>"<?= is_current_path($item['url']) ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
                <div class="site-nav__auth">
                    <?php if (current_user_id() === null) : ?>
                        <a class="site-nav__login" href="/login"><?= icon('user') ?>Log in</a>
                        <a class="btn btn--cta" href="/apply">Apply</a>
                    <?php else : ?>
                        <a class="btn btn--cta" href="/dashboard">Dashboard</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>
