# Второй сайт (временное имя new-site)

Интернет-магазин косметики, Беларусь, отдельное юрлицо. Структура и логика — с profcosmetica.by. Это короткий справочник, он читается в каждой сессии. План запуска — [plan.md](plan.md).

## Статус
- **Копия создана 2026-12-19:** `dev.profcosmetica.by` на хостинге profcosmetica (hostfly, cPanel), своя база `profcos1_rxi41`, пароль на папку, защита `dev-copy-guard` в mu-plugins. Вход в админку — через Installatron → копия dev → «login». Своего домена, названия и аккаунта hostfly пока нет.
- Чек-лист «первые 15 минут» ([plan.md](plan.md)) выполнен 2026-12-23: почта, Telegram, bePaid, фиды, Google for WooCommerce, аналитика и счётчики на копии выключены. Весь свой код — в Code Snippets (WPCode нет). Виджеты, стёртые при клонировании, восстановлены из базы profcosmetica 2026-12-27. Префикс таблиц копии — `yasw_` (на profcosmetica `wp_`). Регионы и WCML удалены 2026-12-27 ([regions-removal.md](regions-removal.md)): продажа только в Беларусь, зоны RU / GE удалены, сниппеты доставки — версии из репозитория. Дальше — остаток этапа 2 и ~40 сниппетов profcosmetica, которых нет в перечне.
- Дизайн: палитра и шрифт Manrope утверждены — [design.md](design.md). На копии идёт настройка по [design-setup.md](design-setup.md): палитра, шапка, шрифт, CSS, глобальные настройки Elementor готовы (28.12). **Дальше:** кнопка «ВСЕ ТОВАРЫ» на главной, проверка остальных страниц, новая главная — вставить `prof-new-home` на копию ([plan.md](plan.md), этап 3).

## Напоминания
_(пока нет)_

## Стек (планируется, как на profcosmetica)
- WordPress + WooCommerce на hostfly.by (свой тариф, оформить на новое юрлицо), сервер LiteSpeed, кеш — LiteSpeed Cache
- Тема **Blocksy**, конструктор **Elementor**, SEO **AIOSEO**, свой код — через Code Snippets
- **Без WCML и регионов**: только BY, валюта BYN
- Оплата — **bePaid**, свой кабинет нового юрлица

## Доступ
- Домен: —
- MCP: будет свой `.mcp.json`. Переменные Windows — с отдельными именами (например `NEWSITE_WP_API_URL`), чтобы не путать с profcosmetica.

## Сниппеты
Что переносить с profcosmetica — [snippets-migration.md](snippets-migration.md). Статус «готов» — код в репозитории; на сайт ставить эту версию после копирования (приехавшая с копией может быть старее).

