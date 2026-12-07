<?php namespace ProcessWire;

/**
 * Home, one screen: the sections as large capitals with their counts and a short bio on the left;
 * a framed slideshow of selected works on the right (without JS the first work is shown).
 *
 * @var DefaultPage $page
 * @var Pages $pages
 */

$works = View::available($page->get('featured_works'));
if (!$works->count()) $works = $pages->find(ArtworkPage::catalogSelector() . ', limit=5');
$summary = trim((string) $page->get('summary'));
$language = Locale::current();
$contact = $pages->get('/contact/');
$press = $pages->get('/press/');

// Counts next to sections that hold a list (works, projects, archive items).
$counts = [
	'/ceramics/' => $pages->count(ArtworkPage::catalogSelector($pages->get('/ceramics/'))),
	'/paintings/' => $pages->count(ArtworkPage::catalogSelector($pages->get('/paintings/'))),
	'/furniture/' => $pages->count(ArtworkPage::catalogSelector($pages->get('/furniture/'))),
	'/projects/' => View::available($pages->get('/projects/')->children('template=project'))->count(),
	'/archive/' => View::available($pages->get('/archive/')->children())->count(),
];

$slides = [];
foreach ($works as $work) {
	$image = $work instanceof DefaultPage ? $work->primaryImage() : null;
	if (!$image) continue;
	$project = $work instanceof ArtworkPage ? View::available($work->projects())->first() : null;
	$slides[] = ['page' => $work, 'image' => $image, 'project' => $project ? (string) $project->title : ''];
}
$total = count($slides);
?>
<div class="home screen screen--fixed">
	<section class="home__menu">
		<h1 class="visually-hidden"><?= Ui::e(Ui::t('artistName')) ?></h1>
		<ul class="bigmenu" role="list">
<?php foreach (View::sections(['/ceramics/', '/paintings/', '/furniture/', '/projects/', '/archive/', '/about/']) as $section): $count = $counts[$section->path] ?? 0; ?>
			<li><a href="<?= $section->url ?>"><span class="bigmenu__name"><?= Ui::e((string) $section->title) ?></span><?= $count ? '<sup>' . $count . '</sup>' : '' ?></a></li>
<?php endforeach; ?>
		</ul>
		<div>
<?php if ($summary !== ''): ?>
			<p class="home__summary"><?= nl2br(Ui::e($summary)) ?></p>
<?php endif; ?>
			<p class="home__links caps">
<?php if ($contact->id && Locale::isAvailable($contact, $language)): ?>
				<a href="<?= $contact->url ?>"><?= Ui::e(Ui::t('contactStudio')) ?></a>
<?php endif; ?>
<?php if ($press->id && Locale::isAvailable($press, $language)): ?>
				<a href="<?= $press->url ?>"><?= Ui::e((string) $press->title) ?></a>
<?php endif; ?>
<?php if (($commission = View::commissionUrl()) !== ''): ?>
				<a class="home__quiet" href="<?= Ui::e($commission) ?>"><?= Ui::e(Ui::t('commission')) ?></a>
<?php endif; ?>
			</p>
		</div>
	</section>
<?php if ($total): ?>
	<section class="slides" aria-roledescription="carousel" aria-label="<?= Ui::e(Ui::t('featuredWorks')) ?>" data-slides>
		<div class="slides__frame fr fr--fill">
<?php foreach ($slides as $i => $slide): ?>
			<a class="slide<?= $i === 0 ? ' is-on' : '' ?>" href="<?= Ui::e($slide['page']->url) ?>" data-slide data-title="<?= Ui::e((string) $slide['page']->title) ?>" data-project="<?= Ui::e($slide['project']) ?>"<?= $i ? ' tabindex="-1" aria-hidden="true"' : '' ?>>
				<?= Media::picture($slide['image'], '(min-width: 1024px) 64vw, 100vw', ['context' => $slide['page'], 'alt' => Media::alt($slide['image'], $slide['page']), 'priority' => $i === 0, 'lazy' => $i > 0]) ?>
			</a>
<?php endforeach; ?>
		</div>
		<div class="slides__caption caps">
			<span class="slides__title" data-slide-caption><?= Ui::e((string) $slides[0]['page']->title) ?><?= $slides[0]['project'] !== '' ? ' <span>· ' . Ui::e($slides[0]['project']) . '</span>' : '' ?></span>
<?php if ($total > 1): ?>
			<span aria-live="polite"><b class="dot" data-slide-index>01</b> / <?= sprintf('%02d', $total) ?></span>
			<span class="slides__dots" aria-hidden="true" data-slide-dots><i class="is-on"></i><?= str_repeat('<i></i>', $total - 1) ?></span>
			<span class="slides__controls arrows is-idle" data-slide-controls>
				<button type="button" data-slide-prev aria-label="<?= Ui::e(Ui::t('previous')) ?>">←</button>
				<button type="button" data-slide-next aria-label="<?= Ui::e(Ui::t('next')) ?>">→</button>
			</span>
<?php endif; ?>
		</div>
	</section>
<?php endif; ?>
</div>
