import {cartRequest, money} from "./cart.js";
const HOVER_DELAY_MS = 350;
const LEAVE_CLOSE_DELAY_MS = 220;
const REOPEN_COOLDOWN_MS = 400;

const find = selector => document.querySelector(selector);
const form = find("#marketplace-catalog");
const fields = form.elements;
const grid = find("#lots");
const pages = find("#pages");
const chips = find("#chips");
const failure = find("#failure");
const note = find("#filter-note");
const reduced = matchMedia("(prefers-reduced-motion: reduce)");
const drawer = find("#facets");
const toolbar = find(".catalog-tools");
const progress = find(".scroll-progress");
let request, debounce, retryPage = 1, frame;
if (window.bootstrap?.Collapse) form.classList.add("enhanced");
drawer.addEventListener("shown.bs.collapse", () => {
  form.scrollIntoView({behavior:reduced.matches ? "instant" : "smooth"});
});

function schedule() {
  if (frame) return;
  frame = requestAnimationFrame(() => {
    frame = null;
    const pinned = form.getBoundingClientRect().top <= 34;
    const max = document.documentElement.scrollHeight - innerHeight;
    toolbar.classList.toggle("pinned", pinned);
    progress.style.transform = "scaleX(" + Math.min(1, scrollY / Math.max(1, max)) + ")";
  });
}
addEventListener("scroll", schedule, { passive:true });
new ResizeObserver(schedule).observe(document.body);
schedule();

function node(tag, text) {
  const el = document.createElement(tag);
  el.textContent = text;
  return el;
}

// Keep the native controls as the form's source of truth.
const dropdowns = new Map();
let openMenu;

export function syncSelectUI(selectEl) {
  dropdowns.get(selectEl)?.sync();
}

function selectIcon(path) {
  const svg = document.createElementNS("http://www.w3.org/2000/svg", "svg");
  const stroke = document.createElementNS(svg.namespaceURI, "path");
  svg.setAttribute("viewBox", "0 0 20 20");
  svg.setAttribute("aria-hidden", "true");
  stroke.setAttribute("d", path);
  svg.append(stroke);
  return svg;
}

