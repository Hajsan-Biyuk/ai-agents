# Паттерн: формы на 1C-Bitrix (канон Slon)

**Когда:** обратная связь, заявки, регистрация опта, FAQ-callback на Bitrix  
**Эталон:** `Slon/Slon-site/` + референс логики `GoodProgram/ajax/data.php`  
**Обновлено:** 2026-06-17

> **Не использовать** компонент `bitrix:form.result.new` как основной UI — только статическая вёрстка Коли + AJAX.  
> Web-form Bitrix — для **хранения результатов в админке** и дублирования почты.

---

## Принцип

Два слоя:

1. **Фронт** — HTML из вёрстки, класс `slon-feedback-form`, уникальный `id` на `<form>`
2. **Бэкенд** — `ajax/data.php` → `slon_feedback.php` → web-form + почта

Визуал 1:1 со статикой. Bitrix-компонент формы не ломает вёрстку.

---

## Цепочка отправки

```
submit (jQuery preventDefault)
  → FormData + id формы + action=feedback
  → reCAPTCHA v3 token (если ключи заданы)
  → POST /ajax/data.php
  → slon_feedback_handle_request()
      1. verify recaptcha
      2. collect fields + UTM cookies
      3. CFormResult::Add → web-form (админка «Результаты»)
      4. CEvent::SendImmediate → SLON_FEEDBACK_FORM (немедленно)
      5. fallback: CFormResult::Mail → CEvent::Send → Mail::send
  → ответ ok → location /spasibo/
```

**Важно про почту:**

- `CFormResult::Mail()` только **ставит в очередь** — без cron письмо не уйдёт
- **Первым** вызывать `CEvent::SendImmediate` или `Mail::send`
- Почтовые шаблоны — **отдельные на каждую форму** (только её поля, без пустых строк)

---

## Файлы (обязательный набор)

| Файл | Роль |
|------|------|
| `ajax/data.php` | Точка входа AJAX, plain-text ответы `ok` / `error` / `error#текст` |
| `local/php_interface/slon_feedback.php` | Вся логика форм |
| `local/php_interface/init.php` | require feedback |
| `local/php_interface/slon_config.php` | константы, mail_to, recaptcha |
| `local/php_interface/slon_config.local.php` | ID форм и шаблонов (install) |
| `local/php_interface/slon_install_admin.php` | Создание web-forms + почты |
| `local/tools/slon_install_admin.php` | Веб-запуск install/repair |
| `local/templates/slon/assets/js/common.js` | Перехват submit, AJAX |
| `local/templates/slon/footer.php` | reCAPTCHA site key в `window.SLON_RECAPTCHA_SITE_KEY` |
| `spasibo/index.php` | Страница благодарности |

---

## Разметка формы (HTML)

```html
<form id="faq-callback-form" class="slon-feedback-form" action="#" method="post">
  <input name="name" type="text" … />
  <input name="phone" type="tel" class="input-phone" … />
  <input name="email" type="email" … />
  <input name="comment" type="text" … />
  <input type="hidden" name="g-recaptcha-response" />
  <?php include 'partials/form-consent.php'; ?>
  <button type="submit" class="btn-main">Отправить заявку</button>
</form>
```

**Обязательно:**

- `id` формы — ключ в `slon_feedback_forms()` (например `faq-callback-form`)
- класс `slon-feedback-form`
- `name` полей — как в вёрстке (`name`, `phone`, `email`, `comment`, `company`, `inn`…)
- согласие: checkbox `name="privacy"` → маппится в web-form поле `consent`

---

## JavaScript (`common.js`)

```javascript
var slonFeedbackForms = '#bag-selection-form, #wholesale-register-form, #faq-callback-form, #product-order-form';

$(document).on('submit', slonFeedbackForms, function (e) {
  e.preventDefault();
  // FormData → append id, action=feedback, token (recaptcha)
  // POST /ajax/data.php
  // ok → /spasibo/
  // error → alert
});
```

Селектор форм — **явный список id**. При новой форме добавить id в массив и в `slon_feedback_forms()`.

---

## Реестр форм (`slon_feedback_forms()`)

Каждая форма:

```php
'faq-callback-form' => [
    'title' => 'Вопрос с главной (FAQ)',
    'mail_define' => 'SLON_MAIL_TEMPLATE_FAQ_CALLBACK',
    'web_form_sid' => 'faq_callback',
    'mail_fields' => ['NAME', 'PHONE', 'EMAIL', 'TEXT'],
],
```

| id формы | web_form SID | Поля в письме |
|----------|--------------|---------------|
| `bag-selection-form` | `bag_selection` | габариты, тип, продукт, вес, логотип, контакты, комментарий |
| `wholesale-register-form` | `wholesale_register` | компания, ИНН, контакты, адрес, сегмент, объём |
| `faq-callback-form` | `faq_callback` | имя, телефон, email, комментарий |
| `product-order-form` | `product_order` | товар, количество, контакты, комментарий |

При добавлении формы — **все 4 места**: HTML id, `slon_feedback_forms()`, install `ensure*Form()`, JS-селектор.

---

## Сохранение в web-form (`CFormResult::Add`)

Маппинг POST → SID полей web-form:

