<?php
/**
 * Название:      prof-psi-fixes (на сайте — «Мелкие правки PageSpeed»)
 * Что делает:    1) «Дополнительный CSS» темы (≈8,7 КБ) встраивается в страницу, а не грузится отдельным
 *                   запросом /?custom-css=… — WP.com отдаёт его PHP-запросом (до 5 с в цепочке критических
 *                   запросов PageSpeed). Встроенный CSS Autoptimize кладёт в общий кешированный файл.
 *                   Фильтр safecss_embed_style (WP.com встраивает сам только CSS < 2000 символов).
 *                2) На страницах магазина, категорий и брендов убрано preconnect к ai.profcosmetica.by —
 *                   PageSpeed: «неиспользуемое предварительное подключение» (домен нужен только после
 *                   отправки формы ИИ-подбора, а это переход на другую страницу). На главной не трогается.
 *                3) Раскрывашки подкатегорий фильтра WOOF (<a href="javascript:void(0);">) — PageSpeed
 *                   «Ссылки невозможно просканировать». Скрипт снимает href и делает их кнопками
 *                   (role=button, Tab, Enter/Пробел). Клик обрабатывает WOOF как раньше (обработчик на <span>).
 *                4) Вместо полной библиотеки стилей блоков (wp-block-library, 19 КБ, блокирует отрисовку на всех
 *                   страницах) WordPress подключает стили только тех блоков, что реально есть на странице
 *                   (should_load_separate_core_block_assets) — обычно это абзац/группа/картинка в подвале.
 *                5) Убирает лишние стили и скрипты, которые грузились на всех страницах:
 *                   Royal Elementor Addons (frontend.min.css 441 КБ без сжатия, particles/jarallax/parallax JS),
 *                   Font Awesome (57 КБ; иконок на сайте нет — Elementor выводит иконки SVG),
 *                   шрифты Roboto и Roboto Slab из Elementor (132 КБ; текст набран Montserrat).
 *                   Исключение — «О магазине» (стр. 681): там виджет Royal Addons wpr-feature-list и шрифт Roboto.
 *                6) Фильтр WOOF (HUSKY) подключал 16 скриптов и ~10 файлов стилей (в т.ч. ion.rangeSlider, iCheck, chosen)
 *                   на ВСЕХ страницах. Теперь они грузятся только там, где фильтр есть: каталог, категории/метки,
 *                   бренды, поиск, адреса /swoof/ и страницы со шорткодом [woof].
 * Откат:         Выключить сниппет.
 * Где проверено: работает на копии (приехал с profcosmetica).
 * Источник:      копия dev.profcosmetica.by; код без изменений.
 * Обновлён:      2026-12-02
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1) Встроить «Дополнительный CSS».
add_filter( 'safecss_embed_style', '__return_true', 20 );

// 2) Без preconnect к ai.profcosmetica.by на страницах каталога.
add_action( 'wp', function () {
    if ( is_admin() || is_front_page() || ! class_exists( 'Profcosmetica_AI' ) ) {
        return;
    }
    if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
        remove_action( 'wp_head', array( 'Profcosmetica_AI', 'promo_widget_preconnect' ), 1 );
    }
} );

// 3) Раскрывашки WOOF → кнопки.
add_action( 'wp_footer', function () {
    if ( is_admin() ) {
        return;
    }
    ?>
<script>
(function(){
    function fix(root){
        (root||document).querySelectorAll('a.woof_childs_list_opener[href^="javascript"]').forEach(function(a){
            a.removeAttribute('href');
            a.setAttribute('role','button');
            a.setAttribute('tabindex','0');
            if(!a.getAttribute('aria-label')){a.setAttribute('aria-label',a.getAttribute('title')||'Показать подкатегории');}
            a.addEventListener('keydown',function(e){
                if(e.key==='Enter'||e.key===' '){e.preventDefault();var s=a.querySelector('span');if(s){s.click();}}
            });
        });
    }
    function start(){
        fix();
        if(window.MutationObserver){
            new MutationObserver(function(m){for(var i=0;i<m.length;i++){if(m[i].addedNodes.length){fix();break;}}})
                .observe(document.body,{childList:true,subtree:true});
        }
    }
    if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',start);}else{start();}
})();
</script>
    <?php
}, 99 );

// 4) Стили блоков — только для блоков на странице, а не вся библиотека.
add_filter( 'should_load_separate_core_block_assets', '__return_true' );

// 5) Лишние стили/скрипты Royal Addons, Font Awesome, Roboto — везде, кроме страницы «О магазине» (681).
add_action( 'wp_enqueue_scripts', function () {
    if ( is_admin() || is_page( 681 ) || isset( $_GET['elementor-preview'] ) ) {
        return;
    }
    foreach ( array( 'wpr-addons-css', 'font-awesome-5-all', 'font-awesome-4-shim', 'elementor-gf-local-roboto', 'elementor-gf-local-robotoslab' ) as $h ) {
        wp_dequeue_style( $h );
    }
    foreach ( array( 'wpr-particles', 'wpr-jarallax', 'wpr-parallax-hover' ) as $h ) {
        wp_dequeue_script( $h );
    }
}, 1000 );

// Шрифты Google из Elementor подключаются в момент вывода (не через wp_enqueue_scripts) — отключаем фильтром.
add_filter( 'elementor/frontend/print_google_fonts', function ( $print ) {
    return is_page( 681 ) ? $print : false;
} );

// 6) Файлы фильтра WOOF — только на страницах с фильтром.
if ( ! function_exists( 'prof_page_has_woof' ) ) {
    function prof_page_has_woof() {
        if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
            return true;
        }
        if ( is_tax( 'pwb-brand' ) || is_search() ) {
            return true;
        }
        if ( false !== strpos( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '/swoof' ) ) {
            return true;
        }
        $post = get_queried_object();
        return ( $post instanceof WP_Post ) && has_shortcode( $post->post_content, 'woof' );
    }
}
$prof_woof_diet = function () {
    if ( is_admin() || prof_page_has_woof() ) {
        return;
    }
    foreach ( array( wp_scripts(), wp_styles() ) as $deps ) {
        foreach ( (array) $deps->queue as $h ) {
            $src = isset( $deps->registered[ $h ] ) ? (string) $deps->registered[ $h ]->src : '';
            if ( false !== strpos( $src, '/woocommerce-products-filter/' ) ) {
                $deps instanceof WP_Scripts ? wp_dequeue_script( $h ) : wp_dequeue_style( $h );
            }
        }
    }
};
add_action( 'wp_enqueue_scripts', $prof_woof_diet, 10000 );
add_action( 'wp_print_styles', $prof_woof_diet, 10000 );
add_action( 'wp_print_footer_scripts', $prof_woof_diet, 1 );

// 7) Встроенный CSS первого экрана + отложенный полный CSS (Autoptimize) — кроме страниц со сложной вёрсткой,
//    где отложенный CSS давал сдвиги: «Запись на процедуры» (16626) и «О магазине» (681).
add_filter( 'autoptimize_filter_css_defer', function ( $defer ) {
    return is_page( array( 16626, 681 ) ) ? false : $defer;
} );
