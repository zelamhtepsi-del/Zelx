<?php namespace ProcessWire;

/**
 * A project (interior, restaurant, exhibition, collaboration…) or, via collection.php, a ceramic
 * collection / fashion-archive item — one screen: year and type, title, lead and text on the left;
 * a horizontal strip of photographs on the right with a counter and ← →. Related works below.
 * Shown fields are only those that are filled in.
 *
 * @var DefaultPage $page
 */

$type = null;
foreach (['project_type', 'archive_kind'] as $field) {
	$value = $page->template->hasField($field) ? $page->get($field) : null;
	if ($value instanceof Page && $value->id) { $type = (string) $value->title; break; }
}
$year = $page->get('year') ? (string) $page->get('year') : '';
$facts = [];
foreach (['location' => 'location', 'role' => 'role'] as $field => $label) {
	$value = $page->template->hasField($field) ? trim((string) $page->get($field)) : '';
	if ($value !== '') $facts[Ui::t($label)] = $value;
}
if ($page->template->hasField('client') && $page->get('client_public')) {
	$client = trim((string) $page->get('client'));
	if ($client !== '') $facts[Ui::t('client')] = $client;
}
$summary = trim((string) $page->get('summary'));
$credits = $page->template->hasField('credits') ? trim((string) $page->get('credits')) : '';
$works = $page->template->hasField('works') ? View::available($page->get('works')) : new PageArray();
$partners = $page->template->hasField('organizations_ref') ? $page->get('organizations_ref') : new PageArray();
$images = Media::visible($page, 'images');
$count = count($images);
$video = View::video($page, 'video', 'video_poster', '', '', !$count);
$items = $count + ($video !== '' ? 1 : 0);
?>
<article class="entry screen">
	<section class="entry__info">
		<nav class="crumbs caps" aria-label="breadcrumbs"><a href="<?= $page->parent->url ?>"><?= Ui::e((string) $page->parent->title) ?></a></nav>
<?php if ($year !== '' || $type): ?>
		<p class="caps"><?= $year !== '' ? '<span class="chip">' . Ui::e($year) . '</span>' : '' ?><?= $year !== '' && $type ? ' · ' : '' ?><?= Ui::e((string) $type) ?></p>
<?php endif; ?>
		<h1 class="entry__title"><?= Ui::e((string) $page->title) ?></h1>
<?php if ($summary !== ''): ?>
		<p class="entry__lead caps"><?= Ui::e($summary) ?></p>
<?php endif; ?>
		<?= View::specs($facts) ?>
		<div class="entry__text"><?= View::body($page) ?></div>
<?php if ($credits !== '' || $partners->count()): ?>
		<div class="entry__more caps">
<?php if ($credits !== ''): ?>
			<p><?= nl2br(Ui::e($credits)) ?></p>
<?php endif; ?>
<?php if ($partners->count()): ?>
			<div><h2 class="entry__subtitle"><?= Ui::e(Ui::t('partners')) ?></h2><?= View::organizations($partners) ?></div>
<?php endif; ?>
		</div>
<?php endif; ?>
	</section>
<?php if ($items): ?>
	<section class="strip" tabindex="0" aria-label="<?= Ui::e(Ui::t('photosOf')) ?>" data-strip>
		<?= $video ?>
<?php foreach ($images as $i => $image): ?>
		<figure style="--ratio:<?= round($image->width / max(1, $image->height), 5) ?>">
			<?= Media::picture($image, '(min-width: 1024px) 40vw, 90vw', ['context' => $page, 'priority' => $i < 2 && $video === '']) ?>
		</figure>
<?php endforeach; ?>
	</section>
<?php if ($items > 1): ?>
	<div class="strip-nav caps is-idle" data-strip-nav>
		<span><span data-strip-index>01</span> / <?= sprintf('%02d', $items) ?></span>
		<span class="bar" aria-hidden="true"><i data-strip-bar style="--progress:<?= round(100 / $items, 2) ?>%"></i></span>
		<span class="arrows">
			<button type="button" data-strip-prev aria-label="<?= Ui::e(Ui::t('previous')) ?>">←</button>
			<button type="button" data-strip-next aria-label="<?= Ui::e(Ui::t('next')) ?>">→</button>
		</span>
	</div>
<?php endif; ?>
<?php endif; ?>
</article>
<?php if ($works->count()): ?>
<section class="section wrap" aria-labelledby="entry-works">
	<h2 class="section__title" id="entry-works"><?= Ui::e(Ui::t('relatedWorks')) ?></h2>
	<?= View::tiles($works, 0, 0, false) ?>
</section>
<?php endif; ?>
