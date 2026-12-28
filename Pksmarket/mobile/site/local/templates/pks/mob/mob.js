/* Мобильная версия (12.2026): корзина в карточках, шторки, калькулятор, «Показать ещё», оформление.
   Подключается после app.js только при включённом флаге (mob/on.php). Данные — window.pksM из nav.php. */
// Скрипт Битрикс ставит в head, а данные и разметка — ниже, поэтому ждём готовности страницы
jQuery(function ($) {
  "use strict";
  var M = window.pksM;
  if (!M) return;
  var body = document.body;
  var qs = function (s, r) {
    return (r || document).querySelector(s);
  };
  var qa = function (s, r) {
    return Array.prototype.slice.call((r || document).querySelectorAll(s));
  };
  var on = function (sel, type, fn) {
    document.addEventListener(type, function (e) {
      var el = e.target.closest && e.target.closest(sel);
      if (el) fn.call(el, e, el);
    });
  };
  var nb = "\u00a0";
  var num = function (n, d) {
    return Number(n)
      .toLocaleString("ru-RU", { maximumFractionDigits: d || 0 })
      .replace(/\s/g, nb);
  };
  var money = function (n) {
    return num(n, 2) + nb + "₽";
  };
  var clamp = function (v) {
    v = parseInt(String(v).replace(/\D/g, ""), 10);
    return Math.min(9999, Math.max(1, v || 1));
  };

  /* ---------- Сообщение ---------- */
  var toastTimer;
  function toast(text) {
    var t = qs(".m-toast");
    t.textContent = text;
    t.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      t.hidden = true;
    }, 4000);
  }

  /* ---------- Корзина ---------- */
  var timers = {};
  var seq = 0;
  var chain = Promise.resolve();

  // Запросы идут по одному: корзина в Битриксе лежит в сессии, параллельные записи затирали бы друг друга.
  function send(id, q, withCart) {
    var my = ++seq;
    var job = chain.then(function () {
      var fd = new FormData();
      fd.append("sessid", BX.bitrix_sessid());
      if (id) {
        fd.append("id", id);
        fd.append("q", q);
      }
      if (withCart) fd.append("cart", "1");
      return fetch(M.api, {
        method: "POST",
        body: fd,
        credentials: "same-origin",
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (d) {
          if (d.error) toast(d.error);
          // пока ответ шёл, количество могли поменять ещё раз — рисуем только последнее
          if (d.q && my === seq) {
            M.q = d.q;
            M.n = d.n;
            draw();
            if (d.html !== undefined) {
              qs("#m-cart").innerHTML = d.html;
              measure();
            }
          }
          return d;
        });
    });
    chain = job.catch(function () {});
    return job.catch(function () {
      toast("Нет связи с сайтом. Проверьте интернет и попробуйте ещё раз.");
      draw();
    });
  }

  function later(id, q, withCart, ms) {
    clearTimeout(timers[id]);
    seq++; // ответ на прежний запрос уже не должен вернуть старое количество
    timers[id] = setTimeout(function () {
      send(id, q, withCart);
    }, ms || 400);
  }

  var stepHtml =
    '<button type="button" data-d="-1" aria-label="Меньше"><i class="m-i m-i--minus"></i></button>' +
    '<input type="text" inputmode="numeric" maxlength="4" aria-label="Количество">' +
    '<button type="button" data-d="1" aria-label="Больше"><i class="m-i m-i--plus"></i></button>';

  function draw() {
    qa("[data-m-count]").forEach(function (el) {
      el.textContent = M.n;
      el.hidden = !M.n;
    });
    qa("[data-m-buy]").forEach(function (box) {
      var q = +M.q[box.getAttribute("data-m-buy")] || 0;
      var step = qs(".m-step", box);
      if (q && !step) {
        step = document.createElement("div");
        step.className = "m-step";
        step.setAttribute("data-m-step", "");
        step.innerHTML = stepHtml;
        box.appendChild(step);
      }
      if (step) {
        step.hidden = !q;
        if (q && document.activeElement !== qs("input", step))
          qs("input", step).value = q;
      }
      qs(".m-btn", box).hidden = !!q;
    });
    var card = qs("[data-m-card]");
    var add = card && qs("[data-m-add]", card);
    if (add)
      qs("span", add).textContent = M.q[card.getAttribute("data-m-card")]
        ? "Перейти в корзину"
        : "В корзину";
  }

  on("[data-m-buy] > .m-btn", "click", function () {
    var id = this.parentNode.getAttribute("data-m-buy");
    M.q[id] = 1;
    M.n = Object.keys(M.q).length;
    draw();
    send(id, 1);
  });

  // Количество поменяли: карточка в списке, карточка товара или корзина
  function changed(step, q) {
    var input = qs("input", step);
    var box = step.closest("[data-m-buy]");
    var pos = step.closest("[data-m-pos]");
    var card = step.closest("[data-m-card]");
    if (box) {
      var id = box.getAttribute("data-m-buy");
      if (q < 1) {
        delete M.q[id];
        M.n = Object.keys(M.q).length;
        draw();
      } else {
        input.value = q;
        M.q[id] = q;
      }
      later(id, q);
      return;
    }
    q = Math.max(1, q);
    input.value = q;
    if (pos) {
      later(pos.getAttribute("data-m-pos"), q, true);
    } else if (card) {
      total(card, q);
      var cid = card.getAttribute("data-m-card");
      if (M.q[cid]) {
        M.q[cid] = q;
        later(cid, q);
      }
    }
  }
  on("[data-m-step] button", "click", function () {
    var step = this.closest("[data-m-step]");
    changed(
      step,
      clamp(qs("input", step).value) + Number(this.getAttribute("data-d")),
    );
  });
  on("[data-m-step] input", "change", function () {
    changed(this.closest("[data-m-step]"), clamp(this.value));
  });
  on("[data-m-step] input", "focusin", function () {
    this.select();
  });
  on("[data-m-del]", "click", function () {
    qs("#m-cart").classList.add("is-wait");
    send(this.closest("[data-m-pos]").getAttribute("data-m-pos"), 0, true).then(
      function () {
        qs("#m-cart").classList.remove("is-wait");
      },
    );
  });

  /* ---------- Карточка товара ---------- */
  function total(card, q) {
    var t = qs("[data-m-total]", card);
    if (t) t.textContent = money(q * Number(card.getAttribute("data-price")));
  }
  var card = qs("[data-m-card]");
  if (card) {
    var cardId = card.getAttribute("data-m-card");
    var qty = qs(".m-card__qty input", card);
    if (qty && M.q[cardId]) {
      qty.value = M.q[cardId];
      total(card, M.q[cardId]);
    }
    on("[data-m-add]", "click", function () {
      if (M.q[cardId]) {
        location.href = "/personal/cart/";
        return;
      }
      M.q[cardId] = clamp(qty.value);
      M.n = Object.keys(M.q).length;
      draw();
      send(cardId, M.q[cardId]);
    });
    var track = qs(".m-gal__track", card);
    var dots = qa(".m-gal__dots i", card);
    track.addEventListener(
      "scroll",
      function () {
        var i = Math.round(track.scrollLeft / track.clientWidth);
        dots.forEach(function (d, k) {
          d.classList.toggle("is-on", k === i);
        });
      },
      { passive: true },
    );

    var sheet = qs("#m-calc");
    if (sheet) {
      var calc = function () {
        var area =
          parseFloat(qs("[data-m-area]", sheet).value.replace(",", ".")) || 0;
        var reserve = Number(qs("[name=m-reserve]:checked", sheet).value);
        var n = Math.min(
          9999,
          Math.ceil(
            (area * (1 + reserve / 100)) /
              Number(sheet.getAttribute("data-area")) -
              1e-9,
          ),
        );
        n = Math.max(0, n);
        qs("[data-m-calc-n]", sheet).textContent = num(n);
        qs("[data-m-calc-sum]", sheet).textContent = money(
          n * Number(card.getAttribute("data-price")),
        );
        var w = qs("[data-m-calc-w]", sheet);
        var kg = (n * Number(sheet.getAttribute("data-grams"))) / 1000;
        if (w)
          w.textContent =
            kg >= 1000 ? num(kg / 1000, 2) + nb + "т" : num(kg, 1) + nb + "кг";
        qs("[data-m-calc-ok]", sheet).disabled = !n;
        return n;
      };
      sheet.addEventListener("input", calc);
      sheet.addEventListener("change", calc);
      qs("[data-m-calc-ok]", sheet).addEventListener("click", function () {
        var desk = window.matchMedia("(min-width: 768px)").matches;
        if (desk) qs(".card-details .quantity-num").value = calc();
        else changed(qty.closest("[data-m-step]"), calc());
        closeSheet();
      });
      calc();
    }
  }

  /* ---------- Быстрый заказ: штатная форма сайта ---------- */
  function order(goods, title) {
    var m = $("#modal-buy-click");
    m.find('[name="form-title"]').val(title);
    m.find('[name="usr-goods"]').val(goods);
    $.fancybox.open({
      src: "#modal-buy-click",
      type: "inline",
      opts: { touch: false },
    });
  }
  on("[data-m-order]", "click", function () {
    var goods = this.getAttribute("data-m-order");
    if (card && card.contains(this) && qty)
      goods +=
        " — " +
        clamp(qty.value) +
        " шт., " +
        qs("[data-m-total]", card).textContent;
    order(goods, this.getAttribute("data-title"));
  });

  /* ---------- Шторки ---------- */
  var opener;
  function closeSheet() {
    var s = qs(".m-sheet:not([hidden])");
    if (!s) return;
    s.hidden = true;
    body.style.overflow = "";
    document.documentElement.style.scrollbarGutter = "";
    if (opener) opener.focus({ preventScroll: true });
  }
  on("[data-m-sheet]", "click", function () {
    var s = document.getElementById(this.getAttribute("data-m-sheet"));
    if (!s) return;
    opener = this;
    s.hidden = false;
    // На компьютере место под полосу прокрутки сохраняем, чтобы страница не прыгала
    document.documentElement.style.scrollbarGutter = "stable";
    body.style.overflow = "hidden";
    qs("[data-m-close]", s).focus({ preventScroll: true });
  });
  on("[data-m-close]", "click", closeSheet);
  document.addEventListener("click", function (e) {
    if (e.target.classList.contains("m-sheet")) closeSheet();
  });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") closeSheet();
  });

  // Чат Битрикс24: своя кнопка виджета на телефоне скрыта, открываем его отсюда. Не загрузился — строки «Чат» нет.
  var chatSel = ".b24-widget-button-openline_livechat";
  var tries = 0;
  var chatTimer = setInterval(function () {
    var ready = qs(chatSel);
    if (ready) qs("[data-m-chat]").hidden = false;
    if (ready || ++tries > 30) clearInterval(chatTimer);
  }, 1000);
  on("[data-m-chat]", "click", function () {
    closeSheet();
    qs(chatSel).click();
  });

  /* ---------- Раздел каталога ---------- */
  on("[data-m-filter]", "click", function () {
    $(".sidebar-catalog").stop(true, true).slideToggle(200);
  });
  if (qs("[data-m-filter]") && !qs(".sidebar-catalog"))
    qs("[data-m-filter]").disabled = true;
  on("[data-m-sort]", "change", function () {
    location.href = this.value;
  });

  var list = qs(".content-catalog");
  var more;
  function nextUrl(root) {
    var a = qs(".pager .next:not(.disabled)", root);
    return a ? a.getAttribute("href") : "";
  }
  if (list && nextUrl(list)) {
    more = document.createElement("button");
    more.type = "button";
    more.className = "m-btn m-btn--line m-more m-only";
    more.textContent = "Показать ещё";
    list.classList.add("is-more");
    list.appendChild(more);
    var next = nextUrl(list);
    more.addEventListener("click", function () {
      more.disabled = true;
      more.textContent = "Загружаем…";
      fetch(next, { credentials: "same-origin" })
        .then(function (r) {
          if (!r.ok) throw new Error(r.status);
          return r.text();
        })
        .then(function (html) {
          var fresh = qs(
            ".content-catalog",
            new DOMParser().parseFromString(html, "text/html"),
          );
          qa(".row_catalog > div", fresh).forEach(function (el) {
            var node = document.importNode(el, true);
            qa(".fancybox-buy-click", node).forEach(function (a) {
              a.addEventListener("click", function (e) {
                e.preventDefault();
                order(
                  a.getAttribute("product"),
                  a.getAttribute("data-form-title"),
                );
              });
            });
            qs(".row_catalog", list).appendChild(node);
          });
          next = nextUrl(fresh);
          more.hidden = !next;
          draw();
        })
        .catch(function () {
          toast("Не удалось загрузить товары. Попробуйте ещё раз.");
        })
        .then(function () {
          more.disabled = false;
          more.textContent = "Показать ещё";
        });
    });
  }

  /* ---------- Оформление заказа ---------- */
  var form = qs("#m-order");
  if (form) {
    var val = function (name) {
      return form.elements[name]
        ? String(form.elements[name].value).trim()
        : "";
    };
    var person = function () {
      return val("PERSON_TYPE");
    };
    var sync = function () {
      qa("[data-person]", form).forEach(function (b) {
        b.hidden = b.getAttribute("data-person") !== person();
      });
      qa("[data-way]", form).forEach(function (b) {
        b.hidden = b.getAttribute("data-way") !== val("m-way");
      });
    };
    form.addEventListener("change", function () {
      qs(".m-order__err", form).hidden = true;
      sync();
    });
    qs("[data-m-email]", form).addEventListener("click", function () {
      this.hidden = true;
      this.nextElementSibling.hidden = false;
      qs("input", this.nextElementSibling).focus();
    });

    var rules = {
      phone: [/^\+7 \(\d{3}\) \d{3}-\d\d-\d\d$/, "Введите телефон полностью"],
      email: [/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/, "Проверьте адрес почты"],
      inn: [/^(\d{10}|\d{12})$/, "ИНН — 10 или 12 цифр"],
    };
    var problem = function (el) {
      if (el.type === "checkbox")
        return el.checked ? "" : "Нужно ваше согласие";
      var v = el.value.trim();
      if (!v) return el.required ? "Заполните это поле" : "";
      var r = rules[el.getAttribute("data-check")];
      return r && !r[0].test(v) ? r[1] : "";
    };
    var mark = function (el, text) {
      var box = el.closest("label");
      var tip = box.nextElementSibling;
      if (tip && tip.classList.contains("m-bad")) tip.remove();
      box.classList.toggle("is-bad", !!text);
      if (text) {
        el.setAttribute("aria-invalid", "true");
        box.insertAdjacentHTML("afterend", '<span class="m-bad"></span>');
        box.nextElementSibling.textContent = text;
      } else {
        el.removeAttribute("aria-invalid");
      }
    };
    var recheck = function (e) {
      if (e.target.matches(".is-bad input")) mark(e.target, problem(e.target));
    };
    form.addEventListener("focusout", recheck);
    form.addEventListener("change", recheck);

    var err = qs(".m-order__err", form);
    var fail = function (text) {
      err.textContent = text;
      err.hidden = false;
      err.scrollIntoView({ block: "center" });
    };
    // Ошибки компонента: {MAIN: [...], PROPERTY: [...]} — собираем в строку без разметки
    var flat = function (x) {
      if (!x) return [];
      if (typeof x !== "object") return [String(x).replace(/<[^>]*>/g, " ")];
      return Object.keys(x).reduce(function (a, k) {
        return a.concat(flat(x[k]));
      }, []);
    };

    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (form.getAttribute("data-busy")) return;
      err.hidden = true;
      var first;
      qa("input:not([type=hidden]):not([type=radio])", form).forEach(
        function (el) {
          if (el.closest("[hidden]")) return;
          var p = problem(el);
          mark(el, p);
          if (p && !first) first = el;
        },
      );
      if (first) {
        first.focus({ preventScroll: true });
        first.closest("label").scrollIntoView({ block: "center" });
        return;
      }

      var fd = new FormData(form);
      var type = person();
      ["m-way", "m-address", "m-agree", "m-pickup"].forEach(function (n) {
        fd.delete(n);
      });
      qa("[data-person]", form).forEach(function (b) {
        if (b.getAttribute("data-person") === type) return;
        qa("input", b).forEach(function (el) {
          fd.delete(el.name);
        });
      });
      fd.append("sessid", BX.bitrix_sessid());
      fd.append("PERSON_TYPE_OLD", type);
      // Отдельной службы «Доставка» в магазине нет: способ получения пишем в «Адрес доставки», его видит менеджер
      var pick = form.elements["m-pickup"];
      var way =
        val("m-way") === "delivery"
          ? "Доставка: " + val("m-address")
          : "Самовывоз: " + pick.value;
      fd.append(pick.getAttribute("data-prop-" + type), way);
      // Битрикс не создаёт заказ без почты. Не указали — служебный адрес, в Telegram и Битрикс24 он не попадает
      var mail = qs("[data-m-mail]", form);
      if (type === "1" && !mail.value.trim()) {
        var tel = qs(
          '[data-person="1"] [data-check=phone]',
          form,
        ).value.replace(/\D/g, "");
        fd.set(mail.name, tel + "@noemail.pksmarket.ru");
      }

      var btn = qs("[type=submit]", form);
      var stop = function () {
        form.removeAttribute("data-busy");
        btn.disabled = false;
      };
      form.setAttribute("data-busy", "1");
      btn.disabled = true;
      fetch(form.getAttribute("data-url"), {
        method: "POST",
        body: fd,
        credentials: "same-origin",
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (d) {
          var o = (d && d.order) || {};
          if (o.REDIRECT_URL) {
            (window.b24order = window.b24order || []).push({
              id: o.ID,
              sum: form.getAttribute("data-sum"),
            });
            location.href = o.REDIRECT_URL; // письмо, Telegram и Битрикс24 — на странице «Заказ оформлен»
            return;
          }
          stop();
          if (d && d.redirect) {
            location.href = d.redirect;
            return;
          }
          fail(
            flat(o.ERROR).join(" ").trim() ||
              "Не удалось оформить заказ. Позвоните нам или попробуйте ещё раз.",
          );
        })
        .catch(function () {
          stop();
          fail("Нет связи с сайтом. Проверьте интернет и попробуйте ещё раз.");
        });
    });
    sync();
  }

  /* ---------- Общее ---------- */
  // Бейдж капчи на телефоне скрыт — по правилам Google тогда нужна подпись у форм
  $(".js-form").each(function () {
    $(this).append(
      '<p class="m-rc m-only">Форма защищена reCAPTCHA Google: <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">конфиденциальность</a>, <a href="https://policies.google.com/terms" target="_blank" rel="noopener">условия</a>.</p>',
    );
  });
  $(".header__middle .search-main input").attr(
    "placeholder",
    function (i, old) {
      return window.innerWidth < 768 ? "Поиск стройматериалов" : old;
    },
  );

  // Корень каталога: разделы плиткой, а не слайдером (на странице раздела их заменяют чипы)
  if (window.innerWidth < 768 && !qs(".m-sec"))
    $(".page-catalog .slider-categories.slick-initialized")
      .slick("unslick")
      .addClass("is-tiles");

  // Место под закреплённую панель внизу страницы
  function measure() {
    var bar = qs(".m-bar");
    body.style.setProperty("--m-bar", (bar ? bar.offsetHeight : 0) + "px");
  }
  window.addEventListener("resize", measure);
  if (document.fonts && document.fonts.ready)
    document.fonts.ready.then(measure);
  measure();
  draw();

  // Вернулись кнопкой «Назад» — страница из памяти, корзина могла измениться
  window.addEventListener("pageshow", function (e) {
    if (e.persisted) send(0, 0, !!qs("#m-cart"));
  });
});
