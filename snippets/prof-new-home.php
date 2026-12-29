<?php
/**
 * Название:      prof-new-home (на сайте — «Новая главная»)
 * Что делает:    Шорткод [prof_new_home] выводит главную целиком по макету (docs/design.md): первый блок
 *                с фото и кнопками, три волнистых круга, категории-плашки, «новинки new», розовая лента
 *                с бегущим текстом, «акции sale», логотипы брендов, «о нас about».
 *                Товары, категории и бренды берутся из магазина сами; пустой блок не выводится.
 *                Кнопка корзины у простых товаров добавляет без перезагрузки, у остальных ведёт на товар.
 *                Фото: [prof_new_home photo="123" photo_about="124"] — номер картинки в Медиафайлах или
 *                её адрес. Для первого
 *                блока — портрет без фона (images/home/home-hero-glow.webp), цветной, прижат вправо, за ним розовый волнистый круг;
 *                фото «о нас» становится чёрно-белым само. Без фото — пастельная заглушка с волнистыми кругами.
 *                Тексты и число товаров — в prof_nh_config() ниже.
 * Где активен:   только страница с шорткодом; стили и скрипт выводятся вместе с ним.
 * Где проверено: 2026-12-29 — локальный WordPress с Blocksy, WooCommerce и тестовыми товарами (ширина 1440, 820, 390);
 *                на копии пока не проверено.
 * Зависимости:   WooCommerce; Perfect Brands (pwb-brand) — для логотипов; категория «Акции» (ярлык sales,
 *                prof-sale-category-sync) — для ссылки «все акции».
 * Откат:         Выключить сниппет или убрать шорткод со страницы.
 * Обновлён:      2026-12-29
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* Тексты и настройки. */
function prof_nh_config() {
	return array(
		'title_bold'  => 'профессиональная косметика',
		'title_rest'  => 'с доставкой по Беларуси',
		'lead'        => 'Уход для лица, тела и волос от проверенных брендов. Заказ онлайн, оплата при получении или картой.',
		// Телефон, первый блок: короткий подзаголовок и два преимущества под кнопками (значки: наличные, карта).
		'lead_short'  => 'уход для лица, тела и волос от проверенных брендов',
		'perks'       => array( 'оплата при получении', 'оплата картой' ),
		// Волнистые круги: ровно три, цвета — голубой, розовый, зелёный.
		'circles'     => array( 'доставка по всей Беларуси', 'оплата при получении', 'профессиональные бренды' ),
		// Бегущая строка на розовой ленте.
		'ribbon'      => array( 'акции', 'бренды', 'новинки', 'уход за лицом', 'уход за телом', 'уход за волосами' ),
		'about'       => 'Интернет-магазин профессиональной косметики для ухода за лицом, телом и волосами. Поможем с выбором и доставим заказ по Минску и всей Беларуси.',
		'brands_url'  => home_url( '/brands/' ),
		'about_url'   => home_url( '/about-us/' ),
		'products'    => 4,  // товаров в «новинках» и в «акциях»
		'brands'      => 12, // логотипов брендов
		// Категории, которых нет в плашках.
		'hide_cats'   => array( 'misc', 'sales', 'uncategorized' ),
		// Категории, товары которых не показываем в «новинках» и «акциях».
		'hide_goods'  => array( 'misc', 'gift-certificate' ),
	);
}

/* Волнистый круг: контур в квадрате 200×200. */
function prof_nh_scallop_path() {
	static $path = null;
	if ( null === $path ) {
		$points = array();
		for ( $deg = 0; $deg < 360; $deg += 3 ) {
			$a        = deg2rad( $deg );
			$r        = 91 + 7 * cos( 12 * $a );
			$points[] = round( 100 + $r * cos( $a ), 1 ) . ' ' . round( 100 + $r * sin( $a ), 1 );
		}
		$path = 'M' . implode( 'L', $points ) . 'Z';
	}
	return $path;
}

function prof_nh_scallop( $color ) {
	return '<svg viewBox="0 0 200 200" aria-hidden="true" focusable="false"><path fill="' . esc_attr( $color ) . '" d="' . prof_nh_scallop_path() . '"/></svg>';
}

