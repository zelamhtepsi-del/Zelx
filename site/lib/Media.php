<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Single source of truth for images: upload normalisation, responsive variants and markup.
 *
 * Masters are web copies uploaded by editors (originals stay on Yandex Disk).
 * Every master gets the same set of widths in its own format (JPEG/PNG) plus WebP.
 * Markup always carries the real width/height of the delivered variant, so the
 * browser reserves exact space before the image arrives.
 */
final class Media
{
	/**
	 * Files of a field that are really published: not hidden by the editor (image action "Hide")
	 * and not temporary (uploaded but the page not saved yet). Front-end code uses only these.
	 * @return Pagefile[]|Pageimage[]
	 */
	public static function visible(Page $page, string $field): array
	{
		if (!$page->template->hasField($field)) return [];
		$value = $page->getUnformatted($field);
		if (!$value instanceof Pagefiles) return [];
		$out = [];
		foreach ($value as $file) {
			if (!$file->isTemp() && !$file->hidden()) $out[] = $file;
		}
		return $out;
	}

	/** Widths available for this image (never upscaled). @return int[] */
	public static function widths(Pageimage $image, bool $withZoom = false): array
	{
		$site = wire()->config->site;
		$max = $image->width;
		$widths = array_values(array_filter($site['imageWidths'], static fn(int $w): bool => $w < $max));
		if ($withZoom && $site['imageZoomWidth'] < $max) $widths[] = $site['imageZoomWidth'];
		$widths[] = min($max, $withZoom ? $site['imageZoomWidth'] : max($site['imageWidths']));
		$widths = array_values(array_unique($widths));
		sort($widths);
		return $widths;
	}

	/** Pages whose photos get the extra zoom size. */
	public const ZOOM_TEMPLATES = ['artwork', 'project', 'collection'];

	/** Are all site variants (JPEG + WebP for every width) already on disk? */
	public static function isPrepared(Pageimage $image, bool $withZoom = false): bool
	{
		$path = $image->pagefiles->path;
		$name = $image->basename(false);
		$ext = $image->ext();
		foreach (self::widths($image, $withZoom) as $width) {
			// ProcessWire names every resize "{name}.{width}x0.{ext}", also at the original width.
			if (!is_file("$path$name.{$width}x0.$ext") || !is_file("$path$name.{$width}x0.webp")) return false;
		}
		return true;
	}

	/**
	 * Build missing variants in the background, within a time budget (LazyCron every minute,
	 * or site/setup/warm-images.php from cron). Newest pages first. Returns the number of images done.
	 * If a visitor arrives first, ProcessWire creates the missing size on demand: nothing breaks.
	 */
	public static function warm(float $seconds): int
	{
		$deadline = microtime(true) + $seconds;
		$done = 0;
		// The home cover first (the first image most visitors load), then pages, newest first.
		$queue = [[wire()->pages->get(1), ['video_poster', 'video_poster_mobile']]];
		foreach (wire()->pages->findMany('images.count>0, include=all, sort=-modified') as $page) $queue[] = [$page, ['images']];
		foreach ($queue as [$page, $fields]) {
			$zoom = in_array($page->template->name, self::ZOOM_TEMPLATES, true);
			foreach ($fields as $field) {
				if (!$page->template->hasField($field)) continue;
				foreach (self::visible($page, $field) as $image) {
					if (!$image instanceof Pageimage || self::isPrepared($image, $zoom)) continue;
					if (microtime(true) > $deadline) return $done;
					self::prepare($image, $zoom);
					$done++;
				}
			}
		}
		return $done;
	}

	/** Create all variants of one image now. */
	public static function prepare(Pageimage $image, bool $withZoom = false): void
	{
		foreach (self::widths($image, $withZoom) as $width) {
			$variant = $image->width($width);
			$webp = $variant->webp();
			if (!$webp->exists()) $webp->create();
		}
	}

