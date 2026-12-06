<?php namespace ProcessWire;

/**
 * Home: hero video, selected works, projects, fashion archive, short bio, press and collaborations.
 * Every block appears only when it has published content in the current language.
 *
 * @var DefaultPage $page
 * @var Pages $pages
 */

$hero = View::video($page, 'video', 'video_poster', 'video_mobile', 'video_poster_mobile', true);

$works = View::available($page->get('featured_works'));
if (!$works->count()) $works = $pages->find(ArtworkPage::catalogSelector() . ', limit=8');
$projects = View::available($page->get('featured_projects'));
$archive = View::available($page->get('featured_archive'));
$ceramics = $pages->get('/ceramics/');
$about = $pages->get('/about/');
$summary = trim((string) $page->get('summary'));
$orgSelector = 'template=organization, featured=1, sort=sort';
$pressPage = $pages->get('/press/');
$press = $pages->find("$orgSelector, is_press=1");
$collaborations = $pages->find("$orgSelector, is_collaboration=1");
?>
<h1 class="visually-hidden"><?= Ui::e(Ui::t('artistName')) ?></h1>
<?php if ($hero): ?>
<section class="home-hero"><?= $hero ?></section>
<?php endif; ?>

<?php if ($works->count()): ?>
<section class="section wrap" aria-labelledby="home-works">
	<header class="section__head">
		<h2 class="section__title" id="home-works"><?= Ui::e(Ui::t('featuredWorks')) ?></h2>
<?php if (Locale::isAvailable($ceramics, Locale::current())): ?>
		<a class="section__more" href="<?= $ceramics->url ?>"><?= Ui::e(Ui::t('viewAll')) ?></a>
<?php endif; ?>
	</header>
	<?= View::cards($works, $hero ? 0 : 4) ?>
</section>
<?php endif; ?>

<?php if ($projects->count()): ?>
<section class="section wrap" aria-labelledby="home-projects">
	<header class="section__head">
		<h2 class="section__title" id="home-projects"><?= Ui::e(Ui::t('featuredProjects')) ?></h2>
		<a class="section__more" href="<?= $pages->get('/projects/')->url ?>"><?= Ui::e(Ui::t('viewAll')) ?></a>
	</header>
	<?= View::cards($projects) ?>
</section>
<?php endif; ?>

<?php if ($archive->count()): ?>
<section class="section wrap" aria-labelledby="home-archive">
	<header class="section__head">
		<h2 class="section__title" id="home-archive"><?= Ui::e(Ui::t('featuredArchive')) ?></h2>
		<a class="section__more" href="<?= $pages->get('/archive/')->url ?>"><?= Ui::e(Ui::t('viewAll')) ?></a>
	</header>
	<?= View::cards($archive) ?>
</section>
<?php endif; ?>

<?php if ($summary !== ''): ?>
<section class="section wrap home-about" aria-labelledby="home-about">
	<h2 class="section__title" id="home-about"><?= Ui::e(Ui::t('about')) ?></h2>
	<p class="home-about__text"><?= nl2br(Ui::e($summary)) ?></p>
<?php if (Locale::isAvailable($about, Locale::current())): ?>
	<a class="section__more" href="<?= $about->url ?>"><?= Ui::e((string) $about->title) ?></a>
<?php endif; ?>
</section>
<?php endif; ?>

<?php foreach (['selectedPress' => $press, 'selectedCollaborations' => $collaborations] as $key => $items): if (!$items->count()) continue; ?>
<section class="section wrap" aria-labelledby="home-<?= $key ?>">
	<header class="section__head">
		<h2 class="section__title" id="home-<?= $key ?>"><?= Ui::e(Ui::t($key)) ?></h2>
<?php if ($key === 'selectedPress' && $pressPage->id && Locale::isAvailable($pressPage, Locale::current())): ?>
		<a class="section__more" href="<?= $pressPage->url ?>"><?= Ui::e(Ui::t('viewAll')) ?></a>
<?php endif; ?>
	</header>
	<?= View::organizations($items) ?>
</section>
<?php endforeach; ?>
