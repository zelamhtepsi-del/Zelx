<?php declare(strict_types=1);

namespace ProcessWire;

/** Contact page: email from this page or from site settings. */
class ContactPage extends DefaultPage
{
	public function email(): string
	{
		$email = trim((string) $this->get('email'));
		return $email !== '' ? $email : trim((string) Ui::settings()->get('email'));
	}

	/** Always in the menu (brief: every section is reachable); indexed once an email is set. */
	public function isIndexable(): bool
	{
		return $this->email() !== '';
	}
}
