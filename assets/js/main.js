(function () {
  "use strict";

  var reduced = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var PAGE = window.PAGE_DATA || {};
  var IMAGES = PAGE.images || window.WORK_IMAGES || [];
  var CONTACT_EMAIL = PAGE.email || "bookings@thatsavagestudio.com";
  var byId = {};
  IMAGES.forEach(function (m) { byId[m.id] = m; });
  function $(s, c) { return (c || document).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

  /* curated lists — provided by the page (DB-backed), defaults for legacy static use */
  var SLIDER_IDS = PAGE.slider || ["01", "07", "11", "14", "18", "23", "28", "30"];
  var TEASER_IDS = PAGE.teaser || ["03", "05", "09", "13", "19", "20", "26", "27"];
  var STYLES = PAGE.styles || [];

  function src(m, w) {
    if (m.src) return w === 1600 ? (m.src2x || m.src) : m.src;
    return "assets/img/work/" + m.id + "-" + w + ".webp";
  }
  function alt(m) {
    if (m.alt) return m.alt;
    var colour = (m.tags || []).indexOf("colour") >= 0;
    return (colour ? "Tattoo by That Savage Studio — colour piece " : "Black and grey realism tattoo by That Savage Studio — piece ") + m.id;
  }
  function imgEl(m, w, loading) {
    var el = document.createElement("img");
    el.src = src(m, w);
    el.srcset = src(m, 800) + " 800w, " + src(m, 1600) + " " + Math.min(m.w, 1600) + "w";
    el.width = m.w; el.height = m.h;
    el.alt = alt(m);
    el.loading = loading || "lazy";
    el.decoding = "async";
    el.style.backgroundColor = m.color;
    return el;
  }

  /* ============ lightbox (shared) ============ */
  var lb = $("#lightbox"), lbImg = $("#lbImg"), lbCounter = $("#lbCounter");
  var lbClose = $("#lbClose"), lbPrev = $("#lbPrev"), lbNext = $("#lbNext");
  var lbList = [], lbIdx = 0, lbLastFocus = null;
  function lbShow(i) {
    lbIdx = (i + lbList.length) % lbList.length;
    var m = lbList[lbIdx];
    lbImg.src = src(m, 1600);
    lbImg.alt = alt(m);
    lbCounter.textContent = (lbIdx + 1 < 10 ? "0" : "") + (lbIdx + 1) + " / " + lbList.length;
    [lbIdx - 1, lbIdx + 1].forEach(function (n) {
      var p = new Image();
      p.src = src(lbList[(n + lbList.length) % lbList.length], 1600);
    });
  }
  function openLightbox(list, i) {
    if (!lb) return;
    lbList = list; lbLastFocus = document.activeElement;
    lbShow(i);
    lb.hidden = false;
    document.body.style.overflow = "hidden";
    lbClose.focus();
    document.addEventListener("keydown", lbKey);
  }
  function closeLightbox() {
    lb.hidden = true;
    document.body.style.overflow = "";
    document.removeEventListener("keydown", lbKey);
    if (lbLastFocus) lbLastFocus.focus();
  }
  function lbKey(e) {
    if (e.key === "Escape") closeLightbox();
    else if (e.key === "ArrowRight") lbShow(lbIdx + 1);
    else if (e.key === "ArrowLeft") lbShow(lbIdx - 1);
    else if (e.key === "Tab") {
      var f = [lbClose, lbPrev, lbNext];
      if (e.shiftKey && document.activeElement === f[0]) { e.preventDefault(); f[2].focus(); }
      else if (!e.shiftKey && document.activeElement === f[2]) { e.preventDefault(); f[0].focus(); }
    }
  }
  if (lb) {
    lbClose.addEventListener("click", closeLightbox);
    lbPrev.addEventListener("click", function () { lbShow(lbIdx - 1); });
    lbNext.addEventListener("click", function () { lbShow(lbIdx + 1); });
    lb.addEventListener("click", function (e) { if (e.target === lb) closeLightbox(); });
    var tx = null;
    lb.addEventListener("touchstart", function (e) { tx = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener("touchend", function (e) {
      if (tx === null) return;
      var dx = e.changedTouches[0].clientX - tx;
      if (Math.abs(dx) > 40) lbShow(lbIdx + (dx < 0 ? 1 : -1));
      tx = null;
    }, { passive: true });
  }

  /* ============ loader ============ */
  var loader = $("#loader");
  if (loader && !reduced && !sessionStorage.getItem("tss-loaded")) {
    loader.hidden = false;
    var count = $("#loaderCount"), n = 0;
    var tick = setInterval(function () {
      n = Math.min(100, n + 4 + Math.random() * 6);
      count.textContent = Math.floor(n);
      if (n >= 100) {
        clearInterval(tick);
        loader.classList.add("wipe");
        sessionStorage.setItem("tss-loaded", "1");
        setTimeout(function () { loader.hidden = true; }, 1000);
      }
    }, 40);
  }

  /* ============ header ============ */
  var header = $("#siteHeader");
  if (header) {
    var hOnScroll = function () { header.classList.toggle("scrolled", window.scrollY > 40); };
    window.addEventListener("scroll", hOnScroll, { passive: true });
    hOnScroll();
  }

  /* ============ full-screen menu ============ */
  var menuBtn = $("#menuBtn"), fullMenu = $("#fullMenu");
  var menuPreview = $("#menuPreviewImg");
  if (menuBtn && fullMenu) {
    var menuLinks = $$(".menu-links a", fullMenu);
    var menuLastFocus = null;
    function openMenu() {
      menuLastFocus = document.activeElement;
      fullMenu.hidden = false;
      menuBtn.setAttribute("aria-expanded", "true");
      menuBtn.textContent = "Close";
      menuBtn.setAttribute("aria-label", "Close menu");
      document.body.classList.add("menu-open");
      document.body.style.overflow = "hidden";
      requestAnimationFrame(function () { fullMenu.classList.add("open"); });
      menuLinks.forEach(function (a, i) { a.style.transitionDelay = 0.05 + i * 0.05 + "s"; });
      menuLinks[0].focus();
      document.addEventListener("keydown", menuKey);
    }
    function closeMenu() {
      fullMenu.classList.remove("open");
      menuBtn.setAttribute("aria-expanded", "false");
      menuBtn.textContent = "Menu";
      menuBtn.setAttribute("aria-label", "Open menu");
      document.body.classList.remove("menu-open");
      document.body.style.overflow = "";
      document.removeEventListener("keydown", menuKey);
      if (menuPreview) { menuPreview.classList.remove("on"); }
      setTimeout(function () { fullMenu.hidden = true; if (menuPreview) menuPreview.src = ""; }, 300);
      if (menuLastFocus) menuLastFocus.focus();
    }
    function menuKey(e) {
      if (e.key === "Escape") closeMenu();
      else if (e.key === "Tab") {
        var f = [menuBtn].concat(menuLinks).concat($$(".menu-foot a", fullMenu));
        var first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    }
    menuBtn.addEventListener("click", function () {
      if (fullMenu.hidden) openMenu(); else closeMenu();
    });
    menuLinks.forEach(function (a) {
      a.addEventListener("click", closeMenu);
      a.addEventListener("mouseenter", function () {
        if (!menuPreview) return;
        menuPreview.src = a.dataset.img;
        menuPreview.classList.add("on");
      });
      a.addEventListener("mouseleave", function () {
        if (menuPreview) menuPreview.classList.remove("on");
      });
    });
  }

  /* ============ hero ============ */
  var slides = $$(".hero-slide");
  if (slides.length && !reduced) {
    var cur = 0;
    setInterval(function () {
      slides[cur].classList.remove("is-active");
      cur = (cur + 1) % slides.length;
      slides[cur].classList.add("is-active");
    }, 6000);
  }
  var heroWord = $("#heroWord");
  if (heroWord && !reduced) {
    var hwTick = false;
    window.addEventListener("scroll", function () {
      if (hwTick) return;
      hwTick = true;
      requestAnimationFrame(function () {
        heroWord.style.transform = "translateX(-50%) translateY(" + (window.scrollY * 0.18) + "px)";
        hwTick = false;
      });
    }, { passive: true });
  }

  /* ============ reveals ============ */
  $$(".mask-reveal > span").forEach(function (sp) {
    sp.innerHTML = "<i>" + sp.innerHTML + "</i>";
  });
  var revealEls = $$(".reveal, .mask-reveal, .reveal-img");
  if ("IntersectionObserver" in window && !reduced) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); }
      });
    }, { rootMargin: "0px 0px -8% 0px" });
    revealEls.forEach(function (el) { io.observe(el); });
  } else {
    revealEls.forEach(function (el) { el.classList.add("in"); });
  }

  /* ============ fit-to-width titles ============ */
  (function fitTitles() {
    var els = $$(".big-title > span, .footer-word");
    if (!els.length) return;
    function textWidth(el) {
      var tw = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), first = tw.nextNode(), last = first, n;
      if (!first) return 0;
      while ((n = tw.nextNode())) last = n;
      var r = document.createRange();
      r.setStart(first, 0);
      r.setEnd(last, last.length);
      return r.getBoundingClientRect().width;
    }
    function measure(el, px) {
      var f = el.style.fontSize, ws = el.style.whiteSpace;
      el.style.fontSize = px + "px";
      el.style.whiteSpace = "nowrap";
      var w = textWidth(el);
      el.style.fontSize = f; el.style.whiteSpace = ws;
      return w;
    }
    function fitAll() {
      els.forEach(function (el) {
        var isFooter = el.classList.contains("footer-word");
        var container = isFooter ? document.documentElement.clientWidth * 0.96
                                 : el.parentElement.clientWidth;
        var ref = 100;
        var tw = measure(el, ref);
        if (!tw) return;
        var minSize = isFooter ? 24 : 56;
        var size = Math.floor(container * ref / tw * 0.97);
        if (size < minSize) {
          // too small to fit one line: let it wrap at clamp size
          el.style.fontSize = "";
          el.style.whiteSpace = "";
        } else {
          el.style.fontSize = (isFooter ? size : Math.min(size, 260)) + "px";
          el.style.whiteSpace = "nowrap";
          // correction pass: measure rendered width, shrink if still over
          var rw = textWidth(el);
          if (rw > container) {
            el.style.fontSize = Math.max(minSize, Math.floor(parseFloat(el.style.fontSize) * container / rw * 0.98)) + "px";
          }
        }
      });
    }
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(fitAll);
    window.addEventListener("load", fitAll);
    setTimeout(fitAll, 700);
    fitAll();
    if ("ResizeObserver" in window) {
      var ro = new ResizeObserver(fitAll);
      els.forEach(function (el) { ro.observe(el.parentElement || el); });
    } else {
      window.addEventListener("resize", fitAll);
    }
  })();

  /* ============ selected work slider ============ */
  var slider = $("#slider"), slTrack = $("#sliderTrack");
  if (slider && slTrack) {
    var slList = SLIDER_IDS.map(function (id) { return byId[id]; }).filter(Boolean);
    slList.forEach(function (m, i) {
      var fig = document.createElement("figure");
      fig.className = "slide" + (i === 0 ? " active" : "");
      var wrap = document.createElement("div");
      wrap.className = "slide-img";
      var im = imgEl(m, 800);
      im.sizes = "(max-width:700px) 80vw, 38vw";
      wrap.appendChild(im);
      fig.appendChild(wrap);
      var cap = document.createElement("figcaption");
      cap.innerHTML = "<span>" + (i < 9 ? "0" : "") + (i + 1) + "</span><span>" + (m.tags[0] || "custom") + "</span>";
      fig.appendChild(cap);
      fig.addEventListener("click", function () {
        if (slider.dataset.dragged === "1") return;
        openLightbox(slList, i);
      });
      slTrack.appendChild(fig);
    });
    var slCounter = $("#slCounter"), slBar = $("#slBar");
    var slideEls = $$(".slide", slTrack);
    function slUpdate() {
      var mid = slider.scrollLeft + slider.clientWidth / 2;
      var best = 0, bd = Infinity;
      slideEls.forEach(function (el, i) {
        var c = el.offsetLeft + el.offsetWidth / 2;
        var d = Math.abs(c - mid);
        if (d < bd) { bd = d; best = i; }
      });
      slideEls.forEach(function (el, i) { el.classList.toggle("active", i === best); });
      slCounter.textContent = (best + 1 < 10 ? "0" : "") + (best + 1) + " / " + (slideEls.length < 10 ? "0" : "") + slideEls.length;
      slBar.style.width = (100 / slideEls.length) + "%";
      slBar.style.transform = "translateX(" + (best * 100) + "%)";
    }
    slider.addEventListener("scroll", function () { requestAnimationFrame(slUpdate); }, { passive: true });
    slUpdate();

    function slGo(i) {
      i = Math.max(0, Math.min(slideEls.length - 1, i));
      var el = slideEls[i];
      slider.scrollTo({ left: el.offsetLeft + el.offsetWidth / 2 - slider.clientWidth / 2, behavior: reduced ? "auto" : "smooth" });
    }
    var activeIdx = function () {
      return slideEls.findIndex(function (el) { return el.classList.contains("active"); });
    };
    $("#slPrev").addEventListener("click", function () { slGo(activeIdx() - 1); });
    $("#slNext").addEventListener("click", function () { slGo(activeIdx() + 1); });
    slider.addEventListener("keydown", function (e) {
      if (e.key === "ArrowRight") { e.preventDefault(); slGo(activeIdx() + 1); }
      else if (e.key === "ArrowLeft") { e.preventDefault(); slGo(activeIdx() - 1); }
    });

    /* pointer drag */
    var dragging = false, startX = 0, startL = 0, moved = 0;
    slider.addEventListener("pointerdown", function (e) {
      if (e.pointerType === "touch") return;
      dragging = true; moved = 0;
      startX = e.clientX; startL = slider.scrollLeft;
      slider.classList.add("dragging");
      slider.setPointerCapture(e.pointerId);
    });
    slider.addEventListener("pointermove", function (e) {
      if (!dragging) return;
      moved = Math.abs(e.clientX - startX);
      slider.scrollLeft = startL - (e.clientX - startX);
    });
    function endDrag() {
      if (!dragging) return;
      dragging = false;
      slider.classList.remove("dragging");
      slider.dataset.dragged = moved > 8 ? "1" : "0";
      setTimeout(function () { slider.dataset.dragged = "0"; }, 50);
      slGo(activeIdx());
    }
    slider.addEventListener("pointerup", endDrag);
    slider.addEventListener("pointercancel", endDrag);
  }

  /* ============ styles index + cursor image ============ */
  var styleList = $("#styleList");
  if (styleList) {
    STYLES.forEach(function (st) {
      var count = st.count != null ? st.count :
      IMAGES.filter(function (m) { return (m.tags || []).indexOf(st.slug) >= 0; }).length;
      var li = document.createElement("li");
      li.className = "style-row";
      li.innerHTML =
        '<a href="work.php?style=' + st.slug + '">' +
          '<span class="style-name">' + st.name + '</span>' +
          '<span class="style-count">' + (count < 10 ? "0" : "") + count + "</span>" +
          '<span class="style-arrow">→</span>' +
        "</a>" +
        '<div class="style-thumbs">' +
          (st.imgs || []).slice(0, 4).map(function (id) {
            var m = byId[id];
            return m ? '<img src="' + src(m, 800) + '" alt="" width="72" height="90" loading="lazy" decoding="async" style="background-color:' + m.color + '">' : "";
          }).join("") +
        "</div>";
      styleList.appendChild(li);
    });

    var cursorImg = $("#cursorImg"), ciImg = cursorImg ? $("img", cursorImg) : null;
    if (cursorImg && window.matchMedia("(hover: hover)").matches && !reduced) {
      var cx = 0, cy = 0, tx2 = 0, ty2 = 0, ciOn = false, ciTimer = null, ciCycle = 0, ciImgs = [];
      document.addEventListener("mousemove", function (e) { tx2 = e.clientX; ty2 = e.clientY; });
      (function lerp() {
        cx += (tx2 - cx) * 0.12; cy += (ty2 - cy) * 0.12;
        cursorImg.style.left = cx + "px";
        cursorImg.style.top = cy + "px";
        requestAnimationFrame(lerp);
      })();
      styleList.addEventListener("mouseover", function (e) {
        var row = e.target.closest(".style-row");
        if (!row) return;
        var st = STYLES[$$(".style-row", styleList).indexOf(row)];
        ciImgs = (st.imgs || []).filter(function (id) { return byId[id]; }); if (!ciImgs.length) return; ciCycle = 0;
        ciImg.src = src(byId[ciImgs[0]], 800);
        cursorImg.classList.add("on");
        clearInterval(ciTimer);
        ciTimer = setInterval(function () {
          ciCycle = (ciCycle + 1) % ciImgs.length;
          ciImg.src = src(byId[ciImgs[ciCycle]], 800);
        }, 1800);
      });
      styleList.addEventListener("mouseleave", function () {
        cursorImg.classList.remove("on");
        clearInterval(ciTimer);
      });
    }
  }

  /* ============ teaser grid ============ */
  var teaserGrid = $("#teaserGrid");
  if (teaserGrid) {
    var tList = TEASER_IDS.map(function (id) { return byId[id]; }).filter(Boolean);
    tList.forEach(function (m, i) {
      var b = document.createElement("button");
      b.className = "t-item reveal-img";
      b.type = "button";
      b.setAttribute("aria-label", "Open piece " + m.id);
      var im = imgEl(m, 800);
      im.sizes = "(max-width:900px) 50vw, 25vw";
      b.appendChild(im);
      b.addEventListener("click", function () { openLightbox(tList, i); });
      teaserGrid.appendChild(b);
      if ("IntersectionObserver" in window && !reduced) {
        var tio = new IntersectionObserver(function (en) {
          en.forEach(function (x) { if (x.isIntersecting) { x.target.classList.add("in"); tio.unobserve(x.target); } });
        });
        tio.observe(b);
      } else b.classList.add("in");
    });
  }

  /* ============ services "book this" ============ */
  $$(".book-this").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var svc = btn.closest(".service").dataset.service;
      var sel = $("#f-service");
      if (sel) sel.value = svc;
      var book = $("#book");
      if (book) book.scrollIntoView({ behavior: reduced ? "auto" : "smooth" });
      setTimeout(function () { var n = $("#f-name"); if (n) n.focus({ preventScroll: true }); }, reduced ? 0 : 700);
    });
  });

  /* ============ booking form ============ */
  var form = $("#bookForm");
  if (form) {
    function setInvalid(id, bad) {
      var input = $("#f-" + id), err = $("#err-" + id);
      input.closest(".field").classList.toggle("invalid", bad);
      input.setAttribute("aria-invalid", String(bad));
      if (err) {
        err.hidden = !bad;
        if (bad) input.setAttribute("aria-describedby", err.id);
        else input.removeAttribute("aria-describedby");
      }
      return !bad;
    }
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var data = new FormData(form);
      var email = (data.get("email") || "").trim();
      var ok = [
        setInvalid("name", !(data.get("name") || "").trim()),
        setInvalid("email", !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)),
        setInvalid("placement", !(data.get("placement") || "").trim()),
        setInvalid("size", !(data.get("size") || "").trim()),
        setInvalid("desc", !(data.get("desc") || "").trim())
      ].every(Boolean);
      if (!ok) {
        var bad = form.querySelector(".field.invalid input, .field.invalid select, .field.invalid textarea");
        if (bad) bad.focus();
        return;
      }
      // PLACEHOLDER: replace with real booking endpoint/email
      var lines = [
        "Name: " + data.get("name"),
        "Email: " + email,
        "Phone: " + (data.get("phone") || "—"),
        "Service: " + (data.get("service") || "General enquiry"),
        "Placement: " + data.get("placement"),
        "Size: " + data.get("size"),
        "Reference: " + (data.get("ref") || "—"),
        "",
        data.get("desc")
      ];
      window.location.href = "mailto:bookings@thatsavagestudio.com" +
        "?subject=" + encodeURIComponent("Booking request — " + data.get("name")) +
        "&body=" + encodeURIComponent(lines.join("\n"));
    });
  }

  /* ============ sticky book bar ============ */
  var sticky = $("#stickyBook"), hero = $(".hero"), bookSec = $("#book");
  if (sticky && hero && bookSec && "IntersectionObserver" in window) {
    var pastHero = false, inBook = false;
    new IntersectionObserver(function (en) { pastHero = !en[0].isIntersecting; syncSticky(); }).observe(hero);
    new IntersectionObserver(function (en) { inBook = en[0].isIntersecting; syncSticky(); }).observe(bookSec);
    function syncSticky() { sticky.classList.toggle("show", pastHero && !inBook); }
  }

  /* ============ work.html portfolio ============ */
  var pfGrid = $("#pfGrid"), chips = $("#chips");
  if (pfGrid && chips) {
    var slugs = [];
    IMAGES.forEach(function (m) { (m.tags || []).forEach(function (t) { if (slugs.indexOf(t) < 0) slugs.push(t); }); });
    var filter = "all", layout = localStorage.getItem("tss-layout") || "grid";
    var curList = IMAGES.slice();
    var pfCount = $("#pfCount");

    var all = ["all"].concat(slugs);
    all.forEach(function (slug) {
      var b = document.createElement("button");
      b.className = "chip" + (slug === "all" ? " on" : "");
      b.type = "button";
      b.textContent = slug;
      b.dataset.slug = slug;
      b.addEventListener("click", function () { setFilter(slug); });
      chips.appendChild(b);
    });

    function setFilter(slug, skipUrl) {
      filter = slug;
      $$(".chip", chips).forEach(function (c) { c.classList.toggle("on", c.dataset.slug === slug); });
      if (!skipUrl) {
        var u = new URL(location.href);
        if (slug === "all") u.searchParams.delete("style"); else u.searchParams.set("style", slug);
        history.replaceState(null, "", u);
      }
      curList = filter === "all" ? IMAGES.slice() :
        IMAGES.filter(function (m) { return (m.tags || []).indexOf(filter) >= 0; });
      pfCount.textContent = curList.length + (curList.length === 1 ? " piece" : " pieces");
      render();
    }

    function render() {
      pfGrid.innerHTML = "";
      if (!curList.length) {
        pfGrid.innerHTML = '<p class="pf-empty">Nothing tagged here yet.</p>';
        return;
      }
      curList.forEach(function (m, i) {
        var b = document.createElement("button");
        b.className = "pf-item";
        b.type = "button";
        b.style.animationDelay = Math.min(i * 0.03, 0.4) + "s";
        b.setAttribute("aria-label", "Open piece " + m.id);
        var im = imgEl(m, 800);
        im.sizes = layout === "masonry" ? "(max-width:900px) 50vw, 25vw" : "(max-width:900px) 50vw, 25vw";
        b.appendChild(im);
        b.addEventListener("click", function () { openLightbox(curList, i); });
        pfGrid.appendChild(b);
      });
    }

    function setLayout(l) {
      layout = l;
      localStorage.setItem("tss-layout", l);
      pfGrid.classList.toggle("masonry", l === "masonry");
      $("#layGrid").setAttribute("aria-pressed", String(l === "grid"));
      $("#layMasonry").setAttribute("aria-pressed", String(l === "masonry"));
      render();
    }
    $("#layGrid").addEventListener("click", function () { setLayout("grid"); });
    $("#layMasonry").addEventListener("click", function () { setLayout("masonry"); });

    var init = new URLSearchParams(location.search).get("style");
    setLayout(layout);
    setFilter(init && all.indexOf(init) >= 0 ? init : "all", true);
  }

  /* ============ footer year ============ */
  var year = $("#year");
  if (year) year.textContent = new Date().getFullYear();
})();
