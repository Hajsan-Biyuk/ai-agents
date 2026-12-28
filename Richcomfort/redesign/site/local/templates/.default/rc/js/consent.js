/* Sheer: согласие на cookie. Счётчики (script type="text/plain" data-rc-consent) — только после «Принять».
   Выбор хранится в cookie rc_consent (all / none) год; «Настройки cookie» — [data-rc-consent-open]. */
(function () {
  "use strict";
  var box = document.getElementById("rc-consent");

  function read() {
    var m = document.cookie.match(/(?:^|;\s*)rc_consent=(all|none)/);
    return m ? m[1] : "";
  }
  function save(v) {
    document.cookie =
      "rc_consent=" +
      v +
      "; path=/; max-age=31536000; SameSite=Lax" +
      (location.protocol === "https:" ? "; Secure" : "");
  }
  function runCounters() {
    var list = document.querySelectorAll(
      'script[type="text/plain"][data-rc-consent]',
    );
    Array.prototype.forEach.call(list, function (old) {
      var s = document.createElement("script");
      Array.prototype.forEach.call(old.attributes, function (a) {
        if (a.name !== "type" && a.name !== "data-rc-consent")
          s.setAttribute(a.name, a.value);
      });
      if (!old.src) s.text = old.text;
      old.parentNode.replaceChild(s, old);
    });
  }
  // отказ после согласия: стереть cookie счётчиков (Метрика, VK, Google)
  function dropCookies() {
    var host = location.hostname.replace(/^www\./, "");
    // Аспро пишет cookie без path — с путём страницы (/kitchens), стирать по всем префиксам пути
    var paths = ["/"];
    location.pathname.split("/").reduce(function (acc, seg) {
      if (!seg) return acc;
      acc += "/" + seg;
      paths.push(acc, acc + "/");
      return acc;
    }, "");
    document.cookie.split(";").forEach(function (c) {
      var name = c.split("=")[0].trim();
      if (!/^(_ym|_ga|_gid|tmr_|_tmr)/.test(name)) return;
      paths.forEach(function (p) {
        ["", "; domain=" + host, "; domain=." + host].forEach(function (d) {
          document.cookie = name + "=; path=" + p + "; max-age=0" + d;
        });
      });
    });
  }
  function show(on) {
    if (box) box.hidden = !on;
  }

  var choice = read();
  if (choice === "all") runCounters();
  else if (!choice) show(true);
  // general.js Аспро при каждом заходе пишет _ym_debug=null — без согласия убрать
  if (choice !== "all") {
    window.addEventListener("load", function () {
      window.setTimeout(function () {
        if (read() !== "all") dropCookies();
      }, 1500);
    });
  }

  document.addEventListener("click", function (e) {
    var set = e.target.closest("[data-rc-consent-set]");
    if (set) {
      var v = set.getAttribute("data-rc-consent-set");
      save(v);
      show(false);
      if (v === "all") runCounters();
      else dropCookies();
      return;
    }
    if (e.target.closest("[data-rc-consent-open]")) {
      e.preventDefault();
      show(true);
    }
  });
})();