function enhanceSelect(selectEl) {
  const label = selectEl.closest("label");
  const name = label.firstChild.textContent.trim();
  const wrapper = node("span", "");
  wrapper.className = "market-select";
  label.before(wrapper);
  wrapper.append(label);
  const trigger = node("button", "");
  const text = node("span", "");
  const menu = node("div", "");
  trigger.id = selectEl.id + "-trigger";
  trigger.type = "button";
  trigger.className = "market-trigger";
  trigger.setAttribute("role", "combobox");
  trigger.setAttribute("aria-haspopup", "listbox");
  trigger.setAttribute("aria-expanded", "false");
  trigger.append(text, selectIcon("M5 8l5 5 5-5"));
  label.htmlFor = trigger.id;
  selectEl.replaceWith(trigger);
  wrapper.append(selectEl);
  selectEl.tabIndex = -1;
  selectEl.setAttribute("aria-hidden", "true");

  // Render outside both sticky scroll containers to avoid clipping.
  menu.id = selectEl.id + "-list";
  menu.className = "market-options";
  menu.setAttribute("role", "listbox");
  menu.setAttribute("aria-label", name);
  menu.hidden = true;
  document.body.append(menu);
  trigger.setAttribute("aria-controls", menu.id);
  let active;
  const rows = Array.from(selectEl.options, (option, index) => {
    const row = node("div", option.label);
    row.id = menu.id + "-" + index;
    row.setAttribute("role", "option");
    row.append(selectIcon("M4 10l4 4 8-8"));
    row.onclick = () => choose(index);
    menu.append(row);
    return row;
  });

  function sync() {
    text.textContent = selectEl.selectedOptions[0]?.label || "";
    trigger.setAttribute("aria-label", name + ", " + text.textContent);
    rows.forEach((row, index) => row.setAttribute("aria-selected", String(index === selectEl.selectedIndex)));
    if (!menu.hidden) highlight(selectEl.selectedIndex);
  }
  function highlight(index) {
    rows[active]?.classList.remove("active");
    active = Math.max(0, Math.min(index, rows.length - 1));
    const row = rows[active];
    row.classList.add("active");
    trigger.setAttribute("aria-activedescendant", row.id);
    row.scrollIntoView({block:"nearest", behavior:"instant"});
  }
  function position() {
    const box = trigger.getBoundingClientRect();
    const width = document.documentElement.clientWidth;
    const below = innerHeight - box.bottom - 14;
    const above = box.top - 14;
    const flip = below < Math.min(menu.scrollHeight + 2, 240) && above > below;
    menu.style.minWidth = box.width + "px";
    menu.style.maxHeight = Math.max(0, Math.min(240, flip ? above : below)) + "px";
    const left = selectEl.name === "sort" ? box.right - menu.offsetWidth : box.left;
    menu.style.left = Math.max(8, Math.min(left, width - menu.offsetWidth - 8)) + "px";
    menu.style.top = (flip ? box.top - menu.offsetHeight - 6 : box.bottom + 6) + "px";
  }
  function close(restore = true) {
    if (menu.hidden) return;
    menu.hidden = true;
    trigger.setAttribute("aria-expanded", "false");
    trigger.removeAttribute("aria-activedescendant");
    openMenu = null;
    if (restore) trigger.focus({preventScroll:true});
  }
  function open() {
    openMenu?.close(false);
    openMenu = {close, menu, wrapper};
    trigger.focus({preventScroll:true});
    trigger.setAttribute("aria-expanded", "true");
    menu.hidden = false;
    position();
    highlight(selectEl.selectedIndex);
  }
  function choose(index) {
    selectEl.selectedIndex = index;
    close();
    selectEl.dispatchEvent(new Event("change", {bubbles:true}));
  }
  trigger.onclick = () => menu.hidden ? open() : close();
  trigger.onkeydown = event => {
    const key = event.key;
    if (key === "Tab") return close(false);
    if (!["Escape","Enter"," ","ArrowDown","ArrowUp","Home","End"].includes(key)) return;
    if (key === "Escape" && menu.hidden) return;
    event.preventDefault();
    if (key === "Escape") return close();
    if (menu.hidden) return open();
    if (key === "Enter" || key === " ") return choose(active);
    if (key === "Home" || key === "End") return highlight(key === "Home" ? 0 : rows.length - 1);
    highlight(active + (key === "ArrowDown" ? 1 : -1));
  };
  dropdowns.set(selectEl, {sync});
  sync();
}

for (const control of form.querySelectorAll("#sort-select, #district-filter")) enhanceSelect(control);
function syncDropdowns() {
  dropdowns.forEach((_, control) => syncSelectUI(control));
}
window.addEventListener("pageshow", syncDropdowns);
document.addEventListener("pointerdown", event => {
  if (openMenu && !openMenu.menu.contains(event.target) && !openMenu.wrapper.contains(event.target)) {
    openMenu.close();
  }
});
window.addEventListener("resize", () => openMenu?.close(false));
window.addEventListener("scroll", event => {
  if (openMenu && event.target !== openMenu.menu) openMenu.close(false);
}, true);

