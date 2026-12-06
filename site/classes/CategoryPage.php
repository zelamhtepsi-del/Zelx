<?php declare(strict_types=1);

namespace ProcessWire;

/** /ceramics/{category}/ — works of one category. */
class CategoryPage extends ListingPage
{
	public function itemsSelector(): string
	{
		return "template=artwork, images.count>0, categories=$this->id, sort=sort";
	}
}