/* Фото по номеру из Медиафайлов или по адресу; без фото — заглушка. */
function prof_nh_photo( $photo, $eager ) {
	$photo = trim( (string) $photo );
	$id    = ctype_digit( $photo ) ? (int) $photo : 0;
	if ( ! $id && '' !== $photo ) {
		$id = (int) attachment_url_to_postid( $photo ); // по адресу находим картинку в Медиафайлах — ради размеров (srcset)
	}
	// Портрет первого блока — главная картинка страницы: грузится сразу, плагины не должны её откладывать (skip-lazy).
	$attr = $eager
		? array( 'alt' => '', 'class' => 'skip-lazy', 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 689px) 300px, 400px' )
		: array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 999px) 100vw, 640px' );
	$img  = '';
	if ( $id ) {
		$img = wp_get_attachment_image( $id, 'large', false, $attr );
	} elseif ( '' !== $photo && ! ctype_digit( $photo ) ) {
		$img = '<img src="' . esc_url( $photo ) . '" alt="" ' . ( $eager ? 'class="skip-lazy" fetchpriority="high"' : 'loading="lazy"' ) . '>';
	}
	if ( $img ) {
		// В первом блоке — розовый волнистый круг за фото: виден, если у фото прозрачный фон.
		return '<div class="ph-photo">' . ( $eager ? prof_nh_scallop( '#FFC6E5' ) : '' ) . $img . '</div>';
	}
	return '<div class="ph-photo ph-photo--empty">' . prof_nh_scallop( '#FFC6E5' ) . prof_nh_scallop( '#BEDBED' ) . prof_nh_scallop( '#C2E7C5' ) . '</div>';
}

/* Два преимущества под кнопками (только телефон). */
function prof_nh_perks( $perks ) {
	$icons = array(
		'<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.4"/>',
		'<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="M3 10h18M7 14.5h3"/>',
	);
	$html = '';
	foreach ( $icons as $i => $icon ) {
		$html .= '<li><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true">' . $icon . '</svg>' . esc_html( $perks[ $i ] ) . '</li>';
	}
	return '<ul class="ph-perks">' . $html . '</ul>';
}

/* Номера товаров: опубликованы, видны в каталоге, в наличии; сначала новые. */
function prof_nh_product_ids( $limit, $hide_cats, $only = null ) {
	if ( is_array( $only ) && ! $only ) {
		return array();
	}
	$args = array(
		'post_type'              => 'product',
		'post_status'            => 'publish',
		'posts_per_page'         => $limit,
		'orderby'                => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'fields'                 => 'ids',
		'no_found_rows'          => true,
		'ignore_sticky_posts'    => true,
		'update_post_term_cache' => false,
		'tax_query'              => array(
			'relation' => 'AND',
			array(
				'taxonomy' => 'product_visibility',
				'field'    => 'name',
				'terms'    => array( 'exclude-from-catalog', 'outofstock' ),
				'operator' => 'NOT IN',
			),
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'slug',
				'terms'    => $hide_cats,
				'operator' => 'NOT IN',
			),
		),
	);
	if ( is_array( $only ) ) {
		$args['post__in'] = array_map( 'intval', $only );
	}
	$query = new WP_Query( $args );
	return $query->posts;
}

function prof_nh_card( $id, $badge ) {
	$product = wc_get_product( $id );
	if ( ! $product ) {
		return '';
	}
	$url   = $product->get_permalink();
	$name  = $product->get_name();
	$brand = '';
	if ( taxonomy_exists( 'pwb-brand' ) ) {
		$terms = get_the_terms( $id, 'pwb-brand' );
		if ( $terms && ! is_wp_error( $terms ) ) {
			$brand = reset( $terms )->name;
		}
	}
	$cart = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2l2.2 11h10.3L20 7.5H6"/><circle cx="9" cy="19.5" r="1.3"/><circle cx="16" cy="19.5" r="1.3"/></svg>';

	$html  = '<li class="ph-card"><div class="ph-card__pic">';
	$html .= '<a href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '' ) ) . '</a>';
	$html .= '<span class="ph-badge ph-badge--' . esc_attr( $badge ) . '">' . esc_html( $badge ) . '</span>';
	if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) {
		$html .= '<button type="button" class="ph-add" data-id="' . (int) $id . '" data-url="' . esc_url( $url ) . '" aria-label="' . esc_attr( 'В корзину: ' . $name ) . '">' . $cart . '</button>';
	} else {
		$html .= '<a class="ph-add" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( 'Выбрать: ' . $name ) . '">' . $cart . '</a>';
	}
	$html .= '</div>';
	if ( $brand ) {
		$html .= '<div class="ph-card__brand">' . esc_html( $brand ) . '</div>';
	}
	$html .= '<a class="ph-card__name" href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>';
	$html .= '<div class="ph-card__price">' . $product->get_price_html() . '</div></li>';
	return $html;
}

