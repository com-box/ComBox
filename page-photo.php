<?php
/**
 * 相册页
 *
 * @package custom
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$this->need('header.php');

$cbAlbums = array();
$cbCurrentAlbum = null;
$cbLines = preg_split('/\r\n|\r|\n/', trim($this->text));

foreach ($cbLines as $cbLine) {
    $cbLine = trim($cbLine);
    if ($cbLine === '') continue;
    if (preg_match('/^\[(.+)\]$/', $cbLine, $cbM)) {
        $cbCurrentAlbum = $cbM[1];
        if (!isset($cbAlbums[$cbCurrentAlbum])) {
            $cbAlbums[$cbCurrentAlbum] = array();
        }
        continue;
    }
    if ($cbCurrentAlbum !== null) {
        $cbParts = explode(',', $cbLine, 4);
        if (count($cbParts) >= 4) {
            $cbAlbums[$cbCurrentAlbum][] = array(
                'title' => trim($cbParts[0]),
                'date'  => trim($cbParts[1]),
                'thumb' => trim($cbParts[2]),
                'full'  => trim($cbParts[3]),
            );
        }
    }
}
?>

    <main>
      <article class="article">
        <div class="page-head">
          <nav class="breadcrumb" aria-label="<?php echo combox_t('nav.position'); ?>">
            <a href="<?php $this->options->siteUrl(); ?>"><?php echo combox_t('nav.home'); ?></a>
            <span class="breadcrumb__sep">/</span>
            <a href="<?php $this->permalink(); ?>"><?php echo combox_t('photo.title'); ?></a>
          </nav>
          <h1 class="page-head__title"><?php $this->title(); ?></h1>
        </div>

<?php if (!empty($cbAlbums)): ?>
        <div class="entry entry--page">
          <div class="photo-tabs">
<?php $cbIdx = 0; foreach ($cbAlbums as $cbAlbumName => $cbPhotos): ?>
            <button class="photo-tabs__btn<?php echo $cbIdx === 0 ? ' is-active' : ''; ?>" data-album="<?php echo $cbIdx; ?>"><?php echo htmlspecialchars($cbAlbumName); ?><span class="photo-tabs__count">(<?php echo count($cbPhotos); ?>)</span></button>
<?php $cbIdx++; endforeach; ?>
          </div>
          <div class="photo-gallery">
<?php $cbIdx = 0; foreach ($cbAlbums as $cbAlbumName => $cbPhotos): ?>
            <div class="photo-gallery__panel<?php echo $cbIdx === 0 ? ' is-active' : ''; ?>" data-panel="<?php echo $cbIdx; ?>" data-lb-group="photo-<?php echo $cbIdx; ?>">
              <div class="photo-gallery__grid">
<?php foreach ($cbPhotos as $cbPhoto): ?>
                <figure class="photo-gallery__item">
<?php
$cbThumbHtml = '<img src="' . htmlspecialchars($cbPhoto['thumb'], ENT_QUOTES, 'UTF-8') . '"'
    . ' data-full="' . htmlspecialchars($cbPhoto['full'], ENT_QUOTES, 'UTF-8') . '"'
    . ' alt="' . htmlspecialchars($cbPhoto['title'], ENT_QUOTES, 'UTF-8') . '"'
    . ' class="cb-lb-thumb">';
echo combox_apply_image_lazy($cbThumbHtml);
?>
                  <figcaption class="photo-gallery__caption">
                    <span class="photo-gallery__title"><?php echo htmlspecialchars($cbPhoto['title']); ?></span>
                    <span class="photo-gallery__date"><?php echo htmlspecialchars($cbPhoto['date']); ?></span>
                  </figcaption>
                </figure>
<?php endforeach; ?>
              </div>
            </div>
<?php $cbIdx++; endforeach; ?>
          </div>
        </div>
<?php endif; ?>
<?php if (empty($cbAlbums)): ?>
        <div class="entry entry--page">
          <div class="photo-empty">
            <p><?php echo combox_t('photo.empty'); ?></p>
            <pre><code>
              [Album Name]
              Photo Title,Date,Thumbnail URL,Full-Size Image URL
              Photo Title,Date,Thumbnail URL,Full-Size Image URL

              [Another Album]
              Photo Title,Date,Thumbnail URL,Full-Size Image URL
            </code></pre>
          </div>
        </div>
<?php endif; ?>
      </article>
    </main>

<?php $this->need('footer.php'); ?>
