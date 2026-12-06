<?php declare(strict_types=1);

namespace ProcessWire;

/** Biography page: public once it has text. */
class AboutPage extends DefaultPage
{
	public function hasPublicContent(?Language $language = null): bool
	{
		$language ??= Locale::current();
		return trim(strip_tags((string) $this->getLanguageValue($language, 'body'))) !== ''
			|| trim((string) $this->getLanguageValue($language, 'summary')) !== '';
	}
}
