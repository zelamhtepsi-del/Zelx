<?php namespace ProcessWire;

/**
 * Shared configuration (committed). Secrets and per-environment values live in
 * site/config-local.php, which is not in git — see site/config-local.example.php.
 */

if (!defined('PROCESSWIRE')) die();

// Output strategy: _init.php → template file (sets $content) → _main.php (layout).
$config->useFunctionsAPI = false;
$config->usePageClasses = true;
$config->useMarkupRegions = false;
$config->prependTemplateFile = '_init.php';
$config->appendTemplateFile = '_main.php';
$config->templateCompile = false;

$config->dbCharset = 'utf8mb4';
$config->dbEngine = 'InnoDB';
$config->chmodDir = '0755';
$config->chmodFile = '0644';
$config->timezone = 'Europe/Moscow';

$config->defaultAdminTheme = 'AdminThemeUikit';
$config->AdminThemeUikit('themeName', 'default');

// Image variations: high quality, no upscaling, EXIF orientation applied.
// Web copies are generated from the uploaded master, never from originals.
$config->imageSizerOptions = array_merge($config->imageSizerOptions, [
	'upscaling' => false,
	'cropping' => false,
	'autoRotation' => true,
	'interlace' => true,
	'sharpening' => 'soft',
	'quality' => 86,
	'webpAdd' => false, // WebP siblings are created explicitly by Media::prepare() for site variants only
]);
$config->webpOptions = array_merge($config->webpOptions, [
	'quality' => 82,
	'useSrcUrlOnSize' => false, // always serve WebP in <source>, JPEG stays in <img src>
]);

// Site-specific settings. Hosts and environment are set in config-local.php.
$config->site = [
	// language name => host. The default ProcessWire language is Russian.
	'hosts' => ['default' => 'asiyabareeva.ru', 'en' => 'asiyabareeva.com'],
	'scheme' => 'https',
	// Host that serves the admin; the other host redirects admin requests here.
	'adminLanguage' => 'default',
	// 'production' is indexable; 'staging' and 'local' send noindex and disallow robots.
	'env' => 'production',
	// Responsive widths generated for every image (px).
	'imageWidths' => [480, 800, 1200, 1600, 2400],
	// Extra large width used only by the zoom view on work pages.
	'imageZoomWidth' => 3200,
	// Catalog page size.
	'perPage' => 30,
	// Suggestions for "Автор фото" in the Inbox, in addition to names already used on the site.
	// Taken from the owner's Yandex Disk folder names, with the owner's approval (December 2026).
	'photoCredits' => ['Джамиля Ферзиева', 'Магият Гамзаева', 'Мохма', 'Полина'],
];

// Visitors get no session cookie: pages stay cacheable and eligible for the back/forward cache.
// Sessions start only for the admin or for someone who already has a session (a logged-in editor).
$config->sessionAllow = static function (Session $session) use ($config): bool {
	if ($session->hasCookie()) return true;
	$admin = $config->adminUrlPath ?? '';
	return $admin !== '' && str_starts_with($config->requestPath(), $admin);
};

$local = __DIR__ . '/config-local.php';
if (is_file($local)) {
	require $local;
} else {
	die('Missing site/config-local.php — copy site/config-local.example.php and fill it in.');
}
