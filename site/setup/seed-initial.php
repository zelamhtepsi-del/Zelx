<?php namespace ProcessWire;

/**
 * First fill of the site: works, projects, home and about from site/setup/content/initial.php,
 * photos from a folder prepared by deploy/fetch-media.py (<key>.jpg).
 *
 *   php site/setup/seed-initial.php <photo folder>
 *
 * Runs on every deploy and changes nothing the owner has edited: each page is created once
 * (SetupPages registry — what the owner deletes is not created again), and on the home and
 * about pages only empty fields are filled, once. The author's portrait comes from the repository
 * (content/about-portrait.jpg); without the photo folder only it is added.
 */

if (PHP_SAPI !== 'cli') exit(1);
$dir = rtrim((string) ($argv[1] ?? ''), '/');
$root = dirname(__DIR__, 2);
if (!isset($_SERVER['HTTP_HOST'])) $_SERVER['HTTP_HOST'] = 'localhost';
include "$root/index.php";
/** @var ProcessWire $wire */

require __DIR__ . '/SetupPages.php';
$data = require __DIR__ . '/content/initial.php';
$pages = $wire->pages;
$languages = $wire->languages;
$ru = $languages->getDefault();
$en = $languages->get('en');
$creditField = $wire->fields->get('credit');

// Author's portrait on the about page (kept in the repository, not on the Disk): added once,
// only when the page has no images; what the owner removes or replaces stays as she left it.
$about = SetupPages::path('/about/');
$portraitFile = __DIR__ . '/content/about-portrait.jpg';
if ($about->id && is_file($portraitFile) && SetupPages::find('initial:about-portrait', fn() => null) === null) {
	$about->of(false);
	$images = $about->getUnformatted('images');
	if (!$images->count()) {
		$tmpDir = $wire->config->paths->cache . 'seed-initial/';
		$wire->files->mkdir($tmpDir, true);
		$tmp = $tmpDir . Media::seoBasename($images, $about, 'jpg');
		$wire->files->copy($portraitFile, $tmp);
		$images->add($tmp);
		$wire->files->unlink($tmp);
		$portrait = $images->last();
		Media::normalize($portrait);
		$portrait->description($ru, 'Асия Бареева');
		$portrait->description($en, 'Asiya Bareeva');
		$pages->save($about);
		echo "Initial content: about portrait added\n";
	}
	SetupPages::remember('initial:about-portrait', $about);
}

// Facts and the quote on the about page (owner's texts, content/initial.php): once, only into empty fields.
if ($about->id && SetupPages::find('initial:about-facts', fn() => null) === null) {
	$about->of(false);
	$filled = false;
	foreach (['facts', 'quote', 'quote_source'] as $field) {
		if (!$about->template->hasField($field) || !isset($data['about'][$field])) continue;
		if (trim((string) $about->getLanguageValue($ru, $field)) !== '') continue;
		$about->$field->setLanguageValue($ru, $data['about'][$field][0]);
		$about->$field->setLanguageValue($en, $data['about'][$field][1]);
		$filled = true;
	}
	if ($filled) { $pages->save($about); echo "Initial content: about facts and quote filled\n"; }
	SetupPages::remember('initial:about-facts', $about);
}

if ($dir === '' || !is_dir($dir)) { echo "Initial content: no photo folder, skipped\n"; exit(0); }

$photo = static function (string $key) use ($dir, $data): string {
	$file = "$dir/$key.jpg";
	if (!isset($data['photos'][$key]) || !is_file($file)) throw new WireException("Photo $key is missing in $dir");
	return $file;
};

/** Adds photos to an image field with meaningful names, alt text (both languages) and the photographer. */
$addPhotos = static function (Page $page, string $field, array $keys, array $alt = []) use ($photo, $data, $wire, $ru, $en, $creditField): void {
	$images = $page->getUnformatted($field);
	$tmpDir = $wire->config->paths->cache . 'seed-initial/';
	$wire->files->mkdir($tmpDir, true);
	foreach ($keys as $key) {
		$tmp = $tmpDir . Media::seoBasename($images, $page, 'jpg');
		$wire->files->copy($photo($key), $tmp);
		$images->add($tmp);
		$wire->files->unlink($tmp);
		/** @var Pageimage $image */
		$image = $images->last();
		if ($alt) {
			$image->description($ru, $alt[0]);
			$image->description($en, $alt[1]);
		}
		$credit = $data['photos'][$key][1];
		if ($credit !== '' && $creditField) {
			$value = $image->get('credit');
			if (!$value instanceof LanguagesValueInterface) $value = $creditField->type->getBlankValue($page, $creditField);
			$value->setLanguageValue($ru->id, $credit);
			$image->set('credit', $value);
		}
	}
};

$paragraphs = static fn(array $list): string => implode("\n", array_map(static fn(string $p): string => '<p>' . htmlspecialchars($p, ENT_NOQUOTES, 'UTF-8') . '</p>', $list));
$setText = static function (Page $page, string $field, array $values) use ($ru, $en): void {
	$page->$field->setLanguageValue($ru, $values[0]);
	$page->$field->setLanguageValue($en, $values[1]);
};