function prof_nh_heading( $main, $second ) {
	return '<h2 class="ph-h2">' . esc_html( $main ) . ' <span lang="en">' . esc_html( $second ) . '</span></h2>';
}

function prof_nh_products( $ids, $main, $second, $url, $button ) {
	$cards = '';
	foreach ( $ids as $id ) {
		$cards .= prof_nh_card( $id, $second );
	}
	if ( ! $cards ) {
		return '';
	}
	return '<section class="ph-wrap ph-section">' . prof_nh_heading( $main, $second ) . '<ul class="ph-cards">' . $cards . '</ul>'
		. '<p class="ph-center"><a class="ph-btn" href="' . esc_url( $url ) . '">' . esc_html( $button ) . '</a></p></section>';
}

function prof_nh_categories( $hide ) {
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0 ) );
	if ( is_wp_error( $terms ) ) {
		return '';
	}
	$items = '';
	$count = 0;
	foreach ( $terms as $term ) {
		$link = get_term_link( $term );
		if ( in_array( $term->slug, $hide, true ) || is_wp_error( $link ) ) {
			continue;
		}
		$items .= '<li><a href="' . esc_url( $link ) . '"><b>' . esc_html( $term->name ) . '</b><span aria-hidden="true">смотреть →</span></a></li>';
		++$count;
	}
	// 3, 5, 6, 9 плашек — по три в ряд, иначе по четыре: чтобы последний ряд не оставался с одной плашкой.
	$cols = in_array( $count, array( 3, 5, 6, 9 ), true ) ? 3 : 4;
	return $items ? '<section class="ph-wrap ph-section">' . prof_nh_heading( 'категории', 'catalog' ) . '<ul class="ph-cats" style="--ph-cols:' . $cols . '">' . $items . '</ul></section>' : '';
}

function prof_nh_brands( $limit, $all_url ) {
	if ( ! taxonomy_exists( 'pwb-brand' ) ) {
		return '';
	}
	$terms = get_terms( array( 'taxonomy' => 'pwb-brand', 'hide_empty' => true, 'orderby' => 'count', 'order' => 'DESC' ) );
	if ( is_wp_error( $terms ) ) {
		return '';
	}
	$items = '';
	$count = 0;
	foreach ( $terms as $term ) {
		$logo = (int) get_term_meta( $term->term_id, 'pwb_brand_image', true );
		$img  = $logo ? wp_get_attachment_image( $logo, 'medium', false, array( 'alt' => $term->name, 'loading' => 'lazy' ) ) : '';
		$link = get_term_link( $term );
		if ( ! $img || is_wp_error( $link ) ) {
			continue;
		}
		$items .= '<li><a href="' . esc_url( $link ) . '">' . $img . '</a></li>';
		if ( ++$count >= $limit ) {
			break;
		}
	}
	return $items ? '<section class="ph-wrap ph-section">' . prof_nh_heading( 'бренды', 'brands' ) . '<ul class="ph-brands">' . $items . '</ul>'
		. '<p class="ph-center"><a class="ph-btn ph-btn--line" href="' . esc_url( $all_url ) . '">все бренды</a></p></section>' : '';
}

/* Розовая лента. Текст повторяется, скрипт сдвигает его ровно на одно повторение — шва не видно. */
function prof_nh_ribbon( $words ) {
	$unit = implode( ' · ', $words ) . ' · ';
	$wave = 'M-400 70Q-200 -10 0 70T400 70T800 70T1200 70T1600 70T2000 70';
	return '<div class="ph-ribbon" aria-hidden="true"><svg viewBox="0 0 1600 140" focusable="false">'
		. '<path id="ph-wave" d="' . $wave . '" fill="none" stroke="#F792C3" stroke-width="46"/>'
		. '<text dy="7" xml:space="preserve"><textPath href="#ph-wave" data-repeat="8">' . esc_html( str_repeat( $unit, 8 ) ) . '</textPath></text></svg></div>';
}

