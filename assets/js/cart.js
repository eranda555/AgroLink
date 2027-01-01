const byId = id => document.getElementById(id);
const drawer = byId("mini-cart");
const price = new Intl.NumberFormat("en-US", {minimumFractionDigits:2, maximumFractionDigits:2});
export const money = amount => "LKR " + price.format(amount);
let pending = false;

export async function cartRequest(action, id, quantity, csrf = byId("cart-token").value) {
  if (pending) throw new Error("Please wait for the current update.");
  pending = true;
  try {
    const response = await fetch("api/get_products.php?view=cart", action ? {
      method:"POST", body:new URLSearchParams({action, id, quantity, csrf})
    } : {});
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || "Could not update cart.");
    if (drawer && data.items) render(data, action);
    return data;
  } finally { pending = false; }
}

function element(tag, text) {
  const node = document.createElement(tag);
  node.textContent = text;
  return node;
}

async function change(action, id, amount) {
  const message = byId("cart-message");
  message.textContent = "Updating…";
  try { await cartRequest(action, id, amount); }
  catch (error) { message.textContent = error.message; }
}

function render({items,total,savedIds}, action) {
  const count = byId("cart-count");
  count.textContent = items.length;
  if (action === "add" && !matchMedia("(prefers-reduced-motion:reduce)").matches) {
    count.animate([{transform:"scale(1)"},{transform:"scale(1.25)"},{transform:"scale(1)"}], 280);
  }
  byId("cart-message").textContent = items.length ? "" : "Your cart is empty.";
  const list = byId("cart-items");
  list.replaceChildren();
  let first;
  for (const item of items) {
    const id = item.product_id;
    const row = element("section", "");
    const remove = element("button", "Remove");
    remove.onclick = () => change("remove", id);
    if (item.unavailable) {
      row.append(element("p","Listing no longer available"),remove);
      list.append(row);
      continue;
    }
    const image = document.createElement("img");
    image.alt = "";
    image.src = item.image_path;
    image.onerror = () => { image.onerror = null; image.src = "assets/farm.jpg"; };
    const link = element("a", item.name);
    link.href = "product.php?id=" + id + "&from_cart=1#order-request";
    const controls = element("div","");
    controls.className = "stepper";
    const minus = element("button","−");
    const plus = element("button","+");
    minus.setAttribute("aria-label","Decrease " + item.name);
    plus.setAttribute("aria-label","Increase " + item.name);
    const qty = document.createElement("input");
    Object.assign(qty,{type:"number",min:"1",max:item.quantity,step:"0.001",value:Number(item.amount),required:true});
    qty.setAttribute("aria-label",item.name + " quantity in " + item.unit);
    const valid = qty.validity.valid;
    minus.disabled = Number(item.amount) <= 1 || item.quantity < 1;
    plus.disabled = Number(item.amount) >= Number(item.quantity);
    function update(value) {
      qty.value = value;
      if (qty.reportValidity()) change("set",id,qty.value);
    }
    minus.onclick = () => update(Math.max(1,Math.min(item.quantity,(Number(item.amount)-1).toFixed(3))));
    plus.onclick = () => update(Math.min(item.quantity,(Number(item.amount)+1).toFixed(3)));
    qty.onchange = () => update(qty.value);
    controls.append(minus,qty,plus,element("span",item.unit));
    row.append(image,link,element("p",item.farm + " · " + money(item.price) + "/" + item.unit),controls);
    if (valid) {
      first ||= link.href;
      row.append(element("strong",money(item.subtotal)));
    } else row.append(element("p","Stock changed. Adjust or remove this item."));
    row.append(remove);
    list.append(row);
  }
  byId("cart-summary").hidden = !items.length;
  byId("cart-total").textContent = items.some(i => i.unavailable || Number(i.amount)>Number(i.quantity))
    ? "Resolve unavailable quantities to see the total." : "Total " + money(total);
  byId("cart-review").hidden = !first;
  if (first) byId("cart-review").href = first;
  document.dispatchEvent(new CustomEvent("cart-updated",{detail:{items,savedIds}}));
}

if (drawer) {
  const cart = bootstrap.Offcanvas.getOrCreateInstance(drawer);
  byId("cart-open").onclick = () => cart.show();
  drawer.addEventListener("show.bs.offcanvas", () => {
    byId("cart-summary").hidden = true;
    byId("cart-items").replaceChildren();
    change();
  });
  drawer.addEventListener("hidden.bs.offcanvas", () => byId("cart-open").focus({preventScroll:true}));
  byId("cart-clear").onclick = () => change("clear");
  window.addEventListener("pageshow", event => { if (event.persisted) change(); });
}

