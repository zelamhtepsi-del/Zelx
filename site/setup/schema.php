<?php namespace ProcessWire;

/**
 * Content model: modules, languages, fields, templates, page tree, roles.
 *
 *   php site/setup/schema.php
 *
 * Idempotent: creates what is missing and updates settings of what exists.
 * It never deletes fields, templates or pages and never overwrites content
 * that editors entered (titles of seeded pages are set only on creation).
 * Change the content model here, not by hand in the production admin.
 */

if (PHP_SAPI !== 'cli') exit(1);

$root = dirname(__DIR__, 2);
if (!isset($_SERVER['HTTP_HOST'])) $_SERVER['HTTP_HOST'] = 'localhost';
include "$root/index.php";
/** @var ProcessWire $wire */

$modules = $wire->modules;
$fields = $wire->fields;
$templates = $wire->templates;
$pages = $wire->pages;
$wire->users->setCurrentUser($wire->users->get($wire->config->superUserPageID));

function out(string $message): void { echo $message, "\n"; }
require __DIR__ . '/SetupPages.php';

// ---------------------------------------------------------------------------
// 1. Modules (all from the core). LanguageSupport must be active before the rest.
// ---------------------------------------------------------------------------

if (!$modules->isInstalled('LanguageSupport')) {
	$modules->install('LanguageSupport');
	out('Installed LanguageSupport — continuing in a fresh process');
	passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__), $code);
	exit($code);
}

foreach ([
	'LanguageSupportFields', 'LanguageSupportPageNames', 'LanguageTabs',
	'PagePathHistory', 'FieldtypeOptions', 'FieldtypeToggle', 'InputfieldToggle',
	'InputfieldPageAutocomplete', 'FieldtypeURL', 'InputfieldURL', 'FieldtypeEmail',
	'FieldtypeDatetime', 'SessionLoginThrottle', 'LazyCron',
] as $name) {
	if (!$modules->isInstalled($name)) {
		if (!$modules->install($name)) throw new WireException("Module $name could not be installed");
		out("Installed $name");
	}
}

// ---------------------------------------------------------------------------
// 2. Languages: default = Russian (asiyabareeva.ru), en = English (asiyabareeva.com)
// ---------------------------------------------------------------------------

$languages = $wire->languages;
$ru = $languages->getDefault();

// Title becomes translatable (must happen before language titles are set).
$title = $fields->get('title');
if ($title->type->className() !== 'FieldtypePageTitleLanguage') {
	$title->type = $modules->get('FieldtypePageTitleLanguage');
	$fields->save($title);
	out('Field ~title -> multilanguage');
}
// Plain-text fields store raw text; templates escape on output (Ui::e), exactly once.
// Saved only when changed: saving a global field re-adds it to every fieldgroup.
if ($title->label !== 'Название' || $title->textformatters) {
	$title->label = 'Название';
	$title->textformatters = [];
	$fields->save($title);
}
$languages->reloadLanguages();

if ((string) $ru->title !== 'Русский') {
	$ru->of(false);
	$ru->title = 'Русский';
	$ru->save();
}
$en = $languages->get('en');
if (!$en->id) {
	$en = $languages->add('en');
	out('Added language en');
}
// Modules installed earlier in this same process have not attached their hooks yet,
// so make sure the per-language name/status columns exist before saving any page.
if (!$wire->database->columnExists('pages', "name{$en->id}")) {
	$modules->get('LanguageSupportPageNames')->languageAdded($en);
	out("Added pages.name{$en->id}");
}
$en->of(false);
$en->title->setLanguageValue($ru, 'Английский');
$en->title->setLanguageValue($en, 'English');
$en->save();
$languages->reloadLanguages();
$EN = $en->id;

// Russian admin interface: community translation pack (site/lang/pw-ru, MIT) into the default language.
$pack = glob($wire->config->paths->site . 'lang/pw-ru/*.json') ?: [];
if ($pack) {
	$ru->of(false);
	$installed = [];
	foreach ($ru->language_files as $file) $installed[$file->basename] = $file;
	$changed = 0;
	foreach ($pack as $path) {
		$name = basename($path);
		if (isset($installed[$name]) && md5_file($installed[$name]->filename) === md5_file($path)) continue;
		if (isset($installed[$name])) $ru->language_files->delete($installed[$name]);
		$ru->language_files->add($path);
		$changed++;
	}
	if ($changed) {
		$ru->save();
		out("Russian admin translation: $changed file(s) installed");
	}
}

// Russian titles of the admin's own pages (top menu): the translation pack covers code, not these.
foreach (['page' => 'Страницы', 'setup' => 'Настройка', 'module' => 'Модули', 'access' => 'Доступ'] as $adminName => $adminTitle) {
	$adminPage = $pages->get("parent={$wire->config->adminRootPageID}, name=$adminName, include=all");
	if (!$adminPage->id || $adminPage->title->getLanguageValue($ru) === $adminTitle) continue;
	$adminPage->of(false);
	$english = $adminPage->title->getLanguageValue($ru);
	$adminPage->title->setLanguageValue($ru, $adminTitle);
	if (!$adminPage->title->getLanguageValue($en)) $adminPage->title->setLanguageValue($en, $english);
	$adminPage->save();
	out("Admin menu: $english -> $adminTitle");
}

