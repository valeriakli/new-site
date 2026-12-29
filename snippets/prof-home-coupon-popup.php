<?php
/**
 * Название:      prof-home-coupon-popup (на сайте — «попап баннер купоны»)
 * Что делает:    Окно на главной «дарим скидку по купону»: 2% от 250 руб («2»), 3% от 350 руб («3»), 5% от 500 руб («5»)
 *                и оговорка про средства для волос и товары по акции. На телефоне выезжает снизу.
 *                Клик по скидке (круг или купон) копирует купон, на плашке — «скопировано».
 *                Показывается через 8 секунд или когда страницу пролистали на пол-экрана, не чаще раза в 7 дней
 *                (localStorage, ключ prof_coupon_popup). Пока открыт баннер cookies, меню или другое окно — ждёт.
 *                Закрывается крестиком, кнопкой «за покупками», кликом по фону, Esc.
 *                Тексты, суммы и сроки — в prof_hcp_config() ниже.
 * Где активен:   только фронтенд, главная (is_front_page()); wp_footer.
 * Где проверено: 2026-12-29 — отдельная страница в Chrome (компьютер и телефон); на копии — показ на компьютере.
 * Зависимости:   сами скидки — купоны WooCommerce «2», «3», «5» и prof-coupon-rules: при смене условий править и там, и здесь.
 *                Баннер cookies (#pcc-banner) — если его нет, окно просто не ждёт.
 * Откат:         Выключить сниппет.
 * Обновлён:      2026-12-29
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function prof_hcp_config() {
	return array(
		'title'   => 'дарим скидку по купону',
		'lead'    => 'Нажмите на купон, чтобы скопировать, и введите его при оформлении заказа',
		// процент, сумма заказа, купон, цвет круга
		'coupons' => array(
			array( 2, 250, '2', '#BEDBED' ),
			array( 3, 350, '3', '#FFC6E5' ),
			array( 5, 500, '5', '#C2E7C5' ),
		),
		'note'    => 'Скидка не действует на средства для волос и товары по акции, сумма заказа для купона считается без них.',
		'button'  => 'за покупками',
		'delay'   => 8, // секунд до показа
		'days'    => 7, // не чаще раза в столько дней
	);
}

/* Волнистый круг, как на новой главной: контур в квадрате 200×200. */
function prof_hcp_scallop_path() {
	$points = array();
	for ( $deg = 0; $deg < 360; $deg += 3 ) {
		$a        = deg2rad( $deg );
		$r        = 91 + 7 * cos( 12 * $a );
		$points[] = round( 100 + $r * cos( $a ), 1 ) . ' ' . round( 100 + $r * sin( $a ), 1 );
	}
	return 'M' . implode( 'L', $points ) . 'Z';
}

