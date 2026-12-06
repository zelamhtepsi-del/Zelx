<?php namespace ProcessWire;

/**
 * Press: publications, newest first. Each item links to the article or its PDF scan;
 * press items have no pages of their own.
 *
 * @var PressPage $page
 */

$items = $page->items();
$intro = trim((string) $page->get('summary'));
$dateFormat = Locale::current()->isDefault() ? 'd.m.Y' : 'j M Y';
?>
<div class="wrap listing">
	<header class="page-head">
		<h1 class="page-head__title"><?= Ui::e((string) $page->title) ?></h1>
<?php if ($intro !== ''): ?>
		<p class="page-head__intro"><?= Ui::e($intro) ?></p>
<?php endif; ?>
	</header>
	<ul class="press-list" role="list">
<?php foreach ($items as $item):
	$organization = $item->get('organization');
	$date = (int) $item->getUnformatted('pub_date');
	$url = trim((string) $item->get('link_url'));
	$urlEn = trim((string) $item->get('link_url_en'));
	if ($urlEn !== '' && !Locale::current()->isDefault()) $url = $urlEn;
	$pdf = Media::visible($item, 'file')[0] ?? null;
	$cover = $item->primaryImage();
	$summary = trim((string) $item->get('summary')); ?>
		<li class="press-item">
<?php if ($cover): ?>
			<div class="press-item__cover"><?= Media::picture($cover, '(min-width: 1024px) 15vw, 30vw', ['context' => $item]) ?></div>
<?php endif; ?>
			<div class="press-item__body">
				<p class="press-item__meta"><?= Ui::e(implode(' · ', array_filter([
					$organization instanceof Page && $organization->id ? (string) $organization->title : '',
					$date ? date($dateFormat, $date) : '',
				]))) ?></p>
				<h2 class="press-item__title"><?= Ui::e((string) $item->title) ?></h2>
<?php if ($summary !== ''): ?>
				<p><?= Ui::e($summary) ?></p>
<?php endif; ?>
				<p class="press-item__links">
<?php if ($url !== ''): ?>
					<a href="<?= Ui::e($url) ?>" rel="noopener"><?= Ui::e(Ui::t('readArticle')) ?></a>
<?php endif; ?>
<?php if ($pdf): ?>
					<a href="<?= Ui::e($pdf->url) ?>" type="application/pdf"><?= Ui::e(Ui::t('download')) ?></a>
<?php endif; ?>
				</p>
			</div>
		</li>
<?php endforeach; ?>
	</ul>
</div>
