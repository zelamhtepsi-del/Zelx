<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * A section that lists other pages. It is public only when it has something to list
 * in the requested language, so empty sections never appear (brief: no empty sections).
 */
abstract class ListingPage extends DefaultPage
{
	/** Selector for the listed items (without language and pagination parts). */
	abstract public function itemsSelector(): string;

	public function items(int $limit = 0): PageArray
	{
		$selector = $this->itemsSelector();
		$active = Locale::activeSelector();
		if ($active !== '') $selector .= ", $active";
		if ($limit > 0) $selector .= ", limit=$limit";
		return wire()->pages->find($selector);
	}

	public function hasPublicContent(?Language $language = null): bool
	{
		$language ??= Locale::current();
		$selector = $this->itemsSelector() . ', limit=1';
		$active = Locale::activeSelector($language);
		if ($active !== '') $selector .= ", $active";
		return wire()->pages->count($selector) > 0;
	}
}
