<?php declare(strict_types=1);

namespace ProcessWire;

/** Section listing its child pages (template "collection"). */
class ArchivePage extends ListingPage
{
	public function itemsSelector(): string
	{
		return "parent=$this->id, template=collection";
	}
}
