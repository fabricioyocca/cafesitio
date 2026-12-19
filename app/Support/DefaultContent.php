<?php

namespace App\Support;

/**
 * Initial content for the public site. The seeders use it to fill the database,
 * and the site uses it while the database is still empty.
 *
 * Images are paths relative to /public.
 */
final class DefaultContent
{
    private const IMAGES = 'assets/images/manina/web/';

    /**
     * @return array{
     *     brand: string,
     *     tagline: string,
     *     phone: string,
     *     whatsapp: string,
     *     email: string,
     *     address: string,
     *     city: string,
     *     map_query: string,
     *     hours: list<array{days: string, time: string}>,
     *     socials: list<array{network: string, label: string, handle: string, url: string}>
     * }
     */
    public static function settings(): array
    {
        return [
            'brand' => 'MANINA',
            'tagline' => 'Cocina y café',
            'phone' => '',
            'whatsapp' => '',
            'email' => '',
            'address' => '',
            'city' => '',
            'map_query' => '',
            'hours' => [
                ['days' => 'Lunes a viernes', 'time' => '8:00 — 20:00'],
                ['days' => 'Sábados', 'time' => '9:00 — 20:00'],
                ['days' => 'Domingos y feriados', 'time' => '9:00 — 14:00'],
            ],
            'socials' => [
                ['network' => 'instagram', 'label' => 'Instagram', 'handle' => '@maninacocina', 'url' => 'https://www.instagram.com/maninacocina/'],
            ],
        ];
    }

    /**
     * @return array<string, array{eyebrow: string, title: string, body: string, image: ?string, image_alt: string, secondary_image?: ?string, secondary_image_alt?: string}>
     */
    public static function sections(): array
    {
        return [
            'hero' => [
                'eyebrow' => 'Cocina · Café · Repostería',
                'title' => 'Un lugar para quedarse.',
                'body' => 'Café de especialidad, cocina de todos los días y pastelería hecha en casa. Sin apuro, alrededor de una mesa.',
                'image' => self::IMAGES.'interior-1-338.webp',
                'image_alt' => 'Barra de MANINA con lámparas colgantes negras, mostrador de madera y vitrina',
            ],
            'identity' => [
                'eyebrow' => 'Manina',
                'title' => 'Hecho para compartir.',
                'body' => "Cocinamos cada mañana con productos de estación y recetas que se repiten porque funcionan. El café se muele al momento y la pastelería sale del horno antes de abrir.\n\nManina es una mesa larga: para desayunar con calma, para una reunión corta o para quedarse toda la tarde.",
                'image' => self::IMAGES.'postres-400.webp',
                'image_alt' => 'Porciones de budín, torta y un cupcake servidos en platos de cerámica',
                'secondary_image' => self::IMAGES.'cocina-400.webp',
                'secondary_image_alt' => 'Equipo de cocina de MANINA trabajando en la línea',
            ],
            'space' => [
                'eyebrow' => 'El espacio',
                'title' => 'Calidez en cada rincón.',
                'body' => 'Madera, luz baja y una estantería llena de cosas lindas. Mesas para dos, para seis y una barra para el café de paso.',
                'image' => self::IMAGES.'interior-2-338.webp',
                'image_alt' => 'Salón de MANINA con mesas de madera, sillas negras y una gran estantería',
                'secondary_image' => self::IMAGES.'interior-1-338.webp',
                'secondary_image_alt' => 'Mostrador de MANINA con máquina de café y lámparas colgantes',
            ],
            'social' => [
                'eyebrow' => 'Seguinos',
                'title' => 'Lo que pasa hoy en la cocina.',
                'body' => 'Novedades del día, lanzamientos de temporada y lo que sale del horno, en nuestras redes.',
                'image' => null,
                'image_alt' => '',
            ],
            'location' => [
                'eyebrow' => 'Visitanos',
                'title' => 'Te esperamos.',
                'body' => 'Vení a desayunar, almorzar o merendar. Para grupos grandes, escribinos antes y te guardamos la mesa.',
                'image' => null,
                'image_alt' => '',
            ],
            'footer' => [
                'eyebrow' => 'Newsletter',
                'title' => 'Cocina y café, en tu correo.',
                'body' => 'Una vez al mes: la carta de temporada, eventos y alguna receta. Nada más.',
                'image' => null,
                'image_alt' => '',
            ],
        ];
    }

