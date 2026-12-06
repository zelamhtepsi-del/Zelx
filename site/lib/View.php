<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Reusable pieces of markup shared by templates: navigation, cards, grids,
 * galleries, facts, pagination and video. Templates stay thin and declarative.
 */
final class View
{
	/** Main sections in menu order; only those that exist in the current language. @return Page[] */
	public static function sections(): array
	{
		$out = [];
		foreach (['/ceramics/', '/projects/', '/archive/', '/about/', '/press/', '/contact/'] as $path) {
			$section = wire()->pages->get($path);
			if ($section->id && Locale::isAvailable($section, Locale::current())) $out[] = $section;
		}
		return $out;
	}

	/** The top-level section a page belongs to (works belong to Ceramics). */
	public static function sectionOf(Page $page): ?Page
	{
		if ($page->template->name === 'artwork') return wire()->pages->get('/ceramics/');
		if ($page->id === 1) return null;
		return $page->rootParent;
	}

	/**
	 * The owner's framed logo (SVG built by bin/build-logo.py), the same on both domains, inlined so
	 * nothing loads and nothing moves. The name in the page's language stays for screen readers and search.
	 */
	public static function logo(bool $withName = true): string
	{
		$file = wire()->config->paths->templates . 'assets/logo/logo.svg';
		$name = $withName ? Ui::e(Ui::t('artistName')) : '';
		if (!is_file($file)) return $name;
		return trim((string) file_get_contents($file)) . ($withName ? '<span class="visually-hidden">' . $name . '</span>' : '');
	}

	/** RU / EN switch: links to the same page on the other host, or its nearest published ancestor. */
	public static function languageSwitch(Page $page): string
	{
		$current = Locale::current();
		$items = [];
		foreach (Locale::all() as $language) {
			$code = Locale::code($language);
			$label = strtoupper($code);
			if ($language->id === $current->id) {
				$items[] = '<span class="lang__item" aria-current="true">' . $label . '</span>';
				continue;
			}
			$target = Locale::switchTarget($page, $language);
			$items[] = '<a class="lang__item" href="' . Ui::e(Locale::absoluteUrl($target, $language)) . '" hreflang="' . $code . '" lang="' . $code . '">' . $label . '</a>';
		}
		return '<nav class="lang" aria-label="' . Ui::e(Ui::t('languageSwitch')) . '">' . implode('', $items) . '</nav>';
	}

	/** One catalogue card: image in its own proportions, title and a short meta line. */
	public static function card(Page $item, string $sizes, string $meta = '', bool $priority = false): string
	{
		$image = $item instanceof DefaultPage ? $item->primaryImage() : null;
		$media = $image
			? Media::picture($image, $sizes, ['context' => $item, 'alt' => Media::alt($image, $item), 'priority' => $priority])
			: '';
		return '<li class="card"><a class="card__link" href="' . Ui::e($item->url) . '">'
			. '<span class="card__media">' . $media . '</span>'
			. '<span class="card__title">' . Ui::e((string) $item->title) . '</span>'
			. ($meta !== '' ? '<span class="card__meta">' . Ui::e($meta) . '</span>' : '')
			. '</a></li>';
	}

	/** Sizes attribute for cards in the standard 2/3/4-column card grid. */
	public const CARD_SIZES = '(min-width: 1024px) 23vw, (min-width: 640px) 31vw, 46vw';

	/** Grid of cards. $first marks the first N images as high priority (above the fold). */
	public static function cards(PageArray $items, int $priorityCount = 0): string
	{
		$out = [];
		$i = 0;
		foreach ($items as $item) {
			$out[] = self::card($item, self::CARD_SIZES, self::metaLine($item), $i++ < $priorityCount);
		}
		return '<ul class="cards" role="list">' . implode('', $out) . '</ul>';
	}

	/** Short meta for a card: year, plus the type of a project or archive item. */
	public static function metaLine(Page $item): string
	{
		$parts = [];
		if ($item->template->name === 'artwork' && $item instanceof ArtworkPage) {
			$dimensions = $item->dimensions();
			if ($item->get('year')) $parts[] = (string) $item->get('year');
			if ($dimensions !== '') $parts[] = $dimensions;
			return implode(' · ', $parts);
		}
		foreach (['project_type', 'archive_kind'] as $field) {
			$value = $item->template->hasField($field) ? $item->get($field) : null;
			if ($value instanceof Page && $value->id) $parts[] = (string) $value->title;
		}
		if ($item->template->hasField('year') && $item->get('year')) array_unshift($parts, (string) $item->get('year'));
		return implode(' · ', $parts);
	}