function updateChips() {
  syncDropdowns();
  const active = new Map();
  const { q, district, min_price: low, max_price: high, availability } = fields;
  find("#erase").hidden = !q.value;
  if (q.value.trim()) active.set("Search: " + q.value.trim(), () => q.value = "");
  if (district.value) active.set("District: " + district.value, () => district.value = "");
  for (const box of form.querySelectorAll("input[type=checkbox]:checked")) {
    active.set("Category: " + box.value, () => box.checked = false);
  }
  if (low.value || high.value) {
    const price = high.value ? (low.value || "0") + "–" + high.value : low.value + "+";
    active.set("LKR " + price, () => low.value = high.value = "");
  }
  if (availability.value === "80") active.set("80 kg+", () => availability.value = "all");
  find("#filter-toggle").textContent = "Filters (" + active.size + ")";
  // Retain unchanged chips so keyboard focus and entrances survive other changes.
  const previous = new Map([...chips.children].map(el => [el.dataset.label, el]));
  const buttons = [];
  if (active.size) active.set("Clear all", clearAll);
  for (const [label, remove] of active) {
    const clear = label === "Clear all";
    const button = previous.get(label) || node("button", label + (clear ? "" : "  ×"));
    button.type = "button";
    button.dataset.label = label;
    if (clear) button.dataset.clear = "";
    else {
      button.setAttribute("aria-label", "Remove " + label);
      button.onclick = () => {
        remove();
        if (reduced.matches) load();
        else button.animate([{opacity:1},{opacity:0,transform:"scale(.88)"}], 140).finished.then(() => load());
        fields.q.focus({preventScroll:true});
      };
    }
    buttons.push(button);
  }
  chips.replaceChildren(...buttons);
}
updateChips();

function clearAll() {
  fields.q.value = fields.district.value = fields.min_price.value = fields.max_price.value = "";
  fields.sort.value = "featured";
  fields.availability.value = "all";
  for (const box of form.querySelectorAll("input[type=checkbox]")) box.checked = false;
  load();
  fields.q.focus({preventScroll:true});
}

function card(item) {
  const el = find("#listing").content.firstElementChild.cloneNode(true);
  el.querySelector("img").src = item.image_path;
  el.querySelector("h3").textContent = item.name;
  const price = Number(item.price).toLocaleString("en-US", { minimumFractionDigits:2, maximumFractionDigits:2 });
  el.querySelector("b").textContent = "LKR " + price + "/" + item.unit;
  el.querySelector(".origin").textContent = item.farm + " • " + item.district;
  el.querySelector(".stock").textContent = Number(item.quantity) + " " + item.unit + " available";
  const link = el.querySelector(".details");
  link.href = "product.php?id=" + item.product_id;
  link.setAttribute("aria-label", "View product " + item.name);
  setNotes(el, item);
  return el;
}

function render(data, params) {
  const { items, page, totalPages, total, pageSize } = data;
  const start = (page - 1) * pageSize + 1;
  find("#count").textContent = total ? "Showing " + start + "–" + (start + items.length - 1) +
    " of " + total + (total === 1 ? " listing" : " listings") : "0 listings";
  grid.replaceChildren(...items.map(card));
  find("#no-lots").hidden = total !== 0;
  pages.hidden = !total;
  pages.replaceChildren();
  function link(n, label) {
    if (n < 1 || n > totalPages) {
      const disabled = node("span", label);
      disabled.setAttribute("aria-disabled","true");
      pages.append(disabled);
      return;
    }
    const url = new URLSearchParams(params);
    url.set("page", n);
    const a = node("a", label);
    a.href = "?" + url;
    a.dataset.page = n;
    if (n === page) a.setAttribute("aria-current","page");
    pages.append(a);
  }
  link(page - 1, "Previous");
  for (let i = Math.max(1,page-2); i <= Math.min(page+2,totalPages); i++) link(i, i);
  link(page + 1, "Next");
  pages.append(node("small","Page " + page + " of " + totalPages));
  params.set("page", page);
  history.replaceState(null, "", "?" + params + location.hash);
  rememberFilters();
  schedule();
}

// Explicit URLs always win, including district links and browser Back.
function rememberFilters() {
  try { sessionStorage.setItem("agrolink:market-filters", location.search); } catch {}
}
rememberFilters();

function busy(value) {
  grid.classList.toggle("busy", value);
  if (!value) grid.classList.remove("skeleton");
  grid.inert = value;
  grid.setAttribute("aria-busy", String(value));
}

