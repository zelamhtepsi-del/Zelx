<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Single source of truth for languages, hosts and absolute URLs.
 *
 * Each language is served by its own host with identical paths:
 * the default ProcessWire language (Russian) on the .ru host, "en" on the .com host.
 * A page exists in a language when it is public and, for non-default languages,
 * its language "Active" checkbox is on.
 */
final class Locale
{
	/** Language served by the given host (falls back to the default language). */
	public static function forHost(string $host): Language
	{
		$host = strtolower(preg_replace('/:\d+$/', '', $host) ?? '');
		$languages = wire()->languages;
		foreach (self::hosts() as $name => $languageHost) {
			if ($languageHost === $host || "www.$languageHost" === $host) {
				return $name === 'default' ? $languages->getDefault() : $languages->get($name);
			}
		}
		return $languages->getDefault();
	}

	/** @return array<string,string> language name => host */
	public static function hosts(): array
	{
		return wire()->config->site['hosts'];
	}

	public static function host(Language $language): string
	{
		$hosts = self::hosts();
		return $hosts[$language->name] ?? $hosts['default'];
	}

	/** BCP 47 code for html[lang], hreflang and og:locale. */
	public static function code(Language $language): string
	{
		return $language->isDefault() ? 'ru' : $language->name;
	}

	public static function ogLocale(Language $language): string
	{
		return $language->isDefault() ? 'ru_RU' : 'en_US';
	}

	/** @return Language[] all site languages, default first */
	public static function all(): array
	{
		$list = [];
		foreach (wire()->languages as $language) $list[] = $language;
		usort($list, static fn(Language $a, Language $b): int => (int) $b->isDefault() <=> (int) $a->isDefault());
		return $list;
	}

	public static function current(): Language
	{
		return wire()->user->language;
	}

	/** The other language (two-language site). */
	public static function other(Language $language): Language
	{
		foreach (self::all() as $candidate) {
			if ($candidate->id !== $language->id) return $candidate;
		}
		return $language;
	}

	/** Absolute URL of a page in a language, optionally for pagination page N. */
	public static function absoluteUrl(Page $page, Language $language, int $pageNum = 1): string
	{
		$config = wire()->config;
		$url = $config->site['scheme'] . '://' . self::host($language) . $page->path;
		if ($pageNum > 1) $url .= $config->pageNumUrlPrefix . $pageNum . '/';
		return $url;
	}

	/**
	 * Is the page published for guests in this language?
	 * Independent of the current user, so it is safe for sitemaps and hreflang.
	 */
	public static function isAvailable(Page $page, Language $language): bool
	{
		if (!$page->id || !$page->isPublic() || !$page->template->filenameExists()) return false;
		if (!$language->isDefault() && !$page->get("status$language->id")) return false;
		if ($page instanceof DefaultPage && !$page->hasPublicContent($language)) return false;
		return true;
	}

	/** @return array<string,string> hreflang code => absolute URL, only for languages where the page exists */
	public static function alternates(Page $page, int $pageNum = 1): array
	{
		$out = [];
		foreach (self::all() as $language) {
			if (self::isAvailable($page, $language)) $out[self::code($language)] = self::absoluteUrl($page, $language, $pageNum);
		}
		return $out;
	}

	/** Where the language switch should lead: this page, or its nearest ancestor that exists in $to. */
	public static function switchTarget(Page $page, Language $to): Page
	{
		for ($candidate = $page; $candidate->id; $candidate = $candidate->parent) {
			if (self::isAvailable($candidate, $to)) return $candidate;
		}
		return wire()->pages->get('/');
	}

	/** Selector fragment limiting finds to pages active in the current language. */
	public static function activeSelector(?Language $language = null): string
	{
		$language ??= self::current();
		return $language->isDefault() ? '' : "status$language->id=1";
	}
}