	/** Previous / numbers / next links for a paginated PageArray (plain links, crawlable). */
	public static function pagination(PageArray $items, Page $page): string
	{
		$limit = $items->getLimit();
		$total = $items->getTotal();
		if ($limit < 1 || $total <= $limit) return '';
		$pages = (int) ceil($total / $limit);
		$current = (int) floor($items->getStart() / $limit) + 1;
		$url = static function (int $n) use ($page): string {
			return $page->url . ($n > 1 ? wire()->config->pageNumUrlPrefix . $n . '/' : '');
		};
		$links = [];
		if ($current > 1) $links[] = '<a class="pager__step" rel="prev" href="' . Ui::e($url($current - 1)) . '" data-catalog-link>' . Ui::e(Ui::t('previous')) . '</a>';
		for ($n = 1; $n <= $pages; $n++) {
			$links[] = $n === $current
				? '<span class="pager__num" aria-current="page">' . $n . '</span>'
				: '<a class="pager__num" href="' . Ui::e($url($n)) . '" data-catalog-link>' . $n . '</a>';
		}
		if ($current < $pages) $links[] = '<a class="pager__step" rel="next" href="' . Ui::e($url($current + 1)) . '" data-catalog-link>' . Ui::e(Ui::t('next')) . '</a>';
		return '<nav class="pager" aria-label="' . Ui::e(Ui::t('pagination')) . '">' . implode('', $links) . '</nav>';
	}

	/**
	 * Images of a page, each in its natural proportions; the per-image "layout" option
	 * (standard / large / pair / detail) decides how many grid columns it takes.
	 */
	public static function gallery(Page $page, bool $zoom = false, int $priorityCount = 1, int $skip = 0): string
	{
		$images = Media::visible($page, 'images');
		$count = count($images);
		if ($count <= $skip) return '';
		$out = [];
		$i = 0;
		foreach ($images as $image) {
			if ($i++ < $skip) continue;
			$layout = self::layoutOf($image);
			$sizes = match ($layout) {
				'large' => '(min-width: 1024px) 96vw, 100vw',
				'pair', 'detail' => '(min-width: 1024px) 46vw, 100vw',
				default => '(min-width: 1024px) 64vw, 100vw',
			};
			$picture = Media::picture($image, $sizes, [
				'context' => $page,
				'priority' => $i <= $priorityCount,
				'zoom' => $zoom,
			]);
			if ($zoom) {
				$zoomVariant = $image->width(min($image->width, wire()->config->site['imageZoomWidth']));
				$picture = '<a class="zoom-link" href="' . Ui::e($zoomVariant->url . '?v=' . $image->modified) . '" data-zoom-link aria-label="'
					. Ui::e(Ui::t('zoom') . ': ' . Ui::t('imageOf', $i, $count)) . '">' . $picture . '</a>';
			}
			$caption = trim((string) $image->get('caption'));
			$credit = trim((string) $image->get('credit'));
			$figcaption = '';
			if ($caption !== '' || $credit !== '') {
				$figcaption = '<figcaption>'
					. ($caption !== '' ? '<span class="figure__caption">' . Ui::e($caption) . '</span>' : '')
					. ($credit !== '' ? '<span class="figure__credit">' . Ui::e(Ui::t('photo')) . ': ' . Ui::e($credit) . '</span>' : '')
					. '</figcaption>';
			}
			$out[] = '<figure class="figure figure--' . $layout . '">' . $picture . $figcaption . '</figure>';
		}
		return '<div class="gallery">' . implode('', $out) . '</div>';
	}

	private static function layoutOf(Pageimage $image): string
	{
		$value = $image->get('layout');
		if ($value instanceof SelectableOptionArray && $value->count()) $value = $value->first();
		if ($value instanceof SelectableOption) return in_array($value->value, ['standard', 'large', 'pair', 'detail'], true) ? $value->value : 'standard';
		return 'standard';
	}

