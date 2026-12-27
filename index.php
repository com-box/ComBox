<?php
/**
 * ComBox — 一个简洁的 Typecho 博客主题
 * 极简单栏布局，左侧浮动工具栏，Light/Dark 双配色
 *
 * @package ComBox
 * @author  aijun
 * @version 1.1.1
 * @link    https://aijun.org/
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');
?>

    <main>
      <div class="post-list">
<?php while ($this->next()): ?>
        <article class="post-card">
          <div class="post-card__meta">
            <?php echo combox_post_categories($this); ?>
            <span class="post-card__sep">·</span>
            <time class="post-card__date" datetime="<?php $this->date('Y-m-d'); ?>"><?php $this->date('Y-m-d'); ?></time>
<?php if (combox_is_sticky($this)): ?>
            <span class="post-card__pin"><?php echo combox_t('list.pinned'); ?></span>
<?php endif; ?>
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
