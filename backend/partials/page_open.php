<?php
/**
 * Opening shell for every public page: <head>, SEO block, header and navigation.
 *
 * Expected variables (all optional except $route):
 *   string $route          Canonical route used to look up the SEO record, e.g. '/contact.html'
 *   array  $seoOverrides   Per-record SEO values (blog posts, custom pages)
 *   string $bodyClass      Extra class names for <body>
 *   bool   $headerScrolled Render the header in its compact state (inner pages)
 */
declare(strict_types=1);

require_once __DIR__ . '/../cms.php';

$route = $route ?? cms_current_route();
$seoOverrides = $seoOverrides ?? [];
$bodyClass = $bodyClass ?? '';
$headerScrolled = $headerScrolled ?? true;
$navItems = cms_nav('primary');
$currentPath = cms_current_route();

/** Marks the navigation entry that points at the page being rendered. */
$navIsCurrent = static function (string $url) use ($currentPath): bool {
    $target = '/' . ltrim((string) parse_url($url, PHP_URL_PATH), '/');
    if ($target === '/index.php' || $target === '/index.html') {
        $target = '/';
    }

    return $target === $currentPath && strpos($url, '#') === false;
};
?>
<!doctype html>
<html lang="<?= cms_text('global.brand.language', 'en') ?>">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="<?= cms_text('global.brand.theme_color') ?>" />
    <?= cms_render_head($route, $seoOverrides) ?>

    <link rel="icon" href="<?= cms_text('global.brand.logo') ?>" type="image/webp" />
    <link rel="apple-touch-icon" href="<?= cms_text('global.brand.logo_apple_touch') ?>" />
    <link rel="manifest" href="manifest.json" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Manrope:wght@500;600;700;800&amp;display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?= e(cms_asset('assets/theme/css/uts-modern.css')) ?>" />
    <script>document.documentElement.classList.add("js");</script>
    <script src="<?= e(cms_asset('assets/theme/js/uts-modern.js')) ?>" defer></script>
    <script src="<?= e(cms_asset('assets/theme/js/uts-assistant.js')) ?>" defer></script>
    <script src="sw-connect.js" defer></script>
  </head>
  <body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
    <?php if (cms_setting('custom_body_start_html') !== ''): ?><?= cms_setting('custom_body_start_html') ?><?php endif; ?>
    <a class="skip-link" href="#main-content"><?= cms_text('header.skip_link.label') ?></a>

    <header class="site-header<?= $headerScrolled ? ' scrolled' : '' ?>" aria-label="<?= cms_text('header.nav.header_aria') ?>">
      <div class="container nav-wrap">
        <a class="brand" href="index.php" aria-label="<?= cms_text('header.brand.aria_label') ?>">
          <img src="<?= cms_text('global.brand.logo') ?>" width="46" height="46" alt="" fetchpriority="high" />
          <span><?= cms_text('header.brand.text') ?></span>
        </a>
        <div class="nav-side">
        <nav class="primary-nav" id="primary-navigation" aria-label="<?= cms_text('header.nav.aria_label') ?>">
          <?php foreach ($navItems as $item): ?>
            <?php
              $url = cms_safe_link((string) $item['url']);
              $isButton = (int) $item['is_button'] === 1;
              $target = (string) ($item['link_target'] ?? '_self');
              $rel = (string) ($item['rel'] ?? '');
              if ($target === '_blank' && $rel === '') {
                  $rel = 'noopener';
              }
              $classes = trim(($isButton ? 'button button-primary button-small' : '') . cms_nav_visibility_class($item));
            ?>
            <a<?= $classes !== '' ? ' class="' . e($classes) . '"' : '' ?> href="<?= e($url) ?>"<?= $target !== '_self' ? ' target="' . e($target) . '"' : '' ?><?= $rel !== '' ? ' rel="' . e($rel) . '"' : '' ?><?= $navIsCurrent((string) $item['url']) ? ' aria-current="page"' : '' ?>><?= e((string) $item['label']) ?><?= $isButton ? ' <span class="button-arrow" aria-hidden="true">↗</span>' : '' ?></a>
          <?php endforeach; ?>
        </nav>

        <button class="button button-secondary button-small nav-login" type="button" data-login-open aria-haspopup="dialog" aria-controls="login-dialog" aria-label="<?= cms_text('header.login.button_aria') ?>">
          <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3" /></svg>
          <span><?= cms_text('header.login.button_label') ?></span>
        </button>

        <button class="nav-toggle" type="button" aria-label="<?= cms_text('header.nav.toggle_label') ?>" aria-controls="primary-navigation" aria-expanded="false"><span></span></button>
        </div>
      </div>
    </header>

    <?php /* One popup, both destinations. Bottom sheet on phones, centred card above. */ ?>
    <dialog class="login-dialog" id="login-dialog" aria-labelledby="login-dialog-title">
      <div class="login-sheet">
        <span class="login-grabber" aria-hidden="true"></span>
        <button class="login-close" type="button" data-login-close aria-label="<?= cms_text('header.login.close_label') ?>">
          <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" d="M5 5l14 14M19 5L5 19" /></svg>
        </button>

        <h2 id="login-dialog-title"><?= cms_text('header.login.title') ?></h2>
        <p class="login-intro"><?= cms_text('header.login.intro') ?></p>

        <div class="login-options">
          <a class="login-option" href="<?= cms_link('header.login.client_url') ?>">
            <span class="login-option-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="22" height="22"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" /></svg>
            </span>
            <span class="login-option-text">
              <strong><?= cms_text('header.login.client_title') ?></strong>
              <span><?= cms_text('header.login.client_copy') ?></span>
            </span>
            <span class="login-option-go" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" /></svg>
            </span>
          </a>

          <a class="login-option" href="<?= cms_link('header.login.admin_url') ?>">
            <span class="login-option-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="22" height="22"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M9.5 12l1.8 1.8 3.4-3.6" /></svg>
            </span>
            <span class="login-option-text">
              <strong><?= cms_text('header.login.admin_title') ?></strong>
              <span><?= cms_text('header.login.admin_copy') ?></span>
            </span>
            <span class="login-option-go" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6" /></svg>
            </span>
          </a>
        </div>

        <p class="login-note"><?= cms_text('header.login.note') ?></p>
      </div>
    </dialog>

    <main id="main-content">
