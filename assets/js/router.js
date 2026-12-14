/* =========================================================
   ROUTER NỘI BỘ (SPA-style) — chuyển trang không reload
   ---------------------------------------------------------
   - Bắt click vào link .html cùng origin -> fetch + thay nội dung
   - Cập nhật URL bằng History API (pushState / popstate)
   - Tự nạp CSS còn thiếu, gỡ CSS không dùng, chạy lại JS của trang mới
   - Nhớ vị trí cuộn khi Back / Forward
   - Prefetch khi rê chuột để chuyển trang tức thì
   - Các script trang đăng ký dọn dẹp qua window.__routerCleanups
   ========================================================= */
(function () {
  if (window.__INOX_ROUTER__) return;
  window.__INOX_ROUTER__ = true;

  var ASSET_JS = "/assets/js/";
  var ROUTER_JS = /\/router\.js(\?|#|$)/i;
  var token = 0;

  // Mảng hàm dọn dẹp do các script trang đăng ký
  window.__routerCleanups = window.__routerCleanups || [];

  // Trình duyệt không tự khôi phục cuộn, router lo việc đó
  if ("scrollRestoration" in history) history.scrollRestoration = "manual";

  /* ---------- Tiện ích ---------- */

  function resolveUrl(href, base) {
    try { return new URL(href, base || location.href); }
    catch (e) { return null; }
  }

  // index.html hoặc "/" -> trangchu.html cùng thư mục
  function normalize(u) {
    if (!u) return u;
    var p = u.pathname;
    if (p === "/" || /\/$/.test(p)) {
      return new URL("trangchu.php", location.href);
    }
    if (/\/index\.html?$/i.test(p)) {
      return new URL(p.replace(/index\.html?$/i, "trangchu.php"), u.origin);
    }
    return u;
  }

  function runCleanups() {
    var list = window.__routerCleanups || [];
    window.__routerCleanups = [];
    list.forEach(function (fn) {
      try { fn(); } catch (e) { /* bỏ qua lỗi dọn dẹp */ }
    });
  }

  /* ---------- CSS theo trang ---------- */

  // Danh sách CSS tĩnh của trang hiện tại (chỉ CSS khai báo trong <head>,
  // không tính CSS do JS tự chèn — để tránh gỡ nhầm rồi nháy giao diện)
  function staticStylesheets(root, base) {
    var out = [];
    if (!root) return out;
    Array.prototype.slice
      .call(root.querySelectorAll('link[rel="stylesheet"][href]'))
      .forEach(function (l) {
        var u = resolveUrl(l.getAttribute("href"), base);
        if (u) out.push(u.href);
      });
    return out;
  }

  var activeCss = staticStylesheets(document, location.href);

  function syncStylesheets(targetHrefs) {
    var want = Object.create(null);
    targetHrefs.forEach(function (h) { want[h] = true; });

    // Gỡ CSS của trang cũ mà trang mới không dùng
    Array.prototype.slice
      .call(document.head.querySelectorAll('link[rel="stylesheet"][href]'))
      .forEach(function (link) {
        if (want[link.href]) return;
        if (activeCss.indexOf(link.href) === -1) return; // CSS do JS chèn -> giữ nguyên
        link.parentNode.removeChild(link);
      });

    // Nạp CSS còn thiếu của trang mới
    var hienCo = Array.prototype.slice
      .call(document.head.querySelectorAll('link[rel="stylesheet"][href]'))
      .map(function (l) { return l.href; });

    targetHrefs.forEach(function (h) {
      if (hienCo.indexOf(h) !== -1) return;
      var link = document.createElement("link");
      link.rel = "stylesheet";
      link.href = h;
      document.head.appendChild(link);
    });

    activeCss = targetHrefs.slice();
  }

  /* ---------- JS theo trang ---------- */

  function pageScripts(doc, base) {
    var out = [];
    doc.querySelectorAll("script[src]").forEach(function (s) {
      var u = resolveUrl(s.getAttribute("src"), base);
      if (!u || u.pathname.indexOf(ASSET_JS) === -1) return;
      if (ROUTER_JS.test(u.pathname)) return;          // không nạp lại chính router
      out.push({ src: u.href, defer: s.hasAttribute("defer") });
    });
    return out;
  }

  function removePageScripts() {
    document.querySelectorAll("script[src]").forEach(function (s) {
      var u = resolveUrl(s.getAttribute("src"));
      if (!u) return;
      if (u.pathname.indexOf(ASSET_JS) === -1) return; // bỏ qua script của Herd
      if (ROUTER_JS.test(u.pathname)) return;          // giữ router
      s.parentNode.removeChild(s);
    });
  }

  function loadScripts(list) {
    list.forEach(function (item) {
      var el = document.createElement("script");
      el.src = item.src;
      if (item.defer) el.defer = true;
      el.async = false;                                // giữ đúng thứ tự thực thi
      el.setAttribute("data-router-script", "");
      document.body.appendChild(el);
    });
  }

  /* ---------- Cuộn ---------- */

  function scrollAfter(url) {
    requestAnimationFrame(function () {
      if (url.hash) {
        var el = document.querySelector(url.hash);
        if (el) { el.scrollIntoView(); return; }
      }
      window.scrollTo(0, 0);
    });
  }

  function saveScroll() {
    try {
      var state = Object.assign({}, history.state || {}, { __y: window.scrollY });
      history.replaceState(state, "");
    } catch (e) { /* bỏ qua */ }
  }

  /* ---------- Prefetch ---------- */

  var cache = Object.create(null);   // url -> { html, at, promise }
  var TTL = 60 * 1000;               // 1 phút

  function prefetch(href) {
    var u = normalize(resolveUrl(href));
    if (!u || u.origin !== location.origin) return Promise.resolve(null);
    if (!(u.pathname === "/" || /\/$/.test(u.pathname) || /\.(html?|php)$/i.test(u.pathname))) {
      return Promise.resolve(null);
    }

    var entry = cache[u.href];
    if (entry) {
      if (entry.promise) return entry.promise;
      if (typeof entry.html === "string" && Date.now() - entry.at < TTL) {
        return Promise.resolve(entry.html);
      }
    }

    var promise = fetch(u.href, { credentials: "same-origin" })
      .then(function (res) {
        if (!res.ok) throw new Error("HTTP " + res.status);
        return res.text();
      })
      .then(function (html) {
        cache[u.href] = { html: html, at: Date.now(), promise: null };
        return html;
      })
      .catch(function () {
        delete cache[u.href];
        return null;
      });

    cache[u.href] = { promise: promise, at: 0, html: "" };
    return promise;
  }

  /* ---------- Điều hướng ---------- */

  function render(html, url) {
    var doc = new DOMParser().parseFromString(html, "text/html");
    var scripts = pageScripts(doc, url);

    runCleanups();                                   // dọn listeners/timer trang cũ
    syncStylesheets(staticStylesheets(doc.head || doc));

    if (doc.documentElement && doc.documentElement.getAttribute("lang")) {
      document.documentElement.setAttribute("lang", doc.documentElement.getAttribute("lang"));
    }
    if (doc.title) document.title = doc.title;

    if (doc.body) {
      document.body.className = doc.body.className;
      document.body.innerHTML = doc.body.innerHTML;
    }

    removePageScripts();
    loadScripts(scripts);                            // chạy lại JS trang mới
  }

  function navigate(rawUrl, opts) {
    opts = opts || {};
    var url = normalize(resolveUrl(rawUrl));
    if (!url) { location.href = rawUrl; return; }

    var my = ++token;
    document.documentElement.classList.add("router-loading");

    prefetch(url.href)
      .then(function (html) {
        if (my !== token) return;                    // có lượt mới hơn
        if (!html) throw new Error("empty");
        return html;
      })
      .then(function (html) {
        if (!html) return;

        saveScroll();                                // nhớ cuộn của trang đang xem
        render(html, url);

        if (opts.push !== false) {
          history.pushState({ url: url.href, __y: 0 }, "", url.href);
        } else {
          history.replaceState({ url: url.href, __y: opts.restoreY || 0 }, "", url.href);
        }

        if (opts.push === false) {
          requestAnimationFrame(function () { window.scrollTo(0, opts.restoreY || 0); });
        } else {
          scrollAfter(url);
        }
      })
      .catch(function () {
        window.location.href = url.href;             // lỗi -> tải trang bình thường
      })
      .then(function () {
        if (my === token) document.documentElement.classList.remove("router-loading");
      });
  }

  /* ---------- Bắt sự kiện ---------- */

  function onLinkMouseOver(e) {
    if (e.defaultPrevented) return;
    var a = e.target.closest ? e.target.closest("a[href]") : null;
    if (!a) return;
    var href = a.getAttribute("href");
    if (!href || href.charAt(0) === "#") return;
    if (/^(tel:|mailto:|javascript:)/i.test(href)) return;
    var u = resolveUrl(href);
    if (!u || u.origin !== location.origin) return;
    if (/\/admin\.html$/i.test(u.pathname)) return; // admin tải toàn trang
    if (!(u.pathname === "/" || /\/$/.test(u.pathname) || /\.(html?|php)$/i.test(u.pathname))) return;
    if (cache[u.href]) return;
    prefetch(u.href);
  }

  document.addEventListener("mouseover", onLinkMouseOver);
  document.addEventListener("focusin", onLinkMouseOver);

  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

    var a = e.target.closest ? e.target.closest("a[href]") : null;
    if (!a) return;
    if (a.target && a.target !== "_self") return;
    if (a.hasAttribute("download")) return;

    var href = a.getAttribute("href");
    if (!href) return;
    if (href.charAt(0) === "#") return;                 // neo nội trang: để mặc định
    if (/^(tel:|mailto:|javascript:)/i.test(href)) return;

    var u = resolveUrl(href);
    if (!u || u.origin !== location.origin) return;

    // Chỉ điều hướng các trang .html hoặc thư mục
    if (/\/admin\.html$/i.test(u.pathname)) return; // admin tải toàn trang
    if (!(u.pathname === "/" || /\/$/.test(u.pathname) || /\.(html?|php)$/i.test(u.pathname))) return;

    e.preventDefault();
    navigate(u.href);
  });

  window.addEventListener("popstate", function (e) {
    navigate(location.href, {
      push: false,
      restoreY: (e.state && e.state.__y) || 0
    });
  });

  window.addEventListener("pagehide", saveScroll);

  /* ---------- Trạng thái tải ---------- */

  var style = document.createElement("style");
  style.textContent = "html.router-loading{cursor:progress}";
  document.head.appendChild(style);

  /* ---------- Ô tìm kiếm trên header ---------- */
  // Gửi qua router để chuyển trang mượt tới /sanpham?q=...;
  // không có JS thì form GET mặc định vẫn hoạt động.
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (!form || form.id !== "siteSearchForm") return;
    var input = document.getElementById("siteSearchInput");
    var kw = input ? input.value.trim() : "";
    if (!kw) {
      e.preventDefault();
      if (input) input.focus();
      return;
    }
    e.preventDefault();
    navigate("sanpham.php?q=" + encodeURIComponent(kw));
  });

  /* ---------- API thủ công ---------- */

  window.InoxRouter = {
    go: function (href) { navigate(href); },
    prefetch: prefetch,
    cleanups: runCleanups
  };
})();
