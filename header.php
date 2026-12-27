<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$cbThemeInit = combox_initial_theme();
?>
<!DOCTYPE html>
<html lang="<?php echo combox_html_lang(); ?>"<?php if ($cbThemeInit !== ''): ?> data-theme="<?php echo $cbThemeInit; ?>"<?php endif; ?> class="no-transition">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
<title><?php $this->archiveTitle([
    'category' => combox_t('archive.category'),
    'search'   => combox_t('archive.search'),
    'tag'      => combox_t('archive.tag'),
    'author'   => combox_t('archive.author'),
], '', ' - '); ?><?php $this->options->title(); ?><?php if ($this->is('index')): $cbSubtitle = combox_opt('siteSubtitle'); if (!empty($cbSubtitle)): ?> - <?php echo htmlspecialchars($cbSubtitle); ?><?php endif; endif; ?></title>
<?php
$cbMainCssRel = is_file(dirname(__FILE__) . '/assets/css/main.min.css') ? 'assets/css/main.min.css' : 'assets/css/main.css';
$cbMainCssFile = dirname(__FILE__) . '/' . $cbMainCssRel;
$cbMainCssVersion = is_file($cbMainCssFile) ? filemtime($cbMainCssFile) : combox_theme_version();
?>
<link rel="stylesheet" href="<?php $this->options->themeUrl($cbMainCssRel); ?>?v=<?php echo rawurlencode($cbMainCssVersion); ?>">
<?php $cbPreloadFont = combox_font_preload(combox_lang()); if ($cbPreloadFont !== ''): ?>
<link rel="preload" as="font" type="font/woff2" href="<?php echo htmlspecialchars($cbPreloadFont, ENT_QUOTES, 'UTF-8'); ?>" crossorigin>
<?php endif; ?>
<?php $faviconUrl = combox_opt('favicon'); if (!empty($faviconUrl)): ?>
<link rel="icon" href="<?php echo htmlspecialchars($faviconUrl); ?>">
<?php endif; ?>
<link rel="apple-touch-icon" href="<?php $this->options->siteUrl(); ?>touch-icon.png">
<?php if (!combox_header_has('rss2')): ?>
<link rel="alternate" type="application/rss+xml" title="<?php $this->options->title(); ?> - <?php echo combox_t('nav.rss'); ?>" href="<?php $this->options->siteUrl(); ?>feed/">
<?php endif; ?>
<?php
$cbSiteUrl  = rtrim(Helper::options()->siteUrl, '/');
$cbSiteName = Helper::options()->title;
$cbSiteDesc = Helper::options()->description;
$cbThemeUrl = Helper::options()->themeUrl;
$cbTitle    = $this->is('single') ? $this->title : $cbSiteName;
$cbDesc     = '';
$cbImage    = $cbThemeUrl . '/assets/img/default.png';
$cbType     = 'website';
$cbUrl      = $this->getArchiveUrl();
$cbE        = function($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); };

