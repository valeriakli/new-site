<?php
/**
 * Название:      prof-light-contact-widget (на сайте — «Лёгкая кнопка связи вместо Bit Assist»)
 * Что делает:    Bit Assist на каждой странице грузил iframe /wp-json/bit-assist/v1/iframe:
 *                некешируемый запрос ~2,3 с, под нагрузкой WordPress.com отвечал 429.
 *                Сниппет отключает скрипт Bit Assist на витрине и выводит свою кнопку.
 *                Вид — как «Помощь с подбором» на subli.by: кнопка-таблетка → карточка консультанта,
 *                плитки каналов (Telegram, Viber, Instagram…) и ссылка на ИИ-подбор.
 *                Каналы читаются из таблиц Bit Assist: правки в плагине подхватываются сами (кеш 1 ч).
 *                Запросов к серверу нет совсем — ни при загрузке, ни при нажатии.
 *                На телефоне (до 767px) кнопка — круглая иконка 54px без подписи (подпись — в aria-label).
 * Проверка:      ?prof_ba=1 — показать оригинальный Bit Assist.
 * Откат:         Выключить сниппет. Прежний вид — backup/2026-11-27/snippet_134_before_redesign.php.
 * Где проверено: новая версия на копии пока не проверена.
 * Источник:      копия dev.profcosmetica.by; изменены только шрифт (Manrope) и цвета (docs/design.md).
 * Обновлён:      2026-12-29
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'prof_lcw_enabled' ) ) {
    function prof_lcw_enabled() {
        return ! is_admin() && empty( $_GET['prof_ba'] ); // phpcs:ignore WordPress.Security.NonceVerification
    }
}

if ( ! function_exists( 'prof_lcw_data' ) ) {
    function prof_lcw_data() {
        global $wpdb;
        $cached = get_transient( 'prof_lcw_data2' );
        if ( false !== $cached ) {
            return $cached;
        }
        $data   = array();
        $widget = $wpdb->get_row( "SELECT id, styles FROM {$wpdb->prefix}bit_assist_widgets WHERE status = 1 AND active = 1 ORDER BY id LIMIT 1" ); // phpcs:ignore
        if ( $widget ) {
            $styles   = json_decode( (string) $widget->styles, true );
            $channels = $wpdb->get_results( $wpdb->prepare( "SELECT channel_name, config FROM {$wpdb->prefix}bit_assist_widget_channels WHERE widget_id = %d AND status = 1 ORDER BY sequence", $widget->id ) ); // phpcs:ignore
            $list     = array();
            foreach ( (array) $channels as $ch ) {
                $cfg = json_decode( (string) $ch->config, true );
                if ( empty( $cfg['url'] ) ) {
                    continue;
                }
                $list[] = array(
                    'name'  => (string) $ch->channel_name,
                    'title' => (string) ( $cfg['title'] ?? $ch->channel_name ),
                    'url'   => (string) $cfg['url'],
                    'uid'   => (string) ( $cfg['unique_id'] ?? '' ),
                    'on'    => (array) ( $cfg['channel_show_on'] ?? array( 'desktop', 'mobile' ) ),
                );
            }
            $data = array(
                'position' => (string) ( $styles['position'] ?? 'bottom-right' ),
                'offset'   => (int) ( $styles['right'] ?? 10 ),
                'bottom'   => (int) ( $styles['bottom'] ?? 10 ),
                'on'       => (array) ( $styles['widget_show_on'] ?? array( 'desktop', 'mobile' ) ),
                'channels' => $list,
            );
        }
        set_transient( 'prof_lcw_data2', $data, HOUR_IN_SECONDS );
        return $data;
    }
}

if ( ! function_exists( 'prof_lcw_sub' ) ) {
    /** Подпись под каналом: телефон «+375 XX XXX-XX-XX» или @ник. */
    function prof_lcw_sub( $ch ) {
        $uid = trim( (string) $ch['uid'], " /\t" );
        $d   = preg_replace( '/\D+/', '', $uid );
        if ( preg_match( '/^80(\d{9})$/', $d, $m ) ) {
            $d = '375' . $m[1];
        }
        if ( preg_match( '/^375(\d{2})(\d{3})(\d{2})(\d{2})$/', $d, $m ) ) {
            return '+375 ' . $m[1] . ' ' . $m[2] . '-' . $m[3] . '-' . $m[4];
        }
        if ( '' !== $uid && false === strpos( $uid, '/' ) ) {
            return '@' . ltrim( $uid, '@' );
        }
        $path = trim( (string) wp_parse_url( $ch['url'], PHP_URL_PATH ), '/' );
        return $path ? '@' . $path : '';
    }
}

