const find = selector => document.querySelector(selector);
const key = "agrolink:order-history";
const reduced = matchMedia("(prefers-reduced-motion: reduce)");
function savedState() {
  try { return JSON.parse(sessionStorage.getItem(key)); } catch { return null; }
}
function query(status, page) {
  return "?" + new URLSearchParams({status, page});
}
const back = find("#orders-back");
if (back) {
  const state = savedState();
  if (state?.lastOrderId === new URLSearchParams(location.search).get("id")) {
    back.href = "orders.php" + query(state.status, state.page);
  }
} else {
  historyView();
}

function historyView() {
  const trigger = find("#status-picker");
  const list = find("#status-options");
  const options = [...list.children];
  const status = find("#order-status");
  const page = find("#order-page");
  const reset = find("#reset-orders");
  const count = find("#order-count");
  const panel = find("#history");
  const table = panel.querySelector("table");
  const body = table.tBodies[0];
  const empty = find("#order-empty");
  const error = find("#order-error");
  const pages = find("#order-pages");
  const labels = [...table.rows[0].cells].map(cell => cell.textContent);
  let active, request;

  function save(lastOrderId = null) {
    const state = {status:status.value, page:Number(page.value), scrollY, lastOrderId};
    try { sessionStorage.setItem(key, JSON.stringify(state)); } catch { /* URL still retains filters. */ }
  }
  function restore() {
    const state = savedState();
    if (!state?.lastOrderId || state.status !== status.value || state.page !== Number(page.value)) return;
    const row = document.getElementById("order-" + state.lastOrderId);
    if (row) {
      scrollTo({top:state.scrollY,behavior:"instant"});
      row.classList.add("recently-viewed");
      setTimeout(() => row.classList.remove("recently-viewed"), 1600);
    }
  }
  window.addEventListener("pageshow", event => { if (event.persisted) restore(); });
  function highlight(index) {
    options[active]?.classList.remove("active");
    active = Math.max(0, Math.min(index, options.length - 1));
    options[active].classList.add("active");
    trigger.setAttribute("aria-activedescendant", options[active].id);
    options[active].scrollIntoView({block:"nearest",behavior:"instant"});
  }
  function toggle(open) {
    list.hidden = !open;
    trigger.setAttribute("aria-expanded", String(open));
    if (open) {
      trigger.focus({preventScroll:true});
      highlight(options.findIndex(el => el.getAttribute("aria-selected") === "true"));
    } else trigger.removeAttribute("aria-activedescendant");
  }
  function choose(index) {
    toggle(false);
    trigger.focus({preventScroll:true});
    load(options[index].id.slice(7), 1);
  }
  trigger.onclick = () => toggle(list.hidden);
  options.forEach((option, index) => option.onclick = () => choose(index));
  trigger.onkeydown = event => {
    const k = event.key;
    if (k === "Tab" || k === "Escape") return toggle(false);
    if (!["ArrowDown","ArrowUp","Enter"," ","Home","End"].includes(k)) return;
    event.preventDefault();
    if (list.hidden) return toggle(true);
    if (k === "Enter" || k === " ") return choose(active);
    if (k === "Home" || k === "End") return highlight(k === "Home" ? 0 : options.length - 1);
    highlight(active + (k === "ArrowDown" ? 1 : -1));
  };
  document.addEventListener("pointerdown", event => {
    if (!event.target.closest(".order-picker")) toggle(false);
  });
  reset.onclick = empty.querySelector("button").onclick = () => {
    trigger.focus({preventScroll:true});
    load("", 1);
  };
  function element(tag, text) {
    const el = document.createElement(tag);
    el.textContent = text;
    return el;
  }
  function row(item) {
    const tr = document.createElement("tr");
    const cells = labels.map(label => {
      const cell = tr.insertCell();
      cell.append(element("span",label));
      return cell;
    });
    if (!item) return tr;
    tr.id = "order-" + item.order_id;
    cells[0].append(element("strong",item.order_number));
    cells[1].append(new Date(item.created_at.replace(" ","T")).toLocaleDateString("en-GB",
      {day:"numeric", month:"short", year:"numeric"}));
    cells[2].append([item.farm_name,item.district].filter(Boolean).join(" • ") || "—");
    cells[3].append(item.item_count ? item.product_name_snapshot + " — " + Number(item.quantity) + " " + item.unit : "—");
    if (item.item_count > 1) cells[3].append(element("small","+ " + (item.item_count - 1) + " more"));
    cells[4].append("LKR " + Number(item.total_amount).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2}));
    const pill = element("b",item.order_status[0].toUpperCase() + item.order_status.slice(1));
    pill.className = "order-pill " + item.order_status;
    cells[5].append(pill);
    const link = element("a","View order →");
    link.href = "order_detail.php?id=" + item.order_id;
    link.setAttribute("aria-label","View order " + item.order_number);
    link.onclick = () => save(String(item.order_id));
    cells[6].append(link);
    return tr;
  }
  function paginate(data) {
    pages.replaceChildren(element("span","Page " + data.page + " of " + data.pages));
    function add(n, label) {
      const button = element("button", label);
      button.disabled = n < 1 || n > data.pages;
      if (n === data.page) button.setAttribute("aria-current","page");
      button.onclick = () => {
        load(data.status,n);
        panel.scrollIntoView({behavior:reduced.matches ? "instant" : "smooth"});
      };
      pages.append(button);
    }
    add(data.page - 1,"Previous");
    for (let n = Math.max(1,data.page - 2); n <= Math.min(data.pages,data.page + 2); n++) add(n,n);
    add(data.page + 1,"Next");
    pages.hidden = !data.total;
  }
  async function load(filter, number, returning = false) {
    request?.abort();
    const controller = new AbortController();
    request = controller;
    const timer = setTimeout(() => controller.abort(), 12000);
    status.value = filter;
    page.value = number;
    for (const option of options) {
      const selected = option.id === "status-" + filter;
      option.setAttribute("aria-selected", String(selected));
      if (selected) trigger.firstElementChild.textContent = option.textContent;
    }
    reset.hidden = !filter;
    pages.hidden = empty.hidden = error.hidden = true;
    panel.setAttribute("aria-busy","true");
    count.textContent = "Loading orders…";
    table.hidden = false;
    if (!body.rows.length) body.replaceChildren(...Array.from({length:5}, () => row()));
    body.inert = true;
    try {
      const response = await fetch("api/get_orders.php" + query(filter,number), {signal:controller.signal});
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (request !== controller) return;
      page.value = data.page;
      const start = (data.page - 1) * data.limit + 1;
      count.textContent = data.total ? "Showing " + start + "–" + (start + data.orders.length - 1) +
        " of " + data.total + (data.total === 1 ? " order" : " orders") : "0 orders";
      body.replaceChildren(...data.orders.map(row));
      table.hidden = !data.total;
      empty.hidden = !!data.total;
      if (!data.total) {
        empty.querySelector("h2").textContent = data.totalAll ? "No " + filter + " orders found" : "No orders yet";
        empty.querySelector("p").textContent = data.totalAll ? "Try a different status or show all orders." : "Your produce orders will appear here once you submit a request.";
        empty.querySelector("a").hidden = !!data.totalAll;
        empty.querySelector("button").hidden = !data.totalAll;
      }
      paginate(data);
      history.replaceState(null,"",query(filter,data.page));
      panel.removeAttribute("aria-busy");
      if (returning) restore();
      save();
    } catch {
      if (request !== controller) return;
      table.hidden = true;
      error.hidden = false;
      count.textContent = "";
      error.querySelector("button").onclick = () => load(filter,number,returning);
    } finally {
      clearTimeout(timer);
      if (request === controller) {
        panel.removeAttribute("aria-busy");
        body.inert = false;
      }
    }
  }
  load(status.value,Number(page.value),true);
}