// Admin and API user language stays Russian.
$adminUser = $wire->users->get($wire->config->superUserPageID);
if ($adminUser->language && $adminUser->language->id !== $ru->id) {
	$adminUser->of(false);
	$adminUser->language = $ru;
	$adminUser->save();
}

// ---------------------------------------------------------------------------
// 3. Fields
// ---------------------------------------------------------------------------

/**
 * Create or update a field. $settings are applied every run (they are model, not content).
 */
function field(string $name, string $type, string $label, array $settings = []): Field {
	$fields = wire()->fields;
	$field = $fields->get($name);
	if (!$field) {
		$field = new Field();
		$field->name = $name;
		$field->type = wire()->modules->get($type);
		out("Field +$name");
	} elseif ($field->type->className() !== $type) {
		$field->type = wire()->modules->get($type);
		out("Field ~$name -> $type");
	}
	$field->label = $label;
	foreach ($settings as $key => $value) $field->set($key, $value);
	$fields->save($field);
	return $field;
}

/** Page reference field. $parentPath/$templateName restrict selectable pages. */
function pageRef(string $name, string $label, string $templateName, ?string $parentPath, bool $multiple, array $settings = []): Field {
	$template = wire()->templates->get($templateName);
	$parentId = $parentPath ? SetupPages::path($parentPath)->id : 0;
	return field($name, 'FieldtypePage', $label, array_merge([
		'derefAsPage' => $multiple ? FieldtypePage::derefAsPageArray : FieldtypePage::derefAsPageOrNullPage,
		'inputfield' => $multiple ? 'InputfieldAsmSelect' : 'InputfieldSelect',
		'template_id' => $template ? $template->id : 0,
		'parent_id' => $parentId,
		'labelFieldName' => 'title',
	], $settings));
}

$richText = [
	'inputfieldClass' => 'InputfieldTinyMCE',
	'contentType' => FieldtypeTextarea::contentTypeHTML,
	'toolbar' => 'bold italic link unlink bullist numlist blockquote removeformat',
	'plugins' => 'link lists',
	'menubar' => '',
	'headlines' => [],
	'height' => 320,
	'textformatters' => [],
];

field('summary', 'FieldtypeTextareaLanguage', 'Краткий текст', [
	'rows' => 3, 'contentType' => FieldtypeTextarea::contentTypeUnknown, 'textformatters' => [],
	'description' => 'Несколько предложений без форматирования.',
]);
field('body', 'FieldtypeTextareaLanguage', 'Текст', $richText);
field('seo_title', 'FieldtypeTextLanguage', 'SEO: заголовок страницы', [
	'maxlength' => 70, 'textformatters' => [], 'collapsed' => Inputfield::collapsedBlank,
	'description' => 'Если пусто — формируется автоматически из названия.',
]);
field('seo_description', 'FieldtypeTextareaLanguage', 'SEO: описание', [
	'maxlength' => 200, 'rows' => 2, 'textformatters' => [], 'collapsed' => Inputfield::collapsedBlank,
	'description' => 'Если пусто — берётся краткий текст.',
]);
field('year', 'FieldtypeInteger', 'Год', ['min' => 1980, 'max' => 2100, 'zeroNotEmpty' => 0, 'columnWidth' => 25]);
field('inventory_no', 'FieldtypeText', 'Каталожный номер', ['columnWidth' => 25, 'textformatters' => []]);

// Images: one field everywhere; per-image metadata in template "field-images".
$imageSettings = [
	'extensions' => 'jpg jpeg png webp',
	'maxFiles' => 0,
	'maxWidth' => 4000, 'maxHeight' => 4000, 'resizeServer' => 1, // server-side: keeps colour fidelity
	'descriptionRows' => 1,
	'useTags' => 0,
	'gridMode' => 'grid',
	'outputFormat' => FieldtypeFile::outputFormatArray,
	'description' => 'Перетащите сюда фотографии (можно сразу несколько). Первая — основная. Порядок меняется перетаскиванием. Загружайте веб-копии в sRGB до 4000 px, оригиналы храните на Яндекс Диске.',
];
field('images', 'FieldtypeImage', 'Фотографии', $imageSettings);
field('video_poster', 'FieldtypeImage', 'Постер видео', array_merge($imageSettings, [
	'maxFiles' => 1, 'outputFormat' => FieldtypeFile::outputFormatSingle, 'columnWidth' => 50,
	'description' => 'Кадр с той же композицией и пропорциями, что и видео.',
]));
field('video_poster_mobile', 'FieldtypeImage', 'Постер видео для телефона', array_merge($imageSettings, [
	'maxFiles' => 1, 'outputFormat' => FieldtypeFile::outputFormatSingle, 'columnWidth' => 50,
	'description' => 'Необязательно. Кадр мобильной версии видео.',
]));
field('og_image', 'FieldtypeImage', 'Изображение для соцсетей по умолчанию', array_merge($imageSettings, [
	'maxFiles' => 1, 'outputFormat' => FieldtypeFile::outputFormatSingle,
]));
field('logo', 'FieldtypeImage', 'Логотип', array_merge($imageSettings, [
	'extensions' => 'svg png', 'okExtensions' => ['SVG'], 'maxFiles' => 1,
	'outputFormat' => FieldtypeFile::outputFormatSingle, 'maxWidth' => '', 'maxHeight' => '',
	'description' => 'PNG с прозрачным фоном или SVG, одним цветом. Размер на сайте подбирается сам по пропорциям логотипа. Без логотипа выводится название.',
]));
$videoSettings = [
	'extensions' => 'mp4', 'maxFiles' => 1, 'outputFormat' => FieldtypeFile::outputFormatSingle,
	'descriptionRows' => 0, 'columnWidth' => 50,
];
field('video', 'FieldtypeFile', 'Видео (MP4)', array_merge($videoSettings, [
	'description' => 'H.264 MP4 без звука, подготовленный заранее (см. README).',
]));
field('video_mobile', 'FieldtypeFile', 'Видео для телефона (MP4)', array_merge($videoSettings, [
	'description' => 'Необязательно. Лёгкая версия 720–1080 px.',
]));
field('file', 'FieldtypeFile', 'Файл (PDF)', [
	'extensions' => 'pdf', 'maxFiles' => 1, 'outputFormat' => FieldtypeFile::outputFormatSingle, 'descriptionRows' => 0,
]);