// Отключаем оригинальный загрузчик Bit Assist на витрине.
add_action( 'wp_enqueue_scripts', function () {
    if ( ! prof_lcw_enabled() ) {
        return;
    }
    wp_dequeue_script( 'bit-assist-widget-script-JAVASCRIPT-ASYNC' );
    wp_deregister_script( 'bit-assist-widget-script-JAVASCRIPT-ASYNC' );
}, 100 );

add_action( 'wp_footer', function () {
    if ( ! prof_lcw_enabled() ) {
        return;
    }
    $d = prof_lcw_data();
    if ( empty( $d['channels'] ) ) {
        return;
    }
    $side   = false !== strpos( $d['position'], 'left' ) ? 'left' : 'right';
    $icons  = plugins_url( 'bit-assist/img/channel/' );
    $hide_m = ! in_array( 'mobile', $d['on'], true );
    $hide_d = ! in_array( 'desktop', $d['on'], true );
    $ai_url = home_url( '/?profcosmetica_ai_open=1' );
    ?>
<div id="prof-lcw" class="prof-lcw<?php echo $hide_m ? ' prof-lcw-no-m' : ''; ?><?php echo $hide_d ? ' prof-lcw-no-d' : ''; ?>" style="<?php echo esc_attr( $side . ':' . $d['offset'] . 'px;bottom:' . $d['bottom'] . 'px' ); ?>">
    <div class="prof-lcw-card" id="prof-lcw-card" role="dialog" aria-label="Помощь с подбором" hidden>
        <button type="button" class="prof-lcw-x" aria-label="Закрыть"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
        <div class="prof-lcw-head">
            <span class="prof-lcw-ava"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#393939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/><path d="M19 19c0 1.5-2 2.5-5 2.5"/></svg></span>
            <div><b>Консультант Profcosmetica</b><small>Отвечаем в мессенджерах</small></div>
        </div>
        <p class="prof-lcw-lead">Подберём уход под ваш тип кожи и задачу, подскажем по составу и оформим заказ за вас.</p>
        <div class="prof-lcw-label">Написать консультанту</div>
        <div class="prof-lcw-grid">
            <?php foreach ( $d['channels'] as $ch ) :
                $slug = sanitize_key( strtolower( $ch['name'] ) );
                $cls  = 'prof-lcw-tile is-' . $slug . ( in_array( 'mobile', $ch['on'], true ) ? '' : ' prof-lcw-no-m' ) . ( in_array( 'desktop', $ch['on'], true ) ? '' : ' prof-lcw-no-d' );
                ?>
            <a class="<?php echo esc_attr( $cls ); ?>" href="<?php echo esc_url( $ch['url'], array( 'http', 'https', 'viber', 'tg', 'mailto', 'tel', 'whatsapp' ) ); ?>" target="_blank" rel="noopener nofollow"><span class="prof-lcw-tt"><img src="<?php echo esc_url( $icons . $slug . '.svg' ); ?>" width="18" height="18" alt="" loading="lazy" decoding="async"><?php echo esc_html( $ch['title'] ); ?></span><small><?php echo esc_html( prof_lcw_sub( $ch ) ); ?></small></a>
            <?php endforeach; ?>
        </div>
        <a class="prof-lcw-ai" href="<?php echo esc_url( $ai_url ); ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 2l1.8 5.2L19 9l-5.2 1.8L12 16l-1.8-5.2L5 9l5.2-1.8zM19 14l.9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9z"/></svg><span>Или подобрать с ИИ-консультантом</span><b aria-hidden="true">→</b></a>
    </div>
    <button type="button" class="prof-lcw-btn" aria-label="Помощь с подбором" aria-expanded="false" aria-controls="prof-lcw-card">
        <span class="prof-lcw-bi"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#393939" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 11h7M8.5 14h4"/></svg><i></i></span>
        <span class="prof-lcw-bt">Помощь<br>с подбором</span>
    </button>
</div>
<style id="prof-lcw-css" data-noptimize>
.prof-lcw{position:fixed;z-index:99990;display:flex;flex-direction:column;align-items:flex-end;font-family:Manrope,-apple-system,"Segoe UI",Arial,sans-serif}
.prof-lcw[style*="left:"]{align-items:flex-start}
.prof-lcw-btn{display:flex;align-items:center;gap:8px;height:46px;padding:0 15px 0 5px;border:0;border-radius:999px;background:#F792C3;color:#393939;font-family:inherit;font-size:12px;font-weight:600;line-height:1.15;text-align:left;cursor:pointer;box-shadow:0 6px 16px rgba(57,57,57,.25);transition:transform .15s,box-shadow .15s}
.prof-lcw-btn:hover{transform:translateY(-1px);box-shadow:0 12px 30px rgba(57,57,57,.42)}
.prof-lcw-btn:focus-visible{outline:3px solid #393939;outline-offset:2px}
.prof-lcw-bi{position:relative;display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.45)}.prof-lcw-bi svg{width:18px;height:18px}
.prof-lcw-bi i{position:absolute;top:1px;right:1px;width:9px;height:9px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 2px #F792C3}
.prof-lcw-card{position:relative;width:340px;max-width:calc(100vw - 20px);margin:0 0 12px;padding:18px 18px 16px;background:#fff;border-radius:20px;box-shadow:0 18px 50px rgba(57,57,57,.22);border-top:4px solid #F792C3;color:#393939;box-sizing:border-box}
.prof-lcw-card[hidden]{display:none}
.prof-lcw-card *{box-sizing:border-box}
.prof-lcw-x{position:absolute;top:12px;right:12px;width:32px;height:32px;border:0;border-radius:50%;background:#F7F7F7;color:#767676;display:flex;align-items:center;justify-content:center;cursor:pointer;padding:0}
.prof-lcw-head{display:flex;gap:12px;align-items:center;padding-right:36px}
.prof-lcw-ava{flex:0 0 46px;width:46px;height:46px;border-radius:14px;background:#F792C3;display:flex;align-items:center;justify-content:center}
.prof-lcw-head b{display:block;font-size:16px;line-height:1.2}
.prof-lcw-head small{display:block;margin-top:3px;font-size:12px;color:#767676}
.prof-lcw-lead{margin:14px 0 12px;font-size:14px;line-height:1.45;color:#393939}
.prof-lcw-label{display:flex;align-items:center;gap:10px;margin:0 0 10px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#767676}
.prof-lcw-label::after{content:"";flex:1;height:1px;background:#E5E5E5}
.prof-lcw-grid{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.prof-lcw-grid>.prof-lcw-tile:last-child:nth-child(odd){grid-column:1/-1}
.prof-lcw-tile{display:block;padding:10px 12px;border-radius:14px;border:1px solid;text-decoration:none!important;transition:transform .12s}
.prof-lcw-tile:hover{transform:translateY(-1px)}
.prof-lcw-tt{display:flex;align-items:center;gap:7px;font-size:15px;font-weight:700}
.prof-lcw-tile img{width:18px;height:18px}
.prof-lcw-tile small{display:block;margin-top:4px;font-size:12px;opacity:.85;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.prof-lcw-tile.is-telegram{background:#e9f5fd;border-color:#c4e3f8;color:#1b84c7}
.prof-lcw-tile.is-viber{background:#f2edfc;border-color:#ddd0f6;color:#6a52d9}
.prof-lcw-tile.is-instagram{background:#fdeef5;border-color:#f5d0e2;color:#b8307a}
.prof-lcw-tile:not(.is-telegram):not(.is-viber):not(.is-instagram){background:#F7F7F7;border-color:#E5E5E5;color:#393939}
.prof-lcw-ai{display:flex;align-items:center;gap:8px;margin-top:12px;padding:11px 12px;border-radius:14px;background:#393939;color:#fff!important;text-decoration:none!important;font-size:14px;font-weight:600}
.prof-lcw-ai span{flex:1}
.prof-lcw-ai svg{color:#F792C3}
@media (max-width:767px){.prof-lcw-btn{width:54px;height:54px;justify-content:center;padding:0}.prof-lcw-bt{display:none}.prof-lcw-bi{width:40px;height:40px;background:none}.prof-lcw-bi svg{width:24px;height:24px}.prof-lcw-no-m{display:none!important}}
@media (min-width:768px){.prof-lcw-no-d{display:none!important}}
</style>
<script>
(function(){var w=document.getElementById('prof-lcw');if(!w)return;var b=w.querySelector('.prof-lcw-btn'),c=w.querySelector('.prof-lcw-card'),x=w.querySelector('.prof-lcw-x');
function set(o){w.classList.toggle('is-open',o);c.hidden=!o;b.setAttribute('aria-expanded',o?'true':'false');}
b.addEventListener('click',function(e){e.stopPropagation();set(c.hidden);});
x.addEventListener('click',function(){set(false);b.focus();});
document.addEventListener('click',function(e){if(!c.hidden&&!w.contains(e.target))set(false);});
document.addEventListener('keydown',function(e){if(e.key==='Escape'&&!c.hidden){set(false);b.focus();}});
c.addEventListener('click',function(e){var a=e.target.closest('a');if(a&&window.gtag){try{gtag('event','contact_click',{method:(a.querySelector('.prof-lcw-tt')||a).textContent.trim()});}catch(_){}}});
})();
</script>
    <?php
}, 50 );
