<?php namespace ProcessWire;

/**
 * Listing of child pages as cards: projects, fashion archive, ceramic collections.
 *
 * @var ListingPage $page
 * @var int $pageNum
 */

$items = $page->items($page->template->allowPageNum ? (int) $config->site['perPage'] : 0);
if ($pageNum > 1 && !$items->count()) throw new Wire404Exception();
$intro = trim((string) $page->get('summary'));
?>
<div class="wrap listing">
	<header class="page-head">
		<h1 class="page-head__title"><?= Ui::e((string) $page->title) ?></h1>
<?php if ($intro !== ''): ?>
		<p class="page-head__intro"><?= Ui::e($intro) ?></p>
<?php endif; ?>
	</header>
	<?= $page->template->hasField('body') ? View::body($page) : '' ?>
	<?= View::tiles($items, 4, 0, false) ?>
	<?= View::pager($items, $page) ?>
</div>
