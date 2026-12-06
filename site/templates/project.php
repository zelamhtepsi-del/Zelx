<?php namespace ProcessWire;

/**
 * A project (interior, restaurant, exhibition, special project…) or, via collection.php,
 * a ceramic collection / fashion-archive item. Shown fields are those that are filled in.
 *
 * @var DefaultPage $page
 */

$facts = [];
foreach (['project_type' => 'category', 'archive_kind' => 'category'] as $field => $label) {
	$value = $page->template->hasField($field) ? $page->get($field) : null;
	if ($value instanceof Page && $value->id) $facts[Ui::t($label)] = (string) $value->title;
}
if ($page->get('year')) $facts[Ui::t('year')] = (string) $page->get('year');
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
?>
<article class="wrap entry">
	<header class="entry__head">
		<nav class="crumbs" aria-label="breadcrumbs"><a href="<?= $page->parent->url ?>"><?= Ui::e((string) $page->parent->title) ?></a></nav>
		<h1 class="entry__title"><?= Ui::e((string) $page->title) ?></h1>
		<div class="entry__aside">
<?php if ($summary !== ''): ?>
			<p class="entry__summary"><?= Ui::e($summary) ?></p>
<?php endif; ?>
			<?= View::facts($facts) ?>
		</div>
	</header>
	<?= View::video($page, 'video', 'video_poster', '', '', !$page->primaryImage()) ?>
	<?= View::gallery($page, false, 1) ?>
	<div class="entry__text">
		<?= View::body($page) ?>
<?php if ($credits !== ''): ?>
		<h2 class="entry__subtitle"><?= Ui::e(Ui::t('credits')) ?></h2>
		<p class="entry__credits"><?= nl2br(Ui::e($credits)) ?></p>
<?php endif; ?>
<?php if ($partners->count()): ?>
		<h2 class="entry__subtitle"><?= Ui::e(Ui::t('partners')) ?></h2>
		<?= View::organizations($partners) ?>
<?php endif; ?>
	</div>
</article>
<?php if ($works->count()): ?>
<section class="section wrap" aria-labelledby="entry-works">
	<h2 class="section__title" id="entry-works"><?= Ui::e(Ui::t('relatedWorks')) ?></h2>
	<?= View::cards($works) ?>
</section>
<?php endif; ?>
