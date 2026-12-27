<?php if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$opt = Helper::options();
$themeUrl = $opt->themeUrl;
$cbShowToc = combox_opt('showToc', '1') === '1';
$cbIsContent = ($this->is('post') || $this->is('page')) && !in_array($this->template, ['page-links.php', 'page-archive.php', 'page-photo.php']);
$cbIsArchive = $this->template === 'page-archive.php';

$cbIcp  = combox_opt('icp', '');
$cbPs   = combox_opt('publicSecurity', '');
$cbPsCode = ($cbPs !== '' && preg_match('/\d+/', $cbPs, $cbPsM)) ? $cbPsM[0] : '';
$cbCopyright = date('Y');
$cbCreated = combox_opt('siteCreated', '');
if ($cbCreated !== '' && preg_match('/(\d{4})/', $cbCreated, $cbYearM)) {
    $cbCopyright = ($cbYearM[1] !== date('Y')) ? $cbYearM[1] . '-' . date('Y') : date('Y');
}
?>

    <footer class="site-footer">
      <p>&copy; <?php echo htmlspecialchars($cbCopyright); ?> <a href="<?php $opt->siteUrl(); ?>"><?php $opt->title(); ?></a></p>
<?php if ($cbIcp !== '' || $cbPs !== ''): ?>
      <p class="site-footer__beian">
<?php if ($cbIcp !== ''): ?>
        <a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener nofollow"><?php echo htmlspecialchars($cbIcp); ?></a>
<?php endif; ?>
<?php if ($cbPs !== ''): ?>
<?php if ($cbIcp !== ''): ?>
        <span class="site-footer__sep">/</span>
<?php endif; ?>
<?php if ($cbPsCode !== ''): ?>
        <a href="https://beian.mps.gov.cn/#/query/webSearch?code=<?php echo rawurlencode($cbPsCode); ?>" target="_blank" rel="noopener noreferrer"><?php echo htmlspecialchars($cbPs); ?></a>
<?php else: ?>
        <span><?php echo htmlspecialchars($cbPs); ?></span>
<?php endif; ?>
<?php endif; ?>
      </p>
<?php endif; ?>
      <p><?php echo combox_t('footer.powered'); ?><a href="https://aijun.org/" target="_blank" rel="noopener">ComBox</a> <?php echo htmlspecialchars(implode('.', array_slice(explode('.', combox_theme_version()), 0, 2)), ENT_QUOTES, 'UTF-8'); ?></p>
    </footer>

  </div>
</div>

<?php if ($cbIsContent && $cbShowToc): ?>
<div class="toc-panel" data-toc-panel aria-label="<?php echo combox_t('toc.title'); ?>">
  <div class="toc-panel__title"><?php echo combox_t('toc.title'); ?></div>
  <nav class="toc-panel__list" data-toc-list></nav>
</div>
<div class="float-tools">
  <button class="float-btn" type="button" data-toc-toggle aria-label="<?php echo combox_t('toc.title'); ?>" title="<?php echo combox_t('toc.title'); ?>">
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7.5h16M4 12h16M6.5 16.5h11"/></svg>
  </button>
  <button class="float-btn" type="button" data-back-top aria-label="<?php echo combox_t('toc.backTop'); ?>" title="<?php echo combox_t('toc.backTop'); ?>">
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14.5 6-6 6 6"/></svg>
  </button>
</div>
<?php elseif ($cbIsArchive): ?>
<div class="float-tools">
  <button class="float-btn float-btn--year" type="button" data-year-toggle aria-label="<?php echo combox_t('toc.yearNav'); ?>" title="<?php echo combox_t('toc.yearNav'); ?>">
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="15" rx="2.5"/><path d="M4 10.5h16M8.5 3.5v4M15.5 3.5v4"/></svg>
  </button>
  <button class="float-btn" type="button" data-back-top aria-label="<?php echo combox_t('toc.backTop'); ?>" title="<?php echo combox_t('toc.backTop'); ?>">
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14.5 6-6 6 6"/></svg>
  </button>
</div>
<?php else: ?>
<button class="float-btn float-tools" type="button" data-back-top aria-label="<?php echo combox_t('toc.backTop'); ?>" title="<?php echo combox_t('toc.backTop'); ?>">
  <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 14.5 6-6 6 6"/></svg>
</button>
<?php endif; ?>

<div class="search-overlay" data-search-overlay role="dialog" aria-modal="true" aria-label="<?php echo combox_t('nav.search'); ?>">
  <div class="search-panel">
    <div class="search-panel__field">
      <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16.4 16.4 4.1 4.1"/></svg>
      <input type="search" placeholder="<?php echo combox_t('search.placeholder'); ?>" aria-label="<?php echo combox_t('search.keyword'); ?>" autocomplete="off">
      <button class="icon-btn" type="button" data-search-close aria-label="<?php echo combox_t('search.close'); ?>">
        <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
      </button>
    </div>
    <div class="search-panel__list" data-search-list></div>
    <div class="search-panel__hint">
      <span class="kbd">/</span> <?php echo combox_t('search.hintOpen'); ?> · <span class="kbd">Esc</span> <?php echo combox_t('search.hintClose'); ?> · <span class="kbd">↵</span> <?php echo combox_t('search.hintFirst'); ?>
    </div>
  </div>
</div>

<?php
$cbAssetVersion = function ($relative) {
    $file = dirname(__FILE__) . '/' . ltrim($relative, '/');
    return is_file($file) ? filemtime($file) : combox_theme_version();
};
$cbMainJsRel = is_file(dirname(__FILE__) . '/assets/js/main.min.js') ? 'assets/js/main.min.js' : 'assets/js/main.js';
?>
<?php if ($cbIsContent): ?>
<script src="<?php echo htmlspecialchars($themeUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/js/highlight.min.js?v=<?php echo rawurlencode($cbAssetVersion('assets/js/highlight.min.js')); ?>"></script>
<?php endif; ?>
<?php if ($this->is('post')): ?>
<script src="<?php echo htmlspecialchars($themeUrl, ENT_QUOTES, 'UTF-8'); ?>/assets/js/qrcode.js?v=<?php echo rawurlencode($cbAssetVersion('assets/js/qrcode.js')); ?>"></script>
<?php endif; ?>
<script>window.COMBOX_T = <?php echo json_encode(combox_js_texts(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script>window.COMBOX_FONT = <?php echo json_encode(array('poster' => combox_poster_font()), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script>window.COMBOX_SEARCH_URL = <?php echo json_encode(combox_search_index_url(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script src="<?php echo htmlspecialchars($themeUrl, ENT_QUOTES, 'UTF-8'); ?>/<?php echo $cbMainJsRel; ?>?v=<?php echo rawurlencode($cbAssetVersion($cbMainJsRel)); ?>"></script>
<?php if (combox_opt('customBodyEnd', '')): ?>
<?php echo combox_opt('customBodyEnd'); ?>
<?php endif; ?>
<?php $this->footer(); ?>
</body>
</html>
