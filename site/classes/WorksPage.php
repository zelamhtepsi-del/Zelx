<?php declare(strict_types=1);

namespace ProcessWire;

/** /works/ is only the container of artworks; visitors are sent to /ceramics/. */
class WorksPage extends DefaultPage
{
	public function hasPublicContent(?Language $language = null): bool
	{
		return false;
	}
}