// Per-image metadata (custom fields for images).
field('caption', 'FieldtypeTextLanguage', 'Подпись', ['textformatters' => []]);
field('credit', 'FieldtypeTextLanguage', 'Автор фото', ['textformatters' => [], 'columnWidth' => 50,
	'description' => 'Имя, как подписывать фото. На вкладке «Английский» — написание латиницей; если пусто, на .com будет как по-русски.']);
$layout = field('layout', 'FieldtypeOptions', 'Вариант отображения', [
	'inputfieldClass' => 'InputfieldSelect', 'required' => 0, 'columnWidth' => 50,
	'description' => 'Как фото показывается в галерее страницы.',
]);
$layout->type->manager->setOptionsString($layout, "1=standard|Обычно\n2=large|Крупно, на всю ширину\n3=pair|В паре со следующим\n4=detail|Деталь (меньше)", false);

// Dimensions.
foreach (['dim_w' => 'Ширина', 'dim_h' => 'Высота', 'dim_d' => 'Глубина'] as $name => $label) {
	field($name, 'FieldtypeFloat', $label, ['precision' => 1, 'columnWidth' => 20, 'zeroNotEmpty' => 0]);
}
$unit = field('dim_unit', 'FieldtypeOptions', 'Единицы', ['inputfieldClass' => 'InputfieldSelect', 'columnWidth' => 20,
	'description' => 'Если не выбрано — сантиметры.']);
$unit->type->manager->setOptionsString($unit, "1=cm|см\n2=mm|мм\n3=m|м", false);
field('dim_note', 'FieldtypeTextLanguage', 'Примечание к размерам', ['columnWidth' => 20, 'textformatters' => []]);

// Plain metadata.
field('location', 'FieldtypeTextLanguage', 'Место', ['columnWidth' => 50, 'textformatters' => []]);
field('role', 'FieldtypeTextLanguage', 'Роль Асии в проекте', ['columnWidth' => 50, 'textformatters' => []]);
field('credits', 'FieldtypeTextareaLanguage', 'Участники и титры', [
	'rows' => 4, 'contentType' => FieldtypeTextarea::contentTypeUnknown, 'textformatters' => [],
	'description' => 'По одному участнику в строке, например: «Фото — Имя Фамилия».',
]);
field('facts', 'FieldtypeTextareaLanguage', 'Факты', [
	'rows' => 6, 'contentType' => FieldtypeTextarea::contentTypeUnknown, 'textformatters' => [],
	'description' => 'По одному факту в строке: «Название: значение», например «Родилась: Москва». Выводится колонкой «Факты».',
]);
field('quote', 'FieldtypeTextareaLanguage', 'Цитата', [
	'rows' => 3, 'contentType' => FieldtypeTextarea::contentTypeUnknown, 'textformatters' => [],
	'description' => 'Слова Асии без кавычек — кавычки добавятся сами.',
]);
field('quote_source', 'FieldtypeTextLanguage', 'Источник цитаты', ['textformatters' => [], 'description' => 'Например: «Асия Бареева · Оазис времени».']);
field('client', 'FieldtypeText', 'Заказчик', ['columnWidth' => 50, 'textformatters' => []]);
field('client_public', 'FieldtypeCheckbox', 'Показывать заказчика на сайте', ['columnWidth' => 50, 'description' => 'Только с разрешения заказчика.']);
field('pub_date', 'FieldtypeDatetime', 'Дата публикации', ['dateOutputFormat' => 'Y-m-d', 'dateInputFormat' => 'Y-m-d', 'datepicker' => 3, 'columnWidth' => 50]);
field('link_url', 'FieldtypeURL', 'Внешняя ссылка', ['noRelative' => 1, 'addRoot' => 0, 'columnWidth' => 50]);
field('link_url_en', 'FieldtypeURL', 'Ссылка на английскую версию', ['noRelative' => 1, 'addRoot' => 0, 'columnWidth' => 50,
	'description' => 'Если у материала есть версия на английском, на .com ссылка поведёт на неё.']);
