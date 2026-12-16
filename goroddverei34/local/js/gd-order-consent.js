// Галочка согласия на обработку ПДн в оформлении заказа (/order/). Аспро выводит под кнопкой только текст
// «Нажимая на кнопку, вы соглашаетесь…» и перерисовывает блок итогов — шаблон не трогаем, подменяем текст
// на галочку после каждой отрисовки (проверка раз в 0,4 с). Без галочки клик по «Оформить заказ» не доходит до обработчика Аспро.
(function () {
  var CLS = "gd-order-consent";
  var checked = false;

  function consentText() {
    var t = window.BX && BX.message ? BX.message("LICENSES_TEXT") : "";
    return (
      t ||
      'Я даю согласие на обработку моих персональных данных на условиях <a href="/soglasie-na-obrabotku-personalnyh-dannyh/" target="_blank">Согласия</a>'
    );
  }

  function render() {
    var blocks = document.querySelectorAll(".bx-soa-cart-conditions-text");
    for (var i = 0; i < blocks.length; i++) {
      if (blocks[i].querySelector("." + CLS)) continue;
      var id = CLS + "-" + i;
      blocks[i].innerHTML =
        '<div class="form-checkbox relative ' +
        CLS +
        '"><label for="' +
        id +
        '" class="form-checkbox__label"><span class="form-checbox__text">' +
        consentText() +
        '</span><span class="form-checkbox__box form-box"></span></label><input class="form-checkbox__input form-checkbox__input--visible" type="checkbox" id="' +
        id +
        '"' +
        (checked ? " checked" : "") +
        '></div><div class="' +
        CLS +
        '__error" hidden>Подтвердите согласие на обработку персональных данных</div>';
    }
  }

  function showError(on) {
    var e = document.querySelectorAll("." + CLS + "__error");
    for (var i = 0; i < e.length; i++) e[i].hidden = !on;
  }

  document.addEventListener("change", function (e) {
    if (!e.target.closest || !e.target.closest("." + CLS)) return;
    checked = e.target.checked;
    var all = document.querySelectorAll("." + CLS + " input");
    for (var i = 0; i < all.length; i++) all[i].checked = checked;
    if (checked) showError(false);
  });

  document.addEventListener(
    "click",
    function (e) {
      if (checked || !e.target.closest || !e.target.closest("a.btn-order-save"))
        return;
      var box = document.querySelector("." + CLS);
      if (!box) return; // блока согласия нет — заказ не блокируем
      e.preventDefault();
      e.stopImmediatePropagation();
      showError(true);
      box.scrollIntoView({ block: "center", behavior: "smooth" });
    },
    true,
  );

  var css = document.createElement("style");
  css.textContent =
    "." +
    CLS +
    "{text-align:left;margin-top:4px}." +
    CLS +
    "__error{color:#e53935;font-size:13px;margin-top:8px;text-align:left}";
  document.head.appendChild(css);

  // не MutationObserver: Аспро подменяет его своей обёрткой (observer.js), а она падает на вызове из этого файла
  render();
  setInterval(render, 400);
})();
