<?php
/**
 * Название:      prof-pdp-ajax-cart (на сайте — «Страница товара: в корзину без перезагрузки»)
 * Что делает:    Раньше «В корзину» на странице товара отправляла форму и сервер заново собирал всю страницу
 *                (~2,7 с + загрузка страницы). Теперь — AJAX-запрос wc-ajax=add_to_cart (~1 с,
 *                см. mu-plugin prof-ajax-cart-diet.php), страница остаётся на месте:
 *                кнопка сразу показывает «Добавляем…», затем «✓ В корзине»; появляется плашка
 *                «Товар добавлен в корзину — Оформить заказ»; счётчик и мини-корзина в шапке обновляются
 *                стандартным событием added_to_cart (его же слушают PixelYourSite / Site Kit / GLA).
 *                Только простые товары. Вариативные (подарочный сертификат со своей формой), групповые,
 *                внешние — как раньше.
 *                При ошибке (нет в наличии, не выбран вариант и т. п.) форма отправляется обычным способом —
 *                покупатель видит стандартное сообщение WooCommerce.
 *                Событие document 'prof:added' — для мобильной панели (сниппет prof-mobile-pdp).
 * Откат:         Выключить сниппет.
 * Где проверено: новая версия на копии пока не проверена.
 * Источник:      копия dev.profcosmetica.by; изменены только шрифт (Manrope) и цвета (docs/design.md).
 * Обновлён:      2026-12-28
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'wp_head', function () {
    if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }
    $c  = '.single_add_to_cart_button.prof-busy{opacity:.75;pointer-events:none}';
    $c .= '.prof-atc-toast{position:fixed;left:12px;right:12px;top:14px;margin:0 auto;max-width:460px;box-sizing:border-box;z-index:999999;transform:translateY(-16px);opacity:0;transition:opacity .2s,transform .2s;display:flex;align-items:center;gap:12px;max-width:calc(100vw - 24px);padding:12px 14px 12px 16px;border-radius:14px;background:#393939;color:#fff;font:600 14px/1.3 Manrope,Arial,sans-serif;box-shadow:0 12px 32px rgba(57,57,57,.3)}';
    $c .= '.prof-atc-toast.is-on{opacity:1;transform:none}.prof-atc-toast span{flex:1 1 auto}.prof-atc-toast a{flex:0 0 auto;padding:8px 12px;border-radius:10px;background:#F792C3;color:#393939!important;text-decoration:none!important;white-space:nowrap}';
    $c .= '.prof-atc-toast svg{flex:0 0 auto}';
    echo '<style id="prof-atc-css" data-noptimize>' . $c . '</style>' . "\n"; // phpcs:ignore
}, 30 );

add_action( 'wp_footer', function () {
    if ( is_admin() || ! function_exists( 'is_product' ) || ! is_product() ) {
        return;
    }
    $product = wc_get_product( get_queried_object_id() );
    if ( ! $product || ! $product->is_type( 'simple' ) ) {
        return; // вариативные (подарочный сертификат со своей формой), групповые, внешние — как раньше.
    }
    $ajax     = WC_AJAX::get_endpoint( 'add_to_cart' );
    $checkout = wc_get_checkout_url();
    ?>
<script id="prof-atc-js">
(function(){
    var AJAX=<?php echo wp_json_encode( $ajax ); ?>,CHECKOUT=<?php echo wp_json_encode( $checkout ); ?>;
    var form=document.querySelector('.entry-summary form.cart');
    if(!form||form.classList.contains('grouped_form')||!window.fetch||!window.FormData)return;
    var btn=form.querySelector('.single_add_to_cart_button');
    if(!btn)return;
    var label=btn.textContent,toastTimer,native=false;
    var toast=function(){
        var t=document.getElementById('prof-atc-toast');
        if(!t){
            t=document.createElement('div');t.id='prof-atc-toast';t.className='prof-atc-toast';t.setAttribute('role','status');
            t.innerHTML='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" fill="#3bb273"/><path d="M7 12.5l3.2 3.2L17 9" stroke="#fff" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Товар добавлен в корзину</span><a href="'+CHECKOUT+'">Оформить заказ</a>';
            document.body.appendChild(t);
        }
        requestAnimationFrame(function(){t.classList.add('is-on');});
        clearTimeout(toastTimer);toastTimer=setTimeout(function(){t.classList.remove('is-on');},4500);
    };
    var fallback=function(){native=true;btn.classList.remove('prof-busy');btn.textContent=label;
        var h=document.createElement('input');h.type='hidden';h.name='add-to-cart';h.value=btn.value||'';
        if(btn.value&&!form.querySelector('input[name="add-to-cart"]'))form.appendChild(h);
        form.submit();};
    form.addEventListener('submit',function(e){
        if(native||e.defaultPrevented)return;
        var fd=new FormData(form);
        if(form.classList.contains('variations_form')&&!(+fd.get('variation_id')))return; // вариант не выбран — пусть WooCommerce сам подскажет
        var pid=fd.get('variation_id')||fd.get('product_id')||fd.get('add-to-cart')||btn.value;
        if(!pid||pid==='0')return;
        e.preventDefault();
        fd.delete('add-to-cart');fd.set('product_id',pid);
        if(!fd.get('quantity'))fd.set('quantity','1');
        btn.classList.add('prof-busy');btn.textContent='Добавляем…';
        document.dispatchEvent(new CustomEvent('prof:adding'));
        fetch(AJAX,{method:'POST',credentials:'same-origin',body:fd}).then(function(r){return r.json();}).then(function(j){
            if(!j||j.error||!j.fragments){fallback();return;}
            if(window.jQuery){
                // Стандартный обработчик WooCommerce (add-to-cart.js) заменит фрагменты и выполнит скрипты пикселей — как в каталоге.
                window.jQuery(document.body).trigger('added_to_cart',[j.fragments,j.cart_hash,null]);
            }else{
                Object.keys(j.fragments).forEach(function(sel){
                    document.querySelectorAll(sel).forEach(function(el){var w=document.createElement('div');w.innerHTML=j.fragments[sel];if(w.firstElementChild)el.replaceWith(w.firstElementChild);});
                });
            }
            btn.classList.remove('prof-busy');btn.textContent='✓ В корзине';
            setTimeout(function(){btn.textContent=label;},3000);
            toast();
            document.dispatchEvent(new CustomEvent('prof:added',{detail:{checkout:CHECKOUT}}));
        }).catch(fallback);
    });
})();
</script>
    <?php
}, 50 );
