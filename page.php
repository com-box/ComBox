<?php
/**
 * 通用独立页面模板
 *
 * @package ComBox
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

    <main>
      <article class="article">
        <div class="page-head">
          <nav class="breadcrumb" aria-label="<?php echo combox_t('nav.position'); ?>">
            <a href="<?php $this->options->siteUrl(); ?>"><?php echo combox_t('nav.home'); ?></a>
            <span class="breadcrumb__sep">/</span>
            <a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a>
          </nav>
          <h1 class="page-head__title"><?php $this->title(); ?></h1>
        </div>

        <div class="entry entry--page" data-toc-source>
          <?php combox_the_content($this); ?>
        </div>
      </article>

<?php $this->need('comments.php'); ?>
    </main>

<?php $this->need('footer.php'); ?>
