<?php declare(strict_types=1);

namespace ProcessWire;

/** Contact page: public once a contact email is set (here or in site settings). */
class ContactPage extends DefaultPage
{
	public function email(): string
	{
		$email = trim((string) $this->get('email'));
		return $email !== '' ? $email : trim((string) Ui::settings()->get('email'));
	}

	public function hasPublicContent(?Language $language = null): bool
	{
		return $this->email() !== '';
	}
}
