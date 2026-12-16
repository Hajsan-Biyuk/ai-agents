/* Sheer 16.12.2026: «Купить в 1 клик» и «Быстрый заказ» (компонент aspro:oneclickbuy.premier) — после успешного
   заказа ведём на /thanks/?order=<номер>, как формы, через 2 с: успевают уйти цели и электронная коммерция Метрики. */
(function () {
  if (!window.jQuery) return;
  jQuery(document).on("ajaxSuccess", function (e, xhr, settings) {
    if (!settings || String(settings.url).indexOf("oneclickbuy") === -1) return;
    var d = xhr && xhr.responseJSON;
    // result Y + ext.CODE — это шаг с SMS-кодом, заказа ещё нет
    if (!d || d.result !== "Y" || (d.ext && d.ext.CODE)) return;
    var num = String(d.message || "");
    if (!/^[\w\-\/]{1,50}$/.test(num)) return;
    setTimeout(function () {
      location.href = "/thanks/?order=" + encodeURIComponent(num);
    }, 2000);
  });
})();
