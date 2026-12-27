<?php
/**
 * Название:      dev-clone-check (на сайте — «Проверка клона»)
 * Что делает:    Ищет на копии настройки и данные, которые повредило или стёрло клонирование
 *                (как widget_block 27.12.2026). Только читает базу, ничего не меняет.
 *                Страница «Инструменты → Проверка клона», кнопка «Проверить»:
 *                1) опции (wp_options без транзиентов): упакованные (serialize) значения, которые
 *                   не читаются, и пустые виджеты (widget_* без единого виджета);
 *                2) метаданные записей и терминов: нечитаемые упакованные значения и битый JSON
 *                   в _elementor_data (страницы Elementor), сгруппированные по meta_key;
 *                3) готовый SQL-запрос для phpMyAdmin: сравнение размеров опций копии и profcosmetica
 *                   (находит стёртые значения, которые читаются, но пустые).
 * Где активен:   только админка, только для администратора; проверка — только по кнопке.
 *                Ставить только на копии dev.profcosmetica.by, в Code Snippets → «Только в админке».
 * Где проверено: dev.profcosmetica.by, 27.12.2026 — нашёл только нечитаемые старые копии сторожа; сравнение — стёртую настройку LiteSpeed drop_qs.
 * Зависимости:   нет. Имена баз для SQL-запроса — в константах ниже.
 * Снять:         выключен 27.12.2026 после проверки копии. Пригодится, если копию будут клонировать снова.
 * Обновлён:      2026-12-27
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! is_admin() ) {
	return;
}

// База profcosmetica и её префикс — для SQL-запроса сравнения (в phpMyAdmin обе базы видны).
defined( 'DEV_CC_PROF_DB' ) || define( 'DEV_CC_PROF_DB', 'profcos1_wp' );
defined( 'DEV_CC_PROF_PREFIX' ) || define( 'DEV_CC_PROF_PREFIX', 'wp_' );

add_action( 'admin_menu', function () {
	add_management_page( 'Проверка клона', 'Проверка клона', 'manage_options', 'dev-clone-check', 'dev_cc_render' );
} );

/**
 * Упакованное значение, которое не распаковывается.
 */
function dev_cc_broken( $v ) {
	if ( ! is_string( $v ) || 'b:0;' === $v || ! is_serialized( $v ) ) {
		return false;
	}
	// allowed_classes = false: объекты не создаются, проверяется только целостность строки.
	return false === @unserialize( $v, array( 'allowed_classes' => false ) ); // phpcs:ignore
}

/**
 * Опции: нечитаемые и пустые виджеты. Читаем порциями, чтобы не грузить всю таблицу в память.
 */
function dev_cc_scan_options() {
	global $wpdb;
	$broken  = array();
	$empty   = array();
	$checked = 0;
	$last    = 0;
	do {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT option_id, option_name, option_value, autoload FROM {$wpdb->options}
				WHERE option_id > %d AND option_name NOT LIKE %s AND option_name NOT LIKE %s
				ORDER BY option_id LIMIT 500",
				$last,
				$wpdb->esc_like( '_transient' ) . '%',
				$wpdb->esc_like( '_site_transient' ) . '%'
			),
			ARRAY_A
		);
		foreach ( $rows as $r ) {
			$last = (int) $r['option_id'];
			$checked++;
			$v = (string) $r['option_value'];
			if ( dev_cc_broken( $v ) ) {
				$broken[] = array( $r['option_name'], strlen( $v ), $r['autoload'], substr( $v, 0, 120 ) );
			} elseif ( 0 === strpos( $r['option_name'], 'widget_' ) ) {
				$arr = maybe_unserialize( $v );
				if ( is_array( $arr ) && ! array_filter( array_keys( $arr ), 'is_int' ) ) {
					$empty[] = array( $r['option_name'], strlen( $v ) );
				}
			}
		}
	} while ( count( $rows ) === 500 );
	return array( $checked, $broken, $empty );
}

/**
 * Метаданные: нечитаемые упакованные значения и битый JSON Elementor, по meta_key.
 */
function dev_cc_scan_meta( $table, $obj_col ) {
	global $wpdb;
	$groups  = array();
	$checked = 0;
	$last    = 0;
	do {
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT meta_id, {$obj_col} AS obj, meta_key, meta_value FROM {$table}
				WHERE meta_id > %d AND ( meta_value LIKE %s OR meta_value LIKE %s OR meta_key = %s )
				ORDER BY meta_id LIMIT 1000",
				$last,
				'a:%',
				'O:%',
				'_elementor_data'
			),
			ARRAY_A
		);
		foreach ( $rows as $r ) {
			$last = (int) $r['meta_id'];
			$checked++;
			$v   = (string) $r['meta_value'];
			$bad = false;
			if ( '_elementor_data' === $r['meta_key'] ) {
				$bad = '' !== $v && null === json_decode( $v ) && JSON_ERROR_NONE !== json_last_error();
			} else {
				$bad = dev_cc_broken( $v );
			}
			if ( $bad ) {
				$k = $r['meta_key'];
				if ( ! isset( $groups[ $k ] ) ) {
					$groups[ $k ] = array( 'n' => 0, 'ids' => array() );
				}
				$groups[ $k ]['n']++;
				if ( count( $groups[ $k ]['ids'] ) < 8 ) {
					$groups[ $k ]['ids'][] = (int) $r['obj'];
				}
			}
		}
	} while ( count( $rows ) === 1000 );
	return array( $checked, $groups );
}