function load(page = 1, delay = 0) {
  closeQuick();
  clearTimeout(debounce);
  request?.abort();
  busy(false);
  failure.hidden = true;
  const { min_price:low, max_price:high } = fields;
  for (const input of [low,high]) if (input.valueAsNumber < 0) input.value = "";
  updateChips();
  note.textContent = low.valueAsNumber > high.valueAsNumber ? "Minimum price must not exceed maximum price." : "";
  if (low.validity.stepMismatch || high.validity.stepMismatch) note.textContent = "Use up to two decimal places.";
  if (note.textContent) return;
  const params = new URLSearchParams(new FormData(form));
  params.set("page", page);
  debounce = setTimeout(() => fetchPage(params), delay);
}

async function fetchPage(params) {
  closeQuick();
  const controller = new AbortController();
  request = controller;
  busy(true);
  const skeleton = setTimeout(() => grid.classList.add("skeleton"), 120);
  const timeout = setTimeout(() => controller.abort("timeout"), 12000);
  const fade = new Promise(resolve => setTimeout(resolve, reduced.matches ? 0 : 140));
  try {
    const response = await fetch("api/get_products.php?" + params, {signal:controller.signal});
    const data = await response.json();
    clearTimeout(skeleton);
    if (!response.ok) throw new Error(data.error);
    await fade;
    if (!controller.signal.aborted) render(data, params);
  } catch (error) {
    if (controller.signal.aborted && controller.signal.reason !== "timeout") return;
    retryPage = Number(params.get("page"));
    failure.hidden = false;
    failure.querySelector("span").textContent = "Listings could not be updated. Please try again.";
  } finally {
    clearTimeout(timeout);
    clearTimeout(skeleton);
    if (request === controller) busy(false);
  }
}

form.addEventListener("input", e => {
  if (e.target.matches("input[type=number],input[name=q]")) load(1,220);
});
form.addEventListener("change", e => {
  if (e.target.matches("select,[type=radio],[type=checkbox]")) load();
});
form.addEventListener("submit", e => {
  e.preventDefault();
  load();
  if (!note.textContent && drawer.classList.contains("show")) {
    window.bootstrap?.Collapse.getInstance(drawer)?.hide();
    find("#filter-toggle").focus({preventScroll:true});
    form.scrollIntoView({behavior:reduced.matches ? "instant" : "smooth"});
  }
});
form.addEventListener("click", e => {
  if (e.target.closest("[data-clear]")) {
    e.preventDefault();
    clearAll();
  }
});
find("#erase").onclick = () => { fields.q.value = ""; fields.q.focus(); load(); };
failure.querySelector("button").onclick = () => load(retryPage);
pages.onclick = event => {
  const link = event.target.closest("[data-page]");
  if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
  event.preventDefault();
  load(Number(link.dataset.page));
  form.scrollIntoView({behavior:reduced.matches ? "instant" : "smooth"});
};

// Both initial and filtered cards use the same public data. No additional fetch.
const products = new WeakMap();
let quantities = JSON.parse(grid.dataset.cart || "{}");
let bookmarks = JSON.parse(grid.dataset.saved || "{}");

function badge(product) {
  const item = products.get(product);
  const id = item.product_id;
  const match = !quantities[id] && Number(item.matches_request);
  const label = Number(item.own_listing) ? "Your listing" : quantities[id] ? "In cart" :
    match ? "Matches request" : bookmarks[id] ? "Saved" : "";
  let flag = product.querySelector(".listing-flag");
  if (!label) return flag?.remove();
  if (!flag) {
    flag = node("span","");
    product.querySelector(".stock").after(flag);
  }
  flag.className = match ? "listing-flag match" : "listing-flag";
  flag.textContent = label;
}
document.addEventListener("cart-updated", event => {
  bookmarks = Object.fromEntries(event.detail.savedIds.map(id => [id,true]));
  quantities = Object.fromEntries(event.detail.items.map(item => [item.product_id, Number(item.amount)]));
  grid.querySelectorAll(".product").forEach(badge);
});

