<?php

/**
 * First fill of the site from the owner's Yandex Disk (public folder), December 2026.
 * Only real photographs, unaltered (oriented, sRGB, long side ≤ 3000 px). Titles are plain
 * descriptions of the object type — the owner gives real names, years, materials and sizes
 * in the admin; nothing here is invented, unknown fields stay empty.
 * Texts: the owner's document «Асия Бареева_Оазис времени.docx» (EN — translation of it).
 *
 * Read by deploy/fetch-media.py (downloads the photos on the GitHub runner) and by
 * site/setup/seed-initial.php (creates each page once; what the owner deletes is not restored).
 */

$oasis = '/Асия Бареева/';
$magiyat = $oasis . 'фото_Магият_Гамзаева_Асия_Бареева/';
$mokhma = $oasis . 'фото_Мохма_Асия_Бареева/';
$polina = $oasis . 'Предметка_Полина /';
$jamilya = $oasis . 'Джамиля_Ферзиева_Асия_Бареева/';

return [
	'public_key' => 'https://disk.yandex.ru/d/EqH0_Wgjbsdkcg',

	// key => [path on the disk, photographer (folder name on the disk) or ''].
	'photos' => [
		'queens-1' => ['/queens_done/DSCF9188.jpg', ''],
		'queens-2' => ['/queens_done/DSCF9193.jpg', ''],
		'queens-3' => ['/queens_done/DSCF9194.jpg', ''],
		'queens-4' => ['/queens_done/DSCF9180.jpg', ''],
		'queens-5' => ['/queens_done/DSCF9208.jpg', ''],
		'queens-6' => ['/queens_done/DSCF9217.jpg', ''],
		'queens-7' => ['/queens_done/DSCF9253.jpg', ''],
		'flat22-1' => ['/flat22/IMG_1537.jpg', ''],
		'flat22-2' => ['/flat22/IMG_1538.jpg', ''],
		'flat22-3' => ['/flat22/IMG_1541.jpg', ''],
		'flat22-4' => ['/flat22/IMG_1561.jpg', ''],
		'flat22-5' => ['/flat22/IMG_1562.jpg', ''],
		'flat22-6' => ['/flat22/IMG_1564.jpg', ''],
		'flat22-7' => ['/flat22/IMG_1504.jpg', ''],
		'flat22-8' => ['/flat22/IMG_1599.jpg', ''],
		'flat22-9' => ['/flat22/IMG_1497.jpg', ''],
		'flat22-10' => ['/flat22/IMG_1505.jpg', ''],
		'flat22-11' => ['/flat22/IMG_1627.jpg', ''],
		'flat22-12' => ['/flat22/IMG_1639.jpg', ''],
		'flat22-13' => ['/flat22/IMG_1557.jpg', ''],
		'flat22-14' => ['/flat22/IMG_1566.jpg', ''],
		'flat22-15' => ['/flat22/IMG_1662.jpg', ''],
		'botanic-1' => ['/botanic (1)/DSCF3024.jpg', ''],
		'polina-1' => [$polina . 'IMG_1778.heic', 'Полина'],
		'polina-2' => [$polina . 'IMG_1781.heic', 'Полина'],
		'polina-3' => [$polina . 'IMG_1789.heic', 'Полина'],
		'magiyat-1' => [$magiyat . 'DSC04903.jpg', 'Магият Гамзаева'],
		'magiyat-2' => [$magiyat . 'DSC04888.jpg', 'Магият Гамзаева'],
		'magiyat-3' => [$magiyat . 'DSC07218.jpg', 'Магият Гамзаева'],
		'magiyat-4' => [$magiyat . 'DSC05798.jpg', 'Магият Гамзаева'],
		'magiyat-5' => [$magiyat . 'DSC07138.jpg', 'Магият Гамзаева'],
		'magiyat-6' => [$magiyat . 'DSC05974.jpg', 'Магият Гамзаева'],
		'magiyat-7' => [$magiyat . 'DSC07174.jpg', 'Магият Гамзаева'],
		'magiyat-8' => [$magiyat . 'DSC04945.jpg', 'Магият Гамзаева'],
		'mokhma-1' => [$mokhma . '2026-08-21 14.55.57.JPG', 'Мохма'],
		'mokhma-2' => [$mokhma . '2026-08-21 14.55.14.JPG', 'Мохма'],
		'mokhma-3' => [$mokhma . '2026-08-21 14.55.08.JPG', 'Мохма'],
		'jamilya-1' => [$jamilya . 'MARK4617_resized.jpg', 'Джамиля Ферзиева'],
	],

	// Catalogue: name => [title RU, title EN, category (name under /ceramics/), photos].
	'works' => [
		'mirror' => ['Зеркало', 'Mirror', 'mirrors', ['queens-2', 'queens-1', 'queens-3']],
		'wall-light' => ['Настенный светильник', 'Wall light', 'lighting', ['flat22-1', 'flat22-2', 'flat22-3']],
		'wall-light-2' => ['Настенный светильник', 'Wall light', 'lighting', ['flat22-4']],
		'wall-light-3' => ['Настенный светильник', 'Wall light', 'lighting', ['flat22-5', 'flat22-6']],
		'hanging-object' => ['Подвесной объект', 'Hanging object', 'art-objects', ['flat22-7']],
		'sculpture' => ['Скульптура', 'Sculpture', 'art-objects', ['magiyat-1']],
		'object' => ['Объект', 'Object', 'art-objects', ['mokhma-1']],
		'object-2' => ['Объект', 'Object', 'art-objects', ['polina-3']],
		'plate' => ['Блюдо', 'Plate', 'art-objects', ['polina-1', 'polina-2']],
		'wall-piece' => ['Настенный объект', 'Wall piece', 'wall-art', ['mokhma-3']],
		'wall-piece-2' => ['Настенный объект', 'Wall piece', 'wall-art', ['mokhma-2']],
		'wall-piece-3' => ['Настенный объект', 'Wall piece', 'wall-art', ['botanic-1']],
	],

	'projects' => [
		'oasis-of-time' => [
			'title' => ['Оазис времени', 'Oasis of Time'],
			'type' => 'installation',
			'year' => 2026,
			'summary' => ['Тотальная инсталляция', 'Total installation'],
			'photos' => ['magiyat-2', 'magiyat-3', 'jamilya-1', 'magiyat-4', 'magiyat-5', 'magiyat-6', 'magiyat-7', 'magiyat-8'],
			'works' => ['sculpture', 'object', 'wall-piece', 'wall-piece-2'],
			'organizations' => ['kavkazrf'],
			'credits' => ["Куратор проекта — Полина Дмитриева\nПри поддержке Кавказ.РФ", "Curator — Polina Dmitrieva\nSupported by Kavkaz.RF"],
			'body' => [
				[
					'Выставка художницы, дизайнера и керамистки Асии Бареевой собирает в одном пространстве разные этапы её художественного пути: от детских рисунков и графики до живописи, керамики, костюма и дизайна мебели. В центре инсталляции возникает образ личного оазиса — пространства наблюдения и удивления перед природой, где красота становится самостоятельной ценностью.',
					'Песок становится одним из главных материалов инсталляции. Из него вырастает ландшафт оазиса, в котором появляются керамические скульптуры, растения и цветы. Песок напоминает о постоянном движении материи: его можно пересыпать, менять его форму, создавать целые миры, а затем наблюдать, как они меняются и исчезают.',
					'Ребёнок узнаёт мир через непосредственное взаимодействие с ним: рисует то, что видит, собирает формы, различает цвета, прикасается к материалам, наблюдает за изменениями. Детские рисунки Асии — не столько воспоминание о прошлом, сколько свидетельство раннего способа видеть и описывать мир.',
					'Для художницы искусство остаётся таким способом познания и сегодня. Это возможность сосредоточиться, сохранить впечатление, выразить чувство и выстроить собственный язык. В её практике разные материалы становятся инструментами создания среды, в которой человек может находиться, жить и созерцать.',
					'Цветы — один из центральных образов инсталляции. Они растут, раскрываются и увядают на протяжении выставки, и их естественное изменение становится частью самого произведения. Оазис не застывает в одном состоянии — он существует во времени и меняется вместе с цветами, светом, песком, пространством и зрителем.',
					'«Мои работы давно живут не только в мастерской. Они проникают в дома тех, кто их выбирает, и становятся частью чьей-то повседневности. Я благодарна каждому, кто причастен к этому саду, кто помогает ему расти вместе со мной», — говорит Асия Бареева.',
				],
				[
					'The exhibition by artist, designer and ceramicist Asiya Bareeva brings together different stages of her artistic path in a single space: from childhood drawings and graphics to painting, ceramics, costume and furniture design. At the centre of the installation emerges the image of a personal oasis — a space of observation and wonder before nature, where beauty becomes a value in its own right.',
					'Sand is one of the main materials of the installation. From it grows the landscape of the oasis, where ceramic sculptures, plants and flowers appear. Sand recalls the constant movement of matter: it can be poured, reshaped and made into whole worlds — and then one can watch them change and disappear.',
					'A child comes to know the world through direct contact with it: drawing what they see, gathering shapes, telling colours apart, touching materials, watching things change. Asiya’s childhood drawings are less a memory of the past than evidence of an early way of seeing and describing the world.',
					'For the artist, art remains such a way of knowing today. It is a chance to concentrate, to hold on to an impression, to express a feeling and to build a language of her own. In her practice, different materials become tools for creating an environment in which a person can be, live and contemplate.',
					'Flowers are one of the central images of the installation. They grow, open and wither over the course of the exhibition, and their natural change becomes part of the work itself. The oasis does not freeze in one state — it exists in time and changes together with the flowers, the light, the sand, the space and the viewer.',
					'“My works have long lived not only in the studio. They find their way into the homes of those who choose them and become part of someone’s everyday life. I am grateful to everyone who is part of this garden, who helps it grow along with me,” says Asiya Bareeva.',
				],
			],
		],
		'flat22' => [
			'title' => ['FLAT22', 'FLAT22'],
			'summary' => ['Концепт-стор, основанный Асией Бареевой.', 'Concept store founded by Asiya Bareeva.'],
			'photos' => ['flat22-8', 'flat22-9', 'flat22-10', 'flat22-11', 'flat22-12', 'flat22-13', 'flat22-14', 'flat22-15'],
			'works' => ['wall-light', 'wall-light-2', 'wall-light-3', 'hanging-object'],
		],
		'queens' => [
			'title' => ['Queens', 'Queens'],
			'photos' => ['queens-4', 'queens-5', 'queens-6', 'queens-7'],
			'works' => ['mirror'],
		],
	],

	'home' => [
		'poster' => 'queens-1',
		'poster_mobile' => 'queens-2',
		'poster_alt' => ['Асия Бареева. Зеркало', 'Asiya Bareeva. Mirror'],
		'summary' => [
			'Дизайнер одежды, керамистка и основатель концепт-стора FLAT22. Родилась в Москве, живёт и работает в Махачкале.',
			'Clothing designer, ceramicist and founder of the FLAT22 concept store. Born in Moscow, she lives and works in Makhachkala.',
		],
		'works' => ['sculpture', 'wall-light', 'plate', 'mirror', 'wall-piece'],
		'projects' => ['oasis-of-time', 'flat22', 'queens'],
	],

	'about' => [
		// "Facts" column and the quote on the about page: only what the owner's texts say (the about text
		// above; practice — the owner's text on «Оазис времени»; the quote — her words from the same text).
		'facts' => [
			"Родилась: Москва\nЖивёт и работает: Махачкала\nОбразование: Российский государственный университет имени А. Н. Косыгина\nПрактика: керамика, костюм, дизайн мебели, живопись, графика\nОсновала: бренд одежды Asiya Bareeva, концепт-стор FLAT22",
			"Born: Moscow\nBased: Makhachkala\nEducation: Kosygin Russian State University\nPractice: ceramics, costume, furniture design, painting, graphics\nFounder: Asiya Bareeva (clothing brand), FLAT22",
		],
		'quote' => [
			'Мои работы давно живут не только в мастерской. Они проникают в дома тех, кто их выбирает, и становятся частью чьей-то повседневности. Я благодарна каждому, кто причастен к этому саду, кто помогает ему расти вместе со мной.',
			'My works have long lived not only in the studio. They find their way into the homes of those who choose them and become part of someone’s everyday life. I am grateful to everyone who is part of this garden, who helps it grow along with me.',
		],
		'quote_source' => ['Асия Бареева · Оазис времени', 'Asiya Bareeva · Oasis of Time'],
		'summary' => [
			'Асия Бареева — дизайнер одежды, керамистка и основатель концепт-стора FLAT22.',
			'Asiya Bareeva is a clothing designer, ceramicist and the founder of the FLAT22 concept store.',
		],
		'body' => [
			['Родилась в Москве, живёт и работает в Махачкале. Окончила Российский государственный университет имени А. Н. Косыгина. Во время учёбы работала фриланс-стилистом, а после выпуска основала собственный бренд одежды Asiya Bareeva.'],
			['Born in Moscow, she lives and works in Makhachkala. She graduated from the Kosygin Russian State University. While studying she worked as a freelance stylist, and after graduating she founded her own clothing brand, Asiya Bareeva.'],
		],
	],
];
