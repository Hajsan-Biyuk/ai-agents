/* Редизайн richcomfort.ru: меню, вкладки, слайдер первого экрана. Без зависимостей. */
(function () {
  "use strict";

  function initHeader() {
    var header = document.getElementById("rc-header");
    if (!header) return;
    var burger = header.querySelector(".rc-burger");
    var mqMobile = window.matchMedia("(max-width: 1199px)");

    function setOpen(open) {
      header.classList.toggle("is-open", open);
      document.documentElement.style.overflow = open ? "hidden" : "";
      if (burger) {
        burger.setAttribute("aria-expanded", open ? "true" : "false");
        burger.setAttribute(
          "aria-label",
          open ? "Закрыть меню" : "Открыть меню",
        );
      }
    }

    if (burger) {
      burger.addEventListener("click", function () {
        setOpen(!header.classList.contains("is-open"));
      });
    }
    // клик по затемнению (псевдоэлемент шапки) или Esc закрывает меню
    header.addEventListener("click", function (e) {
      if (e.target === header && header.classList.contains("is-open"))
        setOpen(false);
    });
    document.addEventListener("keydown", function (e) {
      if (e.key === "Escape" && header.classList.contains("is-open")) {
        setOpen(false);
        if (burger) burger.focus();
      }
    });
    // кнопка «Подать заявку» в меню открывает окно Аспро — меню закрываем
    header.addEventListener("click", function (e) {
      if (e.target.closest(".rc-nav [data-event]")) setOpen(false);
    });
    mqMobile.addEventListener("change", function (e) {
      if (!e.matches) setOpen(false);
    });

    header.querySelectorAll(".rc-menu__toggle").forEach(function (btn) {
      btn.addEventListener("click", function () {
        var item = btn.closest(".rc-menu__item");
        var open = !item.classList.contains("is-open");
        item.classList.toggle("is-open", open);
        btn.setAttribute("aria-expanded", open ? "true" : "false");
      });
    });

    // шапка поверх баннера: при прокрутке — фиксированная с фоном
    if (document.body.classList.contains("rc-overlay")) {
      var ticking = false;
      var update = function () {
        header.classList.toggle("is-fixed", window.scrollY > 200);
        ticking = false;
      };
      window.addEventListener(
        "scroll",
        function () {
          if (!ticking) {
            ticking = true;
            window.requestAnimationFrame(update);
          }
        },
        { passive: true },
      );
      update();
    }
  }

  function initTabs() {
    document.querySelectorAll(".rc-tabs").forEach(function (tabs) {
      var section = tabs.closest("section") || document;
      var buttons = tabs.querySelectorAll("[data-rc-tab]");
      buttons.forEach(function (btn) {
        btn.addEventListener("click", function () {
          var id = btn.getAttribute("data-rc-tab");
          buttons.forEach(function (b) {
            var on = b === btn;
            b.classList.toggle("is-active", on);
            b.setAttribute("aria-selected", on ? "true" : "false");
          });
          section.querySelectorAll("[data-rc-panel]").forEach(function (p) {
            p.hidden = p.getAttribute("data-rc-panel") !== id;
          });
        });
      });
    });
  }

  function initSlider() {
    var root = document.querySelector("[data-rc-slider]");
    if (!root) return;
    var slides = root.querySelectorAll("[data-rc-slide]");
    var prev = root.querySelector("[data-rc-prev]");
    var next = root.querySelector("[data-rc-next]");
    if (slides.length < 2) {
      if (prev) prev.closest(".rc-arrows").hidden = true;
      return;
    }
    var cur = 0;
    var timer = null;
    var reduce = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function show(i) {
      cur = (i + slides.length) % slides.length;
      slides.forEach(function (s, k) {
        var on = k === cur;
        s.classList.toggle("is-active", on);
        s.setAttribute("aria-hidden", on ? "false" : "true");
        var img = s.querySelector("img[loading='lazy']");
        if (on && img) img.loading = "eager";
      });
    }
    function play() {
      if (reduce) return;
      stop();
      timer = window.setInterval(function () {
        show(cur + 1);
      }, 7000);
    }
    function stop() {
      if (timer) window.clearInterval(timer);
      timer = null;
    }

    if (prev)
      prev.addEventListener("click", function () {
        show(cur - 1);
        play();
      });
    if (next)
      next.addEventListener("click", function () {
        show(cur + 1);
        play();
      });
    root.addEventListener("mouseenter", stop);
    root.addEventListener("mouseleave", play);
    root.addEventListener("focusin", stop);
    document.addEventListener("visibilitychange", function () {
      if (document.hidden) stop();
      else play();
    });

    // свайп на телефоне
    var x0 = null;
    root.addEventListener(
      "touchstart",
      function (e) {
        x0 = e.touches[0].clientX;
      },
      { passive: true },
    );
    root.addEventListener(
      "touchend",
      function (e) {
        if (x0 === null) return;
        var dx = e.changedTouches[0].clientX - x0;
        x0 = null;
        if (Math.abs(dx) > 50) {
          show(cur + (dx < 0 ? 1 : -1));
          play();
        }
      },
      { passive: true },
    );
    play();
  }

  // Корзина: кнопка панели открывает летающую корзину Аспро (её вкладки скрыты в CSS) и показывает счётчик
  function initCart() {
    var link = document.querySelector("[data-rc-cart]");
    if (!link) return;
    var badge = link.querySelector(".rc-side__count");
    link.addEventListener("click", function (e) {
      var opener = document.querySelector(".basket.fly .opener");
      if (opener) {
        e.preventDefault();
        // после текущего клика: иначе Аспро закрывает корзину как «клик снаружи»
        window.setTimeout(function () {
          opener.click();
        }, 0);
      }
    });
    var sync = function () {
      var c = document.querySelector(".basket.fly .header-cart__count");
      var n = c ? parseInt(c.textContent, 10) || 0 : 0;
      badge.textContent = n;
      badge.hidden = n < 1;
    };
    var fly = document.querySelector(".basket.fly");
    if (fly && window.MutationObserver) {
      new MutationObserver(sync).observe(fly, {
        childList: true,
        subtree: true,
        characterData: true,
      });
    }
    sync();
  }

  function init() {
    initHeader();
    initCart();
    initTabs();
    initSlider();
  }
  if (document.readyState === "loading")
    document.addEventListener("DOMContentLoaded", init);
  else init();
})();
