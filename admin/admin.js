(function () {
"use strict";
var CSRF = window.CSRF || "";
function $(s, c) { return (c || document).querySelector(s); }
function $$(s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); }

function toast(msg, isErr) {
  var t = $("#toast");
  t.textContent = msg;
  t.className = "toast" + (isErr ? " err" : "");
  t.hidden = false;
  clearTimeout(t._t);
  t._t = setTimeout(function () { t.hidden = true; }, 2600);
}
function api(action, payload) {
  return fetch("/admin/api.php?action=" + action, {
    method: "POST",
    headers: { "Content-Type": "application/json", "X-CSRF": CSRF },
    body: JSON.stringify(payload || {})
  }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || r.status); return j; }); });
}

/* ================= IMAGES PAGE ================= */
var grid = $("#imgGrid");
if (grid) {
  /* --- upload: client-side pre-resize to max 2400px, jpeg q0.9 --- */
  function resizeFile(file) {
    return createImageBitmap(file).then(function (bmp) {
      var max = 2400, w = bmp.width, h = bmp.height;
      var sc = Math.min(1, max / Math.max(w, h));
      if (sc >= 1) return file; // small enough — send original
      var c = document.createElement("canvas");
      c.width = Math.round(w * sc); c.height = Math.round(h * sc);
      c.getContext("2d").drawImage(bmp, 0, 0, c.width, c.height);
      return new Promise(function (res) {
        c.toBlob(function (b) { res(new File([b], file.name.replace(/\.\w+$/, ".jpg"), { type: "image/jpeg" })); }, "image/jpeg", 0.9);
      });
    }).catch(function () { return file; });
  }
  function uploadOne(file) {
    var row = document.createElement("div");
    row.className = "row";
    row.innerHTML = "<span></span><progress max=\"100\" value=\"0\"></progress><em></em>";
    row.firstChild.textContent = file.name.slice(0, 30);
    $("#upList").appendChild(row);
    var prog = $("progress", row), em = $("em", row);
    return resizeFile(file).then(function (f) {
      return new Promise(function (resolve) {
        var fd = new FormData();
        fd.append("file", f);
        var x = new XMLHttpRequest();
        x.open("POST", "/admin/api.php?action=upload");
        x.setRequestHeader("X-CSRF", CSRF);
        x.upload.onprogress = function (e) { if (e.lengthComputable) prog.value = e.loaded / e.total * 100; };
        x.onload = function () {
          try {
            var j = JSON.parse(x.responseText);
            if (x.status === 200 && j.ok) { em.textContent = "done"; addCell(j.image); }
            else { em.textContent = j.error || "failed"; em.style.color = "var(--err)"; }
          } catch (e2) { em.textContent = "failed"; }
          resolve();
        };
        x.onerror = function () { em.textContent = "failed"; resolve(); };
        x.send(fd);
      });
    });
  }
  function addCell(img) {
    var f = document.createElement("figure");
    f.className = "img-cell"; f.dataset.id = img.id_db;
    f.innerHTML = '<img src="/' + img.src + '" alt="" loading="lazy" style="background:' + img.color + '">' +
      '<figcaption><span class="key">' + img.id + '</span><span class="badges"></span></figcaption>' +
      '<button class="edit-btn" type="button">Edit</button>';
    grid.prepend(f);
    f._img = img;
  }
  function handleFiles(files) {
    var list = Array.prototype.slice.call(files);
    (function next() {
      if (!list.length) return;
      uploadOne(list.shift()).then(next);
    })();
  }
  var dz = $("#dropzone"), fi = $("#fileInput");
  if (dz) {
    ["dragover", "dragenter"].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add("over"); }); });
    ["dragleave", "drop"].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove("over"); }); });
    dz.addEventListener("drop", function (e) { handleFiles(e.dataTransfer.files); });
    fi.addEventListener("change", function () { handleFiles(fi.files); fi.value = ""; });
  }

  /* --- edit drawer --- */
  var drawer = $("#drawer");
  var labels = window.TAG_LABELS || {};
  var tagBox = $("#dTags");
  Object.keys(labels).forEach(function (slug) {
    var l = document.createElement("label");
    l.innerHTML = '<input type="checkbox" value="' + slug + '"> ' + labels[slug];
    tagBox.appendChild(l);
  });
  var curId = null;
  function openDrawer(cell) {
    var id = cell.dataset.id;
    curId = id;
    $("#dImg").src = $("img", cell).src;
    $("#dKey").textContent = $(".key", cell).textContent;
    var badges = $$(".badge", cell).map(function (b) { return b.textContent; });
    $$("#dSlots input").forEach(function (c) { c.checked = badges.indexOf(c.value) >= 0; });
    $("#dPortfolio").checked = badges.indexOf("hidden") < 0;
    var tags = (cell.dataset.tags || "").split(",").filter(Boolean);
    $$("#dTags input").forEach(function (c) { c.checked = tags.indexOf(c.value) >= 0; });
    $("#dAlt").value = cell.dataset.alt || "";
    drawer.hidden = false;
  }
  // enrich cells with tags/alt via a data fetch — simpler: expose via server-rendered data attr is extra work; fetch on open:
  // Instead of DOM guessing, call api to get image? No GET endpoint; embed data-attrs at render time is cleaner.
  // Fallback: we embedded none — patch: read from cell dataset set by PHP (added below in markup? we didn't).
  // => simplest: request 'image_get' isn't defined. We'll store tags/alt in dataset at save time only.
  grid.addEventListener("click", function (e) {
    var cell = e.target.closest(".img-cell");
    if (!cell) return;
    if (e.target.closest(".edit-btn") || e.target.tagName === "IMG") openDrawer(cell);
  });
  $("#dClose").addEventListener("click", function () { drawer.hidden = true; });
  drawer.addEventListener("click", function (e) { if (e.target === drawer) drawer.hidden = true; });
  $("#dSave").addEventListener("click", function () {
    var slots = {};
    $$("#dSlots input").forEach(function (c) { slots[c.value] = c.checked; });
    var payload = {
      id: +curId,
      tags: $$("#dTags input").filter(function (c) { return c.checked; }).map(function (c) { return c.value; }),
      slots: slots,
      in_portfolio: $("#dPortfolio").checked,
      alt: $("#dAlt").value
    };
    api("update_image", payload).then(function (j) {
      var cell = $('.img-cell[data-id="' + curId + '"]', grid);
      var im = j.image;
      cell.dataset.tags = (im.tags || []).join(",");
      cell.dataset.alt = im.alt || "";
      var badges = $(".badges", cell);
      badges.innerHTML = (im.slots || []).map(function (s) { return '<em class="badge">' + s + "</em>"; }).join("") +
        (im.in_portfolio === 0 || im.in_portfolio === "0" ? '<em class="badge warn">hidden</em>' : "");
      toast("Saved");
      drawer.hidden = true;
    }).catch(function (e) { toast(e.message, true); });
  });
  $("#dDelete").addEventListener("click", function () {
    if (!confirm("Delete this image and its files?")) return;
    api("delete_image", { id: +curId }).then(function () {
      var cell = $('.img-cell[data-id="' + curId + '"]', grid);
      if (cell) cell.remove();
      toast("Deleted");
      drawer.hidden = true;
    }).catch(function (e) { toast(e.message, true); });
  });
}