field('email', 'FieldtypeEmail', 'Почта для обращений');
field('featured', 'FieldtypeCheckbox', 'Показывать на главной', ['columnWidth' => 50]);
field('is_press', 'FieldtypeCheckbox', 'Пресса (публиковали материал об Асии)', ['columnWidth' => 50]);
field('is_collaboration', 'FieldtypeCheckbox', 'Сотрудничество (работали вместе)', ['columnWidth' => 50,
	'description' => 'Публикация в издании — это не коллаборация. Отмечайте только реальную совместную работу.']);
$relation = field('relation', 'FieldtypeOptions', 'Тип связи', ['inputfieldClass' => 'InputfieldRadios', 'optionColumns' => 0, 'required' => 1,
	'description' => 'Публикация в издании — это не коллаборация. На главной организации сгруппированы по типу.']);
$relation->type->manager->setOptionsString($relation, "1=press|Публикация\n2=collaboration|Коллаборация\n3=gallery|Галерея, шоурум\n4=event|Мероприятие, выставка", false);
field('note', 'FieldtypeTextLanguage', 'Короткое пояснение', ['textformatters' => []]);
field('same_as', 'FieldtypeTextarea', 'Официальные профили', [
	'rows' => 4, 'contentType' => FieldtypeTextarea::contentTypeUnknown,
	'description' => 'Ссылки на официальные профили Асии (Instagram и др.), по одной в строке. Используются в структурированных данных.',
]);
// Each domain gets its own tools: the Russian site (.ru) — Yandex, the English one (.com) — Google and Pinterest.
foreach ([
	'verify_google' => ['Код подтверждения Google Search Console', 'Только для английского сайта (.com).'],
	'verify_yandex' => ['Код подтверждения Яндекс Вебмастера', 'Только для русского сайта (.ru).'],
	'verify_pinterest' => ['Код подтверждения Pinterest', 'Только для английского сайта (.com). Пины с русского сайта тоже ведут на английскую страницу работы.'],
	'metrika_id' => ['ID счётчика Яндекс Метрики', 'Считает только русский сайт (.ru).'],
	'ga_id' => ['ID Google Analytics (G-…)', 'Считает только английский сайт (.com).'],
] as $name => [$label, $description]) {
	field($name, 'FieldtypeText', $label, ['columnWidth' => 50, 'pattern' => '[A-Za-z0-9_\-]*', 'description' => $description]);
}

// ---------------------------------------------------------------------------
// 4. Templates. Created first with the title only, so page-reference fields can
//    point at them; fields are attached in display order in step 6.
// ---------------------------------------------------------------------------

/** Create or update a template; $fieldNames are appended in the given order. */
function template(string $name, string $label, array $fieldNames = [], array $settings = []): Template {
	$templates = wire()->templates;
	$template = $templates->get($name);
	if (!$template) {
		$fieldgroup = wire()->fieldgroups->get($name) ?: new Fieldgroup();
		$fieldgroup->name = $name;
		if (str_starts_with($name, 'field-') === false) $fieldgroup->add('title');
		$fieldgroup->save();
		$template = new Template();
		$template->name = $name;
		$template->fieldgroup = $fieldgroup;
		$template->save();
		out("Template +$name");
	}
	$fieldgroup = $template->fieldgroup;
	$changed = false;
	// Per-image field templates must not carry the global "title" field (it would appear on every photo).
	if (str_starts_with($name, 'field-') && $fieldgroup->hasField('title')) {
		$fieldgroup->softRemove('title');
		$changed = true;
		out("Template ~$name: removed title");
	}
	foreach ($fieldNames as $fieldName) {
		if (!$fieldgroup->hasField($fieldName)) {
			$fieldgroup->add(wire()->fields->get($fieldName));
			$changed = true;
		}
	}
	if ($changed) $fieldgroup->save();
	$template->label = $label;
	foreach ($settings as $key => $value) $template->set($key, $value);
	$template->save();
	return $template;
}

/** Field label/width override for one template only. */
function context(string $templateName, string $fieldName, array $data): void {
	$template = wire()->templates->get($templateName);
	$field = wire()->fields->get($fieldName);
	$fieldgroup = $template->fieldgroup;
	$current = $fieldgroup->getFieldContextArray($field->id);
	if (array_intersect_assoc($data, $current) == $data) return;
	$fieldgroup->setFieldContextArray($field->id, array_merge($current, $data));
	$fieldgroup->saveContext();
}

$templateLabels = [
	// Public content
	'ceramics' => 'Раздел каталога (Керамика, Картины, Мебель)',
	'category' => 'Категория керамики',
	'collections' => 'Коллекции керамики',
	'collection' => 'Коллекция / материал архива',
	'works' => 'Все произведения',
	'artwork' => 'Произведение',
	'projects' => 'Проекты и коллаборации',
	'project' => 'Проект или коллаборация',
	'archive' => 'Архив моды',
	'press' => 'Пресса',
	'press-item' => 'Публикация',
	'about' => 'Об авторе',
	'contact' => 'Контакты',
	'basic-page' => 'Текстовая страница',
	// Admin only: no template files, never rendered on the site
	'tools' => 'Служебное',
	'directory' => 'Справочник',
	'tag' => 'Элемент справочника',
	'organizations' => 'Организации',
	'organization' => 'Организация',
	'settings' => 'Настройки сайта',
];
foreach ($templateLabels as $name => $label) template($name, $label);
$templates->get('home')->label = 'Главная';
$templates->get('home')->save();
template('field-images', 'Поля фотографии', ['caption', 'credit', 'layout']);

