<?php namespace ProcessWire;

/**
 * Fashion archive: collections, campaigns, lookbooks and editorials grouped by year, newest first
 * (items without a year come last). Until something is published the page says so and is not indexed.
 *
 * @var ArchivePage $page
 */

$items = $page->items();
$intro = trim((string) $page->get('summary'));
$years = [];
foreach ($items as $item) $years[(int) $item->get('year')][] = $item;
krsort($years);
if (isset($years[0])) { $undated = $years[0]; unset($years[0]); $years[0] = $undated; }
?>
<div class="wrap listing">
	<header class="page-head">
		<h1 class="page-head__title"><?= Ui::e((string) $page->title) ?></h1>
<?php if ($intro !== ''): ?>
		<p class="page-head__intro"><?= Ui::e($intro) ?></p>
<?php endif; ?>
	</header>
	<?= View::body($page) ?>
<?php if (!$years): ?>
	<p class="empty"><?= Ui::e(Ui::t('archiveEmpty')) ?></p>
<?php endif; ?>
<?php foreach ($years as $year => $group): $list = new PageArray(); $list->import($group); ?>
	<section class="year">
<?php if ($year): ?>
		<h2 class="year__title"><?= $year ?></h2>
<?php endif; ?>
		<?= View::tiles($list, $year === array_key_first($years) ? 4 : 0, 0, false) ?>
	</section>
<?php endforeach; ?>
</div>
