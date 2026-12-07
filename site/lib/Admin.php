<?php declare(strict_types=1);

namespace ProcessWire;

/**
 * Editor conveniences in the admin:
 *  - page tree labels with a thumbnail and where the item belongs;
 *  - the "Где на сайте" panel on the edit screen (public URLs on both domains and every
 *    place the item is shown, with the reason when it is not shown);
 *  - the Inbox: drop photos first, then send them to works, projects or collections.
 */
final class Admin
{
	/** Templates whose page-tree labels get a thumbnail and status. */
	private const LABELLED = ['artwork', 'project', 'collection', 'category', 'about', 'press-item', 'inbox'];

	/** Page tree label (HTML). Empty string = default ProcessWire label. */
	public static function pageListLabel(Page $page): string
	{
		if (!in_array($page->template->name, self::LABELLED, true)) return '';
		$title = Ui::e((string) ($page->getLanguageValue(wire()->languages->getDefault(), 'title') ?: $page->name));
		$extra = [];
		$thumb = '';
		$field = $page->template->name === 'inbox' ? 'inbox' : 'images';
		if ($page->template->hasField($field)) {
			$images = $page->getUnformatted($field);
			$count = $images->count();
			$first = $images->first();
			if ($first) {
				$small = $first->height(64);
				$thumb = '<img src="' . Ui::e($small->url) . '" alt="" height="32" style="height:32px;width:auto;vertical-align:middle;margin:-6px 8px -4px 0">';
			}
			if ($count || $page->template->name !== 'press-item') $extra[] = $count ? "$count фото" : 'нет фото';
		}
		if ($page->template->name === 'press-item') {
			$organization = $page->get('organization');
			$date = (int) $page->getUnformatted('pub_date');
			array_unshift($extra, ...array_filter([
				$organization instanceof Page && $organization->id ? (string) $organization->title : 'издание не указано',
				$date ? date('Y', $date) : '',
			]));
		}
		if ($page->template->name === 'artwork') {
			$categories = $page->get('categories')->implode(', ', 'title');
			array_unshift($extra, $categories !== '' ? $categories : 'без категории');
		}
		if ($page->template->name === 'category') {
			$extra[] = wire()->pages->count("template=artwork, categories=$page, include=all") . ' работ';
		}
		if ($page->template->name !== 'inbox') {
			$en = wire()->languages->get('en');
			$extra[] = Locale::isAvailable($page, $en) ? 'EN ✓' : 'EN —';
		}
		$muted = $extra ? ' <small style="opacity:.6">· ' . Ui::e(implode(' · ', $extra)) . '</small>' : '';
		return $thumb . $title . $muted;
	}

	/** HTML of the "Где на сайте" panel for the page editor. */
	public static function wherePanel(Page $page): string
	{
		$pages = wire()->pages;
		$rows = [];
		// Items without a page of their own (publications) are shown on their parent's page.
		$urlPage = $page->template->name === 'press-item' ? $page->parent : $page;
		foreach (Locale::all() as $language) {
			$code = strtoupper(Locale::code($language));
			$url = Locale::absoluteUrl($urlPage, $language);
			$reason = self::hiddenReason($page, $language);
			$rows[] = '<tr><th style="width:3em">' . $code . '</th><td>'
				. ($reason === null
					? '<a href="' . Ui::e($url) . '" target="_blank" rel="noopener">' . Ui::e($url) . '</a> — <strong style="color:#2e7d32">показывается</strong>'
					: '<span style="opacity:.7">' . Ui::e($url) . '</span> — <strong style="color:#b3261e">не показывается:</strong> ' . Ui::e($reason))
				. '</td></tr>';
		}

		$places = [];
		$add = static function (Page $where, string $label) use (&$places): void {
			$places[] = [$where, $label];
		};
		$name = $page->template->name;
		if ($name === 'artwork') {
			$section = $page instanceof ArtworkPage ? $page->section() : $pages->get('/ceramics/');
			$add($section, 'Каталог «' . $section->title . '» — все работы');
			foreach ($page->get('categories') as $category) $add($category, 'Категория «' . $category->title . '»');
			foreach ($page->get('collections_ref') as $collection) $add($collection, 'Коллекция «' . $collection->title . '»');
			foreach ($pages->find("template=project|collection, works=$page, include=all") as $item) $add($item, ($item->template->name === 'project' ? 'Проект' : 'Коллекция') . ' «' . $item->title . '»');
			if ($pages->count("id=1, featured_works=$page")) $add($pages->get('/'), 'Главная — «Избранные работы»');
		} elseif ($name === 'project') {
			$add($page->parent, 'Список «' . $page->parent->title . '»');
			if ($pages->count("id=1, featured_projects=$page")) $add($pages->get('/'), 'Главная — «Проекты и коллаборации»');
		} elseif ($name === 'collection') {
			$add($page->parent, 'Список «' . $page->parent->title . '»');
			if ($pages->count("id=1, featured_archive=$page")) $add($pages->get('/'), 'Главная — «Архив моды»');
		} elseif ($name === 'press-item') {
			$add($page->parent, 'Страница «' . $page->parent->title . '» (у публикации нет своей страницы)');
		} elseif ($name === 'category') {
			$count = $pages->count("template=artwork, categories=$page, include=all");
			$add($page->parent, "Меню каталога «{$page->parent->title}». Работ в категории: $count (включая черновики)");
		} elseif (in_array($name, ['about', 'contact', 'projects', 'archive', 'press', 'ceramics'], true)) {
			$add($pages->get('/'), 'Главное меню сайта');
		}

		$list = '';
		foreach ($places as [$where, $label]) {
			$links = [];
			foreach (Locale::all() as $language) {
				if (!Locale::isAvailable($where, $language)) continue;
				$links[] = '<a href="' . Ui::e(Locale::absoluteUrl($where, $language)) . '" target="_blank" rel="noopener">' . strtoupper(Locale::code($language)) . '</a>';
			}
			$list .= '<li>' . Ui::e($label) . ($links ? ' — ' . implode(' · ', $links) : ' <span style="opacity:.6">(этот раздел пока не показывается на сайте)</span>') . '</li>';
		}

		$hint = '';
		if ($page->template->hasField('images')) {
			$hint = '<p class="description">Первое фото — главное: оно стоит на обложке в каталоге, в превью для соцсетей и поиска. Порядок меняется перетаскиванием.</p>';
		}
		return '<table class="uk-table uk-table-small uk-table-divider" style="margin:0 0 8px">' . implode('', $rows) . '</table>'
			. ($list !== '' ? '<p style="margin:12px 0 4px"><strong>Где ещё видно:</strong></p><ul style="margin:0">' . $list . '</ul>' : '')
			. $hint;
	}