// ---------------------------------------------------------------------------
// 5. Page tree: sections, categories, dictionaries
// ---------------------------------------------------------------------------

/**
 * Ensure a page exists. It is created once (see SetupPages): titles are set only on creation, and a page
 * the owner renamed, moved, trashed or deleted in the admin is never created again.
 * @param array{0:string,1:string} $titles [ru, en]
 */
function ensurePage(string $parentPath, string $name, string $templateName, array $titles, array $options = []): Page {
	$pages = wire()->pages;
	$languages = wire()->languages;
	$parent = SetupPages::path($parentPath);
	if (!$parent->id) return new NullPage();
	$key = rtrim($parentPath, '/') . "/$name/";
	$page = SetupPages::find($key, fn() => $pages->get("parent=$parent, name=$name, include=all"));
	if ($page && $page->id && trim((string) $page->getLanguageValue($languages->get('en'), 'title')) === '') {
		// A fresh install creates pages in the same process that adds English; there the English title
		// is not stored. The next run (deploy runs schema.php twice) completes it.
		$page->of(false);
		$page->title->setLanguageValue($languages->get('en'), $titles[1]);
		$page->save('title');
		out("Page ~{$page->path} (English title)");
	}
	if ($page) return $page;
	$page = new Page();
	$page->template = $templateName;
	$page->parent = $parent;
	$page->name = $name;
	$page->of(false);
	$page->title->setLanguageValue($languages->getDefault(), $titles[0]);
	$page->title->setLanguageValue($languages->get('en'), $titles[1]);
	$page->set('status' . $languages->get('en')->id, 1);
	if (!empty($options['hidden'])) $page->addStatus(Page::statusHidden);
	$page->save();
	SetupPages::remember($key, $page);
	out("Page +{$page->path}");
	return $page;
}

$home = $pages->get('/');
$home->of(false);
if (!$home->title->getLanguageValue($en)) {
	$home->title->setLanguageValue($ru, 'Асия Бареева');
	$home->title->setLanguageValue($en, 'Asiya Bareeva');
	$home->set("status$EN", 1);
	$home->set("name$EN", '');
	$home->save();
	out('Home titles set');
}

ensurePage('/', 'ceramics', 'ceramics', ['Керамика', 'Ceramics']);
ensurePage('/', 'paintings', 'ceramics', ['Картины', 'Paintings']);
ensurePage('/', 'furniture', 'ceramics', ['Мебель', 'Furniture']);
// «Картины» briefly existed as a ceramics category; it is a section of its own now. Removed if no work uses it.
$stray = $pages->get('/ceramics/paintings/');
if ($stray->id && $stray->template->name === 'category' && !$pages->count("template=artwork, categories=$stray, include=all")) {
	$pages->delete($stray);
	out('Page -/ceramics/paintings/ (now the /paintings/ section)');
}
foreach ([
	'mirrors' => ['Зеркала', 'Mirrors'],
	'art-objects' => ['Арт-объекты', 'Art Objects'],
	'lighting' => ['Светильники', 'Lighting'],
	'wall-art' => ['Настенная керамика', 'Wall Art'],
	'vases' => ['Вазы', 'Vases'],
	'brooches' => ['Броши', 'Brooches'],
	'pendants' => ['Кулоны', 'Pendants'],
	'jewelry' => ['Украшения', 'Jewelry'],
] as $name => $titles) {
	ensurePage('/ceramics/', $name, 'category', $titles);
}
ensurePage('/ceramics/', 'collections', 'collections', ['Коллекции', 'Collections']);
ensurePage('/', 'works', 'works', ['Произведения', 'Works'], ['hidden' => true]);
$projectsPage = ensurePage('/', 'projects', 'projects', ['Проекты и коллаборации', 'Projects & Collaborations']);
// Projects are collaborations too (works shown in restaurants etc.): rename the section once,
// and only if its title is still the original default — a title the owner changed stays.
if ($projectsPage->id && SetupPages::find('rename:projects-collaborations', fn() => null) === null) {
	$projectsPage->of(false);
	$renamed = false;
	foreach ([[$languages->getDefault(), 'Проекты', 'Проекты и коллаборации'], [$languages->get('en'), 'Projects', 'Projects & Collaborations']] as [$lang, $from, $to]) {
		if (trim((string) $projectsPage->getLanguageValue($lang, 'title')) !== $from) continue;
		$projectsPage->title->setLanguageValue($lang, $to);
		$renamed = true;
	}
	if ($renamed) {
		$projectsPage->trackChange('title');
		$projectsPage->save('title');
		out('Page ~/projects/ (title: projects and collaborations)');
	}
	SetupPages::remember('rename:projects-collaborations', $projectsPage);
}
ensurePage('/', 'archive', 'archive', ['Архив', 'Archive']);
ensurePage('/', 'about', 'about', ['Об авторе', 'About']);
ensurePage('/', 'press', 'press', ['Пресса', 'Press']);
ensurePage('/', 'contact', 'contact', ['Контакты', 'Contact']);
ensurePage('/', 'privacy', 'basic-page', ['Конфиденциальность', 'Privacy'], ['hidden' => true]);

