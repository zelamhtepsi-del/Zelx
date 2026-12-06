<?php namespace ProcessWire;

/**
 * Per-environment settings and secrets. Copy to site/config-local.php (never commit it).
 * site/setup/install.php writes this file automatically for a fresh install.
 */

if (!defined('PROCESSWIRE')) die();

$config->dbHost = 'localhost';
$config->dbName = '';
$config->dbUser = '';
$config->dbPass = '';
$config->dbPort = '3306';

// Generated once per installation. Never change after install: passwords depend on it.
$config->userAuthSalt = '';
$config->tableSalt = '';
$config->installed = 0;
$config->sessionName = 'ab';

// Admin URL path, e.g. '/studio/' (set at install).
$config->adminUrlPath = '';

$config->debug = false;

// Every host that may serve this installation.
$config->httpHosts = ['asiyabareeva.ru', 'asiyabareeva.com'];

// Override the site hosts for staging or local development, e.g.:
// $config->site = array_merge($config->site, [
// 	'hosts' => ['default' => 'dev.asiyabareeva.ru', 'en' => 'dev-en.asiyabareeva.ru'],
// 	'env' => 'staging',
// ]);
