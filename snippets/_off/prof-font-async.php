<?php
/**
 * Название:      prof-font-async (на сайте — «Шрифт Montserrat без блокировки отрисовки»)
 * Что делает:    Шрифт темы Montserrat (fonts.wp.com, вариативный: один файл на набор символов для 400–700):
 *                1) отключает внешний CSS шрифта (handle blocksy-fonts-font-source-google) — минус блокирующий запрос;
 *                2) встраивает правила @font-face прямо в <head> (≈1,7 КБ) — шрифт известен браузеру сразу;
 *                3) предзагружает файлы кириллицы и латиницы (21 КБ + 35 КБ) с высоким приоритетом.
 *                Так Montserrat обычно готов к первой отрисовке — без подмены шрифта и сдвига макета (CLS).
 *                История: версия от 27.11 грузила CSS шрифта асинхронно — это давало CLS до 0,37 на телефоне
 *                (подмена системного шрифта на Montserrat после отрисовки). Исправлено этой версией.
 * Где активен:   ВЫКЛЮЧЕН на копии 2026-12-28: убирал CSS шрифтов темы, из-за этого Manrope не загружался.
 *                Перед запуском сделать такую же версию для Manrope (docs/plan.md, этап 7).
 * Откат:         Выключить сниппет — вернётся внешний CSS шрифта от темы.
 * Источник:      копия dev.profcosmetica.by (приехал с profcosmetica), код без изменений.
 * Обновлён:      2026-12-02 (data-noptimize: Autoptimize переносил @font-face в отложенный CSS → подмена шрифта, CLS)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'style_loader_tag', function ( $html, $handle ) {
    if ( is_admin() || 'blocksy-fonts-font-source-google' !== $handle ) {
        return $html;
    }
    return ''; // правила @font-face встроены в <head> ниже
}, 20, 2 );

add_action( 'wp_head', function () {
    if ( is_admin() ) {
        return;
    }
    // 2026-12-10: fonts moved to /wp-content/uploads/fonts/montserrat/v31/ (same origin), preconnect not needed
    echo '<link rel="preload" as="font" type="font/woff2" href="/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459W1hyyTh89ZNpQ.woff2" crossorigin>' . "\n";
    echo '<link rel="preload" as="font" type="font/woff2" href="/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459WlhyyTh89Y.woff2" crossorigin>' . "\n";
    echo '<style id="prof-montserrat" data-noptimize>@font-face{font-family:"Montserrat";font-style:normal;font-weight:400 700;font-display:swap;src:url(/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459WRhyyTh89ZNpQ.woff2) format("woff2");unicode-range:U+0460-052F, U+1C80-1C8A, U+20B4, U+2DE0-2DFF, U+A640-A69F, U+FE2E-FE2F}@font-face{font-family:"Montserrat";font-style:normal;font-weight:400 700;font-display:swap;src:url(/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459W1hyyTh89ZNpQ.woff2) format("woff2");unicode-range:U+0301, U+0400-045F, U+0490-0491, U+04B0-04B1, U+2116}@font-face{font-family:"Montserrat";font-style:normal;font-weight:400 700;font-display:swap;src:url(/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459WZhyyTh89ZNpQ.woff2) format("woff2");unicode-range:U+0102-0103, U+0110-0111, U+0128-0129, U+0168-0169, U+01A0-01A1, U+01AF-01B0, U+0300-0301, U+0303-0304, U+0308-0309, U+0323, U+0329, U+1EA0-1EF9, U+20AB}@font-face{font-family:"Montserrat";font-style:normal;font-weight:400 700;font-display:swap;src:url(/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459WdhyyTh89ZNpQ.woff2) format("woff2");unicode-range:U+0100-02BA, U+02BD-02C5, U+02C7-02CC, U+02CE-02D7, U+02DD-02FF, U+0304, U+0308, U+0329, U+1D00-1DBF, U+1E00-1E9F, U+1EF2-1EFF, U+2020, U+20A0-20AB, U+20AD-20C4, U+2113, U+2C60-2C7F, U+A720-A7FF}@font-face{font-family:"Montserrat";font-style:normal;font-weight:400 700;font-display:swap;src:url(/wp-content/uploads/fonts/montserrat/v31/JTUSjIg1_i6t8kCHKm459WlhyyTh89Y.woff2) format("woff2");unicode-range:U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD}</style>' . "\n";
}, 1 );