	/**
	 * Normalise a freshly uploaded master in place: apply EXIF orientation and convert
	 * any non-sRGB colour profile to sRGB, so every derived copy shows true colours.
	 * Returns a warning for the editor, or null when nothing needs attention.
	 */
	public static function normalize(Pageimage $image): ?string
	{
		if (!in_array(strtolower($image->ext()), ['jpg', 'jpeg', 'png', 'webp'], true)) return null;
		if (!extension_loaded('imagick')) {
			return self::hasForeignProfile($image->filename)
				? 'Фото «' . $image->basename . '» не в sRGB: на сервере нет Imagick для конвертации. Экспортируйте веб-копию в sRGB и загрузите заново.'
				: null;
		}
		try {
			$im = new \Imagick($image->filename);
			$changed = false;
			if ($im->getImageOrientation() > \Imagick::ORIENTATION_TOPLEFT) {
				$im->autoOrient();
				$im->setImageOrientation(\Imagick::ORIENTATION_TOPLEFT);
				$changed = true;
			}
			$profiles = $im->getImageProfiles('icc', false);
			$isCmyk = $im->getImageColorspace() === \Imagick::COLORSPACE_CMYK;
			if ($profiles || $isCmyk) {
				$description = strtolower((string) $im->getImageProperty('icc:description'));
				if ($isCmyk || !str_contains($description, 'srgb')) {
					$im->profileImage('icc', (string) file_get_contents(__DIR__ . '/sRGB.icc'));
					$changed = true;
				}
				// Untagged images are treated as sRGB by every browser; drop the profile bytes.
				$im->profileImage('icc', null);
				$changed = true;
			}
			if ($changed) {
				if (in_array(strtolower($image->ext()), ['jpg', 'jpeg'], true)) $im->setImageCompressionQuality(92);
				$im->writeImage($image->filename);
				clearstatcache(true, $image->filename);
			}
			$im->clear();
		} catch (\ImagickException $e) {
			return 'Не удалось проверить цветовой профиль «' . $image->basename . '»: ' . $e->getMessage();
		}
		return null;
	}

	/**
	 * "asiya-bareeva-{page-name}-{n}.jpg" with the first free n (meaningful names for image search).
	 * $self is the file being renamed (its own current name does not count as taken).
	 */
	public static function seoBasename(Pagefiles $files, Page $page, string $ext, ?Pagefile $self = null): string
	{
		$ext = strtolower($ext) === 'jpeg' ? 'jpg' : strtolower($ext);
		$base = 'asiya-bareeva-' . $page->name;
		$taken = [];
		foreach ($files as $file) {
			if ($file !== $self) $taken[$file->basename] = true;
		}
		for ($n = 1; ; $n++) {
			$name = "$base-$n.$ext";
			if (!isset($taken[$name]) && !is_file($files->path . $name)) return $name;
		}
	}

	/** Cheap check without Imagick: does the JPEG carry an ICC profile that is not sRGB? */
	private static function hasForeignProfile(string $file): bool
	{
		$head = (string) file_get_contents($file, false, null, 0, 262144);
		$pos = strpos($head, 'ICC_PROFILE');
		if ($pos === false) return false;
		return stripos(substr($head, $pos, 4096), 'sRGB') === false;
	}