	/** <dl> of facts; values are already plain text. @param array<string,string> $facts */
	public static function facts(array $facts): string
	{
		if (!$facts) return '';
		$out = '';
		foreach ($facts as $label => $value) $out .= '<div class="facts__row"><dt>' . Ui::e($label) . '</dt><dd>' . Ui::e($value) . '</dd></div>';
		return '<dl class="facts">' . $out . '</dl>';
	}

	/**
	 * Muted looping video with its poster underneath. Space is reserved from the poster's
	 * proportions (separately for mobile), so nothing moves while the video loads.
	 */
	public static function video(Page $page, string $field = 'video', string $posterField = 'video_poster', string $mobileField = '', string $mobilePosterField = '', bool $priority = false): string
	{
		$video = Media::visible($page, $field)[0] ?? null;
		$poster = Media::visible($page, $posterField)[0] ?? null;
		if (!$video || !$poster) return '';
		$mobileVideo = $mobileField ? (Media::visible($page, $mobileField)[0] ?? null) : null;
		$mobilePoster = $mobilePosterField ? (Media::visible($page, $mobilePosterField)[0] ?? null) : null;
		$ratio = $poster->width . ' / ' . $poster->height;
		$ratioMobile = $mobilePoster ? $mobilePoster->width . ' / ' . $mobilePoster->height : $ratio;

		$posterMarkup = Media::picture($poster, '100vw', ['priority' => $priority, 'alt' => '', 'class' => 'video__poster' . ($mobilePoster ? ' video__poster--desktop' : '')]);
		if ($mobilePoster) $posterMarkup .= Media::picture($mobilePoster, '100vw', ['priority' => false, 'alt' => '', 'class' => 'video__poster video__poster--mobile']);

		$attributes = ' data-src="' . Ui::e($video->url) . '"';
		if ($mobileVideo) $attributes .= ' data-src-mobile="' . Ui::e($mobileVideo->url) . '"';
		$label = trim((string) $video->description) ?: (string) $page->title;
		return '<div class="video" style="--ar:' . $ratio . ';--ar-m:' . $ratioMobile . '">'
			. $posterMarkup
			. '<video class="video__media" muted loop playsinline preload="none" aria-label="' . Ui::e($label) . '"' . $attributes . '></video>'
			. '<button class="video__toggle" type="button" hidden data-label-play="' . Ui::e(Ui::t('playVideo')) . '" data-label-pause="' . Ui::e(Ui::t('pauseVideo')) . '">' . Ui::e(Ui::t('pauseVideo')) . '</button>'
			. '</div>';
	}

	/**
	 * Home cover: the looping video when one is uploaded, otherwise the poster photograph
	 * (with its own vertical frame on phones). Natural proportions, capped to the viewport.
	 */
	public static function hero(Page $page): string
	{
		$video = self::video($page, 'video', 'video_poster', 'video_mobile', 'video_poster_mobile', true);
		if ($video !== '') return $video;
		$poster = Media::visible($page, 'video_poster')[0] ?? null;
		if (!$poster) return '';
		return Media::picture($poster, '100vw', [
			'priority' => true,
			'class' => 'hero__image',
			'alt' => Media::alt($poster),
			'mobile' => Media::visible($page, 'video_poster_mobile')[0] ?? null,
		]);
	}

	/**
	 * Editorial sequence of works or projects: large photographs in their own proportions,
	 * placed asymmetrically on the 12-column grid by position (see .feature in site.css).
	 */
	public static function features(PageArray $items, string $modifier = 'works', int $priorityCount = 0): string
	{
		$out = [];
		$i = 0;
		foreach ($items as $item) {
			$image = $item instanceof DefaultPage ? $item->primaryImage() : null;
			if (!$image) continue;
			$media = Media::picture($image, '(min-width: 1024px) 58vw, 100vw', [
				'context' => $item, 'alt' => Media::alt($image, $item), 'priority' => $i++ < $priorityCount,
			]);
			$meta = self::metaLine($item);
			$out[] = '<li class="feature__item"><a class="feature__link" href="' . Ui::e($item->url) . '">'
				. '<span class="feature__media">' . $media . '</span>'
				. '<span class="feature__caption"><span class="feature__title">' . Ui::e((string) $item->title) . '</span>'
				. ($meta !== '' ? '<span class="feature__meta">' . Ui::e($meta) . '</span>' : '')
				. '</span></a></li>';
		}
		return $out ? '<ul class="feature feature--' . $modifier . '" role="list">' . implode('', $out) . '</ul>' : '';
	}