/**
 * SQL для phpMyAdmin: опции profcosmetica, которых на копии нет или которые на копии намного короче.
 */
function dev_cc_compare_sql() {
	global $wpdb;
	$prof = DEV_CC_PROF_DB . '.' . DEV_CC_PROF_PREFIX . 'options';
	$copy = DB_NAME . '.' . $wpdb->options;
	return "SELECT p.option_name, LENGTH(p.option_value) AS prof, LENGTH(k.option_value) AS kopiya\n"
		. "FROM {$prof} p\n"
		. "LEFT JOIN {$copy} k ON k.option_name = p.option_name\n"
		. "WHERE p.option_name NOT LIKE '\\_transient%' AND p.option_name NOT LIKE '\\_site\\_transient%'\n"
		. "  AND p.option_name <> '" . DEV_CC_PROF_PREFIX . "user_roles'\n"
		. "  AND LENGTH(p.option_value) > 50\n"
		. "  AND (k.option_name IS NULL OR LENGTH(k.option_value) < LENGTH(p.option_value) * 0.8)\n"
		. "ORDER BY LENGTH(p.option_value) DESC;";
}

function dev_cc_render() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>Проверка клона</h1>';
	echo '<p>Ищет данные, которые повредило или стёрло клонирование. Только читает базу. Проверка может занять до минуты.</p>';
	echo '<form method="post">';
	wp_nonce_field( 'dev_cc' );
	echo '<button class="button button-primary" name="dev_cc_run" value="1">Проверить</button></form>';

	if ( ! empty( $_POST['dev_cc_run'] ) && check_admin_referer( 'dev_cc' ) ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 300 ); // phpcs:ignore
		}
		global $wpdb;
		$t = microtime( true );

		// 1. Опции
		list( $n, $broken, $empty ) = dev_cc_scan_options();
		echo '<h2>1. Опции</h2><p>Проверено: ' . (int) $n . '.</p>';
		if ( ! $broken ) {
			echo '<p style="color:#008a20">Нечитаемых нет.</p>';
		} else {
			echo '<p style="color:#b32d2e"><strong>Нечитаемые (' . count( $broken ) . '):</strong> WordPress видит их как пустые. Источник — та же опция в базе profcosmetica.</p>';
			echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>option_name</th><th>Длина</th><th>autoload</th><th>Начало</th></tr></thead><tbody>';
			foreach ( $broken as $b ) {
				echo '<tr><td><code>' . esc_html( $b[0] ) . '</code></td><td>' . (int) $b[1] . '</td><td>' . esc_html( $b[2] ) . '</td><td><code style="font-size:11px">' . esc_html( $b[3] ) . '</code></td></tr>';
			}
			echo '</tbody></table>';
		}
		if ( $empty ) {
			echo '<p><strong>Пустые виджеты (' . count( $empty ) . '):</strong> ';
			echo esc_html( implode( ', ', array_column( $empty, 0 ) ) );
			echo '. Это нормально, если таких виджетов не было и на profcosmetica; сверить — запросом в разделе 3.</p>';
		}

		// 2. Метаданные
		echo '<h2>2. Метаданные записей и терминов</h2>';
		foreach ( array( array( $wpdb->postmeta, 'post_id', 'записи' ), array( $wpdb->termmeta, 'term_id', 'термины' ) ) as $m ) {
			list( $n, $groups ) = dev_cc_scan_meta( $m[0], $m[1] );
			echo '<h3>' . esc_html( $m[0] ) . '</h3><p>Проверено упакованных значений и страниц Elementor: ' . (int) $n . '.</p>';
			if ( ! $groups ) {
				echo '<p style="color:#008a20">Повреждённых нет.</p>';
				continue;
			}
			echo '<table class="widefat striped" style="max-width:1200px"><thead><tr><th>meta_key</th><th>Сколько</th><th>Примеры (' . esc_html( $m[2] ) . ')</th></tr></thead><tbody>';
			foreach ( $groups as $k => $g ) {
				$ids = array();
				foreach ( $g['ids'] as $id ) {
					$link  = 'post_id' === $m[1] ? get_edit_post_link( $id ) : get_edit_term_link( $id );
					$ids[] = $link ? '<a href="' . esc_url( $link ) . '">' . (int) $id . '</a>' : (string) (int) $id;
				}
				echo '<tr><td><code>' . esc_html( $k ) . '</code></td><td>' . (int) $g['n'] . '</td><td>' . implode( ', ', $ids ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}

		echo '<p style="color:#646970">Проверка заняла ' . esc_html( number_format( microtime( true ) - $t, 1, ',', '' ) ) . ' с.</p>';
	}

	// 3. Сравнение с profcosmetica
	echo '<h2>3. Сравнение с profcosmetica (в phpMyAdmin)</h2>';
	echo '<p>Находит опции, которые на копии стёрты или намного короче, чем на profcosmetica (так выглядел widget_block). Запрос только читает. '
		. 'phpMyAdmin → вкладка SQL (любая база) → вставить → «Вперёд». Ожидаемые отличия: то, что выключали на копии (active_plugins, cron, ключи bePaid, настройки фидов и почты).</p>';
	echo '<textarea readonly rows="9" style="width:100%;max-width:1000px;font-family:monospace;font-size:12px" onclick="this.select()">' . esc_textarea( dev_cc_compare_sql() ) . '</textarea>';
	echo '</div>';
}
