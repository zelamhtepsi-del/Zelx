<?php declare(strict_types=1);

namespace ProcessWire;

/** Text page (privacy, copyright): public once it has text. */
class BasicPagePage extends DefaultPage
{
	public function hasPublicContent(?Language $language = null): bool
	{
		$language ??= Locale::current();
		return trim(strip_tags((string) $this->getLanguageValue($language, 'body'))) !== '';
	}
}
