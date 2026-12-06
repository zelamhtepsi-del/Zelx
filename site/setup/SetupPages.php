<?php namespace ProcessWire;

/**
 * Pages made by the setup scripts (schema.php, seed-press.php) are made ONCE.
 *
 * Both scripts run on every deploy. A page they created is remembered by id under a fixed key
 * (meta data of the home page), so a page the owner later renamed or moved is still found, and
 * a page the owner trashed or deleted is NOT created again.
 *
 * Keys: the page's original path ("/press/", "/tools/materials/") or "<kind>:<name>" for content.
 */
final class SetupPages {

	private const META = 'setupPages';

	/** @return array<string,int> key => page id */
	private static function all(): array {
		$value = wire()->pages->get(1)->meta(self::META);
		return is_array($value) ? $value : [];
	}

	/**
	 * Page made earlier for $key.
	 * Page — it exists; NullPage — it was made once, then trashed or deleted in the admin (leave it);
	 * null — never made: the caller creates it and calls remember().
	 * $legacy finds pages made before this registry existed (by name); they are adopted.
	 */
	public static function find(string $key, callable $legacy): ?Page {
		$all = self::all();
		if (isset($all[$key])) {
			$page = wire()->pages->get('id=' . (int) $all[$key] . ', include=all');
			return $page->id && !$page->isTrash() ? $page : new NullPage();
		}
		$page = $legacy();
		if ($page instanceof Page && $page->id) {
			self::remember($key, $page);
			return $page;
		}
		return null;
	}

	/** Page for an original path such as "/tools/organizations/" (NullPage if gone). */
	public static function path(string $path): Page {
		if ($path === '/') return wire()->pages->get(1);
		return self::find($path, fn() => wire()->pages->get($path)) ?? new NullPage();
	}

	public static function remember(string $key, Page $page): void {
		$all = self::all();
		if (($all[$key] ?? 0) === $page->id) return;
		$all[$key] = $page->id;
		wire()->pages->get(1)->meta(self::META, $all);
	}
}
