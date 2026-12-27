<?php
/**
 * 评论组件
 *
 * @package ComBox
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$opt = Helper::options();

function threadedComments($comments, $options)
{
    $isChild = $comments->levels > 0;
?>
<li id="<?php $comments->theId(); ?>" class="comment-body<?php echo $isChild ? ' comment-child' : ''; ?>">
  <div class="comment-inner">
    <div class="comment-avatar"><img src="<?php echo htmlspecialchars(combox_gravatar($comments->mail, 80)); ?>" alt="<?php echo htmlspecialchars((string) $comments->author, ENT_QUOTES, 'UTF-8'); ?>" loading="lazy"></div>
    <div class="comment-main">
      <div class="comment-meta">
        <span class="comment-author"><?php echo combox_comment_author($comments); ?><?php if ($comments->authorId && $comments->authorId == $comments->ownerId): ?><span class="comment-badge"><?php echo combox_t('comment.author'); ?></span><?php endif; ?><?php if ($comments->status !== 'approved'): ?><span class="comment-status"><?php echo combox_t('comment.pending'); ?></span><?php endif; ?></span>
        <span class="comment-time"><?php echo combox_comment_date($comments); ?></span>
        <span class="comment-reply"><?php $comments->reply(combox_t('comment.reply')); ?></span>
      </div>
      <div class="comment-content"><?php echo combox_comment_content($comments); ?></div>
    </div>
  </div>
<?php if ($comments->children): ?>
  <div class="comment-children">
<?php $comments->threadedComments(); ?>
  </div>
<?php endif; ?>
</li>
<?php
}
?>
      <section class="comments" id="comments">
        <?php $this->comments()->to($comments); ?>

        <?php if ($this->allow('comment')): ?>
        <div id="<?php $this->respondId(); ?>" class="comment-respond">
          <h3 class="comment-respond__title"><?php echo combox_t('comment.postComment'); ?>
            <?php $comments->cancelReply(combox_t('comment.cancelReply')); ?>
          </h3>
          <form method="post" action="<?php $this->commentUrl(); ?>" id="comment-form" class="comment-form">
            <input type="hidden" name="_" value="<?php echo $this->security->getToken($this->request->getRequestUrl()); ?>">
            <?php if ($this->user->hasLogin()): ?>
            <p class="comment-form__user"><?php echo combox_t('comment.loggedInAs'); ?> <a href="<?php $opt->adminUrl('profile.php'); ?>"><?php $this->user->screenName(); ?></a> · <a href="<?php $opt->logoutUrl(); ?>"><?php echo combox_t('comment.logout'); ?></a></p>
            <?php else: ?>
            <div class="comment-form-grid">
              <input type="text" name="author" placeholder="<?php echo combox_t('comment.nickname'); ?>" value="<?php $this->remember('author'); ?>" required maxlength="64">
              <input type="email" name="mail" placeholder="<?php echo combox_t('comment.email'); ?>" value="<?php $this->remember('mail'); ?>" required maxlength="128">
              <input type="url" name="url" placeholder="<?php echo combox_t('comment.website'); ?>" value="<?php $this->remember('url'); ?>" maxlength="200">
            </div>
            <?php endif; ?>
            <textarea name="text" placeholder="<?php echo combox_t('comment.placeholder'); ?>" required><?php $this->remember('text'); ?></textarea>
            <div class="comment-form-submit">
              <button type="submit" class="btn-primary"><?php echo combox_t('comment.submit'); ?></button>
            </div>
          </form>
        </div>

        <h2 class="comments__title"><?php echo combox_t('comment.title'); ?> <span class="comments__count"><?php $this->commentsNum(combox_t('comment.none'), combox_t('comment.one'), combox_t('comment.more')); ?></span></h2>

        <?php if ($comments->have()): ?>
        <?php $comments->listComments(array('before' => '<ul class="comment-list">', 'after' => '</ul>')); ?>
        <?php $comments->pageNav(combox_t('comment.prevPage'), combox_t('comment.nextPage')); ?>
        <?php endif; ?>
        <?php endif; ?>
      </section>