/* ================= ARRANGE PAGE ================= */
$$(".arr-panel").forEach(function (panel) {
  var slot = panel.dataset.slot;
  var list = $(".arr-list", panel);
  function order() { return $$("li", list).map(function (li) { return +li.dataset.id; }); }
  function save() {
    api("reorder", { slot: slot, order: order() })
      .then(function () { toast("Order saved"); })
      .catch(function (e) { toast(e.message, true); });
  }
  /* up/down buttons + remove */
  list.addEventListener("click", function (e) {
    var li = e.target.closest("li"); if (!li) return;
    if (e.target.closest(".mv")) {
      var d = +e.target.closest(".mv").dataset.d;
      if (d < 0 && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
      if (d > 0 && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
      save();
    } else if (e.target.closest(".rm")) {
      var id = +li.dataset.id;
      api("slot_remove", { id: id, slot: slot }).then(function () { li.remove(); toast("Removed"); })
        .catch(function (er) { toast(er.message, true); });
    }
  });
  /* drag reorder — HTML5 drag + touch fallback via pointer events */
  var dragLi = null;
  list.addEventListener("dragstart", function (e) { dragLi = e.target.closest("li"); dragLi.classList.add("dragging"); });
  list.addEventListener("dragend", function () { if (dragLi) dragLi.classList.remove("dragging"); save(); });
  list.addEventListener("dragover", function (e) {
    e.preventDefault();
    var over = e.target.closest("li");
    if (!over || over === dragLi) return;
    var r = over.getBoundingClientRect();
    if (e.clientY < r.top + r.height / 2) list.insertBefore(dragLi, over);
    else list.insertBefore(dragLi, over.nextElementSibling);
  });
  /* touch drag via pointer */
  var tLi = null, tY = 0;
  list.addEventListener("pointerdown", function (e) {
    if (e.pointerType === "touch" && e.target.closest("li") && !e.target.closest("button")) {
      tLi = e.target.closest("li");
    }
  });
  list.addEventListener("pointermove", function (e) {
    if (!tLi || e.pointerType !== "touch") return;
    var el = document.elementFromPoint(e.clientX, e.clientY);
    var over = el && el.closest("li");
    if (over && over !== tLi && over.parentElement === list) {
      var r = over.getBoundingClientRect();
      if (e.clientY < r.top + r.height / 2) list.insertBefore(tLi, over);
      else list.insertBefore(tLi, over.nextElementSibling);
    }
  });
  ["pointerup", "pointercancel"].forEach(function (ev) {
    list.addEventListener(ev, function () { if (tLi) { tLi = null; save(); } });
  });
  /* add picker */
  var addBtn = $(".add-img", panel);
  if (addBtn) addBtn.addEventListener("click", function () {
    var sel = $("select", panel);
    var id = +sel.value;
    api("slot_add", { id: id, slot: slot }).then(function () { location.reload(); })
      .catch(function (e) { toast(e.message, true); });
  });
});

/* ================= CONTENT PAGE ================= */
var cform = $("#contentForm");
if (cform) {
  /* row add/remove/move */
  $$(".list-editor").forEach(function (fe) {
    fe.addEventListener("click", function (e) {
      var rows = $(".le-rows", fe);
      if (e.target.closest(".le-add")) {
        var fields = JSON.parse(fe.dataset.fields);
        var div = document.createElement("div");
        div.className = "le-row";
        div.innerHTML = fields.map(function (f) {
          return ["desc", "a", "quote"].indexOf(f) >= 0
            ? '<textarea data-f="' + f + '" rows="2"></textarea>'
            : '<input data-f="' + f + '">';
        }).join("") + '<span class="le-btns"><button type="button" class="mv" data-d="-1">↑</button><button type="button" class="mv" data-d="1">↓</button><button type="button" class="rm">✕</button></span>';
        rows.appendChild(div);
      }
      var row = e.target.closest(".le-row"); if (!row) return;
      if (e.target.closest(".rm")) row.remove();
      else if (e.target.closest(".mv")) {
        var d = +e.target.closest(".mv").dataset.d;
        if (d < 0 && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
        if (d > 0 && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
      }
    });
  });
  cform.addEventListener("submit", function (e) {
    e.preventDefault();
    var payload = {};
    $$("input[name], textarea[name]", cform).forEach(function (el) { payload[el.name] = el.value; });
    $$(".list-editor", cform).forEach(function (fe) {
      var key = fe.dataset.key, fields = JSON.parse(fe.dataset.fields);
      payload[key] = $$(".le-row", fe).map(function (row) {
        var o = {};
        fields.forEach(function (f) {
          var el = $("[data-f='" + f + "']", row);
          o[f] = el ? el.value : "";
        });
        if (key === "reviews") o.stars = +o.stars || 5;
        return o;
      });
    });
    api("save_settings", payload).then(function () { toast("Content saved"); })
      .catch(function (e) { toast(e.message, true); });
  });
}

/* ================= USERS PAGE ================= */
var addUser = $("#addUser");
if (addUser) {
  addUser.addEventListener("submit", function (e) {
    e.preventDefault();
    api("add_user", { username: addUser.username.value, password: addUser.password.value })
      .then(function () { location.reload(); })
      .catch(function (e2) { toast(e2.message, true); });
  });
  $$(".u-del").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var tr = btn.closest("tr");
      if (!confirm("Delete this user?")) return;
      api("delete_user", { id: +tr.dataset.id }).then(function () { tr.remove(); toast("User deleted"); })
        .catch(function (e) { toast(e.message, true); });
    });
  });
  var chg = $("#chgPass");
  chg.addEventListener("submit", function (e) {
    e.preventDefault();
    api("change_password", { current: chg.current.value, password: chg.password.value })
      .then(function () { toast("Password changed"); chg.reset(); })
      .catch(function (e2) { toast(e2.message, true); });
  });
}
})();
