<?php namespace ProcessWire;

/**
 * Ceramics catalogue (all works) and, via category.php, one category.
 * Category links are real URLs; site.js swaps only the #catalog region without reloading.
 *
 * @var CeramicsPage|CategoryPage $page
 * @var Pages $pages
 * @var int $pageNum
 */

$ceramics = $page->template->name === 'category' ? $page->parent : $page;
$items = $page->items((int) $config->site['perPage']);
if ($pageNum > 1 && !$items->count()) throw new Wire404Exception();
$intro = trim((string) $page->get('summary'));
$collections = $pages->get('/ceramics/collections/');
?>
<div class="wrap catalog-page">
	<header class="page-head">
		<h1 class="page-head__title" data-catalog-title><?= Ui::e((string) $page->title) ?></h1>
	</header>
	<nav class="catalog-nav" aria-label="<?= Ui::e(Ui::t('categories')) ?>" data-catalog-nav>
		<ul role="list">
			<li><a href="<?= $ceramics->url ?>" data-catalog-link<?= $page->id === $ceramics->id ? ' aria-current="page"' : '' ?>><?= Ui::e(Ui::t('allWorks')) ?></a></li>
<?php foreach ($ceramics->publicCategories() as $category): ?>
			<li><a href="<?= $category->url ?>" data-catalog-link<?= $page->id === $category->id ? ' aria-current="page"' : '' ?>><?= Ui::e((string) $category->title) ?></a></li>
<?php endforeach; ?>
<?php if (Locale::isAvailable($collections, Locale::current())): ?>
			<li class="catalog-nav__aside"><a href="<?= $collections->url ?>"><?= Ui::e((string) $collections->title) ?></a></li>
<?php endif; ?>
		</ul>
	</nav>
	<section id="catalog" class="catalog" aria-live="polite" data-catalog data-title="<?= Ui::e($page->seoTitle()) ?>">
<?php if ($intro !== ''): ?>
		<p class="catalog__intro"><?= Ui::e($intro) ?></p>
<?php endif; ?>
		<p class="catalog__count"><?= Ui::e(Ui::t('worksCount', $items->getTotal())) ?></p>
<?php if ($items->count()): ?>
		<?= View::cards($items, 4) ?>
		<?= View::pagination($items, $page) ?>
<?php else: ?>
		<p><?= Ui::e(Ui::t('noWorks')) ?></p>
<?php endif; ?>
	</section>
</div>