ensurePage('/', 'tools', 'tools', ['Служебное', 'Tools'], ['hidden' => true]);
$settingsPage = ensurePage('/tools/', 'settings', 'settings', ['Настройки сайта', 'Site settings']);
// The owner's Instagram (@asiyabareeva), added once to «Официальные профили»; removing it there removes it from the site.
if ($settingsPage->id && $settingsPage->template->hasField('same_as') && !$settingsPage->meta('instagram-added')) {
	$settingsPage->of(false);
	$profiles = trim((string) $settingsPage->get('same_as'));
	if (!preg_match('~instagram\.com/~i', $profiles)) {
		$settingsPage->set('same_as', trim($profiles . "\nhttps://www.instagram.com/asiyabareeva/"));
		$settingsPage->save('same_as');
		out('Settings: Instagram added to official profiles');
	}
	$settingsPage->meta('instagram-added', 1);
}
ensurePage('/tools/', 'organizations', 'organizations', ['Пресса и партнёры (логотипы)', 'Press and partners']);
$directories = [
	'materials' => [['Материалы', 'Materials'], []],
	'techniques' => [['Техники', 'Techniques'], []],
	'availability' => [['Доступность', 'Availability'], [
		'available' => ['Доступно', 'Available'],
		'on-request' => ['По запросу', 'On request'],
		'sold' => ['Продано', 'Sold'],
		'private-collection' => ['В частной коллекции', 'In a private collection'],
		'not-for-sale' => ['Не продаётся', 'Not for sale'],
	]],
	'project-types' => [['Типы проектов', 'Project types'], [
		'interior' => ['Интерьер', 'Interior'],
		'restaurant' => ['Ресторан', 'Restaurant'],
		'exhibition' => ['Выставка', 'Exhibition'],
		'installation' => ['Инсталляция', 'Installation'],
		'special-project' => ['Специальный проект', 'Special project'],
		'collaboration' => ['Коллаборация', 'Collaboration'],
	]],
	'archive-kinds' => [['Типы материалов архива', 'Archive kinds'], [
		'collection' => ['Коллекция', 'Collection'],
		'campaign' => ['Кампейн', 'Campaign'],
		'lookbook' => ['Лукбук', 'Lookbook'],
		'editorial' => ['Съёмка', 'Editorial'],
	]],
];
foreach ($directories as $name => [$titles, $items]) {
	ensurePage('/tools/', $name, 'directory', $titles);
	foreach ($items as $itemName => $itemTitles) ensurePage("/tools/$name/", $itemName, 'tag', $itemTitles);
}

// ---------------------------------------------------------------------------
// 6. Page-reference fields, then every template's fields in display order
// ---------------------------------------------------------------------------

pageRef('categories', 'Категории', 'category', null, true, [
	'template_id' => 0,
	'template_ids' => array_values(array_filter([wire()->templates->get('category')?->id, wire()->templates->get('ceramics')?->id])),
	'description' => 'Раздел («Керамика», «Картины», «Мебель») или его категория. Можно несколько; адрес страницы от этого не меняется.']);
pageRef('collections_ref', 'Коллекции', 'collection', '/ceramics/collections/', true);
pageRef('materials', 'Материалы', 'tag', '/tools/materials/', true, ['addable' => 1, 'columnWidth' => 50,
	'description' => 'Выберите из списка или добавьте новый. Английское название материала — в «Служебное → Материалы».']);
pageRef('techniques', 'Техники', 'tag', '/tools/techniques/', true, ['addable' => 1, 'columnWidth' => 50]);
pageRef('availability', 'Доступность', 'tag', '/tools/availability/', false, ['columnWidth' => 25,
	'description' => 'Если не выбрано — не показывается.']);
pageRef('project_type', 'Тип проекта', 'tag', '/tools/project-types/', false, ['columnWidth' => 50]);
pageRef('archive_kind', 'Тип материала', 'tag', '/tools/archive-kinds/', false, ['columnWidth' => 50]);
pageRef('works', 'Связанные произведения', 'artwork', '/works/', true, ['inputfield' => 'InputfieldPageAutocomplete']);
pageRef('organizations_ref', 'Организации-партнёры', 'organization', '/tools/organizations/', true);
pageRef('organization', 'Издание', 'organization', '/tools/organizations/', false, ['columnWidth' => 50]);
pageRef('featured_works', 'Избранные произведения', 'artwork', '/works/', true, ['inputfield' => 'InputfieldPageAutocomplete']);
pageRef('featured_projects', 'Избранные проекты', 'project', '/projects/', true);
pageRef('featured_archive', 'Избранное из архива', 'collection', '/archive/', true);
pageRef('link_page', 'Ссылка на страницу сайта', '', null, false, [
	'inputfield' => 'InputfieldPageListSelect', 'columnWidth' => 50,
	'description' => 'Публикация или проект на этом сайте. Приоритетнее внешней ссылки.',
]);

