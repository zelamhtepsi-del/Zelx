<?php namespace ProcessWire;

/**
 * Contact: e-mail only (no form, no stored personal data).
 *
 * @var ContactPage $page
 */

$email = $page->email();
$summary = trim((string) $page->get('summary'));
?>
<div class="wrap contact">
	<header class="page-head">
		<h1 class="page-head__title"><?= Ui::e((string) $page->title) ?></h1>
	</header>
<?php if ($summary !== ''): ?>
	<p class="contact__text"><?= nl2br(Ui::e($summary)) ?></p>
<?php endif; ?>
<?php if ($email !== ''): ?>
	<p class="contact__email"><a href="mailto:<?= Ui::e($email) ?>"><?= Ui::e($email) ?></a></p>
<?php else: ?>
	<p class="empty"><?= Ui::e(Ui::t('contactEmpty')) ?></p>
<?php endif; ?>
</div>