	/** Why the page is not shown in a language, or null when it is shown. */
	public static function hiddenReason(Page $page, Language $language): ?string
	{
		if ($page->isUnpublished()) return 'черновик — нажмите «Опубликовать»';
		if ($page->isTrash()) return 'страница в корзине';
		if ($page->template->name === 'press-item') {
			if (!$language->isDefault() && !$page->get("status$language->id")) {
				return 'английская версия выключена — включите «Active» для English на вкладке «Настройки»';
			}
			return Locale::isAvailable($page->parent, $language) ? null : 'страница «' . $page->parent->title . '» пока не показывается';
		}
		if (!$page->viewable($language, false) && !$page->template->filenameExists()) return 'служебная страница, на сайте не выводится';
		if ($page->template->name === 'works') return 'служебный раздел, работы открываются по своим адресам';
		if (!$language->isDefault() && !$page->get("status$language->id")) {
			return 'английская версия выключена — заполните вкладки EN и включите «Active» для English на вкладке «Настройки»';
		}
		if (!Locale::isAvailable($page, $language)) {
			return match ($page->template->name) {
				'artwork' => 'нет ни одной фотографии',
				'about', 'basic-page' => 'нет текста на этом языке',
				'contact' => 'не указана почта (здесь или в «Настройках сайта»)',
				'ceramics', 'category', 'projects', 'archive', 'collections', 'press' => 'в разделе пока нет опубликованных материалов',
				default => $page->isHidden() ? 'страница скрыта' : 'нет содержимого',
			};
		}
		return null;
	}

	/**
	 * Move photos out of the Inbox into their target pages. Called after the Inbox is saved.
	 * Each photo goes to its own "move_to" target, else to the page-level target,
	 * else to a newly created draft work when a title for it was entered.
	 */
	public static function processInbox(Page $inbox): void
	{
		static $running = false;
		if ($running) return;
		$running = true;
		try {
			self::moveInboxImages($inbox);
		} finally {
			$running = false;
		}
	}

