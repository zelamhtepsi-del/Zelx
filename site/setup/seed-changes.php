<?php namespace ProcessWire;

/**
 * Content added at the owner's request (Claude prepares it, the deploy applies it):
 * one file per change in site/setup/content/changes/<date>-<name>.php, photos beside it.
 *
 *   php site/setup/seed-changes.php
 *
 * Each change is applied once (SetupPages registry, key change:<file name>): a page is created
 * only if it does not exist yet; what the owner later edits or deletes in the admin stays as she left it.
 * A change file returns: name, parent, template, title [ru, en], optional categories (paths),
 * summary [ru, en], images (file names in the same folder), english (publish on the English site).
 */

if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__, 2);
if (!isset($_SERVER['HTTP_HOST'])) $_SERVER['HTTP_HOST'] = 'localhost';
include "$root/index.php";
/** @var ProcessWire $wire */

require __DIR__ . '/SetupPages.php';
$pages = $wire->pages;
$ru = $wire->languages->getDefault();
$en = $wire->languages->get('en');
$dir = __DIR__ . '/content/changes';
$files = glob("$dir/*.php") ?: [];
sort($files);

foreach ($files as $file) {
	$key = 'change:' . basename($file, '.php');
	$c = require $file;
	$parent = SetupPages::path($c['parent']);
	if (!$parent->id) { echo "Change $key: no parent {$c['parent']}, skipped\n"; continue; }
	if (SetupPages::find($key, fn() => $pages->get("parent=$parent, name={$c['name']}, include=all")) !== null) continue;

	$page = new Page();
	$page->template = $c['template'];
	$page->parent = $parent;
	$page->name = $c['name'];
	$page->of(false);
	$page->title->setLanguageValue($ru, $c['title'][0]);
	$page->title->setLanguageValue($en, $c['title'][1]);
	if (isset($c['summary']) && $page->template->hasField('summary')) {
		$page->summary->setLanguageValue($ru, $c['summary'][0]);
		$page->summary->setLanguageValue($en, $c['summary'][1]);
	}
	foreach ($c['categories'] ?? [] as $path) {
		$category = $pages->get($path);
		if ($category->id) $page->categories->add($category);
	}
	$pages->save($page); // the page needs an id before files are added

	$images = $page->getUnformatted('images');
	$tmpDir = $wire->config->paths->cache . 'seed-changes/';
	$wire->files->mkdir($tmpDir, true);
	foreach ($c['images'] ?? [] as $name) {
		$source = "$dir/$name";
		if (!is_file($source)) { echo "Change $key: missing photo $name\n"; continue; }
		$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
		$tmp = $tmpDir . Media::seoBasename($images, $page, $ext);
		$wire->files->copy($source, $tmp);
		$images->add($tmp);
		$wire->files->unlink($tmp);
		$image = $images->last();
		Media::normalize($image);
		$image->description($ru, 'Асия Бареева. ' . $c['title'][0]);
		$image->description($en, 'Asiya Bareeva. ' . $c['title'][1]);
	}
	if (!empty($c['english'])) $page->set("status$en->id", 1);
	$pages->save($page);
	SetupPages::remember($key, $page);
	echo "Change $key: {$page->path} created\n";
}
