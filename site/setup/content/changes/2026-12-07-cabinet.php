<?php
// Owner's request, 2026-12-07: add the cabinet (real photo, confirmed by the owner) to «Мебель».
// Title only; description, size and materials to be added when the owner sends them.
return [
	'name' => 'cabinet',
	'parent' => '/works/',
	'template' => 'artwork',
	'title' => ['Шкаф', 'Cabinet'],
	'categories' => ['/furniture/'],
	'images' => ['2026-12-07-cabinet.jpg'],
	'english' => true,
];
