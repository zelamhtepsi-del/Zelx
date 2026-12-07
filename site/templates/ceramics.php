<?php namespace ProcessWire;

/**
 * A catalogue section (Ceramics, Paintings: all its works) and, via category.php, one category — one screen:
 * filters with counts, a 6 × 2 grid of works, pages with a progress bar.
 * Category links are real URLs; site.js swaps only the #catalog region without reloading.
 *
 * @var CeramicsPage|CategoryPage $page
 * @var Pages $pages
 * @var int $pageNum
 */

$perPage = 12;
$ceramics = $page->template->name === 'category' ? $page->parent : $page;
$items = $page->items($perPage);
if ($pageNum > 1 && !$items->count()) throw new Wire404Exception();
$intro = trim((string) $page->get('summary'));
$collections = $pages->get('/ceramics/collections/');
$filter = static function (Page $target, string $label, int $count) use ($page): string {
	return '<li><a href="' . $target->url . '" data-catalog-link' . ($page->id === $target->id ? ' aria-current="page"' : '') . '>'
		. Ui::e($label) . ($count ? '<sup>' . $count . '</sup>' : '') . '</a></li>';
};
?>
<div class="catalog-page screen screen--fixed">
	<div class="filters">
		<h1 class="caps" data-catalog-title><?= Ui::e((string) $ceramics->title) ?></h1>
		<nav aria-label="<?= Ui::e(Ui::t('categories')) ?>" data-catalog-nav>
			<ul role="list">
				<?= $filter($ceramics, Ui::t('allWorks'), $pages->count(ArtworkPage::catalogSelector($ceramics))) ?>
<?php foreach ($ceramics->publicCategories() as $category): ?>
				<?= $filter($category, (string) $category->title, $pages->count(ArtworkPage::catalogSelector($category))) ?>
<?php endforeach; ?>
<?php if ($collections->parent->id === $ceramics->id && Locale::isAvailable($collections, Locale::current())): ?>
				<li><a href="<?= $collections->url ?>"><?= Ui::e((string) $collections->title) ?></a></li>
<?php endif; ?>
			</ul>
		</nav>
	</div>
	<section id="catalog" class="catalog" aria-live="polite" data-catalog data-title="<?= Ui::e($page->seoTitle()) ?>">
<?php if ($intro !== '' && $pageNum < 2): ?>
		<p class="catalog__intro"><?= Ui::e($intro) ?></p>
<?php endif; ?>
<?php if ($items->count()): ?>
		<?= View::tiles($items, 6, $items->getStart()) ?>
		<?= View::pager($items, $page) ?>
<?php else: ?>
		<p class="empty"><?= Ui::e(Ui::t('noWorks')) ?></p>
<?php endif; ?>
	</section>
</div>
