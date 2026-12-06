<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Interface strings (not content) and small presentation helpers.
 * Strings live in site/lang/ui.php so both languages are reviewed together in git.
 */
final class Ui
{
	/** @var array<string,array{0:string,1:string}>|null */
	private static ?array $strings = null;
	private static ?Page $settings = null;

	/** Interface string in the current language; sprintf-style arguments are supported. */
	public static function t(string $key, string|int ...$args): string
	{
		self::$strings ??= require wire()->config->paths->site . 'lang/ui.php';
		$pair = self::$strings[$key] ?? null;
		if ($pair === null) throw new WireException("Unknown UI string: $key");
		$text = Locale::current()->isDefault() ? $pair[0] : $pair[1];
		return $args ? sprintf($text, ...$args) : $text;
	}

	/** An interface string in a given language (not the current one). */
	public static function tIn(Language $language, string $key): string
	{
		self::$strings ??= require wire()->config->paths->site . 'lang/ui.php';
		$pair = self::$strings[$key] ?? throw new WireException("Unknown UI string: $key");
		return $language->isDefault() ? $pair[0] : $pair[1];
	}

	/** HTML-escape for output. */
	public static function e(string|int|float|null $value): string
	{
		return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
	}

	/** The "Site settings" page (admin: Служебное → Настройки сайта). */
	public static function settings(): Page
	{
		return self::$settings ??= wire()->pages->get('template=settings, include=hidden');
	}

	/** Plain-text excerpt cut at a word boundary. */
	public static function excerpt(string $text, int $max): string
	{
		$text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
		if (mb_strlen($text) <= $max) return $text;
		$cut = mb_substr($text, 0, $max);
		$space = mb_strrpos($cut, ' ');
		return rtrim($space ? mb_substr($cut, 0, $space) : $cut, ' ,.;:—-') . '…';
	}

	/** Format a number without trailing zeros, using the language's decimal separator. */
	public static function number(float $value): string
	{
		$text = rtrim(rtrim(number_format($value, 1, '.', ''), '0'), '.');
		return Locale::current()->isDefault() ? str_replace('.', ',', $text) : $text;
	}
}
