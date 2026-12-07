<?php namespace ProcessWire;

/**
 * One artwork, one screen: breadcrumbs, title and facts on the left with an enquiry link and
 * ← → to the neighbouring works; on the right the photograph in its frame and the other photographs
 * as thumbnails (links to the full image; site.js shows them in the frame). Video, if any, below.
 *
 * @var ArtworkPage $page
 * @var Pages $pages
 */

$categories = $page->publicCategories();
$projects = View::available($page->projects());
$collections = View::available($page->get('collections_ref'));
$specs = [];
if ($categories->count()) $specs[Ui::t('section')] = $categories->implode(', ', 'title');
if ($projects->count()) $specs[Ui::t('project')] = $projects->implode(', ', 'title');
if ($collections->count()) $specs[Ui::t('collection')] = $collections->implode(', ', 'title');
$specs += $page->facts();
$specs[Ui::t('author')] = Ui::t('artistName');
$mailto = $page->mailtoInquiry();
$summary = trim((string) $page->get('summary'));
$ceramics = $page->section();
[$previous, $next] = View::neighbours($page, ArtworkPage::catalogSelector($ceramics));
$images = Media::visible($page, 'images');
$count = count($images);
$zoomWidth = (int) $config->site['imageZoomWidth'];
$video = View::video($page);
?>
<article class="work screen screen--fixed">
	<section class="work__info">
		<nav class="crumbs caps" aria-label="breadcrumbs">
			<a href="<?= $ceramics->url ?>"><?= Ui::e((string) $ceramics->title) ?></a>
<?php if ($categories->count() && $categories->first()->id !== $ceramics->id): ?>
			/ <a href="<?= $categories->first()->url ?>"><?= Ui::e((string) $categories->first()->title) ?></a>
<?php endif; ?>
		</nav>
		<h1 class="work__title"><?= Ui::e((string) $page->title) ?></h1>
<?php if ($summary !== ''): ?>
		<p class="work__summary"><?= Ui::e($summary) ?></p>
<?php endif; ?>
		<?= View::specs($specs) ?>
		<div class="work__text"><?= View::body($page) ?></div>
		<div class="ask caps">
			<?= $mailto !== '' ? '<a class="link" href="' . Ui::e($mailto) . '">' . Ui::e(Ui::t('askAboutWork')) . '</a>' : '<span></span>' ?>
			<span class="arrows">
				<?= $previous ? '<a href="' . $previous->url . '" rel="prev" aria-label="' . Ui::e(Ui::t('previousWork')) . '">←</a>' : '<span aria-hidden="true">←</span>' ?>
				<?= $next ? '<a href="' . $next->url . '" rel="next" aria-label="' . Ui::e(Ui::t('nextWork')) . '">→</a>' : '<span aria-hidden="true">→</span>' ?>
			</span>
		</div>
<?php if ($ceramics->path === '/ceramics/' && ($commission = View::commissionUrl()) !== ''): ?>
		<p class="commission caps"><a href="<?= Ui::e($commission) ?>"><?= Ui::e(Ui::t('commission')) ?></a></p>
<?php endif; ?>
	</section>
<?php if ($count): $first = $images[0]; ?>
	<section class="stage" aria-label="<?= Ui::e(Ui::t('photosOf')) ?>" data-stage>
		<div class="stage__main">
			<div class="stage__frame fr fr--fill" style="--ratio:<?= round($first->width / max(1, $first->height), 5) ?>" data-stage-frame>
<?php foreach ($images as $i => $image): $zoom = $image->width(min($image->width, $zoomWidth)); ?>
				<div class="stage__item<?= $i === 0 ? ' is-on' : '' ?>" data-stage-item data-ratio="<?= round($image->width / max(1, $image->height), 5) ?>">
					<a href="<?= Ui::e($zoom->url . '?v=' . $image->modified) ?>" data-zoom-link aria-label="<?= Ui::e(Ui::t('zoom') . ': ' . Ui::t('imageOf', $i + 1, $count)) ?>">
						<?= Media::picture($image, '(min-width: 1024px) 50vw, 100vw', ['context' => $page, 'priority' => $i === 0, 'zoom' => true]) ?>
					</a>
				</div>
<?php endforeach; ?>
			</div>
		</div>
<?php if ($count > 1): ?>
		<div class="thumbs">
<?php foreach ($images as $i => $image): ?>
			<a<?= $i === 0 ? ' class="is-on" aria-current="true"' : '' ?> href="<?= Ui::e($image->width(min($image->width, $zoomWidth))->url . '?v=' . $image->modified) ?>" data-stage-thumb="<?= $i ?>" aria-label="<?= Ui::e(Ui::t('imageOf', $i + 1, $count)) ?>"><?= Media::picture($image, '72px', ['alt' => '']) ?></a>
<?php endforeach; ?>
			<span class="thumbs__count caps"><span class="chip" data-stage-index>1</span> / <?= $count ?></span>
		</div>
<?php endif; ?>
	</section>
<?php endif; ?>
</article>
<?= $video !== '' ? '<section class="section wrap">' . $video . '</section>' : '' ?>
