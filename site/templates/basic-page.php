<?php namespace ProcessWire;

/**
 * Text pages (privacy, copyright) and the 404 page.
 *
 * @var BasicPagePage $page
 * @var Config $config
 */

if ($page->id === (int) $config->http404PageID): ?>
<div class="wrap not-found">
	<h1 class="page-head__title"><?= Ui::e(Ui::t('notFoundTitle')) ?></h1>
	<p><?= Ui::e(Ui::t('notFoundText')) ?></p>
	<p><a href="<?= $pages->get('/')->url ?>"><?= Ui::e(Ui::t('toHome')) ?></a></p>
</div>
<?php return; endif; ?>
<article class="wrap text-page">
	<header class="page-head">
		<h1 class="page-head__title"><?= Ui::e((string) $page->title) ?></h1>
	</header>
	<?= View::body($page) ?>
</article>