function setNotes(product, item) {
  products.set(product,item);
  badge(product);
  product.dataset.category = item.category || "";
  product.dataset.note = item.description || "";
}
const notes = JSON.parse(grid.dataset.notes);
grid.querySelectorAll(".product").forEach((product, i) => setNotes(product, notes[i]));
const quick = find("#quick");
const save = find("#save");
const hoverDevice = matchMedia("(min-width: 992px) and (hover: hover) and (pointer: fine)");
let pending, blocked, openTimer, leaveTimer;
let enteredModal = false;
let cooldownUntil = 0;
let mouseX = 0, mouseY = 0;

const qty = find("#buy-qty");
const add = find("#add-cart");
const feedback = find("#buy-feedback");
let selected;
function updateTotal() {
  const valid = qty.validity.valid && Number(qty.max) >= 1;
  add.disabled = !valid || add.hasAttribute("aria-busy");
  find("#subtotal").textContent = valid ? money(qty.valueAsNumber * Number(selected.price)) :
    Number(qty.max) < 1 ? "No more stock available" : "Check quantity";
  qty.previousElementSibling.disabled = qty.valueAsNumber <= 1;
  qty.nextElementSibling.disabled = qty.valueAsNumber >= Number(qty.max);
}
function prepareBuyer(item) {
  selected = item;
  qty.max = Math.max(0,Number(item.quantity)-Number(quantities[item.product_id] || 0)).toFixed(3);
  qty.value = 1;
  qty.disabled = Number(qty.max) < 1;
  find("#buy-unit").textContent = "(" + item.unit + ")";
  save.setAttribute("aria-pressed",String(!!bookmarks[item.product_id]));
  save.textContent = bookmarks[item.product_id] ? "Saved (session)" : "Save listing";
  updateTotal();
}
if (qty) {
  qty.oninput = updateTotal;
  for (const button of find("#purchase").querySelectorAll("button")) {
    button.onclick = () => {
      const delta = button === qty.previousElementSibling ? -1 : 1;
      qty.value = Math.min(Number(qty.max),Math.max(1,(Number(qty.value)+delta).toFixed(3)));
      updateTotal();
    };
  }
  find("#review-cart").onclick = () => { closeQuick(); find("#cart-open").click(); };
  async function mutate(button, action) {
    const item = selected;
    button.setAttribute("aria-busy","true");
    button.disabled = true;
    feedback.classList.remove("error");
    try {
      const result = await cartRequest(action,item.product_id,qty.value);
      if (action !== "add") {
        bookmarks[item.product_id] = result.saved;
        grid.querySelectorAll(".product").forEach(badge);
      }
      if (selected !== item) return;
      if (action === "add") prepareBuyer(item);
      else {
        save.setAttribute("aria-pressed",String(result.saved));
        save.textContent = result.saved ? "Saved (session)" : "Save listing";
      }
      feedback.textContent = action === "add" ? "Added to cart." : result.saved ? "Saved until you log out." : "Listing removed from saved items.";
    } catch (error) {
      if (selected !== item) return;
      feedback.classList.add("error");
      feedback.textContent = error.message;
    } finally {
      button.removeAttribute("aria-busy");
      button.disabled = false;
      updateTotal();
    }
  }
  add.onclick = () => { if (qty.reportValidity()) mutate(add,"add"); };
  save.onclick = () => mutate(save,bookmarks[selected.product_id] ? "unsave" : "save");
}