$seo = ['seo_title', 'seo_description'];
// Inbox: drop any number of photos first, then send them to works, projects or collections.
template('inbox', 'Входящие фото');
field('inbox', 'FieldtypeImage', 'Фото', array_merge($imageSettings, [
	'description' => 'Перетащите сюда сколько угодно фото. Затем укажите, куда их перенести: у каждого фото (кнопка редактирования на миниатюре) или сразу для всех — полями выше. Нажмите «Сохранить»: фото переедут, а отсюда исчезнут.',
]));
field('move_to', 'FieldtypePage', 'Перенести все фото в…', [
	'derefAsPage' => FieldtypePage::derefAsPageOrNullPage,
	'inputfield' => 'InputfieldSelect',
	'template_id' => 0,
	'parent_id' => 0,
	'findPagesSelector' => 'template=artwork|project|collection|about|press-item, include=unpublished, sort=parent, sort=title',
	'labelFieldName' => '.',
	'labelFieldFormat' => '{title} — {parent.title}',
	'allowUnpub' => 1,
	'columnWidth' => 50,
	'description' => 'Работа, проект или коллекция. Фото, у которых выбрана своя цель, поедут туда.',
]);
field('new_work_title', 'FieldtypeText', '…или создать новую работу', [
	'columnWidth' => 50,
	'description' => 'Напишите название — будет создана работа-черновик, и в неё переедут все фото без своей цели.',
]);
field('photo_credit', 'FieldtypeText', 'Автор фото', [
	'textformatters' => [],
	'description' => 'Подпишется у всех фото, где автор не указан отдельно. Начните печатать — появятся уже введённые имена.',
]);
template('field-inbox', 'Поля фото во входящих', ['move_to', 'credit']);
context('field-inbox', 'credit', ['description' => 'Если не указан — возьмётся «Автор фото» выше.', 'columnWidth' => 100]);
context('inbox', 'title', ['collapsed' => Inputfield::collapsedYes]);
context('field-inbox', 'move_to', ['label' => 'Перенести это фото в…', 'description' => '', 'columnWidth' => 100]);
$inboxPage = ensurePage('/', 'inbox', 'inbox', ['Входящие фото', 'Inbox']);
if ($inboxPage->id && $inboxPage->isHidden()) {
	$inboxPage->of(false);
	$inboxPage->removeStatus(Page::statusHidden);
	$inboxPage->save();
}
if ($inboxPage->id && $inboxPage->sort !== 0) $pages->sort($inboxPage, 0);

$model = [
	'home' => ['video', 'video_poster', 'video_mobile', 'video_poster_mobile', 'featured_works', 'featured_projects', 'featured_archive', 'summary', ...$seo],
	'ceramics' => ['summary', ...$seo],
	'category' => ['summary', ...$seo],
	'collections' => ['summary', ...$seo],
	'works' => [],
	'artwork' => ['categories', 'year', 'inventory_no', 'availability', 'images', 'materials', 'techniques',
		'dim_w', 'dim_h', 'dim_d', 'dim_unit', 'dim_note', 'summary', 'body', 'collections_ref', 'video', 'video_poster', ...$seo],
	'collection' => ['archive_kind', 'year', 'images', 'summary', 'body', 'credits', 'works', 'video', 'video_poster', ...$seo],
	'projects' => ['summary', ...$seo],
	'project' => ['project_type', 'year', 'location', 'role', 'images', 'summary', 'body', 'credits',
		'client', 'client_public', 'works', 'organizations_ref', 'video', 'video_poster', ...$seo],
	'archive' => ['summary', 'body', ...$seo],
	'press' => ['summary', ...$seo],
	'press-item' => ['organization', 'pub_date', 'link_url', 'link_url_en', 'file', 'images', 'summary', 'featured'],
	'about' => ['summary', 'body', 'images', 'facts', 'quote', 'quote_source', ...$seo],
	'contact' => ['summary', 'email', ...$seo],
	'basic-page' => ['body', ...$seo],
	'organization' => ['relation', 'logo', 'link_page', 'link_url', 'note', 'featured'],
	'inbox' => ['move_to', 'new_work_title', 'photo_credit', 'inbox'],
	'settings' => ['summary', 'og_image', 'email', 'same_as', 'verify_google', 'verify_yandex', 'verify_pinterest', 'metrika_id', 'ga_id'],
];
foreach ($model as $name => $fieldNames) template($name, $templates->get($name)->label, $fieldNames);

