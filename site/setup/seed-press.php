<?php namespace ProcessWire;

/**
 * Creates the press items and organisations listed in site/setup/content/press.php.
 *
 *   php site/setup/seed-press.php            create what is missing, never touch existing pages
 *   php site/setup/seed-press.php --update   also overwrite existing pages with the file's values
 *
 * Verified entries are published (RU and EN); unverified ones are created as drafts.
 * Content only: fields and templates come from schema.php.
 */

if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__, 2);
if (!isset($_SERVER['HTTP_HOST'])) $_SERVER['HTTP_HOST'] = 'localhost';
include "$root/index.php";
/** @var ProcessWire $wire */

$update = in_array('--update', $argv, true);
$data = require __DIR__ . '/content/press.php';
$pages = $wire->pages;
$ru = $wire->languages->getDefault();
$en = $wire->languages->get('en');
$orgParent = $pages->get('/tools/organizations/');
$pressParent = $pages->get('/press/');
if (!$orgParent->id || !$pressParent->id) throw new WireException('Run schema.php first.');

/** Existing page by name, or a new one; null when it exists and must not be changed. */
$prepare = static function (Page $parent, string $name, string $template) use ($pages, $update): ?Page {
	$page = $pages->get("parent=$parent, name=$name, include=all");
	if ($page->id && !$update) return null;
	if (!$page->id) {
		$page = new Page();
		$page->template = $template;
		$page->parent = $parent;
		$page->name = $name;
	}
	$page->of(false);
	return $page;
};

$created = $updated = 0;
$orgIds = [];
$sort = 0;
foreach ($data['organizations'] as $key => [$titleRu, $titleEn, $press, $collab, $featured, $link, $note]) {
	$org = $prepare($orgParent, $key, 'organization');
	if (!$org) { $orgIds[$key] = $pages->get("parent=$orgParent, name=$key, include=all")->id; $sort++; continue; }
	$isNew = !$org->id;
	$org->title->setLanguageValue($ru, $titleRu);
	$org->title->setLanguageValue($en, (string) $titleEn);
	$org->set('is_press', $press ? 1 : 0);
	$org->set('is_collaboration', $collab ? 1 : 0);
	$org->set('featured', $featured ? 1 : 0);
	$org->set('link_url', $link);
	$org->note->setLanguageValue($ru, $note);
	$org->sort = $sort++;
	$pages->save($org);
	$orgIds[$key] = $org->id;
	$isNew ? $created++ : $updated++;
}

foreach ($data['items'] as $key => $item) {
	$page = $prepare($pressParent, $key, 'press-item');
	if (!$page) continue;
	$isNew = !$page->id;
	$page->title->setLanguageValue($ru, $item['title']);
	$page->title->setLanguageValue($en, $item['title_en'] ?? $item['title']);
	$page->set('organization', $orgIds[$item['org']] ?? null);
	$page->set('pub_date', $item['date'] !== '' ? strtotime($item['date'] . ' 12:00:00') : '');
	$page->set('link_url', $item['url']);
	$page->set('link_url_en', $item['url_en'] ?? '');
	[$summaryRu, $summaryEn] = $item['summary'] ?? ['', ''];
	$page->summary->setLanguageValue($ru, $summaryRu);
	$page->summary->setLanguageValue($en, $summaryEn);
	if ($item['verified']) {
		$page->removeStatus(Page::statusUnpublished);
		$page->set("status$en->id", 1);
	} else {
		$page->addStatus(Page::statusUnpublished);
		$page->set("status$en->id", 0);
	}
	$pages->save($page);
	$isNew ? $created++ : $updated++;
}

echo "Press: $created created, $updated updated", $update ? '' : ' (existing pages left as they are; --update to overwrite)', "\n";