if ($this->is('post') || $this->is('page')) {
    $cbType = 'article';
    $cbDesc = combox_plain_excerpt($this, 150);
    $found = combox_share_cover($this);
    if ($found !== '') $cbImage = $found;
} else {
    if (!$this->is('single')) {
        ob_start();
        $this->archiveTitle([], '', '');
        $archiveTitle = trim(ob_get_clean());
        if ($archiveTitle !== '') $cbTitle = $archiveTitle;
    }
    if ($this->is('category') || $this->is('tag') || $this->is('author') || $this->is('search')) {
        $cbDesc = $this->getArchiveDescription();
    }
    if (empty($cbDesc)) {
        $cbDesc = $cbSiteDesc;
    }
}
?>
<?php
ob_start();
$this->header(combox_header_rule());
$cbHeaderOut = ob_get_clean();
if (combox_header_has('social')) {
    $cbCardOld = '<meta name="twitter:card" content="summary" />';
    $cbCardNew = '<meta property="og:image" content="' . $cbE($cbImage) . '" />' . "\n"
               . '<meta name="twitter:card" content="summary_large_image" />';
    $cbCardHits = 0;
    $cbHeaderOut = str_replace($cbCardOld, $cbCardNew, $cbHeaderOut, $cbCardHits);
    if (empty($cbCardHits)) {
        $cbHeaderOut .= '<meta property="og:image" content="' . $cbE($cbImage) . '" />' . "\n";
    }
}
echo $cbHeaderOut;
?>
<?php if (!($this->is('post') || $this->is('page'))): ?>
<?php $cbArchiveUrl = $this->getArchiveUrl(); if (!empty($cbArchiveUrl)): ?>
<link rel="canonical" href="<?php echo htmlspecialchars($cbArchiveUrl); ?>">
<?php endif; ?>
<?php endif; ?>
<?php if (!combox_header_has('social')): ?>
<meta property="og:type" content="<?php echo $cbType; ?>">
<meta property="og:title" content="<?php echo $cbE($cbTitle); ?>">
<meta property="og:site_name" content="<?php echo $cbE($cbSiteName); ?>">
<meta property="og:url" content="<?php echo $cbE($cbUrl); ?>">
<?php if (!empty($cbDesc)): ?>
<meta property="og:description" content="<?php echo $cbE($cbDesc); ?>">
<?php endif; ?>
<meta property="og:image" content="<?php echo $cbE($cbImage); ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<?php $customCss = combox_opt('customCss'); if (!empty($customCss)): ?>
<style id="combox-custom-css"><?php echo preg_replace('~</style~i', '<\/style', $customCss); ?></style>
<?php endif; ?>
<?php $customHead = combox_opt('customHead'); if (!empty($customHead)): ?>
<?php echo $customHead; ?>
<?php endif; ?>
</head>
<body>

<?php
$toolbarItems = combox_dock_buttons();
$dockIcons = array('photo', 'archives', 'links', 'about');
?>
<aside class="rail">
  <a class="rail__logo" href="<?php $this->options->siteUrl(); ?>" aria-label="<?php echo combox_t('nav.backHome'); ?>">
<?php
$logoLight = combox_opt('logoImg');
$logoDark  = combox_opt('logoImgDark');
$logoH     = intval(combox_opt('logoHeight', '32'));
$logoHTop  = intval(combox_opt('logoHeightMobile', '28'));
if ($logoHTop < 12) $logoHTop = 28;
$siteTitle = Helper::options()->title;
$firstChar = mb_substr($siteTitle, 0, 1);
?>
<?php if (!empty($logoLight)): ?>
    <img src="<?php echo htmlspecialchars($logoLight, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>" height="<?php echo $logoH; ?>" class="combox-logo combox-logo-light">
<?php endif; ?>
<?php if (!empty($logoDark)): ?>
    <img src="<?php echo htmlspecialchars($logoDark, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>" height="<?php echo $logoH; ?>" class="combox-logo combox-logo-dark">
<?php endif; ?>
<?php if (empty($logoLight) && empty($logoDark)): ?>
    <span class="combox-logo-text" style="width:<?php echo $logoH; ?>px;height:<?php echo $logoH; ?>px;font-size:<?php echo intval($logoH * 0.5); ?>px" aria-label="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($firstChar, ENT_QUOTES, 'UTF-8'); ?></span>
<?php endif; ?>
  </a>

  <nav class="rail__dock" aria-label="<?php echo combox_t('nav.quickNav'); ?>">
<?php foreach ($toolbarItems as $idx => $item):
  if (empty($item['url'])) continue;
  $name = htmlspecialchars($item['label'] ?? $item['name'] ?? '', ENT_QUOTES, 'UTF-8');
  $safeDockUrl = combox_safe_url($item['url'] ?? '', true);
  if ($safeDockUrl === '') continue;
  $url = htmlspecialchars($safeDockUrl, ENT_QUOTES, 'UTF-8');
  $iconName = in_array(($item['icon'] ?? ''), $dockIcons, true) ? $item['icon'] : ($dockIcons[$idx] ?? 'links');
?>
    <a class="dock-btn" href="<?php echo $url; ?>">
      <?php echo combox_icon($iconName); ?>
      <span class="dock-btn__tip"><?php echo $name; ?></span>
    </a>