add_action( 'wp_footer', function () {
	if ( ! is_front_page() ) {
		return;
	}
	$c    = prof_hcp_config();
	$path = prof_hcp_scallop_path();
	?>
<style>
#prof-hcp{position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(57,57,57,.45);font-family:Manrope,Arial,sans-serif;color:#393939;animation:prof-hcp-fade .25s}
#prof-hcp[hidden]{display:none}
#prof-hcp *{box-sizing:border-box}
#prof-hcp .hcp-box{position:relative;width:100%;max-width:640px;max-height:100%;overflow:auto;padding:44px 40px 36px;border-radius:24px;background:#fff;text-align:center;box-shadow:0 20px 60px rgba(57,57,57,.25);outline:0}
#prof-hcp h2{margin:0 0 8px;font-family:inherit;font-size:32px;line-height:1.2;font-weight:700;letter-spacing:normal;text-transform:none;text-wrap:balance;color:#393939}
#prof-hcp p{margin:0}
#prof-hcp .hcp-lead{margin-bottom:26px;text-wrap:balance;font-size:16px;line-height:1.45}
#prof-hcp ul{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:0 0 22px;padding:0;list-style:none}
#prof-hcp li{position:relative;display:flex;flex-direction:column;align-items:center;gap:12px;margin:0;padding:0}
#prof-hcp .hcp-pc{position:relative;display:grid;place-items:center;width:136px;height:136px}
#prof-hcp .hcp-pc svg{position:absolute;inset:0;width:100%;height:100%}
#prof-hcp .hcp-pc b{position:relative;font-size:40px;font-weight:700;line-height:1}
#prof-hcp .hcp-sum{font-size:15px;line-height:1.4}
#prof-hcp .hcp-sum b{font-size:17px;white-space:nowrap}
#prof-hcp .hcp-live{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
#prof-hcp .hcp-note{margin-bottom:24px;font-size:13px;line-height:1.45;color:#767676}
#prof-hcp button{min-height:0;margin:0;border:0;box-shadow:none;color:#393939;cursor:pointer}
#prof-hcp .hcp-code{display:flex;align-items:center;justify-content:center;gap:7px;width:auto;min-width:138px;padding:7px 14px;border-radius:100px;background:#F7F7F7;font:400 15px/1.3 Manrope,Arial,sans-serif;text-transform:none;letter-spacing:normal;white-space:nowrap;transition:background .2s}
#prof-hcp .hcp-code::after{content:"";position:absolute;inset:0;border-radius:16px}
#prof-hcp .hcp-code svg{flex:none}
#prof-hcp li:hover .hcp-code{background:#FFC6E5}
#prof-hcp li .hcp-code.is-done{background:#BDEFBE}
#prof-hcp .hcp-code.is-done svg{display:none}
#prof-hcp .hcp-btn{width:auto;padding:14px 34px;border-radius:100px;background:#F792C3;font:600 16px/1.25 Manrope,Arial,sans-serif;text-transform:none;letter-spacing:normal}
#prof-hcp .hcp-btn:hover{background:#F47DB6}
#prof-hcp .hcp-x{position:absolute;right:12px;top:12px;display:grid;place-items:center;width:44px;height:44px;padding:0;border-radius:50%;background:none}
#prof-hcp .hcp-x:hover{background:#F7F7F7}
#prof-hcp button:focus-visible{outline:2px solid #393939;outline-offset:2px}
@keyframes prof-hcp-fade{from{opacity:0}}
@keyframes prof-hcp-up{from{transform:translateY(100%)}}
@media(max-width:599px){
#prof-hcp{align-items:flex-end;padding:0}
#prof-hcp .hcp-box{max-width:none;padding:30px 18px 22px;border-radius:24px 24px 0 0;animation:prof-hcp-up .3s ease-out}
#prof-hcp h2{padding:0 36px;font-size:24px}
#prof-hcp .hcp-lead{margin-bottom:18px;font-size:14px}
#prof-hcp ul{grid-template-columns:1fr;gap:8px;margin-bottom:14px}
#prof-hcp li{flex-direction:row;padding:8px 12px 8px 8px;border-radius:16px;background:#F7F7F7;text-align:left}
#prof-hcp .hcp-pc{flex:none;width:62px;height:62px}
#prof-hcp .hcp-pc b{font-size:19px}
#prof-hcp .hcp-sum{flex:1;font-size:13px}
#prof-hcp .hcp-sum b{font-size:15px}
#prof-hcp .hcp-code{min-width:118px;padding:7px 10px;background:#fff;font-size:14px}
#prof-hcp .hcp-note{margin-bottom:16px;font-size:12px}
#prof-hcp .hcp-btn{width:100%}
}
@media(max-width:359px){
#prof-hcp li{gap:8px;padding-right:8px}
#prof-hcp .hcp-pc{width:54px;height:54px}
#prof-hcp .hcp-code{min-width:104px;padding:7px 6px;gap:5px;font-size:13px}
}
@media(prefers-reduced-motion:reduce){#prof-hcp,#prof-hcp .hcp-box{animation:none}}
</style>
<div id="prof-hcp" hidden data-delay="<?php echo (int) $c['delay']; ?>" data-days="<?php echo (int) $c['days']; ?>">
	<div class="hcp-box" role="dialog" aria-modal="true" aria-labelledby="prof-hcp-title" tabindex="-1">
		<button type="button" class="hcp-x" aria-label="Закрыть"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
		<h2 id="prof-hcp-title"><?php echo esc_html( $c['title'] ); ?></h2>
		<p class="hcp-lead"><?php echo esc_html( $c['lead'] ); ?></p>
		<ul>
		<?php foreach ( $c['coupons'] as $row ) : ?>
			<li>
				<span class="hcp-pc"><svg viewBox="0 0 200 200" aria-hidden="true"><path fill="<?php echo esc_attr( $row[3] ); ?>" d="<?php echo esc_attr( $path ); ?>"/></svg><b><?php echo (int) $row[0]; ?>%</b></span>
				<span class="hcp-sum">при заказе<br><b>от <?php echo (int) $row[1]; ?> руб</b></span>
				<button type="button" class="hcp-code" data-code="<?php echo esc_attr( $row[2] ); ?>" aria-label="<?php echo esc_attr( 'Скопировать купон «' . $row[2] . '», скидка ' . $row[0] . '%' ); ?>"><span class="hcp-code-text">купон <b>«<?php echo esc_html( $row[2] ); ?>»</b></span><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2.5"/><path d="M16 8V6.5A2.5 2.5 0 0 0 13.5 4h-7A2.5 2.5 0 0 0 4 6.5v7A2.5 2.5 0 0 0 6.5 16H8"/></svg></button>
			</li>
		<?php endforeach; ?>
		</ul>
		<span class="hcp-live" role="status"></span>
		<p class="hcp-note"><?php echo esc_html( $c['note'] ); ?></p>
		<button type="button" class="hcp-btn"><?php echo esc_html( $c['button'] ); ?></button>
	</div>
</div>
<script>
(function () {
	var pop = document.getElementById('prof-hcp');
	if (!pop) { return; }
	var box = pop.querySelector('.hcp-box'), KEY = 'prof_coupon_popup', started = false, before = null;
	try {
		var last = parseInt(localStorage.getItem(KEY), 10);
		if (last && Date.now() - last < pop.dataset.days * 864e5) { return; }
	} catch (e) {}

	// Открыто что-то другое: баннер cookies, меню или панель темы, диалог.
	function busy() {
		var cookies = document.getElementById('pcc-banner');
		return !!(cookies && cookies.getClientRects().length) || document.body.hasAttribute('data-panel') || !!document.querySelector('dialog[open]');
	}
	function show() {
		if (busy()) { setTimeout(show, 1000); return; }
		try { localStorage.setItem(KEY, Date.now()); } catch (e) {}
		before = document.activeElement;
		pop.hidden = false;
		box.focus({ preventScroll: true });
		document.addEventListener('keydown', onKey);
	}
	function hide() {
		pop.hidden = true;
		document.removeEventListener('keydown', onKey);
		if (before && before.focus) { before.focus({ preventScroll: true }); }
	}
	function onKey(e) {
		if (e.key === 'Escape') { hide(); return; }
		if (e.key !== 'Tab') { return; }
		// Tab ходит только внутри окна
		var x = pop.querySelector('.hcp-x'), btn = pop.querySelector('.hcp-btn'), now = document.activeElement;
		if (e.shiftKey && (now === x || now === box)) { e.preventDefault(); btn.focus(); }
		else if (!e.shiftKey && now === btn) { e.preventDefault(); x.focus(); }
		else if (!pop.contains(now)) { e.preventDefault(); x.focus(); }
	}
	// Старые браузеры и страницы без https: копирование через временное поле.
	function copyOld(code) {
		var field = document.createElement('textarea'), ok = false;
		field.value = code;
		field.readOnly = true;
		field.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
		box.appendChild(field);
		field.select();
		field.setSelectionRange(0, code.length);
		try { ok = document.execCommand('copy'); } catch (e) {}
		field.remove();
		return ok;
	}
	function copy(btn) {
		var code = btn.dataset.code, text = btn.querySelector('.hcp-code-text'), live = pop.querySelector('.hcp-live');
		function done() {
			if (!btn.dataset.html) { btn.dataset.html = text.innerHTML; }
			text.textContent = 'скопировано';
			btn.classList.add('is-done');
			live.textContent = 'Купон «' + code + '» скопирован';
			clearTimeout(btn.hcpTimer);
			btn.hcpTimer = setTimeout(function () {
				text.innerHTML = btn.dataset.html;
				btn.classList.remove('is-done');
				live.textContent = '';
			}, 2000);
		}
		function old() {
			if (copyOld(code)) { done(); }
			btn.focus({ preventScroll: true });
		}
		if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(code).then(done, old); }
		else { old(); }
	}
	function start() {
		if (started) { return; }
		started = true;
		clearTimeout(timer);
		window.removeEventListener('scroll', onScroll);
		show();
	}
	function onScroll() {
		if (window.pageYOffset > window.innerHeight / 2) { start(); }
	}
	var timer = setTimeout(start, pop.dataset.delay * 1000);
	window.addEventListener('scroll', onScroll, { passive: true });
	pop.addEventListener('click', function (e) {
		var code = e.target.closest('.hcp-code');
		if (code) { copy(code); return; }
		if (e.target === pop || e.target.closest('button')) { hide(); }
	});
})();
</script>
	<?php
} );
