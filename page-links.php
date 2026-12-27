<?php
/**
 * 友链页
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$opt = Helper::options();
$cbLinks = combox_links();
$cbAvatarFallback = $opt->themeUrl . '/assets/img/avatar.svg';
$cbCheckOn = combox_opt('linkCheckEnable', '1') === '1';
$cbStatus  = $cbCheckOn ? combox_link_status() : array();
$cbDotTitle = array(
    'ok'      => 'links.dotOk',
    'fail'    => 'links.dotFail',
    'unknown' => 'links.dotUnknown',
);
?>

    <main>
      <article class="article">
        <div class="page-head">
          <nav class="breadcrumb" aria-label="<?php echo combox_t('nav.position'); ?>">
            <a href="<?php $opt->siteUrl(); ?>"><?php echo combox_t('nav.home'); ?></a><span class="breadcrumb__sep">/</span><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a>
          </nav>
          <h1 class="page-head__title"><?php $this->title(); ?></h1>
        </div>

        <div class="links-grid">
<?php foreach ($cbLinks as $cbLink): ?>
<?php
$cbName = isset($cbLink['name']) ? trim((string)$cbLink['name']) : '';
$cbUrl  = combox_safe_url(isset($cbLink['url']) ? $cbLink['url'] : '', true);
$cbDesc = isset($cbLink['desc']) ? trim((string)$cbLink['desc']) : '';
$cbAv   = combox_safe_url(isset($cbLink['avatar']) ? $cbLink['avatar'] : '', true);
if ($cbAv === '') $cbAv = $cbAvatarFallback;
$cbAvFallback = ($cbAv === $cbAvatarFallback) ? '' : ' data-avatar-fallback="' . htmlspecialchars($cbAvatarFallback, ENT_QUOTES, 'UTF-8') . '"';
if ($cbName === '' || $cbUrl === '') continue;
$cbItem  = isset($cbStatus[$cbUrl]) && is_array($cbStatus[$cbUrl]) ? $cbStatus[$cbUrl] : array();
$cbState = isset($cbItem['s']) && in_array($cbItem['s'], array('ok', 'fail', 'unknown'), true) ? $cbItem['s'] : 'ok';
if (!empty($cbLink['skip'])) $cbState = 'ok';
$cbDotKey = isset($cbDotTitle[$cbState]) ? $cbDotTitle[$cbState] : 'links.dotOk';
$cbDot = $cbCheckOn
    ? '<span class="link-card__dot is-' . $cbState . '" title="' . htmlspecialchars(combox_t($cbDotKey), ENT_QUOTES, 'UTF-8') . '"></span>'
    : '';
$cbIsFail  = ($cbState === 'fail');
$cbCardCls = $cbIsFail ? 'link-card link-card--offline' : 'link-card';
$cbCardRel = $cbIsFail ? 'noopener nofollow' : 'noopener';
?>
          <a class="<?php echo $cbCardCls; ?>" href="<?php echo htmlspecialchars($cbUrl, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="<?php echo $cbCardRel; ?>">
            <span class="link-card__avatar"><img src="<?php echo htmlspecialchars($cbAv, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($cbName, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy"<?php echo $cbAvFallback; ?>><?php echo $cbDot; ?></span>
            <span class="link-card__body">
              <span class="link-card__name"><?php echo htmlspecialchars($cbName); ?></span>
              <span class="link-card__desc"><?php echo htmlspecialchars($cbDesc); ?></span>
            </span>
          </a>
<?php endforeach; ?>
        </div>

        <hr class="links-divider">

        <div class="entry">
          <?php combox_the_content($this); ?>

          <h2><?php echo combox_t('links.siteInfo'); ?></h2>
          <div class="site-info">
            <div class="site-info__row">
              <span class="site-info__label"><?php echo combox_t('links.siteName'); ?></span>
              <span class="site-info__value">
                <?php $opt->title(); ?>
                <button class="copy-btn" type="button" data-copy="<?php echo htmlspecialchars($opt->title); ?>" aria-label="<?php echo combox_t('links.copySiteName'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg></button>
              </span>
            </div>
            <div class="site-info__row">
              <span class="site-info__label"><?php echo combox_t('links.siteUrl'); ?></span>
              <span class="site-info__value">
                <?php $cbSiteUrl = $opt->siteUrl; ?>
                <?php echo htmlspecialchars($cbSiteUrl); ?>
                <button class="copy-btn" type="button" data-copy="<?php echo htmlspecialchars($cbSiteUrl); ?>" aria-label="<?php echo combox_t('links.copySiteUrl'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg></button>
              </span>
            </div>
            <div class="site-info__row">
              <span class="site-info__label"><?php echo combox_t('links.siteDesc'); ?></span>
              <span class="site-info__value">
                <?php echo htmlspecialchars($opt->description); ?>
                <button class="copy-btn" type="button" data-copy="<?php echo htmlspecialchars($opt->description); ?>" aria-label="<?php echo combox_t('links.copySiteDesc'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg></button>
              </span>
            </div>
            <div class="site-info__row">
              <span class="site-info__label"><?php echo combox_t('links.avatarUrl'); ?></span>
              <span class="site-info__value">
                <?php $cbBa = combox_opt('bloggerAvatar', ''); if ($cbBa): ?>
                <?php echo htmlspecialchars($cbBa); ?>
                <button class="copy-btn" type="button" data-copy="<?php echo htmlspecialchars($cbBa); ?>" aria-label="<?php echo combox_t('links.copyAvatar'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg></button>
                <?php else: ?><?php echo combox_t('links.avatarHint'); ?><?php endif; ?>
              </span>
            </div>
            <div class="site-info__row">
              <span class="site-info__label"><?php echo combox_t('links.rss'); ?></span>
              <span class="site-info__value">
                <?php $cbFeed = $opt->feedUrl; ?>
                <?php echo htmlspecialchars($cbFeed); ?>
                <button class="copy-btn" type="button" data-copy="<?php echo htmlspecialchars($cbFeed); ?>" aria-label="<?php echo combox_t('links.copyRss'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg></button>
              </span>
            </div>
          </div>
        </div>
      </article>

<?php $this->need('comments.php'); ?>
    </main>

<?php $this->need('footer.php'); ?>

<?php combox_link_maybe_async(); ?>
