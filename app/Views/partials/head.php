<?php /** @var \App\Core\View $this */ ?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<?php $pageName = $this->section('title'); ?>
<title><?= $pageName === '' ? e(config('app.name')) : $pageName . ' | ' . e(config('app.name')) ?></title>
<meta name="description" content="<?= $this->section('description', 'AGILE is the BSIT student organization of the PUP Open University System: membership, events and student welfare services.') ?>">
<link rel="icon" href="<?= e(asset('img/logo-small.png')) ?>" type="image/png">
<script src="<?= e(asset('js/sidebar-state.js')) ?>"></script>
<link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
<?php /* One look for every page: the bands, cards and buttons of the public pages. */ ?>
<link rel="stylesheet" href="<?= e(asset('css/modern.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/glass.css')) ?>">
<?= $this->section('head') ?>
<?php /* The clean, minimal look (Nov 30, 2026). Loaded last so it also covers the per-page styles above; remove this line to go back. */ ?>
<link rel="stylesheet" href="<?= e(asset('css/clean.css')) ?>">
<?php /* Enterprise SaaS look for the signed-in area only (scoped to .app-shell). Remove this line to go back. */ ?>
<link rel="stylesheet" href="<?= e(asset('css/saas.css')) ?>">
<?php /* Dashboard v3 (Dec 7, 2026), scoped to the dashboards with the recruitment cycle. Remove this line to go back. */ ?>
<link rel="stylesheet" href="<?= e(asset('css/dashboard.css')) ?>">
<?php /* The public site's own look: maroon header, page mastheads, directories (scoped to .site-body). */ ?>
<link rel="stylesheet" href="<?= e(asset('css/site.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php /* Signed-in pages change without a full reload; it does nothing outside the dashboard. */ ?>
<script src="<?= e(asset('js/navigate.js')) ?>" defer></script>
