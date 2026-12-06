<?php namespace ProcessWire;

/**
 * About the artist: portrait and biography (only facts entered by the editor).
 *
 * @var AboutPage $page
 */

$portrait = $page->primaryImage();
$summary = trim((string) $page->get('summary'));
?>
<article class="wrap about">
	<header class="page-head about__head">
		<h1 class="page-head__title"><?= Ui::e((string) $page->title) ?></h1>
	</header>
<?php if ($portrait): ?>
	<figure class="about__portrait"><?= Media::picture($portrait, '(min-width: 1024px) 40vw, 100vw', ['context' => $page, 'priority' => true]) ?></figure>
<?php endif; ?>
	<div class="about__text<?= $portrait ? '' : ' about__text--wide' ?>">
<?php if ($summary !== ''): ?>
		<p class="about__lead"><?= Ui::e($summary) ?></p>
<?php endif; ?>
		<?= View::body($page) ?>
	</div>
	<?= View::gallery($page, false, 0, 1) ?>
</article>