	private static function moveInboxImages(Page $inbox): void
	{
		$wire = wire();
		$inbox->of(false);
		$images = $inbox->getUnformatted('inbox');
		if (!$images->count()) return;
		$default = self::pageValue($inbox->getUnformatted('move_to'));
		$newTitle = trim((string) $inbox->getUnformatted('new_work_title'));
		$credit = trim((string) $inbox->getUnformatted('photo_credit'));

		$needsDefault = false;
		foreach ($images as $image) {
			if (!self::pageValue($image->get('move_to'))) $needsDefault = true;
		}
		if (!$default && $newTitle !== '' && $needsDefault) {
			$default = self::createDraftWork($newTitle);
			$wire->message('Создана работа-черновик «' . $newTitle . '».');
		}

		$moved = [];
		$remove = [];
		foreach ($images as $image) {
			if (!is_file($image->filename)) { // a record without its file: just drop it
				$remove[] = $image;
				continue;
			}
			$target = self::pageValue($image->get('move_to')) ?? $default;
			if (!$target || !$target->template->hasField('images')) continue;
			$copy = self::copyImage($image, $target, $credit);
			if (!$copy) {
				$wire->error('Не удалось перенести «' . $image->basename . '» в «' . $target->title . '».');
				continue;
			}
			$moved[$target->id] = ($moved[$target->id] ?? 0) + 1;
			$remove[] = $image;
		}
		foreach ($remove as $image) $images->delete($image);
		$inbox->set('move_to', null);
		$inbox->set('new_work_title', '');
		if ($moved) $inbox->set('photo_credit', '');
		$wire->pages->save($inbox, ['quiet' => true, 'noHooks' => true]);

		foreach ($moved as $id => $count) {
			$target = $wire->pages->get($id);
			$wire->message(sprintf('%d фото → «%s». Открыть: %s', $count, $target->title, $target->editUrl), Notice::allowMarkup);
		}
		$left = $images->count();
		if ($left) $wire->message("Во входящих осталось фото: $left. Выберите для них, куда перенести, и сохраните.");
	}

	/**
	 * Copy one image (file, alt texts and photographer per language) to the end of the target's photos.
	 * The photo's own "Автор фото" wins; otherwise $credit (the Inbox-wide one) is used.
	 */
	private static function copyImage(Pageimage $image, Page $target, string $credit = ''): ?Pageimage
	{
		$target->of(false);
		$targetImages = $target->getUnformatted('images');
		// Copy under its final, meaningful name first, so the page is saved once.
		$tmpDir = wire()->config->paths->cache . 'inbox-move/';
		wire()->files->mkdir($tmpDir, true);
		$tmp = $tmpDir . Media::seoBasename($targetImages, $target, $image->ext());
		if (!wire()->files->copy($image->filename, $tmp)) return null;
		$before = $targetImages->count();
		$targetImages->add($tmp);
		wire()->files->unlink($tmp);
		if ($targetImages->count() === $before) return null;
		/** @var Pageimage $copy */
		$copy = $targetImages->last();
		$ownCredit = $image->get('credit');
		$creditField = wire()->fields->get('credit');
		foreach (wire()->languages as $language) {
			$text = (string) $image->description($language);
			if ($text !== '') $copy->description($language, $text);
		}
		if ($creditField) {
			$value = $copy->get('credit');
			if (!$value instanceof LanguagesValueInterface) $value = $creditField->type->getBlankValue($target, $creditField);
			foreach (wire()->languages as $language) {
				$name = $ownCredit instanceof LanguagesValueInterface ? trim((string) $ownCredit->getLanguageValue($language->id)) : '';
				if ($name === '' && $language->isDefault()) $name = $credit;
				if ($name !== '') $value->setLanguageValue($language->id, $name);
			}
			$copy->set('credit', $value);
		}
		wire()->pages->save($target, 'images');
		return $copy; // sizes and WebP are built in the background (Media::warm)
	}

	/** Names for the "Автор фото" suggestions: configured ones plus every credit already used on the site. */
	public static function creditSuggestions(): array
	{
		$names = wire()->config->site['photoCredits'] ?? [];
		$field = wire()->fields->get('credit');
		if ($field) {
			$key = '_' . $field->id;
			foreach (['images', 'inbox'] as $table) {
				if (!wire()->fields->get($table)) continue;
				$query = wire()->database->query("SELECT filedata FROM field_$table WHERE filedata LIKE '%\"$key\"%'");
				foreach ($query->fetchAll(\PDO::FETCH_COLUMN) as $json) {
					$value = json_decode((string) $json, true)[$key] ?? '';
					$name = trim((string) (is_array($value) ? ($value['data'] ?? '') : $value));
					if ($name !== '') $names[] = $name;
				}
			}
		}
		$names = array_values(array_unique($names));
		sort($names, SORT_LOCALE_STRING);
		return $names;
	}

	private static function createDraftWork(string $title): Page
	{
		$wire = wire();
		$work = new Page();
		$work->template = 'artwork';
		$work->parent = $wire->pages->get('/works/');
		$work->of(false);
		$work->title->setLanguageValue($wire->languages->getDefault(), $title);
		$work->name = $wire->sanitizer->pageName($title, Sanitizer::translate) ?: 'work';
		$work->addStatus(Page::statusUnpublished);
		$work->save();
		return $work;
	}

	private static function pageValue(mixed $value): ?Page
	{
		if ($value instanceof PageArray) $value = $value->first();
		if (is_int($value) || (is_string($value) && ctype_digit($value))) $value = wire()->pages->get((int) $value);
		return $value instanceof Page && $value->id ? $value : null;
	}
}
