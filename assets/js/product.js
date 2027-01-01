const find = selector => document.querySelector(selector);
// Keep the return link local even if browser storage has been modified.
try {
  const back = find('.product-page nav a[href="marketplace.php"]');
  const filters = sessionStorage.getItem("agrolink:market-filters");
  if (back && filters?.startsWith("?")) back.href = "marketplace.php?" + new URLSearchParams(filters);
} catch { /* The ordinary marketplace link still works. */ }
const reduced = matchMedia("(prefers-reduced-motion: reduce)");
const bar = find(".scroll-progress");
let frame;
function scheduleProgress() {
  if (frame) return;
  frame = requestAnimationFrame(() => {
    frame = null;
    const range = Math.max(1, document.documentElement.scrollHeight - innerHeight);
    bar.style.transform = "scaleX(" + Math.min(1, Math.max(0, scrollY / range)) + ")";
  });
}
addEventListener("scroll", scheduleProgress, { passive:true });
new ResizeObserver(scheduleProgress).observe(document.body);
scheduleProgress();

function fallback(img) {
  if (img.getAttribute("src") !== "assets/farm.jpg") img.src = "assets/farm.jpg";
}
for (const img of document.querySelectorAll(".product-page img")) {
  img.addEventListener("error", () => fallback(img), {once:true});
  if (img.hasAttribute("src") && img.complete && !img.naturalWidth) fallback(img);
}

const expand = find("#expand");
if (expand) {
  const dialog = find("#lightbox");
  expand.hidden = false;
  expand.onclick = () => {
    dialog.querySelector("img").src = find(".lot-photo img").src;
    dialog.showModal();
  };
  dialog.onclick = event => {
    if (event.target === dialog) dialog.close();
  };
  dialog.onclose = () => expand.focus({preventScroll:true});

  find(".lot-tools").hidden = false;
  const status = find("#copy-status");
  let timer;
  find("#copy-link").onclick = async () => {
    try {
      const url = new URL("product.php", location.href);
      url.searchParams.set("id", new URLSearchParams(location.search).get("id"));
      await navigator.clipboard.writeText(url.href);
      status.textContent = "Link copied";
    } catch {
      status.textContent = "Use Ctrl+C in address bar";
    }
    status.classList.add("visible");
    clearTimeout(timer);
    timer = setTimeout(() => status.classList.remove("visible"), 2200);
  };

  const save = find("#shortlist");
  if (save) {
    const label = () => save.textContent = save.ariaPressed === "true" ? "Saved (session)" : "Save listing";
    label();
    save.onclick = async () => {
      save.disabled = true;
      try {
        const {cartRequest} = await import("./cart.js");
        const result = await cartRequest(save.ariaPressed === "true" ? "unsave" : "save", save.value, "", save.dataset.token);
        save.ariaPressed = String(result.saved);
        label();
      } catch (error) { save.textContent = error.message; }
      finally { save.disabled = false; }
    };
  }
}

const form = find("#order-request");
if (form) {
  const input = form.elements.quantity;
  const total = form.querySelector("output");
  const format = new Intl.NumberFormat("en-US", {minimumFractionDigits:2, maximumFractionDigits:2});
  total.hidden = false;
  function calculate() {
    const value = input.valueAsNumber * Number(form.dataset.price);
    total.textContent = input.validity.valid ? "LKR " + format.format(value) : "Check quantity";
    if (!reduced.matches) total.classList.add("pulse");
  }
  total.onanimationend = () => total.classList.remove("pulse");
  input.oninput = calculate;
  calculate();
}

const lots = find(".related #lots");
if (lots && !reduced.matches && "IntersectionObserver" in window) {
  const observer = new IntersectionObserver(entries => {
    if (entries.some(entry => entry.isIntersecting)) {
      lots.classList.add("entered");
      observer.disconnect();
    }
  });
  observer.observe(lots);
}
