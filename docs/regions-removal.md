# Удаление регионов и WCML на копии

Этап 2 плана. Рабочий чек-лист: отмечайте выполненное `[x]`. Всё делается на копии `dev.profcosmetica.by`, на profcosmetica ничего не трогаем. Перечни — в [snippets-migration.md](snippets-migration.md) (группы 1 и 5) и [plugins-migration.md](plugins-migration.md).

Проверено по коду profcosmetica (27.12.2026): все сниппеты, которые остаются, вызывают `prof_get_region()` только через `function_exists`. Поэтому после выключения prof-multiregion они не падают, а считают регион BY.

## 0. Подготовка
- [X] Резервная копия копии: Installatron → сайт dev → «Резервная копия». Или phpMyAdmin → база `profcos1_rxi41` → «Экспорт» (быстрый, SQL).
- [X] Записать, что сейчас на копии в WooCommerce → Настройки → Общие: «Область продаж», «Стандартная локация», «Валюта». Это нужно, чтобы было с чем сравнивать. Было 27.12.2026: продавать во всех странах; доставка во все страны продаж; стандартная локация — страна магазина; BYN, символ справа с пробелом, разделитель «,», 2 знака.

## 1. Настройки WooCommerce (до выключения сниппетов)
Раньше страну покупателя подставлял prof-region-country. Без него страну задают настройки WooCommerce.
- [ ] WooCommerce → Настройки → Общие:
  - «Область продаж»: **продавать в определённые страны → Беларусь** (единственное, что меняем);
  - «Локации доставки»: доставка во все страны, в которых осуществляется продажа (уже так);
  - «Стандартная локация»: страна/регион магазина (уже так; вверху страницы в адресе магазина должна быть Беларусь);
  - «Валюта»: белорусский рубль (BYN) (уже так).
- [ ] WooCommerce → Настройки → Доставка → зоны: зоны России и Грузии (EMS, СДЭК) **удалить**. Зона Беларуси (Минск, Европочта, Белпочта, самовывоз) остаётся.
- [ ] WooCommerce → Настройки → Платежи: способы оплаты только для RU / GE, если есть, выключить. За это отвечал prof-region-gateways.

## 2. Выключить сниппеты регионов
Code Snippets → выключить (пока не удалять) все 12:
- [ ] prof-multiregion
- [ ] prof-region-country
- [ ] prof-region-shipping-sync
- [ ] prof-region-currency-early
- [ ] prof-region-shipping-cost
- [ ] prof-region-gateways
- [ ] pc-region-payment
- [ ] prof-header-switcher
- [ ] prof-regions-sitemap
- [ ] prof-footer-hide-pickup
- [ ] prof-hide-certificate-regions
- [ ] prof-coupons-by-only

Если ещё включены временные сниппеты prof-promo-ticker и prof-checkout-debug, тоже выключить.

## 3. Поставить версии из репозитория
Без регионов сниппеты из списка ниже должны быть версиями из `snippets/`: в приехавших с копией остались ветки RU / GE. В Code Snippets откройте сниппет, замените код целиком (без первой строки `<?php`) и сохраните.
- [ ] [prof-delivery-info](../snippets/prof-delivery-info.php): **новый**, добавить и включить. Заменяет блок «Доставка и оплата» из prof-multiregion.
- [ ] [prof-pickup-points](../snippets/prof-pickup-points.php)
- [ ] [prof-checkout-shipping-info](../snippets/prof-checkout-shipping-info.php)
- [ ] [prof-order-shipping-line](../snippets/prof-order-shipping-line.php)
- [ ] [prof-checkout-phone-mask](../snippets/prof-checkout-phone-mask.php)
- [ ] [prof-cart-guard](../snippets/prof-cart-guard.php)
- [ ] [prof-coupon-rules](../snippets/prof-coupon-rules.php) (на сайте называется «правила промокодов»)
- [ ] [prof-checkout-form-storage](../snippets/prof-checkout-form-storage.php)
- [ ] [prof-shortcode-cache](../snippets/prof-shortcode-cache.php)

Остальные сниппеты из группы «как есть» можно заменить позже, регионов в них нет.

## 4. Проверка до удаления WCML
В окне инкогнито, на копии:
- [ ] Главная, каталог с фильтром, товар: цены в BYN, нет ошибок, нет текста `[my_wcml_currency_switcher]` в шапке. Если он виден, уберите элемент с шорткодом в «Внешний вид → Настроить → Шапка».
- [ ] На товаре есть вкладка «Доставка и оплата» (prof-delivery-info).
- [ ] Корзина → оформление: страна Беларусь, способы доставки Минск / Европочта / Белпочта / самовывоз, у Европочты есть поле пункта выдачи, маска телефона +375.
- [ ] Адреса `/ru/` и `/ge/` отдают 404 (это правильно).

## 5. Удалить WCML
На profcosmetica стоит доработанная версия WCML, а не стоковая, поэтому удаляем только после проверки из шага 4.
- [ ] WooCommerce → Статус → Запланированные действия: найти поиском `wcml`, отменить pending.
- [ ] Плагины: выключить **WooCommerce Multilingual**. Если есть WPML и его дополнения (String Translation и т. п.), их тоже. Красные плашки «Installer cannot contact our updates server» после этого исчезнут.
- [ ] Повторить проверку из шага 4.
- [ ] Удалить плагины (Плагины → «Удалить»).

## 6. Завершение
- [ ] Настройки → Постоянные ссылки → «Сохранить» без изменений. Это сбрасывает правила адресов `/ru/`, `/ge/` и карты сайта регионов.
- [ ] LiteSpeed Cache → «Очистить всё»; Autoptimize → «Очистить кеш».
- [ ] Удалить 12 выключенных сниппетов регионов (и временные из шага 2).
- [ ] Меню (Внешний вид → Меню) и виджеты подвала: нет ссылок на `/ru/`, `/ge/` и переключатель региона.