function prof_nh_css() {
	return <<<'CSS'
html:has(.ph-home){overflow-x:clip}
body:has(.ph-home) #main .hero-section{display:none}
#main:has(.ph-home) [data-vertical-spacing]{padding-top:0;padding-bottom:0}
.ph-home{--ph-top:0px;width:100vw!important;max-width:none!important;margin:0 calc(50% - 50vw)!important;padding:var(--ph-top) 0 80px;color:#393939;font-family:Manrope,Arial,sans-serif;overflow-x:clip}
.ph-home *{box-sizing:border-box}
.ph-home h1,.ph-home h2{font-family:inherit;letter-spacing:normal;text-transform:none}
.ph-home ul{list-style:none;margin:0;padding:0}
.ph-home li,.ph-home p{margin:0}
.ph-home a{color:#393939;text-decoration:none!important}
.ph-home :focus-visible{outline:2px solid #393939;outline-offset:3px}
.ph-wrap{width:min(1290px,100% - 40px);margin-inline:auto}
.ph-section{padding-top:80px}
.ph-center{text-align:center;padding-top:36px}
.ph-h2{margin:0 0 32px;text-align:center;font-size:36px;line-height:1.2;font-weight:700;color:#393939}
.ph-h2 span{font-weight:400;color:#767676}
.ph-btn{display:inline-block;padding:14px 30px;border:2px solid #F792C3;border-radius:100px;background:#F792C3;font-size:16px;font-weight:600;line-height:1.25;transition:background .2s,border-color .2s}
.ph-btn:hover{background:#F47DB6;border-color:#F47DB6}
.ph-btn--line{background:transparent;border-color:#393939}
.ph-btn--line:hover{background:#FFC6E5;border-color:#393939}
.ph-split{display:grid;grid-template-columns:1fr 1fr;border-radius:24px;overflow:hidden;background:#F7F7F7}
.ph-hero{margin-top:24px;min-height:520px}
.ph-split__text{display:flex;flex-direction:column;justify-content:center;align-items:flex-start;gap:22px;padding:56px}
.ph-split__text p{font-size:18px;line-height:1.55}
.ph-hero h1{margin:0;font-size:clamp(28px,4vw,54px);line-height:1.12;font-weight:400;color:#393939}
.ph-hero h1 b{font-weight:700}
.ph-buttons{display:flex;flex-wrap:wrap;gap:12px}
.ph-perks,.ph-lead-short{display:none}
.ph-photo{position:relative;min-height:320px;overflow:hidden;background:#E5E5E5}
.ph-photo img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;filter:grayscale(1)}
.ph-hero .ph-photo:not(.ph-photo--empty){background:none}
.ph-hero .ph-photo img{inset:3% 0 auto auto;width:auto;height:107%;max-width:none;filter:saturate(.88)}
.ph-hero .ph-photo:not(.ph-photo--empty) svg{position:absolute;width:min(88%,560px);left:58%;top:50%;transform:translate(-50%,-50%)}
.ph-photo--empty{background:#D8F0FC}
.ph-photo--empty svg{position:absolute;width:52%}
.ph-photo--empty svg:nth-child(1){left:-6%;top:-8%}
.ph-photo--empty svg:nth-child(2){right:-4%;top:24%}
.ph-photo--empty svg:nth-child(3){left:14%;bottom:-14%}
.ph-circles{display:flex;justify-content:center;gap:48px}
.ph-circles li{position:relative;width:220px;aspect-ratio:1;display:grid;place-items:center;text-align:center}
.ph-circles svg{position:absolute;inset:0;width:100%;height:100%}
.ph-circles span{position:relative;padding:0 26px;font-size:17px;font-weight:600;line-height:1.25}
.ph-cats{display:grid;grid-template-columns:repeat(var(--ph-cols),minmax(0,1fr));gap:18px}
.ph-cats a{display:flex;flex-direction:column;justify-content:space-between;gap:24px;height:100%;min-height:150px;padding:22px;border-radius:16px;background:#FFC6E5;transition:transform .2s}
.ph-cats li:nth-child(3n+2) a{background:#BEDBED}
.ph-cats li:nth-child(3n) a{background:#C2E7C5}
.ph-cats a:hover{transform:translateY(-3px)}
.ph-cats b{font-size:20px;font-weight:700;line-height:1.25;overflow-wrap:anywhere}
.ph-cats span{font-size:15px}
.ph-cards{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:36px 22px}
.ph-card{display:flex;flex-direction:column}
.ph-card__pic{position:relative;aspect-ratio:1;margin-bottom:12px;border-radius:12px;overflow:hidden;background:#F7F7F7}
.ph-card__pic>a:first-child{position:absolute;inset:0}
.ph-card__pic img{width:100%;height:100%;object-fit:contain;mix-blend-mode:multiply}
.ph-badge{position:absolute;left:12px;top:12px;padding:4px 14px;border-radius:100px;background:#D8F0FC;font-size:13px;font-weight:600;line-height:1.3;pointer-events:none}
.ph-badge--sale{background:#BDEFBE}
.ph-home .ph-add{position:absolute;right:10px;bottom:10px;display:grid;place-items:center;width:44px;height:44px;margin:0;padding:0;border:0;border-radius:12px;background:#F792C3;color:#393939;cursor:pointer;transition:background .2s}
.ph-home .ph-add:hover{background:#F47DB6}
.ph-add.is-busy{opacity:.55;pointer-events:none}
.ph-home .ph-add.is-done{background:#BDEFBE}
.ph-card__brand{margin-bottom:4px;font-size:13px;color:#767676}
.ph-card__name{display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;margin-bottom:8px;font-size:15px;font-weight:500;line-height:1.35}
.ph-card__name:hover{text-decoration:underline!important;text-decoration-color:#F792C3!important;text-decoration-thickness:2px!important;text-underline-offset:3px}
.ph-card__price{margin-top:auto;font-size:18px;font-weight:700}
.ph-card__price del{margin-right:6px;font-size:14px;font-weight:400;color:#AAA}
.ph-card__price ins{text-decoration:none}
.ph-ribbon{margin-top:80px;overflow:hidden}
.ph-ribbon svg{display:block;width:max(1600px,100%);height:auto}
.ph-ribbon text{font:500 21px Manrope,Arial,sans-serif;fill:#393939;white-space:pre}
.ph-ribbon+.ph-section{padding-top:48px}
.ph-brands{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:18px}
.ph-brands a{display:block;height:110px;padding:14px;border:1px solid #E5E5E5;border-radius:12px;background:#fff;transition:border-color .2s}
.ph-brands a:hover{border-color:#F792C3}
.ph-brands img{width:100%;height:100%;min-height:0;object-fit:contain}
.ph-about{margin-top:80px;min-height:380px}
.ph-about .ph-h2{margin:0;text-align:left}
.ph-toast{position:fixed;left:12px;right:12px;top:14px;z-index:999999;display:flex;align-items:center;gap:12px;max-width:460px;margin:0 auto;padding:12px 14px 12px 18px;border-radius:14px;background:#393939;color:#fff;font-size:14px;font-weight:600;line-height:1.3;visibility:hidden;opacity:0;transition:opacity .2s,visibility .2s}
.ph-toast.is-on{visibility:visible;opacity:1}
.ph-toast span{flex:1}
.ph-toast a{padding:8px 14px;border-radius:100px;background:#F792C3;white-space:nowrap}
@media(max-width:999px){
.ph-cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:26px 14px}
.ph-brands{grid-template-columns:repeat(3,minmax(0,1fr))}
.ph-split__text{padding:36px}
.ph-circles{gap:20px}
.ph-circles li{width:200px}
.ph-circles span{font-size:15px}
}
@media(max-width:689px){
.ph-home{padding-bottom:56px}
.ph-wrap{width:calc(100% - 28px)}
.ph-section{padding-top:56px}
.ph-h2{margin-bottom:22px;font-size:27px}
.ph-center{padding-top:26px}
.ph-btn{padding:12px 24px;font-size:15px}
.ph-split{grid-template-columns:1fr;border-radius:18px}
.ph-hero{margin-top:14px;min-height:0}
.ph-split__text{gap:16px;padding:26px 20px}
.ph-split__text p{font-size:15px}
.ph-photo{min-height:0;aspect-ratio:1}
/* Телефон, первый блок: цельный розовый, сверху портрет, под ним текст; низ фото уходит в фон */
.ph-hero{--ph-pic:366px;position:relative;padding-top:calc(var(--ph-pic)*.805);background:#FFC6E5}
.ph-hero .ph-photo{position:absolute;inset:0;height:auto;aspect-ratio:auto}
.ph-hero .ph-photo img{top:calc(var(--ph-pic)*-.035);height:var(--ph-pic);-webkit-mask-image:linear-gradient(#000 79%,transparent 86%);mask-image:linear-gradient(#000 79%,transparent 86%)}
.ph-hero .ph-photo:not(.ph-photo--empty) svg{width:38%;left:5%;top:calc(var(--ph-pic)*.36);transform:translateY(-50%)}
.ph-hero .ph-photo:not(.ph-photo--empty) svg path{fill:#fff;fill-opacity:.5}
.ph-hero .ph-split__text{position:relative;z-index:1;align-items:stretch;justify-content:flex-start;gap:0;padding:0 18px 14px}
.ph-hero h1{font-size:clamp(26px,7vw,34px);line-height:1.1}
.ph-hero .ph-split__text p{margin-top:10px;font-size:15px;line-height:1.35}
.ph-lead{display:none}
.ph-lead-short{display:inline}
.ph-hero .ph-buttons{flex-wrap:nowrap;gap:10px;margin-top:14px}
.ph-hero .ph-btn{display:flex;align-items:center;justify-content:center;min-height:48px;padding:10px 22px;border-width:1.5px}
.ph-home .ph-hero a.ph-btn--main{flex:1;border-color:#393939;background:#393939;color:#fff}
.ph-home .ph-hero a.ph-btn--main:hover{border-color:#1F1F1F;background:#1F1F1F;color:#fff}
.ph-hero .ph-btn--line:hover{background:rgba(255,255,255,.45)}
.ph-hero .ph-btn:active{transform:scale(.98)}
.ph-hero .ph-perks{display:flex;flex-wrap:wrap;gap:4px 16px;margin-top:10px}
.ph-perks li{display:flex;align-items:center;gap:6px;font-size:13px;line-height:1.4}
.ph-about{margin-top:56px}
.ph-about .ph-photo{order:-1;aspect-ratio:3/2}
.ph-circles{flex-wrap:wrap;gap:4px 14px}
.ph-circles li{width:calc(50% - 7px);max-width:180px}
.ph-circles span{padding:0 16px;font-size:13px}
.ph-cats{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.ph-cats a{min-height:112px;gap:14px;padding:15px}
.ph-cats b{font-size:15px}
.ph-cats span{font-size:13px}
.ph-card__name{font-size:14px}
.ph-card__price{font-size:16px}
.ph-ribbon{margin-top:48px}
.ph-brands{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.ph-brands a{height:90px}
}
@media(max-width:689px) and (prefers-reduced-motion:no-preference){
.ph-hero .ph-photo:not(.ph-photo--empty) svg{animation:ph-in .7s ease-out both}
@keyframes ph-in{from{opacity:0}}
}
@media(prefers-reduced-motion:reduce){.ph-home *{transition:none!important}}
CSS;
}

function prof_nh_js() {
	return <<<'JS'
(function(){
var home=document.querySelector('.ph-home');if(!home)return;
/* Прозрачная шапка лежит поверх страницы: опускаем первый блок под неё. */
function top(){
  var h=0,off=parseFloat(getComputedStyle(document.documentElement).marginTop)||0;
  document.querySelectorAll('#header,#header [data-row]').forEach(function(e){h=Math.max(h,e.getBoundingClientRect().height);});
  var y=home.getBoundingClientRect().top+window.pageYOffset-off;
  home.style.setProperty('--ph-top',Math.max(0,Math.round(h-y))+'px');
}
top();window.addEventListener('load',top);window.addEventListener('resize',top);

/* Бегущий текст на ленте: только пока лента на экране и движение не отключено в системе. */
var tp=home.querySelector('.ph-ribbon textPath');
if(tp&&window.IntersectionObserver){
  var calm=matchMedia('(prefers-reduced-motion: reduce)'),seen=false,run=false,x=0,last=0;
  var step=function(t){
    if(!seen||calm.matches){run=false;return;}
    var unit=tp.parentNode.getComputedTextLength()/(+tp.dataset.repeat);
    if(last&&unit>0){x=(x+Math.min(t-last,100)*0.045)%unit;tp.setAttribute('startOffset',(-x).toFixed(1));}
    last=t;requestAnimationFrame(step);
  };
  var go=function(){if(seen&&!run&&!calm.matches){run=true;last=0;requestAnimationFrame(step);}};
  new IntersectionObserver(function(e){seen=e[e.length-1].isIntersecting;go();}).observe(home.querySelector('.ph-ribbon'));
  if(calm.addEventListener)calm.addEventListener('change',go);
}

/* В корзину без перезагрузки; при ошибке открываем страницу товара. */
var toast=home.querySelector('.ph-toast'),timer;
home.addEventListener('click',function(e){
  var b=e.target.closest('button.ph-add');if(!b||b.classList.contains('is-busy'))return;
  var fd=new FormData();fd.set('product_id',b.dataset.id);fd.set('quantity','1');
  b.classList.add('is-busy');
  fetch(home.dataset.ajax,{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json();}).then(function(j){
    if(!j||j.error||!j.fragments)throw 0;
    b.classList.remove('is-busy');b.classList.add('is-done');setTimeout(function(){b.classList.remove('is-done');},3000);
    toast.classList.add('is-on');clearTimeout(timer);timer=setTimeout(function(){toast.classList.remove('is-on');},4500);
    toast.querySelector('span').textContent='Товар добавлен в корзину';
    if(window.jQuery){window.jQuery(document.body).trigger('added_to_cart',[j.fragments,j.cart_hash,null]);}
  }).catch(function(){location.href=b.dataset.url;});
});
})();
JS;
}

add_shortcode( 'prof_new_home', function ( $atts ) {
	if ( ! function_exists( 'wc_get_product' ) ) {
		return '';
	}
	$atts = shortcode_atts( array( 'photo' => '', 'photo_about' => '' ), $atts, 'prof_new_home' );
	$c    = prof_nh_config();
	$shop = wc_get_page_permalink( 'shop' );
	$sale = get_term_link( 'sales', 'product_cat' );
	$sale = is_wp_error( $sale ) ? $shop : $sale;

	$new_ids  = prof_nh_product_ids( $c['products'], $c['hide_goods'] );
	$sale_ids = prof_nh_product_ids( $c['products'], $c['hide_goods'], wc_get_product_ids_on_sale() );

	$circles = '';
	foreach ( array( '#BEDBED', '#FFC6E5', '#C2E7C5' ) as $i => $color ) {
		$circles .= '<li>' . prof_nh_scallop( $color ) . '<span>' . esc_html( $c['circles'][ $i ] ) . '</span></li>';
	}

	$html  = '<style data-noptimize>' . prof_nh_css() . '</style>';
	$html .= '<div class="ph-home" data-ajax="' . esc_url( WC_AJAX::get_endpoint( 'add_to_cart' ) ) . '">';
	$html .= '<section class="ph-wrap ph-split ph-hero"><div class="ph-split__text"><h1><b>' . esc_html( $c['title_bold'] ) . '</b> ' . esc_html( $c['title_rest'] ) . '</h1>'
		. '<p><span class="ph-lead">' . esc_html( $c['lead'] ) . '</span><span class="ph-lead-short">' . esc_html( $c['lead_short'] ) . '</span></p><div class="ph-buttons"><a class="ph-btn ph-btn--main" href="' . esc_url( $shop ) . '">в каталог</a>'
		. '<a class="ph-btn ph-btn--line" href="' . esc_url( $sale ) . '">акции</a></div>' . prof_nh_perks( $c['perks'] ) . '</div>' . prof_nh_photo( $atts['photo'], true ) . '</section>';
	$html .= '<section class="ph-wrap ph-section"><ul class="ph-circles">' . $circles . '</ul></section>';
	$html .= prof_nh_categories( $c['hide_cats'] );
	$html .= prof_nh_products( $new_ids, 'новинки', 'new', $shop, 'перейти в каталог' );
	$html .= prof_nh_ribbon( $c['ribbon'] );
	$html .= prof_nh_products( $sale_ids, 'акции', 'sale', $sale, 'все акции' );
	$html .= prof_nh_brands( $c['brands'], $c['brands_url'] );
	$html .= '<section class="ph-wrap ph-split ph-about">' . prof_nh_photo( $atts['photo_about'], false )
		. '<div class="ph-split__text">' . prof_nh_heading( 'о нас', 'about' ) . '<p>' . esc_html( $c['about'] ) . '</p>'
		. '<a class="ph-btn ph-btn--line" href="' . esc_url( $c['about_url'] ) . '">подробнее</a></div></section>';
	$html .= '<div class="ph-toast" role="status"><span></span><a href="' . esc_url( wc_get_checkout_url() ) . '">Оформить заказ</a></div>';
	$html .= '</div><script data-noptimize>' . prof_nh_js() . '</script>';
	return $html;
} );
