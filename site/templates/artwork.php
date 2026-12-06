<?php namespace ProcessWire;

/**
 * One artwork: facts, photographs in their own proportions (zoom on click), description,
 * related projects and an e-mail enquiry link.
 *
 * @var ArtworkPage $page
 */

$facts = $page->facts();
$categories = $page->publicCategories();
if ($categories->count()) {
	$facts = [Ui::t('category') => $categories->implode(', ', 'title')] + $facts;
}
$collections = View::available($page->get('collections_ref'));
if ($collections->count()) $facts[Ui::t('collection')] = $collections->implode(', ', 'title');
$mailto = $page->mailtoInquiry();
$projects = View::available($page->projects());
$summary = trim((string) $page->get('summary'));
?>
<article class="wrap artwork">
	<div class="artwork__info">
		<nav class="crumbs" aria-label="breadcrumbs">
			<a href="<?= $pages->get('/ceramics/')->url ?>"><?= Ui::e((string) $pages->get('/ceramics/')->title) ?></a>
<?php if ($categories->count()): ?>
			<span aria-hidden="true">/</span> <a href="<?= $categories->first()->url ?>"><?= Ui::e((string) $categories->first()->title) ?></a>
<?php endif; ?>
		</nav>
		<h1 class="artwork__title"><?= Ui::e((string) $page->title) ?></h1>
<?php if ($summary !== ''): ?>
		<p class="artwork__summary"><?= Ui::e($summary) ?></p>
<?php endif; ?>
		<?= View::facts($facts) ?>
<?php if ($mailto !== ''): ?>
		<p><a class="button" href="<?= Ui::e($mailto) ?>"><?= Ui::e(Ui::t('inquire')) ?></a></p>
<?php endif; ?>
	</div>
	<div class="artwork__media">
		<?= View::gallery($page, true) ?>
		<?= View::video($page) ?>
	</div>
	<div class="artwork__text">
		<?= View::body($page) ?>
	</div>
</article>
<?php if ($projects->count()): ?>
<section class="section wrap" aria-labelledby="artwork-projects">
	<h2 class="section__title" id="artwork-projects"><?= Ui::e(Ui::t('relatedProjects')) ?></h2>
	<?= View::cards($projects) ?>
</section>
<?php endif; ?>
