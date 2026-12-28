<?php
/**
 * Название:      prof-mobile-pdp (на сайте — «Мобильная карточка товара: продающее оформление»)
 * Что делает:    Страница товара, телефон (до 767 px). Для трафика из рекламы: цена и кнопка выше,
 *                аргументы рядом с кнопкой, кнопка покупки всегда под рукой.
 *                1) Хлебные крошки — одна строка, без названия товара (оно есть в H1).
 *                2) Под кнопкой «В корзину» — блок доверия: доставка, оплата, оригинальная продукция.
 *                   Условия — как в оформлении заказа (проверено 02.12.2026):
 *                   бесплатно по Минску в пределах МКАД от 130 BYN; Европочта/Белпочта по Беларуси;
 *                   оплата при получении, картой на сайте, ЕРИП.
 *                3) Панель внизу экрана (как на 21vek): цена + «В корзину», видна всегда.
 *                   У вариативных товаров без выбранного варианта — прокрутка к выбору.
 *                4) Скрыта служебная строка «Категории: …» и логотип бренда под ней (бренд есть строкой выше).
 *                5) Скрытая цена (сниппет #10): «Узнать цену» — компактная ссылка, чтобы главной кнопкой была «В корзину».
 *                6) «Похожие» и «Рекомендуем» — в 2 столбца.
 *                7) Значок ⓘ рядом с ценой в панели — окно «Доставка и оплата».
 *                10) Цена крупнее (28 px), старая — мельче, серая, справа.
 *                11) Компактнее: поля статьи 40 → 14 px, меньше отступов сверху, пустой блок кнопки скрыт.
 *                9) sizes главного фото на телефоне 72vw вместо 92vw — файл меньше.
 *                8) «В корзину» и количество на самой странице скрыты — покупка из панели. После добавления
 *                   (сниппет prof-pdp-ajax-cart, без перезагрузки) кнопка панели — «Оформить заказ».
 *                Компьютер не меняется.
 * Откат:         Выключить сниппет.
 * Где проверено: новая версия на копии пока не проверена.
 * Источник:      копия dev.profcosmetica.by; изменены только шрифт (Manrope) и цвета (docs/design.md).
 * Обновлён:      2026-12-28
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'prof_pdp_on' ) ) {
    function prof_pdp_on() {
        return ! is_admin() && function_exists( 'is_product' ) && is_product();
    }
}

// 9. Фото товара: на телефоне оно занимает ~70 % ширины экрана (поля статьи), а sizes говорил 92vw —
//    браузер качал 768×1024 вместо 600×800 (PageSpeed «Улучшите загрузку изображений»).
//    Preload (#122) копирует sizes из <img>, поэтому меняется синхронно. Компьютер (500px) — как было.
add_filter( 'wp_get_attachment_image_attributes', function ( $attr ) {
    if ( isset( $attr['sizes'] ) && '(max-width: 689px) 92vw, 500px' === $attr['sizes'] && prof_pdp_on() ) {
        $attr['sizes'] = '(max-width: 689px) 86vw, 500px'; // поля статьи на телефоне 14 px → фото ~85 % ширины
    }
    return $attr;
}, 1000 ); // после дочерней темы (у неё 999), которая и ставит 92vw.

// 2. Блок доверия под кнопкой «В корзину» (в HTML всегда, показывается только на телефоне).
add_action( 'woocommerce_single_product_summary', function () {
    if ( ! prof_pdp_on() ) {
        return;
    }
    $i_truck = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#393939" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h11v9H3zM14 9h4l3 3v3h-7"/><circle cx="7" cy="17" r="1.8"/><circle cx="17" cy="17" r="1.8"/></svg>';
    $i_card  = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#393939" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M3 10h18M7 15h4"/></svg>';
    $i_check = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#393939" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg>';
    echo '<ul class="prof-pdp-trust">'
        . '<li>' . $i_truck . '<span><b>Бесплатно по Минску</b> от 130 BYN<br>По Беларуси — Европочта и Белпочта</span></li>'
        . '<li>' . $i_card . '<span><b>Оплата при получении</b>, картой на сайте или через ЕРИП</span></li>'
        . '<li>' . $i_check . '<span><b>Оригинальная продукция</b> от официальных поставщиков · <a href="' . esc_url( home_url( '/delivery-payment/' ) ) . '">доставка и оплата</a></span></li>'
        . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput
}, 31 );

add_action( 'wp_head', function () {
    if ( ! prof_pdp_on() ) {
        return;
    }
    $c  = '.prof-pdp-trust,.prof-pdp-bar{display:none}';
    $c .= '@media (max-width:767px){';
    // 1. Крошки в одну строку, без названия товара.
    $c .= '.single-product .ct-breadcrumbs{font-size:11px!important;line-height:1.3;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-bottom:8px}';
    $c .= '.single-product .ct-breadcrumbs>.last-item{display:none}.single-product .ct-breadcrumbs>span:has(+.last-item) .ct-separator{display:none}';
    // 2. Блок доверия.
    $c .= '.prof-pdp-trust{display:block;list-style:none;margin:14px 0 18px;padding:12px 14px;border:1px solid #E5E5E5;border-radius:14px;background:#F7F7F7}';
    $c .= '.prof-pdp-trust li{display:flex;gap:10px;align-items:flex-start;margin:0;padding:6px 0;font-size:13px;line-height:1.4;color:#393939}';
    $c .= '.prof-pdp-trust li+li{border-top:1px dashed #E5E5E5}.prof-pdp-trust svg{flex:0 0 20px;margin-top:1px}.prof-pdp-trust b{color:#393939}.prof-pdp-trust a{color:#393939;text-decoration:underline}';
    // 4. Лишнее под кнопкой.
    $c .= '.single-product .entry-summary .product_meta,.single-product .entry-summary .pwb-single-product-brands{display:none!important}';
    // 5. Скрытая цена: «Узнать цену» — ссылка, а не вторая большая кнопка.
    $c .= '.single-product .entry-summary div.price a.reverted-button{display:inline;padding:0;border:0;background:none;box-shadow:none;min-height:0;height:auto;color:#393939;font-size:14px;font-weight:600;text-decoration:underline;text-transform:none;letter-spacing:0}';
    $c .= '.single-product .entry-summary div.price a.reverted-button::before{content:"или "; color:#767676; font-weight:400; text-decoration:none; display:inline-block; margin-right:4px}';
    $c .= '.single-product .entry-summary div.price>div{margin-bottom:4px!important;font-weight:700}';
    // 6. «Похожие» / «Рекомендуем» — 2 столбца.
    $c .= '.single-product :is(.related,.up-sells){margin-left:-28px!important;margin-right:-28px!important;width:auto!important;max-width:none!important}html.prof-pop-open #prof-lcw{display:none!important}';
    $c .= '.single-product :is(.related,.up-sells) ul.products{grid-template-columns:repeat(2,minmax(0,1fr))!important;column-gap:18px!important;row-gap:30px!important}';
    $c .= '.single-product :is(.related,.up-sells) li.product{min-width:0}.single-product :is(.related,.up-sells) .ct-woo-card-actions{width:100%}.single-product :is(.related,.up-sells) .ct-woo-card-actions .button{width:100%!important;max-width:100%!important;min-width:0!important;box-sizing:border-box}';
    $c .= '.single-product :is(.related,.up-sells) .woocommerce-loop-product__title{font-size:14px!important;line-height:1.3!important}';
    $c .= '.single-product :is(.related,.up-sells) .price{font-size:15px!important}';
    $c .= '.single-product :is(.related,.up-sells) .button{min-height:40px!important;padding:0 10px!important;font-size:14px!important}';
    // 3. Липкая панель.
    $c .= '.prof-pdp-bar{display:flex;position:fixed;left:0;right:0;bottom:0;z-index:99980;align-items:center;gap:12px;padding:10px 14px calc(10px + env(safe-area-inset-bottom));background:#F7F7F7;border-top:1px solid #E5E5E5;box-shadow:0 -6px 20px rgba(57,57,57,.10);}';
    $c .= '.single-product{padding-bottom:calc(76px + env(safe-area-inset-bottom))}';
    $c .= '.prof-pdp-bar__price{flex:1 1 auto;min-width:0;font:800 21px/1.1 Manrope,Arial,sans-serif;color:#393939;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.prof-pdp-bar__price small{display:block;font:500 11px/1.2 Manrope,Arial,sans-serif;color:#767676}.prof-pdp-bar__price del{display:block;font:500 12px/1.2 Manrope,Arial,sans-serif;color:#AAAAAA}';
    $c .= '.prof-pdp-bar__btn{flex:0 0 48%;height:52px;padding:0 12px;border:0;border-radius:10px;background:#F792C3;color:#393939;font:700 17px/1 Manrope,Arial,sans-serif;cursor:pointer}';
    $c .= '.prof-pdp-bar__price{flex:0 1 auto;margin-left:auto;text-align:center}.prof-pdp-bar__info{flex:0 0 auto;width:34px;height:34px;margin:0 auto 0 -6px;padding:0;border:0;background:none;color:#393939;display:flex;align-items:center;justify-content:center;cursor:pointer;border-radius:50%}.prof-pdp-bar__info[aria-expanded=true]{background:#FFC6E5}.prof-pdp-bar__price.is-hidden-price{font-size:16px;line-height:1.15;white-space:normal;overflow:visible;text-overflow:clip}'; // 2026-12-15: hidden-price label fits on mobile
    $c .= '.prof-pdp-pop{position:fixed;left:10px;right:10px;bottom:calc(84px + env(safe-area-inset-bottom));z-index:99985;padding:16px 16px 14px;background:#fff;border-radius:16px;box-shadow:0 14px 40px rgba(57,57,57,.25);font-size:13px;line-height:1.45;color:#393939}';
    $c .= '.prof-pdp-pop[hidden]{display:none}.prof-pdp-pop b{display:block;font-size:14px;color:#393939;margin:0 0 4px}.prof-pdp-pop p{margin:0 0 10px}.prof-pdp-pop a{color:#393939;font-weight:600;text-decoration:underline}';
    $c .= '.prof-pdp-pop__x{position:absolute;top:8px;right:8px;width:30px;height:30px;border:0;border-radius:50%;background:#F7F7F7;color:#767676;font-size:20px;line-height:1;cursor:pointer;padding:0}';
    $c .= '.single-product #prof-lcw{bottom:calc(84px + env(safe-area-inset-bottom))!important}';
    // 11. Компактнее верх и шире текст: поля статьи 40 → 14 px, меньше отступов, пустой блок кнопки скрыт.
    $c .= '.single-product .ct-container-full>article{padding:6px 14px 24px!important}';
    $c .= '.single-product article>.hero-section{margin-bottom:4px!important;padding:0!important}.single-product article>.hero-section .entry-header{padding:0!important;margin:0!important}';
    $c .= '.single-product .woocommerce-product-gallery{margin-bottom:12px!important}';
    $c .= '.single-product .entry-summary .product_title{font-size:19px!important;line-height:1.3!important;margin:0 0 6px!important}';
    $c .= '.single-product .entry-summary .prof-rating{margin:0 0 8px!important}';
    $c .= '.single-product .entry-summary .product-brand-country{margin:14px 0 0!important}';
    $c .= '.single-product .entry-summary .ct-product-divider{margin:14px 0!important}.single-product .entry-summary .prof-pdp-trust~.ct-product-divider{display:none!important}';
    $c .= '.single-product .entry-summary .ct-product-add-to-cart:has(>form.cart:not(.variations_form):not(.grouped_form)){display:none!important}';
    $c .= '.single-product .entry-summary .prof-pdp-trust{margin-top:0}';
    $c .= '.single-product :is(.related,.up-sells){margin-left:0!important;margin-right:0!important}';
    // 10. Цена.
    $c .= '.single-product .entry-summary p.price{margin:12px 0 0!important;padding:14px 0!important;border-style:solid;border-width:1px 0;border-image:linear-gradient(90deg,rgba(247,146,195,0) 0%,rgba(247,146,195,.28) 18%,rgba(247,146,195,.28) 82%,rgba(247,146,195,0) 100%) 1;font-size:28px!important;line-height:1.15!important;font-weight:800!important;color:#393939!important}';
    $c .= '.single-product .entry-summary p.price ins{text-decoration:none;color:#393939}.single-product .entry-summary p.price del{font-size:16px!important;font-weight:500!important;color:#AAAAAA!important;vertical-align:middle}';
    $c .= '.single-product .entry-summary p.price .sale-price{display:inline-flex;align-items:baseline;flex-wrap:wrap}.single-product .entry-summary p.price .sale-price ins{order:1}.single-product .entry-summary p.price .sale-price del{order:2;margin-left:10px!important}';
    // 8. Кнопка «В корзину» и количество на самой странице скрыты — покупка только из нижней панели.
    //    Кнопка остаётся в разметке: панель нажимает её программно (вариации, проверки WooCommerce работают как раньше).
    $c .= '.single-product .entry-summary form.cart:not(.grouped_form) :is(.single_add_to_cart_button,.quantity){display:none!important}';
    $c .= '.single-product .entry-summary form.cart:not(.grouped_form) .ct-cart-actions:not(:has(>:not(.quantity):not(.single_add_to_cart_button):not(input[type=hidden]))){display:none!important}';
    $c .= '.prof-pdp-bar__btn.is-busy{opacity:.75}.prof-pdp-bar__btn.is-added{background:#BDEFBE;font-size:15px;white-space:nowrap;padding:0 8px}';
    $c .= '}';
    echo '<style id="prof-pdp-css" data-noptimize>' . $c . '</style>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}, 30 );

// 3. Липкая панель (только если товар можно купить).
add_action( 'wp_footer', function () {
    if ( ! prof_pdp_on() ) {
        return;
    }
    $product = wc_get_product( get_queried_object_id() );
    if ( ! $product || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
        return;
    }
    $hidden = function_exists( 'get_field' ) && 'Скрыть цену' === get_field( 'hide_price_until_cart', $product->get_id() );
    if ( $hidden ) {
        $price = 'Цена в корзине<small>после добавления</small>';
    } elseif ( $product->is_type( 'variable' ) ) {
        $price = 'от ' . wc_price( $product->get_variation_price( 'min', true ) );
    } else {
        $price = wc_price( wc_get_price_to_display( $product ) );
        if ( $product->is_on_sale() && $product->get_regular_price() ) {
            $price = '<del>' . wc_price( wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) ) . '</del>' . $price;
        }
    }
    ?>
<div class="prof-pdp-pop" id="prof-pdp-pop" role="dialog" aria-label="Доставка и оплата" hidden>
    <button type="button" class="prof-pdp-pop__x" aria-label="Закрыть">&times;</button>
    <b>Доставка</b>
    <p>Бесплатно по Минску в пределах МКАД — при заказе от 130 BYN. За МКАД — 10 BYN. Самовывоз: Минск, Братская, 11 (по договорённости).<br>По Беларуси — Европочтой и Белпочтой по тарифам почты.</p>
    <b>Оплата</b>
    <p>При получении, картой на сайте или через ЕРИП.</p>
    <a href="<?php echo esc_url( home_url( '/delivery-payment/' ) ); ?>">Подробнее о доставке и оплате →</a>
</div>
<div class="prof-pdp-bar" id="prof-pdp-bar" aria-hidden="true">
    <div class="prof-pdp-bar__price<?php echo $hidden ? ' is-hidden-price' : ''; ?>"><?php echo wp_kses_post( $price ); ?></div>
    <button type="button" class="prof-pdp-bar__info" aria-label="Доставка и оплата" aria-expanded="false" aria-controls="prof-pdp-pop"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="none" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 18.6C15.6451 18.6 18.6 15.6451 18.6 12C18.6 8.35492 15.6451 5.4 12 5.4C8.35492 5.4 5.4 8.35492 5.4 12C5.4 15.6451 8.35492 18.6 12 18.6ZM12 20C16.4183 20 20 16.4183 20 12C20 7.58172 16.4183 4 12 4C7.58172 4 4 7.58172 4 12C4 16.4183 7.58172 20 12 20ZM12 11.1C12.4971 11.1 12.9 11.5029 12.9 12V15C12.9 15.4971 12.4971 15.9 12 15.9C11.5029 15.9 11.1 15.4971 11.1 15V12C11.1 11.5029 11.5029 11.1 12 11.1ZM12 10C12.5523 10 13 9.55228 13 9C13 8.44772 12.5523 8 12 8C11.4477 8 11 8.44772 11 9C11 9.55228 11.4477 10 12 10Z" fill="currentColor"/></svg></button>
    <button type="button" class="prof-pdp-bar__btn" tabindex="-1">В корзину</button>
</div>
<script>
(function(){
    if(!window.matchMedia('(max-width: 767px)').matches)return;
    var bar=document.getElementById('prof-pdp-bar'),main=document.querySelector('.entry-summary form.cart .single_add_to_cart_button');
    if(!bar||!main)return;
    var form=main.closest('form');
    var show=function(on){bar.classList.toggle('is-on',on);bar.setAttribute('aria-hidden',on?'false':'true');bar.querySelector('.prof-pdp-bar__btn').tabIndex=on?0:-1;document.body.classList.toggle('prof-pdp-bar-on',on);};
    // Как на 21vek: панель «цена + В корзину» видна всегда.
    show(true);
    var info=bar.querySelector('.prof-pdp-bar__info'),pop=document.getElementById('prof-pdp-pop');
    if(info&&pop){
        var setPop=function(o){pop.hidden=!o;document.documentElement.classList.toggle('prof-pop-open',!!o);info.setAttribute('aria-expanded',o?'true':'false');};
        info.addEventListener('click',function(e){e.stopPropagation();setPop(pop.hidden);});
        pop.querySelector('.prof-pdp-pop__x').addEventListener('click',function(){setPop(false);});
        document.addEventListener('click',function(e){if(!pop.hidden&&!pop.contains(e.target)&&e.target!==info)setPop(false);});
        document.addEventListener('keydown',function(e){if(e.key==='Escape')setPop(false);});
    }
    var bbtn=bar.querySelector('.prof-pdp-bar__btn'),added=null;
    document.addEventListener('prof:adding',function(){bbtn.classList.add('is-busy');bbtn.textContent='Добавляем…';});
    document.addEventListener('prof:added',function(e){added=e.detail&&e.detail.checkout;bbtn.classList.remove('is-busy');bbtn.classList.add('is-added');bbtn.textContent='Оформить заказ';});
    bbtn.addEventListener('click',function(){
        if(added){location.href=added;return;}
        var needChoice=form&&form.classList.contains('variations_form')&&(main.classList.contains('disabled')||main.classList.contains('wc-variation-selection-needed'));
        if(needChoice){form.scrollIntoView({behavior:'smooth',block:'center'});return;}
        main.click();
    });
})();
</script>
    <?php
}, 60 );
