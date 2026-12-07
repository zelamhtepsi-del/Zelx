<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Head metadata, structured data, sitemap and robots — one place for all SEO rules.
 */
final class Seo
{
	/** Is this environment allowed to be indexed? Only production. */
	public static function indexable(): bool
	{
		return wire()->config->site['env'] === 'production';
	}

	/** <head> tags for a page: title, description, canonical, hreflang, Open Graph, verification. */
	public static function head(DefaultPage $page, int $pageNum = 1, bool $noindex = false): string
	{
		$language = Locale::current();
		$title = $page->seoTitle();
		if ($pageNum > 1) $title .= ' — ' . Ui::t('pageN', $pageNum);
		$description = $page->seoDescription();
		$canonical = Locale::absoluteUrl($page, $language, $pageNum);
		$settings = Ui::settings();

		$tags = ['<title>' . Ui::e($title) . '</title>'];
		if ($description !== '') $tags[] = '<meta name="description" content="' . Ui::e($description) . '">';
		if ($noindex || !self::indexable()) $tags[] = '<meta name="robots" content="noindex, follow">';
		$tags[] = '<link rel="canonical" href="' . Ui::e($canonical) . '">';

		$alternates = Locale::alternates($page, $pageNum);
		if (count($alternates) > 1) {
			foreach ($alternates as $code => $url) $tags[] = '<link rel="alternate" hreflang="' . $code . '" href="' . Ui::e($url) . '">';
			if (isset($alternates['en'])) $tags[] = '<link rel="alternate" hreflang="x-default" href="' . Ui::e($alternates['en']) . '">';
		}

		$tags[] = '<meta property="og:type" content="' . ($page->template->name === 'artwork' ? 'article' : 'website') . '">';
		$tags[] = '<meta property="og:site_name" content="' . Ui::e(Ui::t('artistName')) . '">';
		$tags[] = '<meta property="og:title" content="' . Ui::e($page->id === 1 ? Ui::t('artistName') : (string) $page->title) . '">';
		if ($description !== '') $tags[] = '<meta property="og:description" content="' . Ui::e($description) . '">';
		$tags[] = '<meta property="og:url" content="' . Ui::e($canonical) . '">';
		$tags[] = '<meta property="og:locale" content="' . Locale::ogLocale($language) . '">';
		$image = $page->shareImage();
		if ($image) {
			$variant = $image->width(min($image->width, 1200));
			$tags[] = '<meta property="og:image" content="' . Ui::e(Media::shareUrl($image, $language)) . '">';
			$tags[] = '<meta property="og:image:width" content="' . $variant->width . '">';
			$tags[] = '<meta property="og:image:height" content="' . $variant->height . '">';
			$tags[] = '<meta name="twitter:card" content="summary_large_image">';
		} else {
			// No photograph of its own: the framed logo (assets/icons/share.png, built by bin/build-icons.py).
			$share = rtrim(Locale::absoluteUrl(wire()->pages->get(1), $language), '/') . wire()->config->urls->templates . 'assets/icons/share.png';
			$tags[] = '<meta property="og:image" content="' . Ui::e($share) . '">';
			$tags[] = '<meta property="og:image:width" content="1200">';
			$tags[] = '<meta property="og:image:height" content="630">';
			$tags[] = '<meta name="twitter:card" content="summary_large_image">';
		}

		// Each domain gets its own tools: .ru — Yandex, .com — Google and Pinterest.
		$verification = $language->isDefault()
			? ['verify_yandex' => 'yandex-verification']
			: ['verify_google' => 'google-site-verification', 'verify_pinterest' => 'p:domain_verify'];
		foreach ($verification as $field => $name) {
			$value = trim((string) $settings->get($field));
			if ($value !== '' && $page->id === 1) $tags[] = '<meta name="' . $name . '" content="' . Ui::e($value) . '">';
		}
		return implode("\n", $tags);
	}

	/** Stable identifier of the artist across both domains. */
	public static function personId(): string
	{
		return wire()->config->site['scheme'] . '://' . Locale::hosts()['en'] . '/#person';
	}

