<?php namespace ProcessWire;

/**
 * Runs before every front-end template. Templates echo their main content;
 * _main.php wraps it in the shared layout.
 *
 * Variables a template may set for _main.php:
 *   $noindex   bool    add robots noindex (e.g. filtered views)
 *   $bodyClass string  extra class on <body>
 *
 * @var DefaultPage $page
 * @var WireInput $input
 */

$language = Locale::current();
$pageNum = (int) $input->pageNum;
$noindex = $page instanceof DefaultPage && !$page->isIndexable();
$bodyClass = 'tpl-' . $page->template->name;

ob_start();
