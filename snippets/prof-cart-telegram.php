<?php
/**
 * Название:      prof-cart-telegram (на сайте — «Корзина блок про Телеграм»)
 * Что делает:    В мини-корзине в шапке под кнопками выводит блок «Не нашли нужную позицию?» со ссылкой
 *                на менеджера в Telegram. Ссылка и тексты — в pc_tg_cart_config() ниже.
 *                ВНИМАНИЕ: пока стоит Telegram profcosmetica, до запуска заменить на контакт нового сайта.
 * Где активен:   фронтенд, все страницы (мини-корзина в шапке); woocommerce_widget_shopping_cart_after_buttons (10),
 *                стили — wp_head.
 * Где проверено: 2026-12-29 — макет мини-корзины в Chrome (компьютер и телефон); на копии — вид на компьютере.
 * Зависимости:   WooCommerce (мини-корзина), тема Blocksy. Вид самой мини-корзины — css/custom.css, раздел 3.
 * Источник:      profcosmetica/snippets/prof-cart-telegram.php; убран скрипт, переносивший блок над подытогом.
 * Откат:         Выключить сниппет.
 * Обновлён:      2026-12-29
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function pc_tg_cart_config() {
	return array(
		'url'   => 'https://t.me/+375259921465', // TODO: контакт нового сайта
		'title' => 'Не нашли нужную позицию?',
		'text'  => 'Подскажем наличие и сориентируем по цене!',
		'link'  => 'Написать менеджеру в Telegram',
	);
}

function pc_tg_cart_block_html() {
	$c = pc_tg_cart_config();
	?>
	<div class="pc-tg-box">
		<div class="pc-tg-title"><?php echo esc_html( $c['title'] ); ?></div>
		<div class="pc-tg-text"><?php echo esc_html( $c['text'] ); ?></div>
		<a class="pc-tg-btn" href="<?php echo esc_url( $c['url'] ); ?>" target="_blank" rel="noopener">
			<svg aria-hidden="true" viewBox="0 0 496 512" width="16" height="16" fill="currentColor"><path d="M248 8C111 8 0 119 0 256s111 248 248 248 248-111 248-248S385 8 248 8zm121.8 169.9l-40.7 191.8c-3 13.6-11.1 16.9-22.4 10.5l-62-45.7-29.9 28.8c-3.3 3.3-6.1 6.1-12.5 6.1l4.4-63.1 114.9-103.8c5-4.4-1.1-6.9-7.7-2.5l-142 89.4-61.2-19.1c-13.3-4.2-13.6-13.3 2.8-19.7l239.1-92.2c11.1-4 20.8 2.7 17.2 19.5z"/></svg>
			<?php echo esc_html( $c['link'] ); ?>
		</a>
	</div>
	<?php
}
add_action( 'woocommerce_widget_shopping_cart_after_buttons', 'pc_tg_cart_block_html' );

add_action( 'wp_head', function () {
	?>
<style>
.pc-tg-box{margin:14px 0 0;padding:12px 14px;border-radius:12px;background:#F7F7F7;color:#393939;font-size:13px;line-height:1.45;text-align:center}
.pc-tg-title{font-size:15px;font-weight:700}
.pc-tg-box .pc-tg-btn{display:inline-flex;align-items:center;gap:6px;padding:6px 0;color:#393939;font-weight:600;text-decoration:underline;text-decoration-color:#F792C3;text-decoration-thickness:2px;text-underline-offset:3px}
.pc-tg-box .pc-tg-btn:hover{text-decoration-color:#393939}
.pc-tg-box .pc-tg-btn svg{flex:none}
</style>
	<?php
} );
