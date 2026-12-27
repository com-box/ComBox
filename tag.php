<?php
/**
 * 标签文章列表页模板（带分页）
 *
 * @package ComBox
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

    <main>
      <div class="page-head">
        <nav class="breadcrumb" aria-label="<?php echo combox_t('nav.position'); ?>">
          <a href="<?php $this->options->siteUrl(); ?>"><?php echo combox_t('nav.home'); ?></a><span class="breadcrumb__sep">/</span><a href="<?php echo htmlspecialchars($this->getArchiveUrl()); ?>"><?php $this->archiveTitle(array(), '', ''); ?></a>
        </nav>
        <div class="page-head__sub">
          <h1 class="page-head__title page-head__title--sm"><?php $this->archiveTitle(array('category' => combox_t('archive.category'), 'tag' => combox_t('archive.tagPage'), 'search' => combox_t('archive.search'), 'author' => combox_t('archive.author'), 'date' => combox_t('archive.date')), '', ''); ?></h1>
          <span class="page-head__count"><?php echo combox_t_plural('list.totalPosts', intval($this->getTotal())); ?></span>
        </div>
      </div>

      <div class="post-list">
<?php while ($this->next()): ?>
        <article class="post-card">
          <div class="post-card__meta">
            <?php echo combox_post_categories($this); ?>
            <span class="post-card__sep">·</span>
            <time class="post-card__date" datetime="<?php $this->date('Y-m-d'); ?>"><?php $this->date('Y-m-d'); ?></time>
          </div>
          <h2 class="post-card__title"><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a></h2>
          <p class="post-card__excerpt"><?php echo combox_excerpt($this); ?></p>
          <div class="post-card__footer">
            <div class="post-card__tags">
              <?php echo combox_post_tags($this); ?>
            </div>
            <div class="post-card__stats">
              <span class="stat"><?php echo combox_icon('eye'); ?><span class="stat__num"><?php echo combox_get_views($this); ?></span></span>
              <a class="stat" href="<?php $this->permalink(); ?>#comments"><?php echo combox_icon('comment'); ?><span class="stat__num"><?php $this->commentsNum('0', '1', '%d'); ?></span></a>
            </div>
          </div>
        </article>
<?php endwhile; ?>
      </div>

      <?php echo combox_pagination($this); ?>

    </main>

<?php $this->need('footer.php'); ?>
