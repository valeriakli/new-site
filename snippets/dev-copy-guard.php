<?php
/**
 * Название:      Защита копии: без писем и внешних запросов
 * Что делает:    Копия profcosmetica не отправляет письма (wp_mail) и не ходит во внешний интернет:
 *                Telegram-боты, Merchant Center, Jetpack, аналитика, bePaid. Так копия не сможет
 *                написать клиентам profcosmetica или отправить данные в её сервисы.
 *                Вверху админки — красная плашка, что защита включена.
 * Где активен:   везде. Ставится НЕ в Code Snippets, а файлом в wp-content/mu-plugins/ копии
 *                (Менеджер файлов → /home/profcos1/dev.profcosmetica.by/wp-content/mu-plugins/).
 *                Только на копии! На profcosmetica.by не ставить.
 * Где проверено: пока не проверено; после установки — в админке копии видна красная плашка.
 * Зависимости:   WordPress 5.7+ (фильтр pre_wp_mail).
 * Снять:         удалить файл, когда новые SMTP, bePaid, аналитика уже настроены на новое юрлицо
 *                (не позже тестовых заказов, этап 5).
 * Обновлён:      2026-12-19
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Все внешние HTTP-запросы WordPress блокируются (запросы к самому сайту и localhost разрешены).
if ( ! defined( 'WP_HTTP_BLOCK_EXTERNAL' ) ) {
	define( 'WP_HTTP_BLOCK_EXTERNAL', true );
}

// Письма не отправляются: wp_mail сразу возвращает «не отправлено».
add_filter( 'pre_wp_mail', '__return_false', 999 );

// Плашка в админке, чтобы не забыть про защиту.
add_action( 'admin_notices', function () {
	echo '<div class="notice notice-error"><p><strong>Копия сайта.</strong> Письма и внешние запросы отключены (mu-plugins/dev-copy-guard.php).</p></div>';
} );