	/** JSON-LD graph for the page. */
	public static function jsonLd(DefaultPage $page): string
	{
		$language = Locale::current();
		$home = Locale::absoluteUrl(wire()->pages->get('/'), $language);
		$person = ['@type' => 'Person', '@id' => self::personId(), 'name' => Ui::t('artistName'), 'alternateName' => [Ui::t('artistNameAlt'), 'Asia Bareeva'], 'url' => $home];
		$sameAs = array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) Ui::settings()->get('same_as')) ?: [])));
		if ($sameAs) $person['sameAs'] = $sameAs;

		$graph = [];
		if ($page->id === 1) {
			$graph[] = ['@type' => 'WebSite', '@id' => $home . '#website', 'url' => $home, 'name' => Ui::t('artistName'), 'inLanguage' => Locale::code($language), 'publisher' => ['@id' => self::personId()]];
			$person['jobTitle'] = Ui::t('siteRole');
			$graph[] = $person;
		} elseif ($page->template->name === 'about') {
			$person['description'] = $page->seoDescription();
			$image = $page->primaryImage();
			if ($image) $person['image'] = Media::largeUrl($image, $language);
			$graph[] = $person;
		} elseif ($page instanceof ArtworkPage) {
			$graph[] = $page->structuredData($language);
		} elseif (in_array($page->template->name, ['project', 'collection'], true)) {
			$item = ['@type' => 'CreativeWork', 'name' => (string) $page->title, 'url' => Locale::absoluteUrl($page, $language), 'creator' => ['@id' => self::personId()]];
			if ($page->get('year')) $item['dateCreated'] = (string) $page->get('year');
			$image = $page->primaryImage();
			if ($image) $item['image'] = Media::largeUrl($image, $language);
			$graph[] = $item;
		}

		$crumbs = [];
		foreach ($page->parents->add($page) as $i => $crumb) {
			if ($crumb->template->name === 'works') $crumb = $page instanceof ArtworkPage ? $page->section() : wire()->pages->get('/ceramics/');
			$crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $crumb->id === 1 ? Ui::t('artistName') : (string) $crumb->title, 'item' => Locale::absoluteUrl($crumb, $language)];
		}
		if (count($crumbs) > 1) $graph[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];

		if (!$graph) return '';
		$json = json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
		return '<script type="application/ld+json">' . $json . '</script>';
	}

	/** /sitemap.xml for the current host: pages that exist in its language, with images and alternates. */
	public static function sitemap(): string
	{
		$language = Locale::current();
		$pages = wire()->pages;
		$items = $pages->find('template=home|ceramics|category|collections|collection|artwork|projects|project|archive|press|about|contact|basic-page, include=hidden, sort=path');
		$out = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'];
		foreach ($items as $page) {
			if (!Locale::isAvailable($page, $language) || ($page instanceof DefaultPage && !$page->isIndexable())) continue;
			$out[] = '<url><loc>' . Ui::e(Locale::absoluteUrl($page, $language)) . '</loc><lastmod>' . date('Y-m-d', $page->modified) . '</lastmod>';
			$alternates = Locale::alternates($page);
			if (count($alternates) > 1) {
				foreach ($alternates as $code => $url) $out[] = '<xhtml:link rel="alternate" hreflang="' . $code . '" href="' . Ui::e($url) . '"/>';
			}
			foreach (Media::visible($page, 'images') as $image) {
				$out[] = '<image:image><image:loc>' . Ui::e(Media::largeUrl($image, $language)) . '</image:loc></image:image>';
			}
			$out[] = '</url>';
		}
		$out[] = '</urlset>';
		return implode("\n", $out);
	}

	public static function robots(): string
	{
		if (!self::indexable()) return "User-agent: *\nDisallow: /\n";
		$admin = wire()->pages->get(wire()->config->adminRootPageID)->path;
		$sitemap = Locale::absoluteUrl(wire()->pages->get('/'), Locale::current()) . 'sitemap.xml';
		return "User-agent: *\nDisallow: $admin\n\nSitemap: $sitemap\n";
	}
}
