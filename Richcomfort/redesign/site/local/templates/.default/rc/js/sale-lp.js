/* Посадка «Распродажа выставочных образцов» (rc_sale/landing.php): фильтр карточек, окна брони и консультации,
   анкета подбора, отправка форм в /local/ajax/rc_sale_lead.php (reCAPTCHA v3 по настройкам Аспро),
   цель Метрики на каждую форму и переход на /spasibo/. Корзину ведёт Аспро (.buy_block .to_cart). */
(function () {
  "use strict";
  var root = document.querySelector(".rc-lp");
  if (!root) return;
  var endpoint = root.getAttribute("data-lp-endpoint");
  var captchaKey = root.getAttribute("data-lp-captcha");
  var ymId = parseInt(root.getAttribute("data-lp-ym"), 10) || 0;
  // цели Метрики (JS-событие) — раздельно по формам, для Директа
  var GOALS = {
    bron: "sale_bron",
    konsult: "sale_konsult",
    podbor: "sale_podbor",
    zapis: "sale_zapis",
  };
  var MAX_FILE = 15 * 1024 * 1024;

  // ---------- фильтр ----------
  var flt = root.querySelector(".lp-flt");
  if (flt) {
    flt.addEventListener("click", function (e) {
      var b = e.target.closest("button[data-f]");
      if (!b) return;
      var f = b.getAttribute("data-f");
      flt.querySelectorAll("button").forEach(function (x) {
        x.setAttribute("aria-pressed", x === b ? "true" : "false");
      });
      root.querySelectorAll(".lp-card").forEach(function (c) {
        c.hidden =
          f !== "all" && c.getAttribute("data-t").split(" ").indexOf(f) < 0;
      });
    });
  }

  // ---------- телефон и проверка ----------
  function digits(v) {
    var d = v.replace(/\D/g, "");
    return d.length === 11 && d[0] === "8" ? "7" + d.slice(1) : d;
  }
  function maskPhone(el) {
    el.addEventListener("focus", function () {
      if (!el.value) el.value = "+7 (";
    });
    el.addEventListener("blur", function () {
      if (el.value.replace(/\D/g, "").length <= 1) el.value = "";
    });
    el.addEventListener("input", function (e) {
      if (e.inputType && e.inputType.indexOf("delete") === 0) return; // стирать не мешаем
      var d = el.value.replace(/\D/g, "");
      if (d[0] === "8") d = "7" + d.slice(1);
      else if (d[0] !== "7") d = "7" + d;
      d = d.slice(0, 11);
      var s = "+7";
      if (d.length > 1) s += " (" + d.slice(1, 4);
      if (d.length >= 4) s += ") " + d.slice(4, 7);
      if (d.length >= 7) s += "-" + d.slice(7, 9);
      if (d.length >= 9) s += "-" + d.slice(9, 11);
      el.value = s;
    });
  }
  function showErr(form, msg, field) {
    var p = form.querySelector(".lp-err");
    if (p) {
      p.textContent = msg || "";
      p.hidden = !msg;
    }
    if (field) {
      field.setAttribute("aria-invalid", "true");
      field.focus();
    }
    return false;
  }
  function check(form, scope) {
    form.querySelectorAll("[aria-invalid]").forEach(function (x) {
      x.removeAttribute("aria-invalid");
    });
    var name = scope.querySelector("input[name=name]");
    if (name && name.value.trim().length < 2)
      return showErr(form, "Укажите имя.", name);
    var ph = scope.querySelector("input[name=phone]");
    if (ph) {
      var d = digits(ph.value);
      if (d.length !== 11 || d[0] !== "7")
        return showErr(
          form,
          "Укажите телефон полностью: +7 (999) 999-99-99.",
          ph,
        );
    }
    var cs = scope.querySelector("input[name=consent]");
    if (cs && !cs.checked)
      return showErr(
        form,
        "Поставьте галочку согласия на обработку персональных данных.",
        cs,
      );
    showErr(form, "");
    return true;
  }
  root.addEventListener("input", function (e) {
    if (e.target.removeAttribute) e.target.removeAttribute("aria-invalid");
  });
  root.addEventListener("change", function (e) {
    if (e.target.removeAttribute) e.target.removeAttribute("aria-invalid");
  });

  // ---------- reCAPTCHA v3: скрипт — при первом касании формы, токен — при отправке ----------
  var captchaLoad = null;
  function loadCaptcha() {
    if (!captchaKey) return Promise.resolve(false);
    if (!captchaLoad) {
      captchaLoad = new Promise(function (resolve) {
        // Аспро могла уже загрузить api.js с тем же ключом
        if (window.grecaptcha && window.grecaptcha.execute)
          return resolve(true);
        var s = document.createElement("script");
        s.src =
          "https://www.google.com/recaptcha/api.js?render=" +
          encodeURIComponent(captchaKey);
        s.async = true;
        s.onload = function () {
          resolve(true);
        };
        s.onerror = function () {
          captchaLoad = null;
          resolve(false);
        };
        document.head.appendChild(s);
      });
    }
    return captchaLoad;
  }
  function captchaToken() {
    return loadCaptcha().then(function (ok) {
      if (!ok || !window.grecaptcha) return "";
      return new Promise(function (resolve) {
        var t = window.setTimeout(function () {
          resolve("");
        }, 8000);
        window.grecaptcha.ready(function () {
          window.grecaptcha.execute(captchaKey, { action: "sale_lead" }).then(
            function (token) {
              window.clearTimeout(t);
              resolve(token);
            },
            function () {
              window.clearTimeout(t);
              resolve("");
            },
          );
        });
      });
    });
  }
  root.addEventListener("focusin", function (e) {
    if (e.target.closest("form[data-lp-form]")) loadCaptcha();
  });

  // ---------- отправка ----------
  function goal(type, done) {
    var called = false;
    var fin = function () {
      if (!called) {
        called = true;
        done();
      }
    };
    window.setTimeout(fin, 1000); // Метрика заблокирована — всё равно уходим на «Спасибо»
    try {
      if (ymId && window.ym) window.ym(ymId, "reachGoal", GOALS[type], {}, fin);
    } catch (err) {
      fin();
    }
  }
  function send(form, type) {
    var btn = form.querySelector("[type=submit], [data-lp-next]");
    var fd = new FormData(form);
    fd.append("type", type);
    btn.disabled = true;
    captchaToken()
      .then(function (token) {
        fd.append("token", token);
        return fetch(endpoint, {
          method: "POST",
          body: fd,
          credentials: "same-origin",
        });
      })
      .then(function (r) {
        return r.json().catch(function () {
          return { ok: false };
        });
      })
      .then(function (res) {
        if (!res.ok) {
          var e = new Error(res.error || "Не удалось отправить заявку.");
          e.lp = true;
          throw e;
        }
        goal(type, function () {
          window.location.href = "/spasibo/";
        });
      })
      .catch(function (err) {
        btn.disabled = false;
        showErr(
          form,
          err && err.lp
            ? err.message
            : "Не удалось отправить: проверьте интернет и попробуйте ещё раз.",
        );
      });
  }
  function initForm(form) {
    form.querySelectorAll("input[type=tel]").forEach(maskPhone);
    if (form.getAttribute("data-lp-form") === "podbor") return; // у анкеты свои кнопки шагов
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      if (check(form, form)) send(form, form.getAttribute("data-lp-form"));
    });
  }
  root.querySelectorAll("form[data-lp-form]").forEach(initForm);

  // ---------- анкета «Подбор по размеру»: 3 шага ----------
  var qz = root.querySelector(".lp-qz");
  if (qz) {
    var steps = qz.querySelectorAll("fieldset");
    var bars = qz.querySelectorAll(".lp-steps span");
    var back = qz.querySelector("[data-lp-back]");
    var next = qz.querySelector("[data-lp-next]");
    var step = 0;
    var last = steps.length - 1;
    var show = function () {
      steps.forEach(function (f, i) {
        f.hidden = i !== step;
      });
      bars.forEach(function (b, i) {
        b.classList.toggle("on", i <= step);
      });
      back.hidden = step === 0;
      next.textContent =
        step === last ? next.getAttribute("data-last") : "Дальше";
      showErr(qz, "");
    };
    back.addEventListener("click", function () {
      step--;
      show();
    });
    next.addEventListener("click", function () {
      if (
        step === 0 &&
        qz.querySelector("input[name=shape]") &&
        !qz.querySelector("input[name=shape]:checked")
      )
        return showErr(qz, "Выберите вариант.");
      var plan = qz.querySelector("input[name=plan]");
      if (step === 1 && plan && plan.files[0] && plan.files[0].size > MAX_FILE)
        return showErr(
          qz,
          "Файл больше 15 МБ — пришлите его в мессенджер после заявки.",
          plan,
        );
      if (step < last) {
        step++;
        show();
        return;
      }
      if (check(qz, steps[last])) send(qz, "podbor");
    });
    qz.addEventListener("submit", function (e) {
      e.preventDefault();
      next.click();
    });
  }

  // ---------- окна брони и консультации ----------
  var dlg = root.querySelector(".lp-dlg");
  var box = dlg.querySelector(".lp-dlg__c");
  function openDlg(tplId, fill) {
    var tpl = document.getElementById(tplId);
    if (!tpl) return;
    box.innerHTML = "";
    box.appendChild(tpl.content.cloneNode(true));
    var form = box.querySelector("form");
    fill(form);
    initForm(form);
    if (dlg.showModal) dlg.showModal();
    else dlg.setAttribute("open", "");
  }
  function closeDlg() {
    if (dlg.close) dlg.close();
    else dlg.removeAttribute("open");
  }
  dlg.addEventListener("click", function (e) {
    if (e.target === dlg || e.target.closest("[data-lp-close]")) closeDlg();
  });
  root.addEventListener("click", function (e) {
    var b = e.target.closest("[data-lp-book]");
    if (b) {
      var card = b.closest(".lp-card");
      var img = card.querySelector(".lp-card__ph img");
      var pr = card.querySelector(".lp-pr");
      openDlg("lp-tpl-bron", function (form) {
        var im = form.querySelector(".lp-bk__img");
        if (img) {
          im.src = img.currentSrc || img.src;
          im.alt = card.getAttribute("data-title");
        } else im.remove();
        form.querySelector("[data-slot=title]").textContent =
          card.getAttribute("data-title");
        form.querySelector("[data-slot=price]").innerHTML = pr
          ? pr.innerHTML
          : "";
        form.elements.kitchen.value = card.getAttribute("data-kitchen");
      });
      return;
    }
    var c = e.target.closest("[data-lp-consult]");
    if (c) {
      openDlg("lp-tpl-konsult", function (form) {
        form.elements.context.value = c.textContent.trim();
      });
    }
  });
})();
