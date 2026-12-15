# Паттерн: анимации и градиенты из прототипа Figma → CSS

**Когда:** «в макете есть анимация на кнопках / градиенты», ссылка `figma.com/proto/...`
**Источник:** richcomfort.ru, 15.12.2026 (`Richcomfort/redesign/site/local/templates/.default/rc/css/rc.css`)

## Где взять данные

MCP `figma-token` (Framelink) **не отдаёт** `interactions` / `reactions`, а градиенты упрощает. Нужен REST API тем же токеном (env `FIGMA_API_KEY` у MCP в `~/.claude.json`, в чат и файлы не выводить):

```
GET https://api.figma.com/v1/files/<key>/nodes?ids=<node>            → reactions, fills/strokes с gradientHandlePositions
GET .../nodes?ids=<variant ids>&geometry=paths                        → size + relativeTransform (точная полоса блика)
```

- `reactions[].trigger.type`: `ON_HOVER` — наведение; `AFTER_TIMEOUT` (0.01 с) между двумя вариантами, ссылающимися друг на друга, — бесконечная анимация туда-обратно.
- `transition`: `SMART_ANIMATE`, `duration` в секундах, `EASE_OUT` = CSS `ease-out`.
- Варианты компонента лежат в `COMPONENT_SET` (часто в отдельном фрейме рядом с макетом). Сравнить состояния A и B: что сдвинулось или поменялось.
- `rotation` в REST — радианы (−0.5236 = −30°). Матрица `relativeTransform [[cos, sin, tx], [−sin, cos, ty]]` даёт направление полосы.

## Блик на кнопке (прямоугольник ездит по клипнутой кнопке)

```css
.btn { position: relative; overflow: hidden; }
.btn::after {
  content: ""; position: absolute; inset: 0; pointer-events: none;
  /* полоса 15px «/» под 30°: угол градиента = 90° + 60° */
  background: linear-gradient(150deg, transparent calc(50% - 7.5px), rgba(255,255,255,.6) 0 calc(50% + 7.5px), transparent 0);
  transform: translateX(calc(-50% - 80px));          /* за левым краем при любой ширине */
  animation: shine 2.7s infinite;
}
@keyframes shine {                                   /* A→B 1.2 с, B→A 1.5 с: 1.2/2.7 = 44.4% */
  0%    { transform: translateX(calc(-50% - 80px)); animation-timing-function: ease-out; }
  44.4% { transform: translateX(calc(50% + 80px));  animation-timing-function: ease-out; }
  100%  { transform: translateX(calc(-50% - 80px)); }
}
```

`translateX(%)` берётся от ширины `::after`, то есть от ширины кнопки, поэтому один код подходит для кнопок любой ширины. Анимируется только `transform`, вёрстка не пересчитывается.

## Градиент «перетекает» при наведении (smart animate двигает ручки градиента)

`background-image` не анимируется. Решение: картинка 200%, обычный вид и вид при наведении — две половины одного градиента, анимируется `background-position`:

```css
.card { background: linear-gradient(to bottom right, <B-свет> -5%, <B-тёмный> 39%, <A-тёмный> 69%, <A-свет> 100%) 100% 100% / 200% 200%;
        transition: background-position 1s ease-out; }
@media (hover: hover) { .card:hover { background-position: 0 0; } }
```

Пересчёт стопов: стоп окна A `t` → `50% + t/2`; стоп окна B (у него обратное направление) `t` → `(100% − t)/2`. Рамку-градиент через `::before` с mask (`content-box` xor) двигать так же.

## Заливка вкладки при наведении поверх градиентной рамки

Рамка: `background: linear-gradient(bg) padding-box, var(--grad) border-box`. Заливку не менять в `background`, а делать `box-shadow: inset 0 0 0 100px` с прозрачного на цвет: цвет плавно переходит, рамка остаётся. Начальное значение обязательно с тем же spread и прозрачным цветом, иначе тень «нарастает» от краёв.

## Обязательно

- Наведение — только в `@media (hover: hover)`, иначе на телефоне после тапа «залипает».
- `prefers-reduced-motion: reduce` → `animation: none; transition: none` для элемента и его `::before`/`::after`.
- Не вешать блик туда, где в прототипе его нет (шапка), и выключать его, пока у кнопки идёт загрузка (у Аспро это `.loadings`).
