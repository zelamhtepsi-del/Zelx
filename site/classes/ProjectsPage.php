<?php declare(strict_types=1);

namespace ProcessWire;

/** Section listing its child pages (template "project"). */
class ProjectsPage extends ListingPage
{
	public function itemsSelector(): string
	{
		return "parent=$this->id, template=project";
	}
}