	/** Alternative text: the image description in the current language, else the page title. */
	public static function alt(Pageimage $image, ?Page $context = null): string
	{
		// Image descriptions come entity-encoded with output formatting on; decode, Ui::e() encodes once.
		$alt = trim(html_entity_decode((string) $image->description, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
		if ($alt === '' && $context) $alt = trim((string) $context->get('title'));
		return $alt;
	}

	/**
	 * Responsive <picture>: WebP source plus the master format in <img>.
	 *
	 * @param string $sizes The `sizes` attribute describing the rendered width.
	 * @param array{lazy?:bool,priority?:bool,alt?:string,class?:string,zoom?:bool,context?:Page,mobile?:Pageimage} $options
	 */
	public static function picture(Pageimage $image, string $sizes, array $options = []): string
	{
		$lazy = $options['lazy'] ?? true;
		$priority = $options['priority'] ?? false;
		$alt = $options['alt'] ?? self::alt($image, $options['context'] ?? null);
		$version = '?v=' . $image->modified;

		[$jpeg, $webp, $fallback] = self::variants($image);
		if ($fallback === null) return '';
		$img = [
			'src' => $fallback->url . $version,
			'srcset' => implode(', ', $jpeg),
			'sizes' => $sizes,
			'width' => (string) $fallback->width,
			'height' => (string) $fallback->height,
			'alt' => $alt,
			'decoding' => 'async',
			// Proportions and the master's width let CSS size the box before the file arrives,
			// cap tall images to the viewport and never upscale (see .figure img in site.css).
			'style' => '--ratio:' . round($image->width / max(1, $image->height), 5) . ';--max-w:' . $image->width . 'px',
		];
		if ($lazy && !$priority) $img['loading'] = 'lazy';
		if ($priority) $img['fetchpriority'] = 'high';
		if (!empty($options['class'])) $img['class'] = $options['class'];
		$img += self::pinAttributes($options['context'] ?? null);
		if (!empty($options['zoom'])) {
			$zoom = $image->width(min($image->width, wire()->config->site['imageZoomWidth']));
			$img['data-zoom'] = $zoom->webp()->url . $version;
			$img['data-zoom-width'] = (string) $zoom->width;
			$img['data-zoom-height'] = (string) $zoom->height;
		}

		// Art direction: another photograph (own proportions) below 640px, e.g. a vertical hero on phones.
		$mobile = '';
		if (($options['mobile'] ?? null) instanceof Pageimage) {
			[$mJpeg, $mWebp, $mFallback] = self::variants($options['mobile']);
			if ($mFallback !== null) {
				$box = ' media="(max-width: 639px)" sizes="' . Ui::e($sizes) . '" width="' . $mFallback->width . '" height="' . $mFallback->height . '"';
				$mobile = '<source type="image/webp" srcset="' . Ui::e(implode(', ', $mWebp)) . '"' . $box . '>'
					. '<source srcset="' . Ui::e(implode(', ', $mJpeg)) . '"' . $box . '>';
			}
		}

		return '<picture>' . $mobile . '<source type="image/webp" srcset="' . Ui::e(implode(', ', $webp)) . '" sizes="' . Ui::e($sizes) . '">'
			. '<img' . self::attributes($img) . '></picture>';
	}

	/**
	 * Pinterest is an English-speaking audience: a pin saved on the Russian site links to the same page
	 * on the English domain (when it is published there) and is described by its English title.
	 * @return array<string,string>
	 */
	private static function pinAttributes(?Page $context): array
	{
		$current = Locale::current();
		if (!$context || !$context->id || !$current->isDefault()) return [];
		$english = Locale::other($current);
		if (!Locale::isAvailable($context, $english)) return [];
		$title = trim((string) $context->getLanguageValue($english, 'title'));
		$attributes = ['data-pin-url' => Locale::absoluteUrl($context, $english)];
		if ($title !== '') $attributes['data-pin-description'] = $title . ' — ' . Ui::tIn($english, 'artistName');
		return $attributes;
	}

	/** JPEG and WebP srcset entries and the <img src> fallback (≤1200 px) of one image. @return array{0:string[],1:string[],2:?Pageimage} */
	private static function variants(Pageimage $image): array
	{
		$version = '?v=' . $image->modified;
		$jpeg = [];
		$webp = [];
		$fallback = null;
		foreach (self::widths($image) as $width) {
			$variant = $image->width($width);
			if (!$variant->width || !$variant->height) continue; // resize failed: never output a broken size
			$jpeg[] = $variant->url . $version . ' ' . $variant->width . 'w';
			$webp[] = $variant->webp()->url . $version . ' ' . $variant->width . 'w';
			if ($fallback === null || $variant->width <= 1200) $fallback = $variant;
		}
		return [$jpeg, $webp, $fallback];
	}

	/** Absolute URL of a mid-size JPEG for Open Graph, sitemaps and structured data. */
	public static function shareUrl(Pageimage $image, Language $language): string
	{
		$variant = $image->width(min($image->width, 1200));
		$site = wire()->config->site;
		return $site['scheme'] . '://' . Locale::host($language) . $variant->url;
	}

	/** Absolute URL of the largest delivered JPEG (image sitemap, ImageObject). */
	public static function largeUrl(Pageimage $image, Language $language): string
	{
		$variant = $image->width(min($image->width, max(wire()->config->site['imageWidths'])));
		$site = wire()->config->site;
		return $site['scheme'] . '://' . Locale::host($language) . $variant->url;
	}

	/** @param array<string,string> $attributes */
	private static function attributes(array $attributes): string
	{
		$out = '';
		foreach ($attributes as $name => $value) $out .= ' ' . $name . '="' . Ui::e($value) . '"';
		return $out;
	}
}
