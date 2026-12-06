<?php namespace ProcessWire;

/**
 * About the artist, one screen: the portrait in a frame; name, lead, text and her quote;
 * then two columns — facts and selected projects; exhibitions & collaborations, press, contact.
 * Every block comes from the admin (facts, quote, organisations, projects) and appears only when filled.
 *
 * @var AboutPage $page
 * @var Pages $pages
 */

$language = Locale::current();
$portrait = $page->primaryImage();
$summary = trim((string) $page->get('summary'));
$quote = trim((string) $page->get('quote'));
$quoteSource = trim((string) $page->get('quote_source'));

// Facts: one per line, "Label: value".
$facts = [];
foreach (preg_split('/\R/u', (string) $page->get('facts')) ?: [] as $line) {
	[$label, $value] = array_pad(array_map('trim', explode(':', $line, 2)), 2, '');
	if ($label !== '' && $value !== '') $facts[$label] = $value;
}

$projects = View::available($pages->get('/projects/')->children('template=project, limit=4'));
// Relation options: 1 press, 2 collaboration, 3 gallery/showroom, 4 event/exhibition.
$relations = $pages->find('template=organization, relation=4|2|3, sort=sort');
$press = $pages->find('template=organization, relation=1, featured=1, sort=sort, limit=6');
$pressPage = $pages->get('/press/');
$contact = $pages->get('/contact/');
$row = static fn(string $title, string $sub = '', string $aside = '', string $url = ''): string =>
	'<li><span>' . ($url !== '' ? '<a href="' . Ui::e($url) . '">' . Ui::e($title) . '</a>' : Ui::e($title)) . '</span>'
	. ($aside !== '' ? '<span class="rows__aside">' . Ui::e($aside) . '</span>' : '')
	. ($sub !== '' ? '<span class="rows__sub">' . Ui::e($sub) . '</span>' : '') . '</li>';
?>
<article class="about screen">
<?php if ($portrait): $credit = trim((string) $portrait->get('credit')); ?>
	<figure class="about__portrait">
		<div class="fr fr--fill" style="--ratio:<?= round($portrait->width / max(1, $portrait->height), 5) ?>">
			<?= Media::picture($portrait, '(min-width: 1024px) 25vw, 100vw', ['context' => $page, 'priority' => true]) ?>
		</div>
<?php if ($credit !== ''): ?>
		<figcaption class="about__credit caps"><?= Ui::e(Ui::t('photo') . ': ' . $credit) ?></figcaption>
<?php endif; ?>
	</figure>
<?php endif; ?>
	<div class="about__main">
		<p class="about__label"><?= Ui::e((string) $page->title) ?></p>
		<h1 class="about__name"><?= Ui::e(Ui::t('artistName')) ?></h1>
<?php if ($summary !== ''): ?>
		<p class="about__lead"><?= Ui::e($summary) ?></p>
<?php endif; ?>
		<?= View::body($page) ?>
<?php if ($quote !== ''): ?>
		<blockquote class="about__quote">
			<p><?= Ui::e(Ui::t('quoteOpen') . $quote . Ui::t('quoteClose')) ?></p>
<?php if ($quoteSource !== ''): ?>
			<footer class="caps"><?= Ui::e($quoteSource) ?></footer>
<?php endif; ?>
		</blockquote>
<?php endif; ?>
	</div>
	<div class="about__col about__col--facts">
<?php if ($facts): ?>
		<section><h2><?= Ui::e(Ui::t('facts')) ?></h2><?= View::specs($facts) ?></section>
<?php endif; ?>
<?php if ($projects->count()): ?>
		<section><h2><?= Ui::e(Ui::t('selectedProjectsShort')) ?></h2>
			<ul class="rows" role="list">
<?php foreach ($projects as $project): $type = $project->get('project_type'); ?>
				<?= $row((string) $project->title, trim((string) $project->get('summary')), $project->get('year') ? (string) $project->get('year') : ($type instanceof Page && $type->id ? (string) $type->title : ''), $project->url) ?>
<?php endforeach; ?>
			</ul>
		</section>
<?php endif; ?>
	</div>
	<div class="about__col about__col--rel">
<?php if ($relations->count()): ?>
		<section><h2><?= Ui::e(Ui::t('exhibitionsCollaborations')) ?></h2>
			<ul class="rows" role="list">
<?php foreach ($relations as $org): $link = $org->get('link_page'); ?>
				<?= $row((string) $org->title, '', '', $link instanceof Page && $link->id && Locale::isAvailable($link, $language) ? $link->url : '') ?>
<?php endforeach; ?>
			</ul>
		</section>
<?php endif; ?>
<?php if ($press->count()): ?>
		<section><h2><?= Ui::e((string) $pressPage->title) ?></h2>
			<?= View::organizations($press) ?>
<?php if (Locale::isAvailable($pressPage, $language)): ?>
			<p class="caps about__more"><a class="link" href="<?= $pressPage->url ?>"><?= Ui::e(Ui::t('allPress')) ?></a></p>
<?php endif; ?>
		</section>
<?php endif; ?>
<?php if ($contact->id && Locale::isAvailable($contact, $language)): ?>
		<section class="about__contact"><h2><?= Ui::e((string) $contact->title) ?></h2>
			<p><?= Ui::e(Ui::t('contactLead')) ?></p>
			<a class="link caps" href="<?= $contact->url ?>"><?= Ui::e(Ui::t('contactStudio')) ?></a>
		</section>
<?php endif; ?>
	</div>
</article>
