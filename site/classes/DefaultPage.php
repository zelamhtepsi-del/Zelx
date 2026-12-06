<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Base class for every page (ProcessWire uses DefaultPage when a template has no own class).
 * Holds the presentation rules shared by all content: SEO texts, primary image.
 */
class DefaultPage extends Page
{
	/** Does the page have enough content to be shown publicly in this language? */
	public function hasPublicContent(?Language $language = null): bool
	{
		return true;
	}

	/** Worth indexing? A section that is open but still empty (archive, contact) is shown with noindex. */
	public function isIndexable(): bool
	{
		return true;
	}

	public function primaryImage(): ?Pageimage
	{
		return Media::visible($this, 'images')[0] ?? null;
	}

	public function seoTitle(): string
	{
		$custom = trim((string) $this->get('seo_title'));
		if ($custom !== '') return $custom;
		$name = Ui::t('artistName');
		$title = trim((string) $this->get('title'));
		return $this->id === 1 ? $name : "$title — $name";
	}

	public function seoDescription(): string
	{
		foreach (['seo_description', 'summary'] as $field) {
			$value = trim((string) $this->get($field));
			if ($value !== '') return Ui::excerpt($value, 180);
		}
		$body = trim(strip_tags((string) $this->get('body')));
		if ($body !== '') return Ui::excerpt($body, 180);
		return Ui::excerpt((string) Ui::settings()->get('summary'), 180);
	}

	/** Page-tree label in the admin: thumbnail, title and where the item belongs. */
	public function getPageListLabel()
	{
		return Admin::pageListLabel($this);
	}

	/** Image used for Open Graph and structured data. */
	public function shareImage(): ?Pageimage
	{
		$fallback = Ui::settings()->get('og_image');
		return $this->primaryImage() ?? ($fallback instanceof Pageimage ? $fallback : null);
	}
}
