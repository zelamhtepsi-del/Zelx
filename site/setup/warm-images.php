<?php namespace ProcessWire;

/**
 * Build missing image variants (all widths, JPEG + WebP) ahead of visitors.
 *
 *   php site/setup/warm-images.php [seconds]      default: no limit
 *
 * The site also does this by itself in small batches every minute (LazyCron),
 * so running it is optional: useful after a big upload or from hosting cron.
 */

if (PHP_SAPI !== 'cli') exit(1);
$root = dirname(__DIR__, 2);
if (!isset($_SERVER['HTTP_HOST'])) $_SERVER['HTTP_HOST'] = 'localhost';
include "$root/index.php";
/** @var ProcessWire $wire */
$seconds = isset($argv[1]) ? (float) $argv[1] : 86400.0;
$t = microtime(true);
$done = Media::warm($seconds);
printf("Prepared %d image(s) in %.1f s\n", $done, microtime(true) - $t);