<?php endforeach; ?>
  </nav>
</aside>

<nav class="rail-mobile" aria-label="<?php echo combox_t('nav.quickNav'); ?>">
<?php foreach ($toolbarItems as $idx => $item):
  if (empty($item['url'])) continue;
  $name = htmlspecialchars($item['label'] ?? $item['name'] ?? '', ENT_QUOTES, 'UTF-8');
  $url  = htmlspecialchars($item['url'] ?? '#', ENT_QUOTES, 'UTF-8');
  $iconName = $item['icon'] ?? ($dockIcons[$idx] ?? 'links');
?>
  <a class="dock-btn" href="<?php echo $url; ?>" aria-label="<?php echo $name; ?>">
    <?php echo combox_icon($iconName); ?>
  </a>
<?php endforeach; ?>
</nav>

<div class="shell">
  <div class="shell__main">
    <header class="site-header">
      <a class="site-header__logo" style="--cb-logo-top:<?php echo $logoHTop; ?>px" href="<?php $this->options->siteUrl(); ?>" aria-label="<?php echo combox_t('nav.backHome'); ?>">
<?php if (!empty($logoLight)): ?>
        <img src="<?php echo htmlspecialchars($logoLight, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>" height="<?php echo $logoHTop; ?>" class="combox-logo combox-logo-light">
<?php endif; ?>
<?php if (!empty($logoDark)): ?>
        <img src="<?php echo htmlspecialchars($logoDark, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>" height="<?php echo $logoHTop; ?>" class="combox-logo combox-logo-dark">
<?php endif; ?>
<?php if (empty($logoLight) && empty($logoDark)): ?>
        <span class="combox-logo-text" style="width:<?php echo $logoHTop; ?>px;height:<?php echo $logoHTop; ?>px;font-size:<?php echo intval($logoHTop * 0.5); ?>px" aria-label="<?php echo htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($firstChar, ENT_QUOTES, 'UTF-8'); ?></span>
<?php endif; ?>
      </a>
      <div class="site-header__actions">
        <a class="icon-btn" href="<?php $this->options->siteUrl(); ?>feed/" title="<?php echo combox_t('nav.rss'); ?>" aria-label="<?php echo combox_t('nav.rss'); ?>">
          <?php echo combox_icon('rss'); ?>
        </a>
<?php if (combox_opt('showLangSwitch', '1') === '1'): ?>
        <div class="lang-menu" data-lang-menu>
          <button class="icon-btn lang-menu__toggle" type="button" aria-haspopup="true" aria-expanded="false" title="<?php echo combox_t('nav.lang'); ?>" aria-label="<?php echo combox_t('nav.lang'); ?>">
            <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><g transform="translate(12 12) scale(0.85) translate(-12 -12)"><path d="m5.25 8.5 6.5 6.5"/><path d="m4.17 15 6.5-6.5 2.17-3.25"/><path d="M2 5.25h13"/><path d="M7.42 2h1.08"/><path d="m22 22-5.5-11-5.5 11"/><path d="M13.2 17.6h6.6"/></g></svg>
          </button>
          <div class="lang-menu__panel" role="menu" aria-label="<?php echo combox_t('nav.lang'); ?>" hidden>
            <button type="button" role="menuitemradio" data-lang="zh-CN" aria-checked="false">简体中文</button>
            <button type="button" role="menuitemradio" data-lang="zh-TW" aria-checked="false">繁體中文</button>
            <button type="button" role="menuitemradio" data-lang="en" aria-checked="false">English</button>
          </div>
        </div>
<?php endif; ?>
        <button class="icon-btn site-header__search" type="button" data-search-toggle title="<?php echo combox_t('nav.search'); ?>" aria-label="<?php echo combox_t('nav.search'); ?>">
          <?php echo combox_icon('search'); ?>
        </button>
        <button class="icon-btn" type="button" data-theme-toggle title="<?php echo combox_t('nav.themeToggle'); ?>" aria-label="<?php echo combox_t('nav.themeToggle'); ?>">
          <svg class="icon icon-btn__sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
          <svg class="icon icon-btn__moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
      </div>
    </header>
