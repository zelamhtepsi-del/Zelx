<?php namespace ProcessWire;

/**
 * Runs before the requested page is known. Registers site/lib classes (Locale, Media, Seo, Ui).
 *
 * @var ProcessWire $wire
 */

$wire->classLoader->addNamespace('ProcessWire', __DIR__ . '/lib/');
