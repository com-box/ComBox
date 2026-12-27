<?php
/**
 * 归档页
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$db = Typecho_Db::get();
$opt = Helper::options();

$cbPosts = $db->fetchAll($db->select('cid', 'title', 'slug', 'type', 'created')
    ->from('table.contents')
    ->where('table.contents.type = ?', 'post')
    ->where('table.contents.status = ?', 'publish')
    ->where('table.contents.created <= ?', time())
    ->order('table.contents.created', Typecho_Db::SORT_DESC));

$cbTotal = count($cbPosts);

$cbGroups = array();
foreach ($cbPosts as $p) {
    $year = date('Y', $p['created']);
    $cbGroups[$year][] = $p;
}
$cbYears = array_keys($cbGroups);

$cbPostUrl = function ($row) use ($opt) {
    $u = Typecho_Common::url(Typecho_Router::url('post', $row + array('category' => '', 'directory' => '')), $opt->index);
    if (strpos($u, '{') !== false) {
        $u = Typecho_Common::url('archives/' . $row['cid'] . '/', $opt->index);
    }
    return $u;
};
?>

    <main>
      <div class="archive-stats page-head">
        <nav class="breadcrumb" aria-label="<?php echo combox_t('nav.position'); ?>">
          <a href="<?php $opt->siteUrl(); ?>"><?php echo combox_t('nav.home'); ?></a><span class="breadcrumb__sep">/</span><a href="<?php $this->permalink(); ?>"><?php $this->title(); ?></a>
          </nav>
          <span class="archive-stats__label"><?php echo combox_t('archivePage.label'); ?></span>
        <div class="archive-stats__row">
          <span class="archive-stats__num"><?php echo $cbTotal; ?></span>
          <span class="archive-stats__note"><?php echo combox_t('archivePage.note'); ?></span>
        </div>
        <p class="archive-stats__motto"><?php echo combox_t('archivePage.motto'); ?></p>
      </div>

<?php foreach ($cbGroups as $cbYear => $cbItems): ?>
      <section class="archive-group" id="archive-y<?php echo $cbYear; ?>">
        <div class="archive-group__head">
          <span class="archive-group__year"><?php echo $cbYear; ?></span>
          <span class="archive-group__count"><?php echo combox_t_plural('archivePage.yearCount', count($cbItems)); ?></span>
        </div>
        <ul class="archive-list">
<?php foreach ($cbItems as $p): ?>
          <li><a class="archive-item" href="<?php echo htmlspecialchars($cbPostUrl($p)); ?>"><time class="archive-item__date" datetime="<?php echo date('Y-m-d', $p['created']); ?>"><?php echo date(combox_t('archivePage.dateFormat'), $p['created']); ?></time><span class="archive-item__title"><?php echo htmlspecialchars($p['title']); ?></span></a></li>
<?php endforeach; ?>
        </ul>
      </section>
<?php endforeach; ?>
    </main>

<?php if ($cbYears): ?>
    <nav class="year-rail" data-year-rail aria-label="<?php echo combox_t('archivePage.yearRail'); ?>">
<?php foreach ($cbYears as $cbNavYear): ?>
      <a class="year-rail__link" href="#archive-y<?php echo $cbNavYear; ?>"><?php echo $cbNavYear; ?></a>
<?php endforeach; ?>
    </nav>
    <div class="toc-panel year-panel" data-year-panel aria-label="<?php echo combox_t('toc.yearNav'); ?>">
      <div class="toc-panel__title"><?php echo combox_t('toc.yearNav'); ?></div>
      <nav class="toc-panel__list" data-year-list>
<?php foreach ($cbYears as $cbNavYear): ?>
        <a class="toc-panel__link" href="#archive-y<?php echo $cbNavYear; ?>"><?php echo $cbNavYear; ?></a>
<?php endforeach; ?>
      </nav>
    </div>
<?php endif; ?>

<?php $this->need('footer.php'); ?>