    /**
     * @return list<array{name: string, description: string, price: string, category: string, image: ?string, image_alt: string, is_featured: bool}>
     */
    public static function products(): array
    {
        return [
            ['name' => 'Espresso', 'description' => 'Blend de especialidad, extracción corta e intensa.', 'price' => '2800', 'category' => 'Café', 'image' => null, 'image_alt' => '', 'is_featured' => true],
            ['name' => 'Flat white', 'description' => 'Doble ristretto con leche texturizada y microespuma fina.', 'price' => '3900', 'category' => 'Café', 'image' => null, 'image_alt' => '', 'is_featured' => true],
            ['name' => 'Filtrado del día', 'description' => 'Origen único en V60. Preguntá cuál tenemos hoy.', 'price' => '3600', 'category' => 'Café', 'image' => null, 'image_alt' => '', 'is_featured' => false],
            ['name' => 'Bagels de semillas', 'description' => 'Masa madre, sésamo negro y blanco. Con queso crema o manteca.', 'price' => '4200', 'category' => 'Panadería', 'image' => self::IMAGES.'bagels-400.webp', 'image_alt' => 'Bagels con semillas de sésamo apilados sobre un plato', 'is_featured' => true],
            ['name' => 'Cookies de la casa', 'description' => 'Chocolate blanco, frutos rojos y un toque de sal.', 'price' => '2500', 'category' => 'Pastelería', 'image' => self::IMAGES.'cookies-400.webp', 'image_alt' => 'Bandeja de cookies con hilos de chocolate blanco y frutos rojos', 'is_featured' => true],
            ['name' => 'Selección de postres', 'description' => 'Budín de limón, torta del día y alfajor de corazón.', 'price' => '4800', 'category' => 'Pastelería', 'image' => self::IMAGES.'postres-mesa-400.webp', 'image_alt' => 'Platos con distintos postres sobre una mesa de madera', 'is_featured' => true],
            ['name' => 'Desayuno Manina', 'description' => 'Huevos revueltos, jamón cocido, palta, tomate y pan de masa madre.', 'price' => '9800', 'category' => 'Cocina', 'image' => self::IMAGES.'desayuno-400.webp', 'image_alt' => 'Plato de desayuno con huevos revueltos, jamón, palta y pan', 'is_featured' => true],
            ['name' => 'Brownie en sartén', 'description' => 'Tibio, con helado de crema americana y salsa de chocolate.', 'price' => '6200', 'category' => 'Pastelería', 'image' => self::IMAGES.'brownie-400.webp', 'image_alt' => 'Brownie tibio servido en sartén de hierro con helado', 'is_featured' => false],
        ];
    }

    /**
     * @return list<array{title: string, excerpt: string, body: string, image: ?string, image_alt: string, days_ago: int}>
     */
    public static function posts(): array
    {
        return [
            ['title' => 'Manina & Orígenes', 'excerpt' => 'Una cena a cuatro manos con productores locales y cocina de fuego.', 'body' => 'Una cena a cuatro manos con productores locales y cocina de fuego. Cupos limitados: reservá por mensaje directo.', 'image' => self::IMAGES.'origenes-400.webp', 'image_alt' => 'Cocinero cortando carne sobre una tabla con el título Manina & Orígenes', 'days_ago' => 3],
            ['title' => 'Llegó la pastelería de temporada', 'excerpt' => 'Budines cítricos, tartas de frutos rojos y el regreso de las cookies.', 'body' => 'Budines cítricos, tartas de frutos rojos y el regreso de las cookies de chocolate blanco.', 'image' => self::IMAGES.'postres-400.webp', 'image_alt' => 'Postres de temporada en platos de cerámica', 'days_ago' => 12],
            ['title' => 'Nuevo horario de fin de semana', 'excerpt' => 'Los sábados abrimos más temprano para el desayuno largo.', 'body' => 'Los sábados abrimos a las 9 para que el desayuno se estire todo lo que haga falta.', 'image' => self::IMAGES.'desayuno-400.webp', 'image_alt' => 'Plato de desayuno completo de MANINA', 'days_ago' => 25],
        ];
    }

    /**
     * @return list<array{image: string, alt: string, category: string}>
     */
    public static function gallery(): array
    {
        return [
            ['image' => self::IMAGES.'cookies-400.webp', 'alt' => 'Cookies recién horneadas con chocolate blanco', 'category' => 'Pastelería'],
            ['image' => self::IMAGES.'bagels-400.webp', 'alt' => 'Bagels de semillas apilados', 'category' => 'Panadería'],
            ['image' => self::IMAGES.'brownie-400.webp', 'alt' => 'Brownie en sartén con helado', 'category' => 'Pastelería'],
            ['image' => self::IMAGES.'cocina-400.webp', 'alt' => 'La cocina de MANINA en servicio', 'category' => 'Cocina'],
        ];
    }
}