```php
$postMap = [
    'client_name' => ['name', 'client_name'],
    'phone' => ['phone'],
    'comment' => ['comment', 'text'],
    'consent' => ['privacy'],
    // …
];
```

Алгоритм:

1. `slon_resolve_web_form_id(0, $sid)` — найти форму по SID
2. `CFormField::GetList` — обойти поля формы
3. Собрать `$values` в формате `form_{type}_{answerId}`
4. `CFormResult::Add($formId, $values, 'N')` — **третий параметр `N`** (не слать почту сразу из Add)
5. `CFormResult::SetEvent($resultId)` — для CRM/статистики

---

## Почта

### Тип события

`SLON_FEEDBACK_FORM` — один тип, **отдельный шаблон на каждую форму** (разные `SUBJECT` и `mail_fields`).

### Приоритет отправки (в `slon_feedback_handle_request`)

1. `slon_feedback_send_mail_immediate()` — `CEvent::SendImmediate`
2. `slon_feedback_send_web_form_mail()` — `CFormResult::Mail`
3. `slon_feedback_send_mail()` — очередь `CEvent::Send`
4. внутри immediate — fallback `Bitrix\Main\Mail\Mail::send` (plain text, только непустые поля формы)

### Шаблон письма

Генерируется `slon_feedback_build_mail_template_html($formKey)` — только поля из `mail_fields` + страница + IP.

Тема: `{title формы} — новая заявка`

Получатель: `SLON_FORM_MAIL_TO` в `slon_config.local.php`

### Install / repair почты

```
/local/tools/slon_install_admin.php?repair=1
```

Создаёт/обновляет:

- тип события `SLON_FEEDBACK_FORM`
- 4 шаблона с корректными полями
- привязку почты к web-forms (`CForm::SetMailTemplate`)
- `EMAIL_TO` на шаблонах веб-форм

---

## reCAPTCHA v3

- Ключи в `slon_config.local.php`
- Пустые ключи → проверка **отключена** (`slon_feedback_recaptcha_enabled()` = false)
- JS: `grecaptcha.execute(siteKey, { action: 'feedback' })` → POST `token`
- PHP: `Bitrix\Main\Web\HttpClient` → Google siteverify, min score 0.5

---

## Ответы AJAX (`ajax/data.php`)

| Ответ | Значение |
|-------|----------|
| `ok` | Успех → редирект `/spasibo/` |
| `error` | captcha / бот |
| `error#текст` | Показать alert с текстом |
| `error` (прочее) | Общая ошибка |

---

## Типичные проблемы

| Симптом | Причина | Решение |
|---------|---------|---------|
| Заявка в админке есть, письма нет | Только `CFormResult::Mail` / очередь | `SendImmediate` первым; repair почты |
| Письмо с пустыми полями | Общий шаблон на все формы | `mail_fields` per form + repair |
| «Не удалось сохранить» | web-form не создана / ID=0 | Запустить install, проверить `slon_config.local.php` |
| «Похоже, что вы бот» | reCAPTCHA | Проверить ключи домена |
| Форма не отправляется | id не в JS-селекторе | Добавить в `slonFeedbackForms` |

---

## Добавление новой формы (чеклист)

1. Вёрстка: `<form id="new-form" class="slon-feedback-form">` + поля + consent
2. `slon_feedback_forms()` — запись с `web_form_sid`, `mail_fields`, `mail_define`
3. `slon_install_admin.php` — `ensureNewForm()` с полями и SID
4. `slon_config.php` — дефолт `SLON_WEB_FORM_*`, `SLON_MAIL_TEMPLATE_*`
5. `common.js` — id в селектор
6. Запуск install/repair
7. Тест: админка + почта + `/spasibo/`

---

## Пример вызова

```
@макс Добавь форму обратного звонка на Bitrix по канону Slon — статика + AJAX + web-form
```

## Формы Аспро (aspro:form.allcorp3 и родня) → /spasibo/ без правки шаблонов Аспро (richcomfort.ru, 15.12.2026)

Шаблоны Аспро (popup, form-list, director, order) после успеха перерисовывают форму с классом `success` / `form--success` и шлют `BX.onCustomEvent('onCounterGoals', [{goal: 'goal_webform_success[_ID]'}])`; при отправке — `onSubmitForm` с `form_name` (= код инфоблока формы). Перехват — свой JS на всех страницах:
- `onSubmitForm` → запомнить `form_name` (отзыв `*_feedback` → `/spasibo/?f=review`);
- `onCounterGoals` с `goal_webform_success*` → `location = '/spasibo/'` через ~800 мс (цель Метрики Аспро шлёт в том же событии);
- запасной путь: MutationObserver на `.form.success, .form.form--success` (цели можно выключить опцией `USE_FORMS_GOALS = NONE`);
- `/cart/` не трогать: заказ ведёт на свою страницу подтверждения (`basket.allcorp3/order/confirm.php` чистит корзину, может быть оплата).
Страница: `/spasibo/.section.php` с `$arDirProperties = ["HIDETITLE" => "Y", "robots" => "noindex, nofollow"]` — шапка Аспро не выводит свой h1, свой h1 в блоке. Тест без реальной заявки: в CDP подменить `yaCounterNNN.reachGoal` заглушкой и вызвать те же события (Richcomfort/redesign/tests/spasibo-redirect.test.mjs).