function openQuick(product) {
  pending = null;
  if (!hoverDevice.matches || !product.isConnected || grid.inert || quick.open || find(".offcanvas.show")) return;
  const link = product.querySelector(".details");
  quick.querySelector(".full-details").href = link.href;
  quick.querySelector(".quick-category").textContent = product.dataset.category;
  quick.querySelector("img").src = product.querySelector("img").src;
  find("#quick-title").textContent = product.querySelector("h3").textContent;
  for (const selector of ["b",".origin",".stock"]) {
    quick.querySelector(selector).textContent = product.querySelector(selector).textContent;
  }
  quick.querySelector(".note").textContent = product.dataset.note || "Confirm harvest timing with the farm before ordering.";
  for (const anchor of quick.querySelectorAll(".login-next")) {
    anchor.href = "login.php?next=" + encodeURIComponent(link.getAttribute("href"));
  }
  if (qty) {
    feedback.textContent = "";
    prepareBuyer(products.get(product));
  }
  enteredModal = false;
  quick.showModal();
  quick.scrollTop = 0;
}

function cancelIntent() {
  clearTimeout(openTimer);
  pending = null;
}
function closeQuick() {
  cancelIntent();
  clearTimeout(leaveTimer);
  if (quick.open) quick.close();
}

// Delegate to #lots so AJAX replacements work without binding new handlers.
// Pointer movement avoids triggering when a layout change uncovers a card.
grid.addEventListener("pointermove", event => {
  if (!hoverDevice.matches || event.pointerType !== "mouse" || event.buttons || grid.inert || quick.open || find(".offcanvas.show")) return;
  mouseX = event.clientX;
  mouseY = event.clientY;
  const product = event.target.closest(".product");
  if (product === blocked || product === pending) return;
  blocked = null;
  cancelIntent();
  if (!product) return;
  pending = product;
  const delay = Math.max(HOVER_DELAY_MS, cooldownUntil - performance.now());
  openTimer = setTimeout(() => openQuick(product), delay);
});
grid.addEventListener("pointerout", event => {
  const product = event.target.closest(".product");
  if (!product || product.contains(event.relatedTarget)) return;
  if (product === blocked) blocked = null;
  if (product === pending) cancelIntent();
});
grid.addEventListener("pointerdown", cancelIntent);
grid.addEventListener("click", cancelIntent);
window.addEventListener("scroll", cancelIntent, {passive:true});
window.addEventListener("blur", cancelIntent);
window.addEventListener("pagehide", closeQuick);
hoverDevice.addEventListener("change", closeQuick);
document.addEventListener("keydown", cancelIntent);

// A native dialog receives backdrop events too. Only arm the leave timer
// after the pointer has actually been inside the visible panel.
function insideModal(event) {
  const r = quick.getBoundingClientRect();
  return event.clientX >= r.left && event.clientX <= r.right &&
    event.clientY >= r.top && event.clientY <= r.bottom;
}
quick.addEventListener("pointermove", event => {
  if (event.pointerType !== "mouse") return;
  mouseX = event.clientX;
  mouseY = event.clientY;
  if (insideModal(event)) {
    enteredModal = true;
    clearTimeout(leaveTimer);
  } else if (enteredModal) {
    enteredModal = false;
    leaveTimer = setTimeout(closeQuick, LEAVE_CLOSE_DELAY_MS);
  }
});
quick.addEventListener("click", event => {
  mouseX = event.clientX;
  mouseY = event.clientY;
  if (event.target === quick && !insideModal(event)) closeQuick();
});
quick.addEventListener("close", () => {
  clearTimeout(leaveTimer);
  cancelIntent();
  cooldownUntil = performance.now() + REOPEN_COOLDOWN_MS;
  // Ignore the card uncovered by Escape, backdrop click or the close button
  // until the pointer genuinely leaves that card.
  blocked = document.elementFromPoint(mouseX, mouseY)?.closest("#lots .product");
});
function fallback(img) {
  if (img instanceof HTMLImageElement && img.getAttribute("src") !== "assets/farm.jpg") img.src = "assets/farm.jpg";
}
find("#main").addEventListener("error", event => fallback(event.target), true);
grid.querySelectorAll("img").forEach(img => { if (img.complete && !img.naturalWidth) fallback(img); });
