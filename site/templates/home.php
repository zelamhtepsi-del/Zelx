<?php namespace ProcessWire;

/**
 * Home: cover photograph (or video), the artist's name and short bio, selected works (ceramics and
 * collectible design first), projects, fashion archive, and at the bottom press and professional
 * relations grouped by kind. Every block appears only when it has published content in this language.
 *
 * @var DefaultPage $page
 * @var Pages $pages
 */

$hero = View::hero($page);
$works = View::available($page->get('featured_works'));
if (!$works->count()) $works = $pages->find(ArtworkPage::catalogSelector() . ', limit=5');
$projects = View::available($page->get('featured_projects'));
$archive = View::available($page->get('featured_archive'));
$ceramics = $pages->get('/ceramics/');
$about = $pages->get('/about/');
$pressPage = $pages->get('/press/');
$summary = trim((string) $page->get('summary'));
$relations = View::organizationGroups($pages->find('template=organization, featured=1, sort=sort'));
$more = static fn(Page $target, string $label = ''): string => $target->id && Locale::isAvailable($target, Locale::current())
	? '<a class="section__more" href="' . Ui::e($target->url) . '">' . Ui::e($label !== '' ? $label : Ui::t('viewAll')) . '</a>' : '';
?>
<?php if ($hero): ?>
<section class="hero wrap"><?= $hero ?></section>
<?php endif; ?>

<section class="intro wrap">
	<h1 class="intro__name"><?= Ui::e(Ui::t('artistName')) ?></h1>
	<div class="intro__text">
		<p class="intro__role"><?= Ui::e(Ui::t('siteRole')) ?></p>
<?php if ($summary !== ''): ?>
		<p class="intro__summary"><?= nl2br(Ui::e($summary)) ?></p>
<?php endif; ?>
		<?= $more($about, Ui::t('aboutMore')) ?>
	</div>
</section>

<?php if ($works->count()): ?>
<section class="section wrap" aria-labelledby="home-works">
	<header class="section__head">
		<h2 class="section__title" id="home-works"><?= Ui::e(Ui::t('featuredWorks')) ?></h2>
		<?= $more($ceramics) ?>
	</header>
	<?= View::features($works, 'works', $hero ? 0 : 2) ?>
</section>
<?php endif; ?>

<?php if ($projects->count()): ?>
<section class="section wrap" aria-labelledby="home-projects">
	<header class="section__head">
		<h2 class="section__title" id="home-projects"><?= Ui::e(Ui::t('featuredProjects')) ?></h2>
		<?= $more($pages->get('/projects/')) ?>
	</header>
	<?= View::features($projects, 'projects') ?>
</section>
<?php endif; ?>

<?php if ($archive->count()): ?>
<section class="section wrap" aria-labelledby="home-archive">
	<header class="section__head">
		<h2 class="section__title" id="home-archive"><?= Ui::e(Ui::t('featuredArchive')) ?></h2>
		<?= $more($pages->get('/archive/')) ?>
	</header>
	<?= View::cards($archive) ?>
</section>
<?php endif; ?>

<?php if ($relations !== ''): ?>
<section class="section wrap" aria-labelledby="home-relations">
	<header class="section__head">
		<h2 class="section__title" id="home-relations"><?= Ui::e(Ui::t('pressAndRelations')) ?></h2>
		<?= $more($pressPage, Ui::t('allPress')) ?>
	</header>
	<?= $relations ?>
</section>
<?php endif; ?>