	/** Kinds of relation in display order (option values of the organization's "relation" field). */
	public const RELATIONS = ['press', 'collaboration', 'gallery', 'event'];

	/** Organisations grouped by relation: one row per kind, label on the left, logos on the right. */
	public static function organizationGroups(PageArray $items): string
	{
		$groups = [];
		foreach (self::RELATIONS as $key) $groups[$key] = new PageArray();
		foreach ($items as $org) {
			$relation = $org->get('relation');
			$value = $relation instanceof SelectableOptionArray && $relation->count() ? (string) $relation->first()->value : 'press';
			($groups[$value] ?? $groups['press'])->add($org);
		}
		$rows = '';
		foreach ($groups as $key => $orgs) {
			if (!$orgs->count()) continue;
			$rows .= '<div class="relations__row"><h3 class="relations__label">' . Ui::e(Ui::t('relation_' . $key)) . '</h3>'
				. self::organizations($orgs) . '</div>';
		}
		return $rows !== '' ? '<div class="relations">' . $rows . '</div>' : '';
	}

	/** Rich text from the editor (already sanitised by the field's settings). */
	public static function body(Page $page, string $field = 'body'): string
	{
		$html = trim((string) $page->get($field));
		return $html !== '' ? '<div class="prose">' . $html . '</div>' : '';
	}

	/** Organisations as logos (when uploaded) or names, linking where a link is set. */
	public static function organizations(PageArray $items): string
	{
		$out = [];
		foreach ($items as $org) {
			$logo = Media::visible($org, 'logo')[0] ?? null;
			$name = Ui::e((string) $org->title);
			$inner = $name;
			if ($logo) {
				[$width, $height] = self::logoBox($logo);
				$inner = '<img src="' . Ui::e($logo->url) . '" alt="' . $name . '" width="' . $width . '" height="' . $height
					. '" style="--h:' . $height . 'px" loading="lazy" decoding="async">';
			}
			$href = '';
			$linkPage = $org->get('link_page');
			if ($linkPage instanceof Page && $linkPage->id && Locale::isAvailable($linkPage, Locale::current())) $href = $linkPage->url;
			elseif (trim((string) $org->get('link_url')) !== '') $href = (string) $org->get('link_url');
			$out[] = '<li class="orgs__item">' . ($href !== '' ? '<a href="' . Ui::e($href) . '">' . $inner . '</a>' : $inner) . '</li>';
		}
		return $out ? '<ul class="orgs" role="list">' . implode('', $out) . '</ul>' : '';
	}

	/**
	 * Optically even logos: equal height makes wide wordmarks look huge and square marks tiny,
	 * so the height follows the proportions (30 px at 3:1, taller for compact marks, lower for long ones).
	 * @return array{0:int,1:int}
	 */
	private static function logoBox(Pagefile $logo): array
	{
		$w = $logo instanceof Pageimage ? (int) $logo->width : 0;
		$h = $logo instanceof Pageimage ? (int) $logo->height : 0;
		if (($w < 1 || $h < 1) && strtolower($logo->ext) === 'svg') {
			$svg = (string) @file_get_contents($logo->filename, false, null, 0, 4096);
			if (preg_match('/viewBox="\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/', $svg, $m)) [$w, $h] = [(float) $m[1], (float) $m[2]];
		}
		$ratio = ($w > 0 && $h > 0) ? $w / $h : 3.0;
		$height = (int) round(max(16, min(48, 30 * (3 / $ratio) ** 0.45)));
		return [(int) round($height * $ratio), $height];
	}

	/** Only items that exist in the current language (drafts and untranslated pages are skipped). */
	public static function available(PageArray $items): PageArray
	{
		$out = new PageArray();
		foreach ($items as $item) {
			if (Locale::isAvailable($item, Locale::current())) $out->add($item);
		}
		return $out;
	}
}
