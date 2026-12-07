<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * One artwork. Lives at /works/{name}/ regardless of how many categories it belongs to.
 */
class ArtworkPage extends DefaultPage
{
	/** A work is shown only with at least one photograph. */
	public function hasPublicContent(?Language $language = null): bool
	{
		return $this->primaryImage() !== null;
	}

	/** Selector for published works visible in the current language (optionally one category). */
	public static function catalogSelector(?Page $scope = null): string
	{
		$parts = ['template=artwork', 'images.count>0', 'sort=sort'];
		if ($scope && $scope->id) $parts[] = self::scopeSelector($scope);
		$active = Locale::activeSelector();
		if ($active !== '') $parts[] = $active;
		return implode(', ', $parts);
	}

	/**
	 * Works of a catalogue section (Ceramics, Paintings: the section itself or any of its categories is chosen
	 * in "Категории") or of one category. Works with no category at all belong to Ceramics.
	 */
	public static function scopeSelector(Page $scope): string
	{
		if ($scope->template->name !== 'ceramics') return "categories=$scope->id";
		$ids = array_merge([$scope->id], $scope->children('template=category, include=all')->explode('id'));
		$own = 'categories=' . implode('|', $ids);
		return $scope->path === '/ceramics/' ? "($own), (categories.count=0)" : $own;
	}

	/** The catalogue section this work belongs to (by its first category); Ceramics by default. */
	public function section(): Page
	{
		foreach ($this->get('categories') as $category) {
			if ($category->template->name === 'ceramics') return $category;
			if ($category->parent->template->name === 'ceramics') return $category->parent;
		}
		return wire()->pages->get('/ceramics/');
	}

	/** Dimensions as "62 × 48 × 10 см", or empty when unknown. */
	public function dimensions(): string
	{
		$values = [];
		foreach (['dim_h', 'dim_w', 'dim_d'] as $field) {
			$value = (float) $this->getUnformatted($field);
			if ($value > 0) $values[] = Ui::number($value);
		}
		if (!$values) return trim((string) $this->get('dim_note'));
		$unit = $this->get('dim_unit');
		$unitKey = ($unit && $unit->count()) ? (string) $unit->first()->value : 'cm';
		$text = implode(' × ', $values) . ' ' . Ui::t(in_array($unitKey, ['cm', 'mm', 'm'], true) ? $unitKey : 'cm');
		$note = trim((string) $this->get('dim_note'));
		return $note !== '' ? "$text ($note)" : $text;
	}

	/** Facts shown under the title, in display order; unknown values are omitted. @return array<string,string> */
	public function facts(): array
	{
		$titles = static fn(PageArray $items): string => $items->implode(', ', 'title');
		$facts = [
			Ui::t('year') => $this->get('year') ? (string) $this->get('year') : '',
			Ui::t('materials') => $titles($this->get('materials')),
			Ui::t('technique') => $titles($this->get('techniques')),
			Ui::t('dimensions') => $this->dimensions(),
			Ui::t('availability') => $this->get('availability') instanceof Page ? (string) $this->get('availability')->title : '',
			Ui::t('inventoryNo') => trim((string) $this->get('inventory_no')),
		];
		return array_filter($facts, static fn(string $v): bool => $v !== '');
	}

	/** Public categories of this work in the current language. */
	public function publicCategories(): PageArray
	{
		$out = new PageArray();
		foreach ($this->get('categories') as $category) {
			if (Locale::isAvailable($category, Locale::current())) $out->add($category);
		}
		return $out;
	}

	/** Projects that reference this work (the relation is stored on the project). */
	public function projects(): PageArray
	{
		return wire()->pages->find('template=project, works=' . $this->id . $this->langSuffix());
	}

	public function mailtoInquiry(): string
	{
		$email = trim((string) Ui::settings()->get('email'));
		if ($email === '') return '';
		$subject = Ui::t('inquireSubject', trim($this->title . ($this->get('inventory_no') ? ' (' . $this->get('inventory_no') . ')' : '')));
		$body = Locale::absoluteUrl($this, Locale::current());
		return 'mailto:' . $email . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
	}

	/** schema.org VisualArtwork. */
	public function structuredData(Language $language): array
	{
		$data = [
			'@type' => 'VisualArtwork',
			'@id' => Locale::absoluteUrl($this, $language) . '#artwork',
			'name' => (string) $this->title,
			'url' => Locale::absoluteUrl($this, $language),
			'creator' => ['@id' => Seo::personId()],
		];
		if ($this->get('year')) $data['dateCreated'] = (string) $this->get('year');
		$materials = $this->get('materials')->explode('title');
		if ($materials) $data['artMedium'] = implode(', ', $materials);
		$categories = $this->get('categories')->explode('title');
		if ($categories) $data['artform'] = implode(', ', $categories);
		$unit = $this->get('dim_unit');
		$unitCode = ['cm' => 'CMT', 'mm' => 'MMT', 'm' => 'MTR'][($unit && $unit->count()) ? (string) $unit->first()->value : 'cm'] ?? 'CMT';
		foreach (['dim_w' => 'width', 'dim_h' => 'height', 'dim_d' => 'depth'] as $field => $property) {
			$value = (float) $this->getUnformatted($field);
			if ($value > 0) $data[$property] = ['@type' => 'QuantitativeValue', 'value' => $value, 'unitCode' => $unitCode];
		}
		$description = $this->seoDescription();
		if ($description !== '') $data['description'] = $description;
		$images = [];
		foreach (Media::visible($this, 'images') as $image) {
			$object = ['@type' => 'ImageObject', 'contentUrl' => Media::largeUrl($image, $language), 'creator' => ['@id' => Seo::personId()]];
			$credit = trim((string) $image->get('credit'));
			if ($credit !== '') $object['creditText'] = $credit;
			$object['copyrightNotice'] = '© ' . Ui::t('artistName');
			$images[] = $object;
		}
		if ($images) $data['image'] = $images;
		return $data;
	}

	private function langSuffix(): string
	{
		$active = Locale::activeSelector();
		return $active !== '' ? ", $active" : '';
	}
}