| Сниппет | Что делает | Статус |
|---|---|---|
| [dev-copy-guard](../snippets/dev-copy-guard.php) | Копия без писем и внешних запросов; файлом в mu-plugins копии | готов; ставить сразу после клонирования, снять к этапу 5 |
| [prof-filter-cat-order](../snippets/prof-filter-cat-order.php) | Порядок категорий верхнего уровня в фильтре WOOF | готов |
| [prof-filter-cats-api](../snippets/prof-filter-cats-api.php) | REST-дерево категорий для скрипта фильтра | готов |
| [prof-woof-settings](../snippets/prof-woof-settings.php) | Настройки WOOF: пустые варианты, подкатегории | готов |
| [prof-catalog-per-page](../snippets/prof-catalog-per-page.php) | Товаров на странице: телефон 16, компьютер 24 | готов |
| [prof-cat-bottom-text](../snippets/prof-cat-bottom-text.php) | Текст ACF внизу категории | готов |
| [prof-brand-description](../snippets/prof-brand-description.php) | Логотип и описание на странице бренда | готов |
| [prof-sale-category-sync](../snippets/prof-sale-category-sync.php) | Категория «Акции» = товары со скидкой | готов |
| [my-brand-carousel](../snippets/my-brand-carousel.php) | Шорткод карусели логотипов брендов | готов |
| [prof-description-truncate](../snippets/prof-description-truncate.php) | Длинное описание товара свёрнуто | готов |
| [prof-tab-add-to-cart](../snippets/prof-tab-add-to-cart.php) | Кнопка «В корзину» после описания товара | готов |
| [prof-cart-auto-update](../snippets/prof-cart-auto-update.php) | Корзина обновляется сама при смене количества | готов |
| [prof-coupon-rules](../snippets/prof-coupon-rules.php) | Правила процентных промокодов (без акционных, волос, исключённых брендов) | готов, убрана проверка регионов; на копии с 27.12 |
| [prof-checkout-fields](../snippets/prof-checkout-fields.php) | Упрощённая форма оформления | готов |
| [prof-checkout-messenger](../snippets/prof-checkout-messenger.php) | Поле мессенджера на оформлении | готов |
| [prof-checkout-errors](../snippets/prof-checkout-errors.php) | Ошибка оформления: прокрутка и плашка | готов |
| [prof-checkout-order-toggle](../snippets/prof-checkout-order-toggle.php) | Товары в «Ваш заказ» свёрнуты | готов |
| [prof-checkout-back-reload](../snippets/prof-checkout-back-reload.php) | Перезагрузка оформления после «Назад» | готов |
| [prof-checkout-form-storage](../snippets/prof-checkout-form-storage.php) | Поля оформления сохраняются в браузере 60 дней | готов, без поля СДЭК; на копии с 27.12 |
| [prof-shipping-label](../snippets/prof-shipping-label.php) | Подписи «Способ получения заказа», «Сумма» | готов |
| [prof-shipping-note](../snippets/prof-shipping-note.php) | Текст в скобках у способов доставки — серым | готов |
| [prof-free-shipping-min](../snippets/prof-free-shipping-min.php) | Бесплатная доставка по Минску от 130 BYN | готов; порог — уточнить у Оли |
| [prof-payment-title-order](../snippets/prof-payment-title-order.php) | Заголовок «Оплата» и порядок способов | готов |
| [prof-admin-order-shipping](../snippets/prof-admin-order-shipping.php) | Способ доставки в админке заказа | готов |
| [prof-shortcode-cache](../snippets/prof-shortcode-cache.php) | Кеш HTML тяжёлых шорткодов на 15 мин | готов, регион убран из ключа; на копии с 27.12 |
| [prof-elementor-dss-off](../snippets/prof-elementor-dss-off.php) | Отключает Elementor Design System Sync на фронтенде | готов |
| [prof-theme-guard](../snippets/prof-theme-guard.php) | Сторож настроек темы, виджетов и меню: блокирует сброс, автовозврат из копии | готов, v3 (как на копии и profcosmetica) |
| [prof-pickup-points](../snippets/prof-pickup-points.php) | Поле «Пункт выдачи Европочта» на оформлении, в заказе и письме | готов, без СДЭК и EMS; на копии с 27.12 |
| [prof-checkout-shipping-info](../snippets/prof-checkout-shipping-info.php) | Плашка со сроками под способом доставки | готов, без СДЭК и EMS; сроки — уточнить у Оли; на копии с 27.12 |
| [prof-order-shipping-line](../snippets/prof-order-shipping-line.php) | Строка «Доставка» в итогах заказа: почта бесплатно от 250 BYN | готов; порог — уточнить у Оли; на копии с 27.12 |
| [prof-checkout-phone-mask](../snippets/prof-checkout-phone-mask.php) | Маска телефона +375 на оформлении | готов; на копии с 27.12 |
| [prof-cart-guard](../snippets/prof-cart-guard.php) | Защита корзины от ботов: чёрный список стран, лимит добавлений не из BY | готов; на копии с 27.12 |
| [prof-menu-brands](../snippets/prof-menu-brands.php) | Подменю всех брендов под «Бренды» | готов |
| [prof-product-brand](../snippets/prof-product-brand.php) | Строка «Бренд, страна» на странице товара | готов |
| [prof-brands-page](../snippets/prof-brands-page.php) | Страница /brands/: поиск, буквы, фильтры | готов, цвета новые; на копии с 28.12, вид проверен |
| [prof-home-categories](../snippets/prof-home-categories.php) | Категории на главной, подкатегории по клику | готов, цвета новые; на копии с 28.12, обновить (пустые категории скрыть) |
| [prof-catalog-search](../snippets/prof-catalog-search.php) | Поиск внутри текущего каталога | готов, цвета новые; на копии с 28.12, обновить (подсказка в поле) |
| [prof-delivery-info](../snippets/prof-delivery-info.php) | Блок «Доставка и оплата»: вкладка товара, под товарами в категориях, шорткод | готов, вынесен из prof-multiregion; тексты и адрес самовывоза — уточнить у Оли; на копии с 27.12 |
| [prof-card-instock](../snippets/prof-card-instock.php) | Метка «В наличии» под ценой в карточке | готов, Manrope и новые цвета; на копии с 28.12, вид проверен |
| [prof-mobile-listing-order](../snippets/prof-mobile-listing-order.php) | Телефон: товары выше ИИ-подбора, фильтр свёрнут в кнопку | готов, Manrope и новые цвета; на копии с 28.12, вид проверен |
| [prof-light-contact-widget](../snippets/prof-light-contact-widget.php) | Кнопка «Помощь с подбором» вместо Bit Assist | готов, новые цвета; на копии с 28.12, обновить (на телефоне круглая иконка); имя консультанта и контакты — ещё profcosmetica |
| [prof-mobile-pdp](../snippets/prof-mobile-pdp.php) | Телефон: страница товара, панель «В корзину» внизу | готов, новые цвета; на копии с 28.12, вид проверен; условия доставки — уточнить у Оли |
| [prof-pdp-ajax-cart](../snippets/prof-pdp-ajax-cart.php) | Страница товара: «В корзину» без перезагрузки | готов, новые цвета; на копии с 28.12, вид проверен |
| [prof-psi-fixes](../snippets/prof-psi-fixes.php) | Мелкие правки PageSpeed: лишние стили, скрипты, WOOF | на копии, без изменений |
| [prof-new-home](../snippets/prof-new-home.php) | Новая главная целиком, шорткод `[prof_new_home]` | на копии с 29.12, назначена главной (старая — страница 964, в черновике до запуска), обновить (скрыт блок ИИ-подбора); фото — в `images/home/` |
| [prof-home-coupon-popup](../snippets/prof-home-coupon-popup.php) | Окно купонов 2 / 3 / 5 % на главной, клик копирует купон | на копии с 29.12, показ проверен; ждёт ответа на баннер cookies |
| [prof-cart-telegram](../snippets/prof-cart-telegram.php) | Блок «Не нашли нужную позицию?» в мини-корзине | готов, новый дизайн; на копии заменить; Telegram — ещё profcosmetica |

## Дочерняя тема
- [functions.php](../theme/blocksy-child/functions.php) (Blocksy Child) — размеры картинок, отключение лишних стилей, место под фильтр. Вставляется целиком, вместе с `<?php`. 28.12 убран принудительный Montserrat, на копии с 28.12.

## Выключенные
| Сниппет | Что делал | Почему выключен |
|---|---|---|
| [dev-clone-check](../snippets/_off/dev-clone-check.php) | Поиск данных, повреждённых клоном (Инструменты → Проверка клона) | временный, копия проверена 2026-12-27 |
| [prof-font-async](../snippets/_off/prof-font-async.php) | Быстрая загрузка Montserrat | убирал CSS шрифтов темы, Manrope не загружался; к запуску нужна версия для Manrope |
