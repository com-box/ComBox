<?php
/**
 * 文章详情模板
 *
 * @package ComBox
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

if (isset($_POST['agree'])) {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : '';
    $requestedWith = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) : '';
    if ($method !== 'POST' || $requestedWith !== 'xmlhttprequest') {
        $this->response->setStatus(403);
        exit('forbidden');
    }
    if (intval($_POST['agree']) === intval($this->cid)) {
        exit((string)combox_agree($this->cid));
    }
    $this->response->setStatus(400);
    exit('error');
}

$this->need('header.php');

$cbViews = combox_add_views($this->cid);
$cbAgree = combox_agree_num($this->cid);

$cbLicenseName = combox_opt('licenseName', 'CC BY-NC-SA 4.0');
$cbLicenseUrl = combox_safe_url(combox_opt('licenseUrl', ''), false);
$cbAuthorUrl = combox_safe_url($this->author->url, false);
$cbBloggerAvatar = combox_absolute_url(combox_opt('bloggerAvatar', '')) ?: Helper::options()->themeUrl . '/assets/img/avatar.svg';

ob_start();
$this->permalink();
$cbPermalink = trim(ob_get_clean());

$cbCopyText = $this->title . "\n" . $cbPermalink;

$cbShareCover = combox_share_cover($this);
$cbShareAvatar = combox_absolute_url($cbBloggerAvatar);
$cbShareCategory = !empty($this->categories) ? $this->categories[0]['name'] : combox_t('post.article');
$cbShareData = array(
    'title' => (string)$this->title,
    'excerpt' => combox_plain_excerpt($this, 360),
    'cover' => $cbShareCover,
    'date' => date('Y-m-d', intval($this->created)),
    'category' => (string)$cbShareCategory,
    'author' => '@' . ltrim((string)$this->author->screenName, '@'),
    'siteTitle' => (string)Helper::options()->title,
    'siteDescription' => (string)Helper::options()->description,
    'subtitle' => (string)combox_opt('siteSubtitle', ''),
    'url' => $cbPermalink,
    'avatar' => $cbShareAvatar,
    'themeUrl' => rtrim(Helper::options()->themeUrl, '/'),
);
?>

    <main>
      <article class="article">
        <div class="page-head">
          <nav class="breadcrumb" aria-label="<?php echo combox_t('nav.position'); ?>">
            <a href="<?php $this->options->siteUrl(); ?>"><?php echo combox_t('nav.home'); ?></a>
<?php if (!empty($this->categories)): ?>
            <span class="breadcrumb__sep">/</span>
            <a href="<?php echo htmlspecialchars($this->categories[0]['permalink']); ?>"><?php echo htmlspecialchars($this->categories[0]['name']); ?></a>
<?php endif; ?>
          </nav>
          <h1 class="article__title"><?php $this->title(); ?></h1>
          <div class="article-meta">
            <time class="article-meta__date" datetime="<?php $this->date('c'); ?>"><?php $this->date('Y-m-d'); ?></time>
            <span class="stat"><?php echo combox_icon('eye'); ?><span class="stat__num"><?php echo intval($cbViews); ?></span></span>
            <a class="stat" href="#comments"><?php echo combox_icon('comment'); ?><span class="stat__num"><?php $this->commentsNum('0', '1', '%d'); ?></span></a>
            <button class="stat" type="button" data-share-toggle aria-expanded="false" aria-controls="combox-share-modal"><?php echo combox_icon('share'); ?><span class="stat__num"><?php echo combox_t('post.share'); ?></span></button>
<?php if ($this->user->hasLogin()): ?>
            <a class="stat" href="<?php echo $this->options->adminUrl('write-post.php'); ?>?cid=<?php echo $this->cid; ?>"><?php echo combox_icon('edit'); ?><span class="stat__num"><?php echo combox_t('post.edit'); ?></span></a>
<?php endif; ?>
          </div>
        </div>

        <div class="entry" data-toc-source>
          <?php combox_the_content($this); ?>

<?php $cbLocked = combox_is_protected($this); ?>
<?php if ($this->fields->copyrightNotice == 'show' && !$cbLocked): ?>
          <aside class="cite-card">
            <span class="cite-card__avatar"><img src="<?php echo htmlspecialchars($cbBloggerAvatar); ?>" alt="<?php echo htmlspecialchars($this->author->screenName); ?>"></span>
            <div class="cite-card__body">
              <div class="cite-card__title"><?php $this->title(); ?></div>
              <div class="cite-card__link">
                <a href="<?php echo htmlspecialchars($cbPermalink); ?>" target="_blank" rel="noopener"><?php echo htmlspecialchars($cbPermalink); ?></a>
                <button class="copy-btn" type="button" data-copy="<?php echo htmlspecialchars($cbCopyText); ?>" aria-label="<?php echo combox_t('post.copyTitleLink'); ?>" title="<?php echo combox_t('post.copyTitleLink'); ?>">
                  <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg>
                </button>
              </div>
              <div class="cite-card__note"><?php echo combox_t('post.citeNote', array(':author' => ($cbAuthorUrl ? '<a href="' . htmlspecialchars($cbAuthorUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer">' : '') . htmlspecialchars($this->author->screenName, ENT_QUOTES, 'UTF-8') . ($cbAuthorUrl ? '</a>' : ''), ':license' => ($cbLicenseUrl ? '<a href="' . htmlspecialchars($cbLicenseUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer nofollow">' : '') . htmlspecialchars($cbLicenseName, ENT_QUOTES, 'UTF-8') . ($cbLicenseUrl ? '</a>' : ''))); ?></div>
            </div>
          </aside>
<?php endif; ?>
        </div>

<?php $cbTags = $cbLocked ? '' : combox_post_tags($this); if ($cbTags !== ''): ?>
        <div class="entry-tags">
<?php echo $cbTags; ?>
        </div>
<?php endif; ?>

        <div class="engage-bar">
          <div class="engage-bar__inner">
            <button type="button" class="engage-btn engage-btn--like<?php if ($cbAgree['recording']) echo ' is-active'; ?>" data-cid="<?php echo intval($this->cid); ?>" data-url="<?php echo htmlspecialchars($cbPermalink); ?>"<?php if ($cbAgree['recording']) echo ' disabled'; ?>>
              <?php echo combox_icon('like'); ?>
              <span class="engage-btn__text"><?php echo combox_t('post.like'); ?></span>
              <span class="engage-btn__num" data-agree-num><?php echo $cbAgree['agree']; ?></span>
            </button>
            <button type="button" class="engage-btn engage-btn--share" data-share-toggle aria-expanded="false" aria-controls="combox-share-modal">
              <?php echo combox_icon('share'); ?>
              <span class="engage-btn__text"><?php echo combox_t('post.share'); ?></span>
            </button>
          </div>
        </div>

        <div class="share-modal" id="combox-share-modal" data-share-modal aria-hidden="true">
          <div class="share-modal__backdrop" data-share-close></div>
          <section class="share-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="combox-share-title">
            <button class="share-modal__close" type="button" data-share-close aria-label="<?php echo combox_t('share.close'); ?>">
              <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
            <div class="share-modal__preview">
              <div class="share-poster-block">
                <button class="share-poster-preview" type="button" data-poster-preview aria-label="<?php echo combox_t('share.preview'); ?>">
                  <span class="share-poster-preview__loading" data-poster-status><?php echo combox_t('share.generating'); ?></span>
                  <img data-poster-image width="1500" height="2400" decoding="async" alt="<?php echo combox_t('share.posterAlt', array(':title' => htmlspecialchars($this->title, ENT_QUOTES, 'UTF-8'))); ?>">
                </button>
                <div class="share-poster-theme" role="group" aria-label="<?php echo combox_t('share.colorScheme'); ?>">
                  <span class="share-poster-theme__label"><?php echo combox_t('share.colorScheme'); ?></span>
                  <button type="button" data-poster-theme="light" aria-pressed="false"><svg class="icon icon-btn__sun" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg><span><?php echo combox_t('share.light'); ?></span></button>
                  <button type="button" data-poster-theme="dark" aria-pressed="false"><svg class="icon icon-btn__moon" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg><span><?php echo combox_t('share.dark'); ?></span></button>
                </div>
              </div>
            </div>
            <div class="share-modal__actions">
              <div class="share-modal__head">
                <span class="share-modal__eyebrow">SHARE POST</span>
                <h2 id="combox-share-title"><?php echo combox_t('share.title'); ?></h2>
                <p><?php echo combox_t('share.desc'); ?></p>
              </div>
              <button class="share-action share-action--download" type="button" data-poster-download disabled>
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m0 0 5-5m-5 5-5-5M4 20h16"/></svg>
                <span><?php echo combox_t('share.download'); ?></span>
              </button>
              <button class="share-action" type="button" data-share-copy data-copy-value="<?php echo htmlspecialchars($cbCopyText, ENT_QUOTES, 'UTF-8'); ?>">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2.5"/><path d="M15 5.5A2.5 2.5 0 0 0 12.5 3H6.5A2.5 2.5 0 0 0 4 5.5v6A2.5 2.5 0 0 0 6.5 14"/></svg>
                <span data-copy-label><?php echo combox_t('share.copyLink'); ?></span>
              </button>
              <div class="share-social">
                <span class="share-social__label"><?php echo combox_t('share.shareTo'); ?></span>
                <div class="share-social__items">
                  <button class="share-social__item share-social__item--wechat" type="button" data-wechat-share aria-label="<?php echo combox_t('share.shareTo'); ?>：<?php echo combox_t('share.wechat'); ?>"><span><svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M8.691 2.188C3.891 2.188 0 5.476 0 9.53c0 2.212 1.17 4.203 3.002 5.55a.59.59 0 0 1 .213.665l-.39 1.48c-.019.07-.048.141-.048.213c0 .163.13.295.29.295a.33.33 0 0 0 .167-.054l1.903-1.114a.86.86 0 0 1 .717-.098a10.2 10.2 0 0 0 2.837.403c.276 0 .543-.027.811-.05c-.857-2.578.157-4.972 1.932-6.446c1.703-1.415 3.882-1.98 5.853-1.838c-.576-3.583-4.196-6.348-8.596-6.348M5.785 5.991c.642 0 1.162.529 1.162 1.18a1.17 1.17 0 0 1-1.162 1.178A1.17 1.17 0 0 1 4.623 7.17c0-.651.52-1.18 1.162-1.18zm5.813 0c.642 0 1.162.529 1.162 1.18a1.17 1.17 0 0 1-1.162 1.178a1.17 1.17 0 0 1-1.162-1.178c0-.651.52-1.18 1.162-1.18m5.34 2.867c-1.797-.052-3.746.512-5.28 1.786c-1.72 1.428-2.687 3.72-1.78 6.22c.942 2.453 3.666 4.229 6.884 4.229c.826 0 1.622-.12 2.361-.336a.72.72 0 0 1 .598.082l1.584.926a.3.3 0 0 0 .14.047c.134 0 .24-.111.24-.247c0-.06-.023-.12-.038-.177l-.327-1.233a.6.6 0 0 1-.023-.156a.49.49 0 0 1 .201-.398C23.024 18.48 24 16.82 24 14.98c0-3.21-2.931-5.837-6.656-6.088V8.89c-.135-.01-.27-.027-.407-.03zm-2.53 3.274c.535 0 .969.44.969.982a.976.976 0 0 1-.969.983a.976.976 0 0 1-.969-.983c0-.542.434-.982.97-.982zm4.844 0c.535 0 .969.44.969.982a.976.976 0 0 1-.969.983a.976.976 0 0 1-.969-.983c0-.542.434-.982.969-.982"/></svg></span><b><?php echo combox_t('share.wechat'); ?></b></button>
                  <a class="share-social__item share-social__item--weibo" href="https://service.weibo.com/share/share.php?url=<?php echo rawurlencode($cbPermalink); ?>&amp;title=<?php echo rawurlencode($this->title); ?>" target="_blank" rel="noopener nofollow" aria-label="<?php echo combox_t('share.shareTo'); ?>：<?php echo combox_t('share.weibo'); ?>"><span><svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" aria-hidden="true"><path fill="#ffffff" d="M10.098 20.323c-3.977.391-7.414-1.406-7.672-4.02c-.259-2.609 2.759-5.047 6.74-5.441c3.979-.394 7.413 1.404 7.671 4.018c.259 2.6-2.759 5.049-6.737 5.439zM9.05 17.219c-.384.616-1.208.884-1.829.602c-.612-.279-.793-.991-.406-1.593c.379-.595 1.176-.861 1.793-.601c.622.263.82.972.442 1.592m1.27-1.627c-.141.237-.449.353-.689.253c-.236-.09-.313-.361-.177-.586c.138-.227.436-.346.672-.24c.239.09.315.36.18.601zm.176-2.719c-1.893-.493-4.033.45-4.857 2.118c-.836 1.704-.026 3.591 1.886 4.21c1.983.64 4.318-.341 5.132-2.179c.8-1.793-.201-3.642-2.161-4.149m7.563-1.224c-.346-.105-.57-.18-.405-.615c.375-.977.42-1.804 0-2.404c-.781-1.112-2.915-1.053-5.364-.03c0 0-.766.331-.571-.271c.376-1.217.315-2.224-.27-2.809c-1.338-1.337-4.869.045-7.888 3.08C1.309 10.87 0 13.273 0 15.348c0 3.981 5.099 6.395 10.086 6.395c6.536 0 10.888-3.801 10.888-6.82c0-1.822-1.547-2.854-2.915-3.284zm1.908-5.092a3.1 3.1 0 0 0-2.96-.962a.786.786 0 0 0-.616.932a.79.79 0 0 0 .932.602a1.51 1.51 0 0 1 1.442.465c.376.421.466.977.316 1.473a.786.786 0 0 0 .51.992a.813.813 0 0 0 .992-.512a3.11 3.11 0 0 0-.646-3.035zm2.418-2.195c-1.576-1.757-3.905-2.419-6.054-1.968a.91.91 0 0 0-.706 1.081a.91.91 0 0 0 1.082.707a4.5 4.5 0 0 1 4.296 1.383a4.53 4.53 0 0 1 .947 4.416a.91.91 0 0 0 .586 1.157c.479.165.991-.104 1.157-.586a6.39 6.39 0 0 0-1.338-6.235z"/></svg></span><b><?php echo combox_t('share.weibo'); ?></b></a>
                  <a class="share-social__item share-social__item--qzone" href="https://sns.qzone.qq.com/cgi-bin/qzshare/cgi_qzshare_onekey?url=<?php echo rawurlencode($cbPermalink); ?>&amp;title=<?php echo rawurlencode($this->title); ?>" target="_blank" rel="noopener nofollow" aria-label="<?php echo combox_t('share.shareTo'); ?>：<?php echo combox_t('share.qzone'); ?>"><span><svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" viewBox="0 0 24 24" aria-hidden="true"><path fill="#735d00" d="M23.987 9.201c-.032-.099-.127-.223-.334-.258S16.3 7.537 16.3 7.537s-.105-.022-.198-.07c-.092-.047-.127-.167-.127-.167S12.447.954 12.349.768C12.25.58 12.104.53 12 .53s-.25.05-.349.238C11.553.954 8.025 7.3 8.025 7.3s-.036.12-.129.167c-.092.047-.197.07-.197.07S.555 8.907.347 8.942c-.208.036-.302.16-.333.258a.48.48 0 0 0 .125.45L5.5 15.14s.072.08.12.172c.015.104.004.21.004.21s-1.189 7.243-1.22 7.451a.46.46 0 0 0 .16.43c.082.062.232.106.42.013c.19-.093 6.813-3.261 6.813-3.261s.098-.044.201-.061s.201.06.201.06s6.624 3.17 6.813 3.262c.188.094.338.05.421-.013a.46.46 0 0 0 .16-.43l-.93-5.678c.875-.54 1.424-1.039 1.848-1.747c-2.594.97-6.007 1.717-9.416 1.866c-.915.041-2.41.097-3.473-.015c-.679-.07-1.17-.144-1.244-.438c-.053-.215.054-.46.545-.83l2.862-2.156c1.285-.968 3.56-2.47 3.56-2.732c0-.285-2.145-.78-4.038-.78c-1.945 0-2.276.131-2.812.167c-.488.034-.769.005-.804-.138c-.06-.248.183-.389.588-.568c.71-.314 1.86-.594 1.985-.626c.194-.052 3.082-.805 5.618-.535c1.319.14 3.245.668 3.245 1.276c0 .342-1.721 1.495-3.226 2.598c-1.149.843-2.217 1.56-2.217 1.688c0 .342 3.534 1.241 6.69 1.01l.003-.022c.048-.092.12-.172.12-.172l5.362-5.49a.48.48 0 0 0 .127-.45"/></svg></span><b><?php echo combox_t('share.qzone'); ?></b></a>
                </div>
              </div>
            </div>
          </section>
        </div>

        <div class="poster-lightbox" data-poster-lightbox role="dialog" aria-modal="true" aria-label="<?php echo combox_t('share.lightboxLabel'); ?>" aria-hidden="true">
          <button class="poster-lightbox__close" type="button" data-poster-close aria-label="<?php echo combox_t('share.lightboxClose'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
          <img data-poster-full-image alt="<?php echo combox_t('share.hdPosterAlt', array(':title' => htmlspecialchars($this->title, ENT_QUOTES, 'UTF-8'))); ?>">
        </div>
        <div class="wechat-share" data-wechat-modal role="dialog" aria-modal="true" aria-label="<?php echo combox_t('share.wechatLabel'); ?>" aria-hidden="true">
          <div class="wechat-share__panel">
            <button class="wechat-share__close" type="button" data-wechat-close aria-label="<?php echo combox_t('share.wechatClose'); ?>"><svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            <div class="wechat-share__qr" data-wechat-qr></div>
            <p class="wechat-share__title"><?php echo combox_t('share.wechatTitle'); ?></p>
            <p class="wechat-share__desc"><?php echo combox_t('share.wechatDesc'); ?></p>
          </div>
        </div>
        <script type="application/json" id="combox-share-data"><?php echo json_encode($cbShareData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>

<?php combox_post_nav($this); ?>
      </article>

<?php $this->need('comments.php'); ?>
    </main>

<?php $this->need('footer.php'); ?>
