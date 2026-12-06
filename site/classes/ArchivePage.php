<?php declare(strict_types=1);

namespace ProcessWire;

/** Section listing its child pages (template "collection"). */
class ArchivePage extends ListingPage
{
	public function itemsSelector(): string
	{
		return "parent=$this->id, template=collection";
	}

	/** The archive is always in the menu (brief: every section is reachable); indexed once it has items. */
	public function hasPublicContent(?Language $language = null): bool
	{
		return true;
	}

	public function isIndexable(): bool
	{
		return parent::hasPublicContent();
	}
}