/** New page under $parent, created once; null when it exists or the owner deleted it. */
$create = static function (string $key, Page $parent, string $template, string $name) use ($pages): ?Page {
	if (SetupPages::find($key, fn() => $pages->get("parent=$parent, name=$name, include=all")) !== null) return null;
	$page = new Page();
	$page->template = $template;
	$page->parent = $parent;
	$page->name = $name;
	$page->of(false);
	return $page;
};

$works = [];
$created = 0;
$worksParent = SetupPages::path('/works/');
$ceramics = SetupPages::path('/ceramics/');
foreach (array_reverse($data['works'], true) as $name => [$titleRu, $titleEn, $category, $keys]) {
	$page = $create("initial:work:$name", $worksParent, 'artwork', $name);
	if ($page) {
		$page->title->setLanguageValue($ru, $titleRu);
		$page->title->setLanguageValue($en, $titleEn);
		$categoryPage = $pages->get("parent=$ceramics, name=$category, include=all");
		if ($categoryPage->id) $page->categories->add($categoryPage);
		$pages->save($page); // the page needs an id before files are added
		$addPhotos($page, 'images', $keys, ["Асия Бареева. $titleRu", "Asiya Bareeva. $titleEn"]);
		$page->set("status$en->id", 1);
		$pages->save($page);
		SetupPages::remember("initial:work:$name", $page);
		$created++;
	}
	$works[$name] = SetupPages::find("initial:work:$name", fn() => null);
}

$projectsParent = SetupPages::path('/projects/');
$projects = [];
foreach ($data['projects'] as $name => $item) {
	$page = $create("initial:project:$name", $projectsParent, 'project', $name);
	if ($page) {
		$setText($page, 'title', $item['title']);
		if (isset($item['summary'])) $setText($page, 'summary', $item['summary']);
		if (isset($item['body'])) $setText($page, 'body', [$paragraphs($item['body'][0]), $paragraphs($item['body'][1])]);
		if (isset($item['credits'])) $setText($page, 'credits', $item['credits']);
		if (isset($item['year'])) $page->set('year', $item['year']);
		if (isset($item['type'])) {
			$type = $pages->get("parent=" . SetupPages::path('/tools/project-types/') . ", name=$item[type], include=all");
			if ($type->id) $page->set('project_type', $type);
		}
		$pages->save($page);
		$addPhotos($page, 'images', $item['photos']);
		foreach ($item['works'] ?? [] as $work) {
			if (($works[$work] ?? null) instanceof Page && $works[$work]->id) $page->works->add($works[$work]);
		}
		foreach ($item['organizations'] ?? [] as $org) {
			$orgPage = SetupPages::find("organization:$org", fn() => null);
			if ($orgPage && $orgPage->id) $page->organizations_ref->add($orgPage);
		}
		$page->set("status$en->id", 1);
		$pages->save($page);
		SetupPages::remember("initial:project:$name", $page);
		$created++;
	}
	$projects[$name] = SetupPages::find("initial:project:$name", fn() => null);
}

// Home and about: fill only empty fields, and only once.
$home = $pages->get(1);
if (SetupPages::find('initial:home', fn() => null) === null) {
	$home->of(false);
	$h = $data['home'];
	if (!count($home->getUnformatted('video_poster'))) $addPhotos($home, 'video_poster', [$h['poster']], $h['poster_alt']);
	if (!count($home->getUnformatted('video_poster_mobile'))) $addPhotos($home, 'video_poster_mobile', [$h['poster_mobile']], $h['poster_alt']);
	if (trim((string) $home->getLanguageValue($ru, 'summary')) === '') $setText($home, 'summary', $h['summary']);
	if (!$home->featured_works->count()) foreach ($h['works'] as $w) if (($works[$w] ?? null)?->id) $home->featured_works->add($works[$w]);
	if (!$home->featured_projects->count()) foreach ($h['projects'] as $p) if (($projects[$p] ?? null)?->id) $home->featured_projects->add($projects[$p]);
	$pages->save($home);
	SetupPages::remember('initial:home', $home);
	echo "Initial content: home filled\n";
}
$about = SetupPages::path('/about/');
if ($about->id && SetupPages::find('initial:about', fn() => null) === null) {
	$about->of(false);
	if (trim((string) $about->getLanguageValue($ru, 'summary')) === '' && trim(strip_tags((string) $about->getLanguageValue($ru, 'body'))) === '') {
		$setText($about, 'summary', $data['about']['summary']);
		$setText($about, 'body', [$paragraphs($data['about']['body'][0]), $paragraphs($data['about']['body'][1])]);
		$about->set("status$en->id", 1);
		$pages->save($about);
	}
	SetupPages::remember('initial:about', $about);
	echo "Initial content: about filled\n";
}

echo "Initial content: $created page(s) created\n";
