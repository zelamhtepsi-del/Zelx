<?php namespace ProcessWire;

/**
 * Shared layout: head metadata, header with navigation and language switch, footer.
 *
 * @var DefaultPage $page
 * @var Config $config
 * @var Language $language
 * @var int $pageNum
 * @var bool $noindex
 * @var string $bodyClass
 */

$content = ob_get_clean();
$assets = $config->urls->templates . 'assets/';
$assetPath = $config->paths->templates . 'assets/';
$version = static fn(string $file): string => $assets . $file . '?v=' . (is_file($assetPath . $file) ? filemtime($assetPath . $file) : 0);
$is404 = $page->id === (int) $config->http404PageID;
$section = View::sectionOf($page);
$settings = Ui::settings();
$code = Locale::code($language);
$home = $pages->get('/');
$primary = View::sections(['/ceramics/', '/paintings/', '/furniture/', '/projects/', '/archive/', '/about/']);
$aside = View::sections(['/press/', '/contact/']);
$footerSections = View::sections(['/about/', '/press/', '/contact/']);
$email = trim((string) $settings->get('email'));
$sameAs = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $settings->get('same_as')) ?: [])));
// Instagram (from «Официальные профили»): an icon in the header, «@handle» in the footer.
$instagram = current(array_filter($sameAs, static fn(string $url): bool => (bool) preg_match('~//(www\.)?instagram\.com/~i', $url))) ?: '';
$instagramHandle = $instagram !== '' ? '@' . trim((string) parse_url($instagram, PHP_URL_PATH), '/') : '';
$instagramNote = $instagram !== '' ? Ui::t('instagramNote') : '';
$instagramMark = $instagramNote !== '' ? '*' : '';
// Each domain gets its own analytics: .ru — Yandex Metrika, .com — Google Analytics.
$metrikaId = $language->isDefault() ? preg_replace('/\D/', '', (string) $settings->get('metrika_id')) : '';
$gaId = $language->isDefault() ? '' : preg_replace('/[^A-Z0-9-]/', '', strtoupper((string) $settings->get('ga_id')));
$analytics = Seo::indexable() && !$is404 && ($metrikaId !== '' || $gaId !== '');
?><!DOCTYPE html>
<html lang="<?= $code ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<script>(function (d) { d.classList.add('js'); try { if (!sessionStorage.getItem('intro')) { sessionStorage.setItem('intro', '1'); d.classList.add('is-loading'); } } catch (e) {} })(document.documentElement)</script>
<?= $is404
	? '<title>' . Ui::e(Ui::t('notFoundTitle') . ' — ' . Ui::t('artistName')) . "</title>\n<meta name=\"robots\" content=\"noindex\">"
	: Seo::head($page, max(1, $pageNum), $noindex) ?>

<?php // Both scripts appear on every page (RU/EN switch, names of publications): preload both, so no text reflows. ?>
<link rel="preload" href="<?= $assets ?>fonts/fira-latin-300.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= $assets ?>fonts/fira-latin-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= $assets ?>fonts/fira-cyrillic-300.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= $assets ?>fonts/fira-cyrillic-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= $version('css/site.css') ?>">
<meta name="theme-color" content="#FBFBFF">
<link rel="icon" href="<?= $version('icons/favicon.ico') ?>" sizes="48x48">
<link rel="icon" href="<?= $version('icons/favicon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= $version('icons/apple-touch-icon.png') ?>">
<link rel="manifest" href="<?= $assets ?>icons/site.webmanifest">
<?= $is404 ? '' : Seo::jsonLd($page) ?>

<script src="<?= $version('js/site.js') ?>" defer></script>
</head>
<body class="<?= Ui::e($bodyClass) ?>">
<?php // Loading screen, once per visit (see the head script and .loader in site.css). ?>
<div class="loader" aria-hidden="true" data-loader><?= View::logo(false) ?></div>
<a class="skip" href="#main"><?= Ui::e(Ui::t('skipToContent')) ?></a>
<header class="site-header" data-header>
	<div class="site-header__inner">
		<nav class="site-nav" id="site-nav" aria-label="<?= Ui::e(Ui::t('mainNav')) ?>" data-menu>
			<ul class="site-nav__list" role="list">
				<?= View::sectionLinks($primary, $section, 'site-nav__link') ?>
			</ul>
			<ul class="site-nav__list site-nav__list--aside" role="list">
				<?= View::sectionLinks($aside, $section, 'site-nav__link') ?>
