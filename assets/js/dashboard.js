import "./cart.js";
const byId = id => document.getElementById(id);
const drawer = byId("buyer-drawer");
const mobile = matchMedia("(max-width:991.98px)");
const header = byId("masthead");
const sidebar = byId("buyer-nav");

const menu = bootstrap.Offcanvas.getOrCreateInstance(drawer);
drawer.addEventListener("hidden.bs.offcanvas", () => {
  if (mobile.matches) byId("menu-open").focus({preventScroll:true});
});
function placeMenu() {
  menu.hide();
  if (mobile.matches) drawer.append(header, sidebar);
  else drawer.before(header, sidebar);
}
mobile.addEventListener("change", placeMenu);
placeMenu();
byId("menu-open").onclick = () => menu.show();
drawer.querySelector("button").onclick = () => menu.hide();
sidebar.addEventListener("click", event => {
  if (event.target.closest("a")) menu.hide();
});

const requestDialog = byId("new-request");
const orderDialog = byId("order-detail");
if (requestDialog) {
  byId("create-request").onclick = () => requestDialog.showModal();
  if (requestDialog.querySelector("[role=alert]") || location.hash === "#create-request") requestDialog.showModal();
}
for (const button of document.querySelectorAll(".view-order")) {
  button.onclick = () => {
    const copy = button.closest("article").cloneNode(true);
    copy.querySelector("button").remove();
    byId("order-content").replaceChildren(copy);
    orderDialog.showModal();
  };
}
if (orderDialog && /^#order-[0-9]+$/.test(location.hash)) {
  byId(location.hash.slice(1))?.click();
}
for (const dialog of [requestDialog, orderDialog].filter(Boolean)) {
  dialog.addEventListener("click", event => {
    if (event.target !== dialog) return;
    const box = dialog.getBoundingClientRect();
    if (event.clientX < box.left || event.clientX > box.right ||
        event.clientY < box.top || event.clientY > box.bottom) dialog.close();
  });
}

const metrics = document.querySelectorAll(".metrics button");
function filter(section, key) {
  for (const button of metrics) {
    if (section.contains(byId(button.getAttribute("aria-controls")))) {
      button.setAttribute("aria-pressed", String(button.value === key));
    }
  }
  for (const row of section.querySelectorAll("article")) {
    row.hidden = Boolean(key) && !row.classList.contains(key);
  }
  section.querySelector(".reset").hidden = !key;
  section.querySelector(".empty").hidden = !!section.querySelector("article:not([hidden])");
}
for (const button of metrics) {
  button.onclick = () => {
    const section = byId(button.getAttribute("aria-controls")).closest("section");
    filter(section, button.value);
    section.scrollIntoView({block:"nearest"});
  };
}
for (const reset of document.querySelectorAll(".activity .reset")) {
  reset.onclick = () => filter(reset.closest("section"), "");
}
document.querySelector("main [role=status] button")?.addEventListener("click", event => {
  event.currentTarget.parentElement.remove();
});
const menus = document.querySelectorAll(".workspace-bar details");
document.addEventListener("click", event => {
  for (const menu of menus) if (!menu.contains(event.target)) menu.open = false;
});
document.addEventListener("keydown", event => {
  if (event.key !== "Escape") return;
  for (const menu of menus) if (menu.open) {
    menu.open = false;
    menu.querySelector("summary").focus();
  }
});
