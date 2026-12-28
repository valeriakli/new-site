<?php
/**
 * Название:      prof-card-instock (на сайте — «Карточки товаров: метка „В наличии“»)
 * Что делает:    Под ценой в карточке товара (каталог, категории, бренды, поиск, «Похожие» и т. п.)
 *                метка «● В наличии» с зелёной точкой — только у товаров со статусом «В наличии» (instock).
 *                У «Нет в наличии» и «Под заказ» метки нет.
 *                ВАЖНО: учёт остатков в WooCommerce не ведётся. Метка верна, только если менеджер
 *                снимает статус у закончившихся товаров.
 *                Хук темы Blocksy blocksy:woocommerce:product-card:price:after.
 * Где активен:   весь сайт (фронтенд).
 * Где проверено: новая версия на копии пока не проверена.
 * Зависимости:   WooCommerce, тема Blocksy.
 * Источник:      копия dev.profcosmetica.by (приехал с profcosmetica, версия 2026-12-02).
 *                Изменено: шрифт Manrope, текст #393939 вместо зелёного.
 * Откат:         Выключить сниппет.
 * Обновлён:      2026-12-28
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'blocksy:woocommerce:product-card:price:after', function () {
    global $product;
    if ( ! $product instanceof WC_Product || 'instock' !== $product->get_stock_status() ) {
        return;
    }
    echo '<span class="prof-instock"><i aria-hidden="true"></i>В наличии</span>';
} );

add_action( 'wp_head', function () {
    if ( is_admin() ) {
        return;
    }
    $c  = '.prof-instock{display:block;margin:2px 0 8px;font:600 12px/1.2 Manrope,Arial,sans-serif;color:#393939}';
    $c .= '.prof-instock i{display:inline-block;vertical-align:middle;width:7px;height:7px;margin:-2px 7px 0 3px;border-radius:50%;background:#3bb273;box-shadow:0 0 0 3px rgba(59,178,115,.18)}';
    echo '<style id="prof-instock-css" data-noptimize>' . $c . '</style>' . "\n"; // phpcs:ignore
}, 30 );
