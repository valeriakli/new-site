<?php
/**
 * Название:      prof-mobile-listing-order (на сайте — «Мобильные: товары выше ИИ-подбора и описания бренда»)
 * Что делает:    Только телефон (до 767 px), страницы каталога, категорий, брендов, меток:
 *                блок ИИ-подбора (.pc-ai-promo-mount) и описание бренда (.brand-description-after-products)
 *                стояли над товарами и сдвигали первую карточку на 1–2 экрана вниз.
 *                Теперь порядок: товары (+ пагинация) → ИИ-подбор → описание бренда.
 *                Пока блоки не перенесены, на телефоне они скрыты — без скачка вёрстки (CLS).
 *                + Шапка категории (хлебные крошки + H1) компактнее: ~230 px → ~100 px.
 *                + Боковая колонка с фильтром WOOF (800–1500 px над товарами) свёрнута в кнопку
 *                  «Фильтры и категории (N выбрано)»; кнопка «Фильтровать» внизу экрана — только при открытом фильтре.
 *                  Кнопка выводится сразу в HTML (фильтр autoptimize_html_after_minify, после <aside id="sidebar">),
 *                  обработчик — в атрибуте onclick: работает с первой секунды. Раньше кнопку создавал скрипт,
 *                  который Autoptimize откладывал за 96 других (defer) — на телефоне несколько секунд
 *                  на её месте была пустая рамка и нажатие ничего не делало.
 *                Компьютер не меняется.
 * Где активен:   каталог, категории, бренды, метки (фронтенд).
 * Где проверено: новая версия на копии пока не проверена.
 * Зависимости:   WooCommerce, Blocksy, WOOF, Autoptimize (без него кнопку фильтра добавит скрипт).
 * Источник:      копия dev.profcosmetica.by (приехал с profcosmetica, версия 2026-12-03).
 *                Изменены только шрифт (Manrope) и цвета кнопки фильтра (docs/design.md).
 * Откат:         Выключить сниппет.
 * Обновлён:      2026-12-28
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'prof_mlo_is_listing' ) ) {
    function prof_mlo_is_listing() {
        if ( is_admin() || ! function_exists( 'is_shop' ) ) {
            return false;
        }
        return is_shop() || is_product_taxonomy() || is_tax( 'pwb-brand' );
    }
}

add_action( 'wp_head', function () {
    if ( ! prof_mlo_is_listing() ) {
        return;
    }
    $css  = '.prof-flt-btn{display:none}.prof-flt-btn i{font-style:normal}';
    $css .= '@media (max-width:767px){';
    $css .= 'html:not(.prof-mlo-done) .pc-ai-promo-mount,html:not(.prof-mlo-done) .brand-description-after-products{display:none!important}.prof-mlo-after{margin-top:24px}';
    // Компактная шапка категории: было ~230 px, стало ~100 px.
    $css .= 'html body .hero-section[data-type="type-2"]{--container-padding:18px 0 16px!important;--min-height:0px!important;min-height:0!important}';
    $css .= 'html body .hero-section[data-type="type-2"]>[class*="ct-container"]{min-height:0!important;padding-top:18px!important;padding-bottom:16px!important}';
    $css .= 'html body .hero-section[data-type="type-2"] .ct-breadcrumbs{font-size:11px;margin-bottom:6px}';
    $css .= 'html body .hero-section[data-type="type-2"] .page-title{font-size:24px!important;line-height:1.15!important;margin:0!important}';
    // Фильтр свёрнут в кнопку. Место под кнопку (48 px) занято сразу — без скачка.
    $css .= 'html body aside#sidebar.ct-hidden-sm.ct-hidden-md{position:relative!important;min-height:48px;margin:14px 0 16px!important}';
    $css .= 'html:not(.prof-flt-open) aside#sidebar>:not(.prof-flt-btn){display:none!important}';
    $css .= 'html:not(.prof-flt-open) .woof_submit_search_form_container{display:none!important}';
    // Мобильный режим WOOF (включается только по User-Agent телефона): фильтр скрыт классом woof_hide_filter,
    // своя кнопка «Открыть каталог» переносится под поиск. Вместе с нашей кнопкой получалось две кнопки,
    // и обе показывали пустоту. Оставляем одну — нашу: она показывает фильтр прямо в колонке.
    // Кнопка чата «Помощь с подбором» налезала на «Фильтровать» — при открытом фильтре поднимаем её над панелью.
    $css .= 'html.prof-flt-open #prof-lcw{bottom:92px!important}';
    $css .= 'html body .woof_show_mobile_filter_container,html body .woof_show_mobile_filter,html body .woof_hide_mobile_filter{display:none!important}';
    $css .= 'html.prof-flt-open aside#sidebar .woof.woof_hide_filter,html.prof-flt-open aside#sidebar .woof.woof_show_filter_for_mobile{display:block!important;position:static!important;height:auto!important;padding:0!important;opacity:1!important;animation:none!important;z-index:auto!important}';
    $css .= '.prof-flt-btn{display:flex;width:100%;height:48px;margin:0 0 12px;padding:0 16px;align-items:center;justify-content:space-between;gap:10px;border:1.5px solid #F792C3;border-radius:12px;background:#fff;color:#393939;font:700 15px/1.2 Manrope,Arial,sans-serif;cursor:pointer;box-shadow:0 4px 12px rgba(57,57,57,.06)}';
    $css .= '.prof-flt-btn svg{flex:0 0 auto;transition:transform .2s}.prof-flt-open .prof-flt-btn svg{transform:rotate(180deg)}.prof-flt-btn b{color:#393939}.prof-flt-open .prof-flt-btn b{display:none}';
    $css .= '}';
    echo '<style id="prof-mlo-css" data-noptimize>' . $css . '</style>' . "\n"; // phpcs:ignore
}, 20 );

add_action( 'wp_footer', function () {
    if ( ! prof_mlo_is_listing() ) {
        return;
    }
    ?>
<script id="prof-mlo-js">
(function(){
    var done=function(){document.documentElement.classList.add('prof-mlo-done');};
    var filterButton=function(){
        var aside=document.getElementById('sidebar');
        if(!aside)return;
        var root=document.documentElement;
        var n=aside.querySelectorAll('input[type=checkbox]:checked,input[type=radio]:checked').length;
        var sb=aside.querySelector('.prof-flt-btn');
        if(sb){var nb=sb.querySelector('b');if(nb)nb.textContent=n?'('+n+')':'';return;}
        var b=document.createElement('button');
        b.type='button';b.className='prof-flt-btn';b.setAttribute('aria-expanded','false');
        var label=function(open){
            b.innerHTML='<span>'+(open?'Скрыть фильтры':'Фильтры и категории')+(n&&!open?' <b>('+n+')</b>':'')+'</span><svg width="14" height="9" viewBox="0 0 14 9" aria-hidden="true"><path d="M1 1l6 6 6-6" fill="none" stroke="#393939" stroke-width="2"/></svg>';
        };
        label(false);
        b.addEventListener('click',function(){
            var open=!root.classList.contains('prof-flt-open');
            root.classList.toggle('prof-flt-open',open);
            b.setAttribute('aria-expanded',open?'true':'false');
            label(open);
            if(!open){var t=aside.getBoundingClientRect().top;if(t<0)window.scrollBy(0,t-80);}
        });
        aside.insertBefore(b,aside.firstChild);
    };
    var run=function(){
        try{
            if(!window.matchMedia('(max-width: 767px)').matches){done();return;}
            filterButton();
            var ul=document.querySelector('ul.products');
            if(!ul){done();return;}
            var anchor=ul, pag=document.querySelector('.woocommerce-pagination');
            if(pag && ul.parentNode===pag.parentNode && (ul.compareDocumentPosition(pag)&Node.DOCUMENT_POSITION_FOLLOWING)) anchor=pag;
            var promo=document.querySelector('.pc-ai-promo-mount'), brand=document.querySelector('.brand-description-after-products');
            [promo,brand].forEach(function(el){
                if(!el)return;
                el.classList.add('prof-mlo-after');
                anchor.parentNode.insertBefore(el,anchor.nextSibling);
                anchor=el;
            });
        }catch(e){}
        done();
    };
    // promo-widget.js (defer) переносит ИИ-подбор до DOMContentLoaded — запускаемся после него.
    if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',function(){setTimeout(run,0);});}else{setTimeout(run,0);}
    // Подстраховка: если что-то пошло не так, через 4 с показать блоки как есть.
    setTimeout(done,4000);
})();
</script>
    <?php
}, 99 );

// Кнопка «Фильтры и категории» — сразу в HTML, обработчик в onclick (не ждёт отложенных скриптов).
add_filter( 'autoptimize_html_after_minify', function ( $html ) {
    if ( ! prof_mlo_is_listing() || false !== strpos( $html, 'class="prof-flt-btn"' ) ) {
        return $html;
    }
    $js  = "var r=document.documentElement,o=!r.classList.contains('prof-flt-open');"
        . "r.classList.toggle('prof-flt-open',o);this.setAttribute('aria-expanded',o?'true':'false');"
        . "this.querySelector('i').textContent=o?'Скрыть фильтры':'Фильтры и категории';"
        . "if(!o){var t=this.parentNode.getBoundingClientRect().top;if(t<0)window.scrollBy(0,t-80);}";
    $btn = '<button type="button" class="prof-flt-btn" aria-expanded="false" onclick="' . esc_attr( $js ) . '">'
        . '<span><i>Фильтры и категории</i> <b></b></span>'
        . '<svg width="14" height="9" viewBox="0 0 14 9" aria-hidden="true"><path d="M1 1l6 6 6-6" fill="none" stroke="#393939" stroke-width="2"/></svg>'
        . '</button>';
    $html = preg_replace( '~<aside\b[^>]*\bid="sidebar"[^>]*>~', '$0' . $btn, $html, 1 );

    // «Фильтровать»: пока WOOF не повесил свой обработчик (на телефоне — несколько секунд после показа страницы),
    // собираем адрес сами из отмеченных галочек (формат WOOF: ?swoof=1&product_cat=a,b&pwb-brand=c).
    // Когда WOOF готов (есть его обработчик click) — ничего не делаем, работает WOOF.
    $sub = "var J=window.jQuery,e=J&&J._data&&J._data(this,'events');if(e&&e.click)return;"
        . "var q={},w=this.closest('.woof')||document;"
        . "w.querySelectorAll('input.woof_checkbox_term:checked').forEach(function(c){var t=c.getAttribute('data-tax');(q[t]=q[t]||[]).push(c.name);});"
        . "var u=location.pathname.replace(/\\/page\\/\\d+\\/?$/,'/')+'?swoof=1';"
        . "for(var t in q)u+='&'+encodeURIComponent(t)+'='+q[t].map(encodeURIComponent).join(',');"
        . ( ( is_product_taxonomy() && ( $qo = get_queried_object() ) instanceof WP_Term ) ? "u+='&really_curr_tax=" . (int) $qo->term_id . '-' . esc_js( $qo->taxonomy ) . "';" : '' )
        . "location.href=u;return false;";
    return preg_replace( '~<button class="button woof_submit_search_form"~', '$0 onclick="' . esc_attr( $sub ) . '"', $html, 1 );
}, 21 );
