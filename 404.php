<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$cbThemeInit = combox_initial_theme();
$cbRoot = dirname(__FILE__);
$cbAssetVersion = function ($rel) use ($cbRoot) {
    $file = $cbRoot . '/' . $rel;
    return is_file($file) ? filemtime($file) : combox_theme_version();
};
$cbCssRel = is_file($cbRoot . '/assets/css/main.min.css') ? 'assets/css/main.min.css' : 'assets/css/main.css';
$cbJsRel  = is_file($cbRoot . '/assets/js/main.min.js') ? 'assets/js/main.min.js' : 'assets/js/main.js';
?>
<!DOCTYPE html>
<html lang="<?php echo combox_html_lang(); ?>"<?php if ($cbThemeInit !== ''): ?> data-theme="<?php echo $cbThemeInit; ?>"<?php endif; ?> class="no-transition">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>404 - <?php echo combox_t('error404.title'); ?> | <?php $this->options->title(); ?></title>
  <meta name="robots" content="noindex, follow">
<?php $faviconUrl = combox_opt('favicon'); if (!empty($faviconUrl)): ?>
  <link rel="icon" href="<?php echo htmlspecialchars($faviconUrl, ENT_QUOTES, 'UTF-8'); ?>">
<?php endif; ?>
  <link rel="stylesheet" href="<?php $this->options->themeUrl($cbCssRel); ?>?v=<?php echo rawurlencode($cbAssetVersion($cbCssRel)); ?>">
<?php $cbPreloadFont = combox_font_preload(combox_lang()); if ($cbPreloadFont !== ''): ?>
  <link rel="preload" as="font" type="font/woff2" href="<?php echo htmlspecialchars($cbPreloadFont, ENT_QUOTES, 'UTF-8'); ?>" crossorigin>
<?php endif; ?>
</head>
<body>
  <div class="error-404">
    <div class="error-404__wrapper">
      <div class="error-404__card">
        <div class="error-404__tape"></div>
        
        <div class="error-404__lines"></div>
        
        <div class="error-404__content">
          <h1 class="error-404__code">404</h1>
          <p class="error-404__desc"><?php echo combox_t('error404.desc'); ?></p>
          
          <div class="error-404__divider"></div>
          
          <div class="error-404__todo">
            <p class="error-404__todo-label"><?php echo combox_t('error404.todo'); ?></p>
            <a class="error-404__link" href="<?php $this->options->siteUrl(); ?>">
              <span class="error-404__checkbox">
                <svg viewBox="0 0 24 24" width="12" height="12"><path d="M4 12.5L9 17.5L20 6.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
              </span>
              <span><?php echo combox_t('error404.backHome'); ?></span>
            </a>
          </div>
          
          <p class="error-404__signature">— <?php echo combox_t('error404.signature'); ?></p>
        </div>
      </div>
    </div>
    
    <button class="error-404__theme-toggle" type="button" data-theme-toggle aria-label="<?php echo combox_t('error404.themeToggle'); ?>">
      <svg class="icon icon--moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
      <svg class="icon icon--sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
    </button>
  </div>
  
  <script>window.COMBOX_T = <?php echo json_encode(combox_js_texts(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
  <script src="<?php $this->options->themeUrl($cbJsRel); ?>?v=<?php echo rawurlencode($cbAssetVersion($cbJsRel)); ?>"></script>
</body>
</html>