// Template-specific labels.
context('home', 'summary', ['label' => 'Об авторе — коротко (на главной)']);
context('home', 'video', ['label' => 'Главное видео (MP4)']);
context('about', 'images', ['label' => 'Портрет и фотографии']);
context('about', 'summary', ['label' => 'Главная фраза (крупно под именем)']);
context('artwork', 'summary', ['label' => 'Краткое описание']);
context('collection', 'works', ['label' => 'Произведения коллекции (для керамических коллекций)']);
context('press-item', 'title', ['label' => 'Заголовок материала']);
context('press-item', 'summary', ['label' => 'Аннотация']);
context('press-item', 'images', ['label' => 'Обложка и развороты']);
context('press-item', 'featured', ['label' => 'Избранная публикация']);
context('organization', 'title', ['label' => 'Название организации']);
context('organization', 'featured', ['label' => 'Показывать на главной (внизу, по типам связи)']);
context('organization', 'note', ['label' => 'Что было вместе и где это подтверждено', 'description' => 'Для себя: на сайте не показывается.']);
// Inbox: three settings side by side above the photos (fields are attached by the model above).
context('inbox', 'move_to', ['columnWidth' => 34]);
context('inbox', 'new_work_title', ['columnWidth' => 33]);
context('inbox', 'photo_credit', ['columnWidth' => 33]);
context('settings', 'summary', ['label' => 'Описание сайта по умолчанию (SEO)']);
context('settings', 'email', ['label' => 'Почта для обращений']);

// ---------------------------------------------------------------------------
// 7. Family rules (which template may live where) and list behaviour
// ---------------------------------------------------------------------------

$id = static fn(string ...$names): array => array_map(static fn($n) => wire()->templates->get($n)->id, $names);
$family = [
	'home' => ['childTemplates' => $id('inbox', 'ceramics', 'works', 'projects', 'archive', 'about', 'press', 'contact', 'basic-page', 'tools')],
	'inbox' => ['parentTemplates' => $id('home'), 'noParents' => -1, 'noChildren' => 1],
	'ceramics' => ['childTemplates' => $id('category', 'collections'), 'parentTemplates' => $id('home'), 'noParents' => -1,
		'sortfield' => 'sort', 'allowPageNum' => 1, 'slashPageNum' => 1],
	'category' => ['parentTemplates' => $id('ceramics'), 'noChildren' => 1, 'allowPageNum' => 1, 'slashPageNum' => 1],
	'collections' => ['childTemplates' => $id('collection'), 'parentTemplates' => $id('ceramics'), 'noParents' => -1, 'sortfield' => 'sort'],
	'collection' => ['parentTemplates' => $id('collections', 'archive'), 'noChildren' => 1],
	'works' => ['childTemplates' => $id('artwork'), 'parentTemplates' => $id('home'), 'noParents' => -1, 'sortfield' => 'sort'],
	'artwork' => ['parentTemplates' => $id('works'), 'noChildren' => 1],
	'projects' => ['childTemplates' => $id('project'), 'parentTemplates' => $id('home'), 'noParents' => -1, 'sortfield' => 'sort', 'allowPageNum' => 1, 'slashPageNum' => 1],
	'project' => ['parentTemplates' => $id('projects'), 'noChildren' => 1],
	'archive' => ['childTemplates' => $id('collection'), 'parentTemplates' => $id('home'), 'noParents' => -1, 'sortfield' => 'sort'],
	'press' => ['childTemplates' => $id('press-item'), 'parentTemplates' => $id('home'), 'noParents' => -1, 'sortfield' => '-pub_date'],
	'press-item' => ['parentTemplates' => $id('press'), 'noChildren' => 1],
	'about' => ['parentTemplates' => $id('home'), 'noParents' => -1, 'noChildren' => 1],
	'contact' => ['parentTemplates' => $id('home'), 'noParents' => -1, 'noChildren' => 1],
	'basic-page' => ['parentTemplates' => $id('home'), 'noChildren' => 1],
	'tools' => ['childTemplates' => $id('directory', 'organizations', 'settings'), 'parentTemplates' => $id('home'), 'noParents' => -1],
	'directory' => ['childTemplates' => $id('tag'), 'parentTemplates' => $id('tools'), 'sortfield' => 'sort'],
	'tag' => ['parentTemplates' => $id('directory'), 'noChildren' => 1],
	'organizations' => ['childTemplates' => $id('organization'), 'parentTemplates' => $id('tools'), 'noParents' => -1, 'sortfield' => 'sort'],
	'organization' => ['parentTemplates' => $id('organizations'), 'noChildren' => 1],
	'settings' => ['parentTemplates' => $id('tools'), 'noParents' => -1, 'noChildren' => 1],
];
foreach ($family as $templateName => $settings) {
	$template = $templates->get($templateName);
	foreach ($settings as $key => $value) $template->set($key, $value);
	$template->save();
}

// ---------------------------------------------------------------------------
// 8. Roles: "editor" manages content; superuser manages everything.
// ---------------------------------------------------------------------------

$editor = $wire->roles->get('editor');
if (!$editor->id) {
	$editor = $wire->roles->add('editor');
	out('Role +editor');
}
$editor->of(false);
foreach (['page-edit', 'page-delete', 'page-move', 'page-sort', 'page-lister', 'profile-edit'] as $permissionName) {
	$permission = $wire->permissions->get($permissionName);
	if ($permission->id && !$editor->hasPermission($permission)) $editor->addPermission($permission);
}
$editor->save();
$homeTemplate = $templates->get('home');
$homeTemplate->useRoles = 1;
$homeTemplate->setRoles([$wire->roles->getGuestRole()->id, $editor->id], 'view');
$homeTemplate->setRoles([$editor->id], 'edit');
$homeTemplate->setRoles([$editor->id], 'add');
$homeTemplate->setRoles([$editor->id], 'create');
$homeTemplate->save();

out('Schema is up to date.');