<?php if ($instagram !== ''): ?>
				<li><a class="site-nav__link ig" href="<?= Ui::e($instagram) ?>" rel="me noopener" target="_blank" aria-label="<?= Ui::e(Ui::t('instagram', $instagramHandle)) ?>"><svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><rect x="2.5" y="2.5" width="19" height="19" rx="5.5" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="12" cy="12" r="4.4" fill="none" stroke="currentColor" stroke-width="1.4"/><circle cx="17.6" cy="6.4" r="1.1" fill="currentColor"/></svg><span class="ig__name"><?= Ui::e($instagramHandle) ?></span></a><?= $instagramMark ?></li>
<?php endif; ?>
				<li><?= View::languageLink($page, 'site-nav__link lang') ?></li>
			</ul>
		</nav>
		<a class="logo" href="<?= $home->url ?>"<?= $page->id === 1 ? ' aria-current="page"' : '' ?>><?= View::logo() ?></a>
		<button class="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-menu-toggle><?= Ui::e(Ui::t('menu')) ?></button>
	</div>
</header>
<main id="main" class="site-main" tabindex="-1">
<?= $content ?>
</main>
<footer class="site-footer">
	<p class="site-footer__legal"><?= Ui::e(Ui::t('copyrightShort', Ui::t('artistName'))) ?>
<?php $privacy = $pages->get('/privacy/'); if ($privacy->id && Locale::isAvailable($privacy, $language)): ?>
		<a href="<?= $privacy->url ?>"><?= Ui::e(Ui::t('privacy')) ?></a>
<?php endif; ?>
<?php if ($instagramNote !== ''): ?>
		<span class="site-footer__note"><?= Ui::e($instagramNote) ?></span>
<?php endif; ?>
	</p>
	<ul class="site-footer__links" role="list">
<?php if ($email !== ''): ?>
		<li><a href="mailto:<?= Ui::e($email) ?>"><?= Ui::e($email) ?></a></li>
<?php endif; ?>
<?php foreach ($sameAs as $url): $host = preg_replace('/^www\./', '', (string) parse_url($url, PHP_URL_HOST)); ?>
		<li><a href="<?= Ui::e($url) ?>" rel="me"><?= Ui::e($url === $instagram ? 'Instagram ' . $instagramHandle : preg_replace('/\.(com|ru|org|net)$/', '', $host ?: $url)) ?></a><?= $url === $instagram ? $instagramMark : '' ?></li>
<?php endforeach; ?>
		<?= View::sectionLinks($footerSections, $section, '') ?>
		<li><?= View::languageLink($page) ?></li>
	</ul>
</footer>
<dialog class="zoom" data-zoom-dialog aria-label="<?= Ui::e(Ui::t('zoom')) ?>">
	<button class="zoom__close" type="button" data-zoom-close><?= Ui::e(Ui::t('close')) ?></button>
	<img class="zoom__image" alt="" data-zoom-image>
</dialog>
<?php if ($analytics): ?>
<script>
window.addEventListener('load', function () {
<?php if ($metrikaId !== ''): ?>
	(function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};m[i].l=1*new Date();k=e.createElement(t);a=e.getElementsByTagName(t)[0];k.async=1;k.src=r;a.parentNode.insertBefore(k,a)})(window,document,'script','https://mc.yandex.ru/metrika/tag.js','ym');
	ym(<?= (int) $metrikaId ?>, 'init', {webvisor: false, clickmap: false, trackLinks: true, accurateTrackBounce: true});
<?php endif; ?>
<?php if ($gaId !== ''): ?>
	var s = document.createElement('script'); s.async = true; s.src = 'https://www.googletagmanager.com/gtag/js?id=<?= $gaId ?>'; document.head.appendChild(s);
	window.dataLayer = window.dataLayer || []; window.gtag = function () { dataLayer.push(arguments); };
	gtag('js', new Date()); gtag('config', '<?= $gaId ?>');
<?php endif; ?>
});
</script>
<?php endif; ?>
</body>
</html>
