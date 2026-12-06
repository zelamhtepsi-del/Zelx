<?php declare(strict_types=1);

namespace ProcessWire;

/** /ceramics/ — all published works. */
class CeramicsPage extends ListingPage
{
	public function itemsSelector(): string
	{
		return 'template=artwork, images.count>0, sort=sort';
	}

	/** Categories that currently contain works in the current language, in admin order. */
	public function publicCategories(): PageArray
	{
		$out = new PageArray();
		foreach ($this->children('template=category') as $category) {
			if (Locale::isAvailable($category, Locale::current())) $out->add($category);
		}
		return $out;
	}
}
