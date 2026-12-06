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

require __DIR__ . '/SetupPages.php';
$update = in_array('--update', $argv, true);
$data = require __DIR__ . '/content/press.php';
$pages = $wire->pages;
$ru = $wire->languages->getDefault();
$en = $wire->languages->get('en');
$orgParent = SetupPages::path('/tools/organizations/');
$pressParent = SetupPages::path('/press/');
if (!$orgParent->id || !$pressParent->id) throw new WireException('Run schema.php first.');

/**
 * Page for an entry of the file: new, or existing (only with --update); null — leave it alone.
 * Each entry is created once (SetupPages): what the owner deleted in the admin is not created again.
 */
$prepare = static function (Page $parent, string $kind, string $name, string $template) use ($pages, $update): ?Page {
	$page = SetupPages::find("$kind:$name", fn() => $pages->get("parent=$parent, name=$name, include=all"));
	if ($page instanceof NullPage || ($page && !$update)) return null;
	if (!$page) {
		$page = new Page();
		$page->template = $template;
		$page->parent = $parent;
		$page->name = $name;
	}
	$page->of(false);
	return $page;
};
$remember = static function (string $kind, string $name, Page $page): void {
	SetupPages::remember("$kind:$name", $page);
};

/** Relation type of an organisation: press, collaboration, gallery or event. */
$kindOf = static function (string $key, bool $press, bool $collab) use ($data): string {
	return $data['kinds'][$key] ?? ($press ? 'press' : ($collab ? 'collaboration' : 'press'));
};
/**
 * Fills what is still empty on an organisation, without overwriting the owner's edits:
 * the relation type and, once, the monochrome logo from content/logos/<key>.png.
 */
$completeOrg = static function (Page $org, string $key, bool $press, bool $collab) use ($pages, $kindOf): void {
	$org->of(false);
	$changed = false;
	$relation = $org->get('relation');
	if (!$relation || !count($relation)) {
		$org->set('relation', $kindOf($key, $press, $collab));
		$changed = true;
	}
	$file = __DIR__ . "/content/logos/$key.png";
	if (is_file($file) && SetupPages::find("logo:$key", fn() => null) === null) {
		if (!count($org->getUnformatted('logo'))) {
			$org->logo->add($file);
			$changed = true;
		}
		if ($changed) $pages->save($org);
		$changed = false;
		SetupPages::remember("logo:$key", $org);
	}
	if ($changed) $pages->save($org);
};

$created = $updated = 0;
$orgIds = [];
$sort = 0;
foreach ($data['organizations'] as $key => [$titleRu, $titleEn, $press, $collab, $featured, $link, $note]) {
	$org = $prepare($orgParent, 'organization', $key, 'organization');
	if (!$org) {
		$existing = SetupPages::find("organization:$key", fn() => null);
		$orgIds[$key] = $existing?->id;
		if ($existing && $existing->id) $completeOrg($existing, $key, $press, $collab);
		$sort++;
		continue;
	}
	$isNew = !$org->id;
	$org->title->setLanguageValue($ru, $titleRu);
	$org->title->setLanguageValue($en, (string) $titleEn);
	$org->set('relation', $kindOf($key, $press, $collab));
	$org->set('featured', $featured ? 1 : 0);
	$org->set('link_url', $link);
	$org->note->setLanguageValue($ru, $note);
	$org->sort = $sort++;
	$pages->save($org);
	$remember('organization', $key, $org);
	$completeOrg($org, $key, $press, $collab);
	$orgIds[$key] = $org->id;
	$isNew ? $created++ : $updated++;
}

foreach ($data['items'] as $key => $item) {
	$page = $prepare($pressParent, 'press', $key, 'press-item');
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
	$remember('press', $key, $page);
	$isNew ? $created++ : $updated++;
}

echo "Press: $created created, $updated updated", $update ? '' : ' (existing pages left as they are; --update to overwrite)', "\n";
