<?php namespace ProcessWire;

/**
 * Runs when the requested page is known, before rendering. All site-wide behaviour lives here:
 * language by host, publication guard, editorial checks, image upload handling, sitemap/robots.
 *
 * @var ProcessWire $wire
 * @var Config $config
 * @var Page $page
 * @var User $user
 * @var Languages|null $languages
 */

$languages = $wire->languages;
if (!$languages) return; // during the very first schema run, before LanguageSupport exists

$isAdmin = $page->template->name === 'admin';

// 1. Language is decided by host, on the server, before any HTML is produced.
if (!$config->cli) {
	$hostLanguage = Locale::forHost((string) $config->httpHost);
	if ($isAdmin) {
		// The admin is served from one host only (one session, one login).
		$adminLanguage = $config->site['adminLanguage'] === 'default' ? $languages->getDefault() : $languages->get($config->site['adminLanguage']);
		if ($hostLanguage->id !== $adminLanguage->id) {
			$wire->session->location($config->site['scheme'] . '://' . Locale::host($adminLanguage) . $_SERVER['REQUEST_URI'], 301);
		}
	} else {
		$user->language = $hostLanguage;
		if (!Seo::indexable()) header('X-Robots-Tag: noindex, nofollow');
	}
}

// 2. Publication guard for the rendered page: missing translation or empty section → 404.
//    Editors may still preview drafts they can edit.
$wire->addHookBefore('Page::render', function (HookEvent $event) {
	$page = $event->object;
	if ($page->id !== $event->wire('page')->id || $page->template->name === 'admin') return;
	if ($page->id === (int) $event->wire('config')->http404PageID) return;
	if ($page->template->name === 'works') $event->wire('session')->location('/ceramics/', 301);
	if (!Locale::isAvailable($page, Locale::current()) && !$page->editable()) throw new Wire404Exception();
});

// 3. A translation may be published only when its essential fields are filled in.
$wire->addHookAfter('Pages::saveReady', function (HookEvent $event) {
	/** @var Page $page */
	$page = $event->arguments(0);
	$languages = $event->wire('languages');
	if ($page->template->name === 'organization') {
		// Names of publications and partners read the same on both domains: always active in every language,
		// an empty English name falls back to the original. Visibility on the home page is the "featured" box.
		foreach ($languages as $language) {
			if (!$language->isDefault()) $page->set("status$language->id", 1);
		}
		return;
	}
	foreach ($languages as $language) {
		if ($language->isDefault() || !$page->get("status$language->id")) continue;
		if (!$page->template->hasField('title') || in_array($page->template->name, ['admin', 'user', 'role', 'permission', 'language'], true)) continue;
		$missing = [];
		if (trim((string) $page->getLanguageValue($language, 'title')) === '') $missing[] = 'название';
		if ($page->template->name === 'artwork' && $page->template->hasField('images')) {
			$first = Media::visible($page, 'images')[0] ?? null;
			if ($first && trim((string) $first->description($language)) === '') $missing[] = 'описание (alt) основной фотографии';
		}
		if ($missing) {
			$page->set("status$language->id", 0);
			$event->wire()->warning(sprintf(
				'Версия «%s» не опубликована: заполните на вкладке %s — %s.',
				$page->getLanguageValue($languages->getDefault(), 'title'), $language->title, implode(', ', $missing)
			));
		}
	}
});

// 4. New works appear first in the catalog; the order can then be changed by drag and drop.
$wire->addHookAfter('Pages::added', function (HookEvent $event) {
	$page = $event->arguments(0);
	if ($page->template->name === 'artwork') $event->wire('pages')->sort($page, 0);
});

// 5. Uploads: normalise orientation and colour, give a meaningful file name, prebuild variants.
$wire->addHookAfter('InputfieldImage::fileAdded', function (HookEvent $event) {
	/** @var Pageimage $image */
	$image = $event->arguments(0);
	$page = $image->page;
	$warning = Media::normalize($image);
	if ($warning) $event->wire()->warning($warning);
	$fieldName = $image->field ? $image->field->name : '';
	if ($fieldName === 'inbox') return; // variants are built once the photo reaches its page
	if ($fieldName === 'images' && !str_starts_with($image->basename, 'asiya-bareeva-')) {
		$image->rename(Media::seoBasename($image->pagefiles, $page, $image->ext(), $image));
	}
	// Variants (sizes + WebP) are built in the background: see the LazyCron hook below.
});

// 6. The CMS is not an image editor: hide actions that alter the artwork (colour filters, flips).
$wire->addHookAfter('InputfieldImage::getFileActions', function (HookEvent $event) {
	$actions = $event->return;
	foreach (['bw', 'sep', 'fv', 'fh', 'fb', 'x50'] as $action) unset($actions[$action]);
	$event->return = $actions;
});

// 7. Admin: "Где на сайте" panel on top of the content tab, and the Inbox.
$wire->addHookAfter('ProcessPageEdit::buildFormContent', function (HookEvent $event) {
	$page = $event->object->getPage();
	if ($page->template->name === 'inbox') {
		// "Автор фото": suggest names already used, so the same photographer is spelled the same way.
		$credit = $event->return->getChildByName('photo_credit');
		if ($credit) {
			$options = '';
			foreach (Admin::creditSuggestions() as $name) $options .= '<option value="' . Ui::e($name) . '">';
			$credit->attr('list', 'photo-credit-names');
			$credit->appendMarkup('<datalist id="photo-credit-names">' . $options . '</datalist>');
		}
		return;
	}
	if (!$page instanceof DefaultPage || in_array($page->template->name, ['tools', 'directory', 'tag', 'organizations', 'organization', 'settings'], true)) return;
	/** @var InputfieldMarkup $panel */
	$panel = $event->wire('modules')->get('InputfieldMarkup');
	$panel->attr('name', '_where_on_site');
	$panel->label = 'Где на сайте';
	$panel->icon = 'eye';
	$panel->collapsed = Inputfield::collapsedNo;
	$panel->value = Admin::wherePanel($page);
	$event->return->prepend($panel);
});
// Background image variants: a small batch every minute, triggered by any page view (admin included).
$wire->addHookAfter('LazyCron::everyMinute', function () {
	Media::warm(20);
});
// The Inbox is processed once the editor has fully saved it, just before the redirect.
$wire->addHookBefore('ProcessPageEdit::processSaveRedirect', function (HookEvent $event) {
	$page = $event->object->getPage();
	if ($page->template->name === 'inbox') Admin::processInbox($page);
});

// 8. Per-host sitemap and robots (dynamic, so publishing/unpublishing updates them at once).
$wire->addHook('/sitemap.xml', function () {
	header('Content-Type: application/xml; charset=utf-8');
	return Seo::sitemap();
});
$wire->addHook('/robots.txt', function () {
	header('Content-Type: text/plain; charset=utf-8');
	return Seo::robots();
});