const cartPage = document.querySelector(".cart-page");
if (cartPage) {
  const count = byId("cart-count");
  const summary = byId("cart-feedback");
  const checkout = byId("checkout-link");
  const rows = () => [...cartPage.querySelectorAll(".cart-line")];

  function validate(input) {
    const note = input.closest(".cart-line").querySelector(".feedback");
    const max = Number(input.max);
    const value = input.valueAsNumber;
    input.previousElementSibling.disabled = value <= 1 || max < 1;
    input.nextElementSibling.disabled = value >= max || max < 1;
    note.classList.toggle("warning", !input.validity.valid);
    note.textContent = input.validity.valid ? "" : max < 1 ? "Not enough stock. Remove this listing." :
      "Enter a quantity from 1 to " + max + " with up to three decimal places.";
    return input.validity.valid;
  }

  function refresh({items, total, ready, amounts}) {
    count.textContent = items.length;
    count.classList.remove("pulse");
    requestAnimationFrame(() => count.classList.add("pulse"));
    if (!items.length) {
      byId("cart-body").hidden = true;
      byId("cart-empty").hidden = false;
      byId("cart-empty").querySelector("a").focus();
      return;
    }
    for (const row of rows()) {
      if (!items.some(item => row.id === "lot-" + item.product_id)) {
        const farm = row.closest(".cart-farm");
        row.remove();
        if (!farm.querySelector(".cart-line")) farm.remove();
      }
    }
    for (const item of items) {
      const row = byId("lot-" + item.product_id);
      // Reload the grouped markup only when another tab or a withdrawal changed the listing set.
      if (!row || !!item.unavailable !== !row.querySelector(".rate")) {
        location.reload();
        return;
      }
      if (item.unavailable) continue;
      const input = row.querySelector("input");
      input.max = Number(item.quantity);
      input.value = Number(item.amount);
      row.querySelector(".rate").textContent = money(item.price) + "/" + item.unit;
      row.querySelector(".available").textContent = Number(item.quantity) + " " + item.unit + " available";
      row.querySelector(".line-price strong").textContent = validate(input) ? money(item.subtotal) : "—";
    }
    byId("farm-name").textContent = new Set(items.map(i => i.farm_id)).size > 1 ?
      "Multiple farms" : items[0].farm || "Unavailable";
    byId("item-count").textContent = items.length + " · " + amounts;
    cartPage.querySelectorAll(".sum").forEach(el => el.textContent = ready ? money(total) : "—");
    byId("resolve-cart").hidden = ready;
    checkout.hidden = !ready;
  }

  async function edit(row, action) {
    if (pending) return;
    const note = row.querySelector(".feedback");
    const id = row.querySelector(".remove").value;
    const input = row.querySelector("input");
    if (action === "set" && !validate(input)) return;
    summary.textContent = "";
    note.textContent = "Updating…";
    cartPage.setAttribute("aria-busy","true");
    try {
      const data = await cartRequest(action, id, input?.value || "");
      refresh(data);
      if (action === "remove") {
        if (!data.items.length) summary.textContent = "Listing removed from your cart.";
        if (data.items.length) {
          const next = cartPage.querySelector(".feedback");
          if (!next.textContent) next.textContent = "Listing removed from your cart.";
          cartPage.querySelector(".remove").focus({preventScroll:true});
        }
      } else {
        note.textContent = "Quantity updated.";
      }
    } catch (error) {
      try { refresh(await cartRequest()); } catch { /* Retain the original error. */ }
      note.classList.add("warning");
      note.textContent = error.message;
    } finally {
      cartPage.removeAttribute("aria-busy");
    }
  }

  for (const row of rows()) {
    const remove = row.querySelector(".remove");
    if (remove) remove.onclick = () => edit(row,"remove");
    const form = row.querySelector("form");
    if (!form) continue;
    const input = form.elements.quantity;
    input.oninput = () => validate(input);
    for (const button of form.querySelectorAll(".stepper button")) {
      button.onclick = () => {
        const shift = button === input.previousElementSibling ? -1 : 1;
        input.value = Math.max(1, Math.min(Number(input.max), ((Number(input.value) || 0) + shift).toFixed(3)));
        validate(input);
      };
    }
    validate(input);
    form.onsubmit = event => {
      event.preventDefault();
      edit(row,"set");
    };
  }
  window.addEventListener("pageshow", event => { if (event.persisted) location.reload(); });
}
