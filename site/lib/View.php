<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Reusable pieces of markup shared by templates: navigation, cards, grids,
 * galleries, facts, pagination and video. Templates stay thin and declarative.
 */
final class View
{
	/** Main sections in menu order; only those that exist in the current language. @return Page[] */
	public static function sections(array $paths = ['/ceramics/', '/paintings/', '/furniture/', '/projects/', '/archive/', '/about/', '/press/', '/contact/']): array
	{
		$out = [];
		foreach ($paths as $path) {
			$section = wire()->pages->get($path);
			if ($section->id && Locale::isAvailable($section, Locale::current())) $out[] = $section;
		}
		return $out;
	}

	/** Where «Керамика на заказ» leads: a letter to the studio, or the contact page; empty when neither exists. */
	public static function commissionUrl(): string
	{
		$email = trim((string) Ui::settings()->get('email'));
		if ($email !== '') return 'mailto:' . $email . '?subject=' . rawurlencode(Ui::t('commissionSubject'));
		$contact = wire()->pages->get('/contact/');
		return $contact->id && Locale::isAvailable($contact, Locale::current()) ? $contact->url : '';
	}

	/** The top-level section a page belongs to (a work belongs to its catalogue section). */
	public static function sectionOf(Page $page): ?Page
	{
		if ($page instanceof ArtworkPage) return $page->section();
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

	/** Link to the same page on the other language's host (or its nearest published ancestor). */
	public static function languageLink(Page $page, string $class = 'lang'): string
	{
		$other = Locale::other(Locale::current());
		$code = Locale::code($other);
		$target = Locale::switchTarget($page, $other);
		return '<a class="' . $class . '" href="' . Ui::e(Locale::absoluteUrl($target, $other)) . '" hreflang="' . $code . '" lang="' . $code
			. '" aria-label="' . Ui::e(Ui::tIn($other, 'languageName')) . '">' . strtoupper($code) . '</a>';
	}

	/** Links to sections as a plain list (header, footer, home menu). @param Page[] $sections */
	public static function sectionLinks(array $sections, ?Page $current, string $class): string
	{
		$out = '';
		foreach ($sections as $item) {
			$on = $current && $current->id === $item->id;
			$out .= '<li><a class="' . $class . '" href="' . $item->url . '"' . ($on ? ' aria-current="' . (wire()->page->id === $item->id ? 'page' : 'true') . '"' : '') . '>'
				. Ui::e((string) $item->title) . '</a></li>';
		}
		return $out;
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

	/**
	 * Grid of works or entries as tiles: a photograph cropped to the tile, title and a number
	 * (position in the list) or a short meta line. The box comes from the grid, so nothing moves.
	 */
	public static function tiles(PageArray $items, int $priorityCount = 0, int $start = 0, bool $numbered = true): string
	{
		$out = [];
		$i = 0;
		foreach ($items as $item) {
			$image = $item instanceof DefaultPage ? $item->primaryImage() : null;
			$media = $image ? Media::picture($image, '(min-width: 1024px) 17vw, (min-width: 640px) 31vw, 48vw', [
				'context' => $item, 'alt' => Media::alt($image, $item), 'priority' => $i < $priorityCount,
			]) : '';
			$aside = $numbered ? sprintf('%02d', $start + $i + 1) : self::metaLine($item);
			$i++;
			$out[] = '<li class="tile"><a class="tile__link" href="' . Ui::e($item->url) . '">'
				. '<span class="tile__media">' . $media . '</span>'
				. '<span class="tile__caption"><span class="tile__title">' . Ui::e((string) $item->title) . '</span>'
				. ($aside !== '' ? '<span>' . Ui::e($aside) . '</span>' : '') . '</span></a></li>';
		}
		return '<ul class="tiles" role="list">' . implode('', $out) . '</ul>';
	}

	/** "Page 1 / 2", a progress bar and ← → links (plain links, crawlable). */
	public static function pager(PageArray $items, Page $page): string
	{
		$limit = $items->getLimit();
		$total = $items->getTotal();
		if ($limit < 1 || $total <= $limit) return '';
		$pages = (int) ceil($total / $limit);
		$current = (int) floor($items->getStart() / $limit) + 1;
		$url = static fn(int $n): string => $page->url . ($n > 1 ? wire()->config->pageNumUrlPrefix . $n . '/' : '');
		$step = static fn(int $n, string $rel, string $arrow, string $label): string => ($n >= 1 && $n <= $pages)
			? '<a rel="' . $rel . '" href="' . Ui::e($url($n)) . '" data-catalog-link aria-label="' . Ui::e(Ui::t($label)) . '">' . $arrow . '</a>'
			: '<span aria-hidden="true">' . $arrow . '</span>';
		return '<nav class="pager caps" aria-label="' . Ui::e(Ui::t('pagination')) . '">'
			. '<span>' . Ui::e(Ui::t('pageOf', $current, $pages)) . '</span>'
			. '<span class="bar" aria-hidden="true"><i style="--progress:' . round($current / $pages * 100, 2) . '%"></i></span>'
			. '<span class="arrows">' . $step($current - 1, 'prev', '←', 'previous') . $step($current + 1, 'next', '→', 'next') . '</span></nav>';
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

	/** Compact facts in small capitals (label column + value). @param array<string,string> $facts */
	public static function specs(array $facts, string $class = 'specs'): string
	{
		$facts = array_filter($facts, static fn($v): bool => trim((string) $v) !== '');
		if (!$facts) return '';
		$out = '';
		foreach ($facts as $label => $value) $out .= '<dt>' . Ui::e((string) $label) . '</dt><dd>' . Ui::e((string) $value) . '</dd>';
		return '<dl class="' . $class . '">' . $out . '</dl>';
	}

	/** The pages before and after $page in the list $selector describes. @return array{0:?Page,1:?Page} */
	public static function neighbours(Page $page, string $selector): array
	{
		$ids = wire()->pages->findIDs($selector);
		$at = array_search($page->id, $ids, true);
		if ($at === false) return [null, null];
		$get = static function (int $i) use ($ids): ?Page {
			if (!isset($ids[$i])) return null;
			$found = wire()->pages->get((int) $ids[$i]);
			return $found->id && Locale::isAvailable($found, Locale::current()) ? $found : null;
		};
		return [$get($at - 1), $get($at + 1)];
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
