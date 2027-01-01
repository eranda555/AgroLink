import {money} from "./cart.js";

const form = document.getElementById("checkout-form");
const button = document.getElementById("place-order");
const alertBox = document.getElementById("checkout-alert");
const status = document.getElementById("checkout-status");
const accept = form.elements.acknowledge;
const back = document.querySelectorAll('a[href="cart.php"]');
let blocked = button.disabled;
let sending = false;

function updateControls() {
  button.disabled = sending || blocked || (accept.required && !accept.checked);
  button.textContent = sending ? "Placing order…" : "Place order";
  button.setAttribute("aria-busy", String(sending));
  for (const link of back) link.inert = sending;
  form.classList.toggle("needs-edit", blocked);
}
accept.onchange = updateControls;
updateControls();

function showError(message) {
  alertBox.textContent = message;
  alertBox.hidden = false;
  alertBox.focus();
}

function reviewAgain(data) {
  for (const line of data.items) {
    const row = document.getElementById("line-" + line.product_id);
    row.querySelector(".rate").textContent = money(line.unit_price) + "/" + line.unit;
    row.querySelector(".line-total").textContent = money(line.line_total);
    const stock = row.querySelector(".state");
    stock.textContent = Number(line.available_kg) + " " + line.unit + " available";
    stock.classList.toggle("short", line.short);
  }
  for (const sum of form.querySelectorAll(".sum")) sum.textContent = money(data.total);
  form.elements.token.value = data.token;
  blocked = data.blocked;
  accept.checked = false;
  accept.required = !blocked;
  document.getElementById("accept-price").hidden = blocked;
  showError(data.error + (blocked ? "" : " Please review the new total and confirm below."));
}

form.addEventListener("submit", async event => {
  event.preventDefault();
  if (button.disabled || sending) return;
  sending = true;
  updateControls();
  alertBox.hidden = true;
  try {
    const response = await fetch(form.action, {method:"POST", body:new FormData(form)});
    const data = await response.json();
    if (response.ok && data.success) {
      document.getElementById("cart-count").textContent = "0";
      status.textContent = "Order placed. Opening order details…";
      button.textContent = "Order placed";
      button.setAttribute("aria-busy","false");
      setTimeout(() => location.replace(data.redirect_url), 650);
      return;
    }
    if (response.status === 409 && data.action === "re_review") reviewAgain(data);
    else {
      blocked = response.status !== 422;
      showError(data.error || "Check your orders before trying again.");
    }
  } catch {
    blocked = true;
    showError("We could not confirm the result. Check My Orders before trying again.");
  }
  sending = false;
  updateControls();
});
