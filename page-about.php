<?php
/**
 * 关于页
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$db = Typecho_Db::get();

$postsCount = $db->fetchObject(
    $db->select(array('COUNT(cid)' => 'num'))
        ->from('table.contents')
        ->where('type = ?', 'post')
        ->where('status = ?', 'publish')
        ->where('created <= ?', time())
)->num;

$commentsCount = $db->fetchObject(
    $db->select(array('COUNT(coid)' => 'num'))
        ->from('table.comments')
        ->where('status = ?', 'approved')
)->num;

$viewsCount = 0;
try {
    $viewsCount = $db->fetchObject(
        $db->select(array('SUM(views)' => 'num'))
            ->from('table.contents')
            ->where('status = ?', 'publish')
            ->where('created <= ?', time())
    )->num;
} catch (Exception $e) {
    $viewsCount = 0;
}
$viewsInt = 0;
$viewsDec = '';
if ($viewsCount >= 1000) {
    $viewsK = round($viewsCount / 1000, 1);
    $viewsInt = intval(floor($viewsK));
    $viewsFrac = $viewsK - $viewsInt;
    if ($viewsFrac > 0) {
        $viewsDec = '.' . intval(round($viewsFrac * 10)) . 'K';
    } else {
        $viewsDec = 'K';
    }
} else {
    $viewsInt = intval($viewsCount);
}

$tagsCount = $db->fetchObject(
    $db->select(array('COUNT(mid)' => 'num'))
        ->from('table.metas')
        ->where('type = ?', 'tag')
)->num;

$siteCreated = combox_opt('siteCreated');
$daysRunning = 0;
$runYears = 0;
$runDays = 0;
if (!empty($siteCreated)) {
    $createdTime = strtotime($siteCreated);
    if ($createdTime !== false) {
        $daysRunning = floor((time() - $createdTime) / 86400);
        if ($daysRunning < 0) $daysRunning = 0;
        $runYears = floor($daysRunning / 365);
        $runDays = $daysRunning % 365;
    }
}

$lastUpdated = $db->fetchObject(
    $db->select(array('MAX(created)' => 'ts'))
        ->from('table.contents')
        ->where('type = ?', 'post')
        ->where('status = ?', 'publish')
        ->where('created <= ?', time())
)->ts;
$lastUpdatedDate = $lastUpdated ? date('Y-m-d', intval($lastUpdated)) : '';

$themeName = trim('ComBox ' . implode('.', array_slice(explode('.', combox_theme_version()), 0, 2)));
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

        <div class="about-info">
          <h2 class="about-info__title"><?php echo combox_t('about.blogInfo'); ?></h2>
          <div class="about-info__rows">
            <div class="about-info__row">
              <span class="about-info__label"><?php echo combox_t('about.runningTime'); ?></span>
              <span class="about-info__value"><?php echo $runYears > 0 ? combox_t_plural('about.years', $runYears) . ' ' : ''; echo combox_t_plural('about.days', $runDays); ?></span>
            </div>
<?php if (!empty($siteCreated)): ?>
            <div class="about-info__row">
              <span class="about-info__label"><?php echo combox_t('about.siteDate'); ?></span>
              <span class="about-info__value"><?php echo htmlspecialchars($siteCreated); ?></span>
            </div>
<?php endif; ?>
<?php if (!empty($lastUpdatedDate)): ?>
            <div class="about-info__row">
              <span class="about-info__label"><?php echo combox_t('about.lastUpdate'); ?></span>
              <span class="about-info__value"><?php echo $lastUpdatedDate; ?></span>
            </div>
<?php endif; ?>
            <div class="about-info__row">
              <span class="about-info__label"><?php echo combox_t('about.theme'); ?></span>
              <span class="about-info__value"><?php echo htmlspecialchars($themeName); ?></span>
            </div>
          </div>
        </div>

        <div class="about-stats">
          <div class="about-stats__item">
            <span class="about-stats__num"><?php echo intval($postsCount); ?></span>
            <span class="about-stats__label"><?php echo combox_t('about.posts'); ?></span>
          </div>
          <div class="about-stats__item">
            <span class="about-stats__num"><?php echo intval($commentsCount); ?></span>
            <span class="about-stats__label"><?php echo combox_t('about.comments'); ?></span>
          </div>
          <div class="about-stats__item">
            <span class="about-stats__num"><?php echo $viewsInt; ?><?php if ($viewsDec !== ''): ?><small class="about-stats__small"><?php echo $viewsDec; ?></small><?php endif; ?></span>
            <span class="about-stats__label"><?php echo combox_t('about.views'); ?></span>
          </div>
          <div class="about-stats__item">
            <span class="about-stats__num"><?php echo intval($tagsCount); ?></span>
            <span class="about-stats__label"><?php echo combox_t('about.tags'); ?></span>
          </div>
        </div>

        <div class="entry entry--page" data-toc-source>
          <?php combox_the_content($this); ?>
        </div>
      </article>

<?php $this->need('comments.php'); ?>
    </main>

<?php $this->need('footer.php'); ?>
