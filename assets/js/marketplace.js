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

function updateChips() {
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
  const button = el.querySelector(".details");
  button.dataset.id = item.product_id;
  button.dataset.note = item.description || "";
  button.setAttribute("aria-label", "View product " + item.name);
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
  schedule();
}

function busy(value) {
  grid.classList.toggle("busy", value);
  if (!value) grid.classList.remove("skeleton");
  grid.inert = value;
  grid.setAttribute("aria-busy", String(value));
}

function load(page = 1, delay = 0) {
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
  if (e.target.matches("input[type=number],input[name=q]")) load(1,250);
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

// Native dialog provides focus containment and Escape handling.
const quick = find("#quick");
const save = find("#save");
let trigger, key;
function saved(value) {
  save.textContent = value ? "Saved ✓" : "Save listing";
  save.setAttribute("aria-pressed", String(value));
}
grid.onclick = event => {
  const button = event.target.closest(".details");
  if (!button) return;
  trigger = button;
  const product = button.closest(".product");
  quick.querySelector("img").src = product.querySelector("img").src;
  find("#quick-title").textContent = product.querySelector("h3").textContent;
  for (const selector of ["b",".origin",".stock"]) {
    quick.querySelector(selector).textContent = product.querySelector(selector).textContent;
  }
  quick.querySelector(".note").textContent = button.dataset.note || "Confirm harvest timing with the farm before ordering.";
  key = "agrolink:listing:" + save.dataset.user + ":" + button.dataset.id;
  try { saved(sessionStorage.getItem(key) === "1"); } catch { save.hidden = true; }
  quick.showModal();
};
save.onclick = () => {
  const add = save.getAttribute("aria-pressed") !== "true";
  try {
    if (add) sessionStorage.setItem(key,"1");
    else sessionStorage.removeItem(key);
    saved(add);
  } catch { save.textContent = "Storage unavailable"; }
};
quick.onclick = event => {
  if (event.target !== quick) return;
  const r = quick.getBoundingClientRect();
  if (event.clientX < r.left || event.clientX > r.right || event.clientY < r.top || event.clientY > r.bottom) quick.close();
};
quick.onclose = () => (trigger.isConnected ? trigger : fields.q).focus({preventScroll:true});
function fallback(img) {
  if (img instanceof HTMLImageElement && img.getAttribute("src") !== "assets/farm.jpg") img.src = "assets/farm.jpg";
}
find("#main").addEventListener("error", event => fallback(event.target), true);
grid.querySelectorAll("img").forEach(img => { if (img.complete && !img.naturalWidth) fallback(img); });
