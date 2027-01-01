const find = selector => document.querySelector(selector);
const main = find("main.work");
const key = path => "buyer:" + main.dataset.buyer + ":" + path;
const back = find(".list-back");
if (back) {
  try {
    const saved = JSON.parse(sessionStorage.getItem(key(back.getAttribute("href"))));
    if (saved) {
      const query = new URLSearchParams(saved.query);
      if (query.get("request_id")===new URL(back.href).searchParams.get("request_id")) back.search = query;
    }
  } catch { /* The plain list link remains available. */ }
}

function element(tag, text, cls) {
  const el = document.createElement(tag);
  if (text != null) el.textContent = text;
  if (cls) el.className = cls;
  return el;
}
function button(label, action, cls) {
  const el = element("button",label,cls);
  el.type = "button";
  el.onclick = action;
  return el;
}
function link(label, href, cls) {
  const el = element("a",label,cls);
  el.href = href;
  return el;
}
function badge(status) {
  const icon = ["accepted","fulfilled","completed"].includes(status) ? "✓" :
    ["pending","processing"].includes(status) ? "◷" : status==="open" ? "●" : "−";
  return element("span",icon+" "+status[0].toUpperCase()+status.slice(1),"state");
}
const amount = value => "LKR "+Number(value).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2});

// Keep the native field as the form value. Focus stays on the combobox.
let closeMenu;
function enhance(select) {
  const wrap = select.parentElement;
  const label = select.labels[0];
  const trigger = button("",toggle,"pick-trigger");
  const menu = element("div",null,"pick-menu");
  menu.id = select.id+"-menu";
  menu.hidden = select.hidden = true;
  menu.setAttribute("role","listbox");
  menu.setAttribute("aria-label",label.textContent);
  trigger.id = select.id+"-button";
  label.htmlFor = trigger.id;
  trigger.setAttribute("role","combobox");
  trigger.setAttribute("aria-expanded","false");
  trigger.setAttribute("aria-haspopup","listbox");
  trigger.setAttribute("aria-controls",menu.id);
  select.after(trigger,menu);
  let active;
  const options = Array.from(select.options,(option,i) => {
    const item = element("div",option.text,"");
    item.id = menu.id+"-"+i;
    item.setAttribute("role","option");
    item.onclick = () => choose(i);
    menu.append(item);
    return item;
  });
  function sync() {
    trigger.textContent = select.selectedOptions[0].text;
    trigger.setAttribute("aria-label",label.textContent+" "+trigger.textContent);
    options.forEach((el,i) => el.setAttribute("aria-selected",i===select.selectedIndex));
  }
  function move(i) {
    active = Math.min(options.length-1,Math.max(0,i));
    options.forEach((el,index)=>el.classList.toggle("point",index===active));
    trigger.setAttribute("aria-activedescendant",options[active].id);
    options[active].scrollIntoView({block:"nearest"});
  }
  function close() {
    menu.hidden = true;
    trigger.setAttribute("aria-expanded","false");
    trigger.removeAttribute("aria-activedescendant");
    closeMenu = null;
  }
  function toggle() {
    if (!menu.hidden) return close();
    closeMenu?.();
    closeMenu = close;
    menu.hidden = false;
    trigger.focus();
    const rect = trigger.getBoundingClientRect();
    menu.classList.toggle("above",innerHeight-rect.bottom<260 && rect.top>330);
    trigger.setAttribute("aria-expanded","true");
    move(select.selectedIndex);
  }
  function choose(i) {
    select.selectedIndex = i;
    close();
    trigger.focus();
    select.dispatchEvent(new Event("change",{bubbles:true}));
  }
  trigger.onkeydown = e => {
    if (["ArrowDown","ArrowUp","Enter"," "].includes(e.key)) {
      e.preventDefault();
      if (menu.hidden) toggle();
      else if (e.key.startsWith("Arrow")) move(active+(e.key==="ArrowUp"?-1:1));
      else choose(active);
    } else if (!menu.hidden && ["Escape","Tab"].includes(e.key)) close();
  };
  document.addEventListener("pointerdown",e=>{if (!menu.hidden && !wrap.contains(e.target)) close();});
  select.addEventListener("change",sync);
  select.addEventListener("sync",sync);
  sync();
}

function renderResults(list, items) {
  if (list==="future_harvests") {
    const grid = element("div",null,"harvest-grid");
    for (const lot of items) {
      const card = element("article",null,"box projection");
      const image = element("img",null,"produce");
      image.src = lot.image;
      image.alt = "";
      const price = lot.indicative_price===null ? "Not provided" : amount(lot.indicative_price)+"/"+lot.quantity_unit+" est.";
      card.append(image,element("span","▦  Projected harvest","estimate"),element("h2",lot.crop_name),
        element("p",[lot.farm_name,lot.district].filter(Boolean).join(" • ")),
        element("strong","Expected harvest · "+lot.expected_harvest_date),
        element("p","Quantity · "+Number(lot.estimated_quantity)+" "+lot.quantity_unit+" est."),
        element("p","Indicative price · "+price),link("View harvest →","harvest_detail.php?id="+lot.harvest_id));
      grid.append(card);
    }
    return grid;
  }
  const offers = list==="offers";
  const labels = offers ? ["Farmer","Quantity","Unit price","Comments","Status","Action"] :
    ["Crop","Quantity","Required date","District","Status","Offers received","Action"];
  const table = element("table");
  const head = table.createTHead().insertRow();
  labels.forEach(label=>head.append(element("th",label)));
  const body = table.createTBody();
  for (const item of items) {
    const row = body.insertRow();
    const values = offers ? [item.full_name,Number(item.offered_quantity)+" "+item.quantity_unit,
      amount(item.offered_price)+" / "+item.quantity_unit,item.comments || "—",badge(item.offer_status),
      link("View offer →","offer_detail.php?id="+item.offer_id)] :
      [item.crop_name,Number(item.required_quantity)+" "+item.quantity_unit,item.required_date,item.district || "—",
      badge(item.request_status),element("span",item.offers,"state"),link("View request →","request_detail.php?id="+item.request_id)];
    values.forEach((value,i)=>{
      const cell = row.insertCell();
      cell.dataset.label = labels[i];
      cell.append(value);
    });
  }
  return table;
}

function listing(section) {
  const {list,parent} = section.dataset;
  const form = section.querySelector("form");
  const results = find("#results"), pages = find("#pages"), count = find("#count");
  const filters = [...form.querySelectorAll("input,select")];
  const storageKey = key(location.pathname.split("/").pop()+(list==="offers"?"?request_id="+parent:""));
  const params = new URLSearchParams(location.search);
  let page = Number(params.get("page")) || 1, timer, controller, restore;
  try {
    const saved = JSON.parse(sessionStorage.getItem(storageKey));
    if (saved?.query===location.search) restore = saved.y;
  } catch { /* URL works even when storage is blocked. */ }
  for (const field of filters) {
    field.value = params.get(field.name) || "";
    if (field.selectedIndex===-1) field.selectedIndex = 0;
  }
  function save() {
    try { sessionStorage.setItem(storageKey,JSON.stringify({query:location.search,y:scrollY})); } catch {}
  }
  window.addEventListener("pagehide",save);
  window.addEventListener("pageshow",e=>{if(e.persisted) load();});
  function schedule(delay=0) {
    clearTimeout(timer);
    controller?.abort();
    restore = null;
    page = 1;
    pages.querySelectorAll("button").forEach(el=>el.disabled=true);
    timer = setTimeout(load,delay);
  }
  form.onreset = e=>{
    e.preventDefault();
    filters.forEach(field=>field.value="");
    schedule();
  };
  form.onsubmit = e=>{e.preventDefault();schedule();};
  form.oninput = e=>{if(e.target.name==="q") schedule(220);};
  form.onchange = e=>{if(e.target.tagName==="SELECT") schedule();};
  async function load(jump=false) {
    controller?.abort();
    controller = new AbortController();
    const {signal} = controller;
    const query = new URLSearchParams();
    if (list==="offers") query.set("request_id",parent);
    const chips = find("#chips");
    chips.replaceChildren();
    for (const field of filters) {
      field.dispatchEvent(new Event("sync"));
      if (!field.value) continue;
      query.set(field.name,field.value);
      chips.append(button((field.selectedOptions?.[0].text || field.value)+" ×",()=>{
        field.value="";
        schedule();
      },"state"));
    }
    query.set("page",page);
    results.setAttribute("aria-busy","true");
    results.style.minHeight = results.offsetHeight+"px";
    pages.querySelectorAll("button").forEach(el=>el.disabled=true);
    results.classList.add("busy");
    const skeleton = setTimeout(()=>{
      if (signal.aborted || results.children.length) return;
      const placeholder = element("div",null,list==="future_harvests"?"harvest-grid":"loading-rows");
      for(let i=0;i<6;i++) placeholder.append(element("div",null,"box"));
      results.append(placeholder);
    },100);
    try {
      const response = await fetch("api/get_"+list+".php?"+query,{signal});
      if (!response.ok) throw Error();
      const data = await response.json();
      if (signal.aborted) return;
      page = data.page;
      query.set("page",page);
      history.replaceState(null,"","?"+query);
      count.textContent = data.total+" "+list.replaceAll("_"," ");
      pages.replaceChildren();
      if (!data.total) {
        const filtered = filters.some(field=>field.name!=="sort" && field.value);
        const empty = element("div",null,"box empty-work");
        empty.append(element("h2",filtered?"No matching results":list==="requests"?"No requests yet":list==="offers"?"No offers yet":"No upcoming harvests yet"));
        if (!filtered && list==="requests") empty.append(link("Create request","request_form.php","button"));
        else if (filtered || list!=="offers") empty.append(button("Clear filters",()=>form.reset()));
        results.replaceChildren(empty);
      } else {
        results.replaceChildren(renderResults(list,data.items));
        function go(n) {page=n; load(true);}
        if (page>1) pages.append(button("← Previous",()=>go(page-1)));
        pages.append(element("span","Page "+page+" of "+data.pages));
        if (page<data.pages) pages.append(button("Next →",()=>go(page+1)));
      }
      results.style.minHeight = "";
      if (jump) section.scrollIntoView();
      else if (restore) scrollTo(0,restore);
      restore = null;
      save();
    } catch {
      if (signal.aborted) return;
      const alert = element("div","Couldn’t load results. ","box");
      alert.setAttribute("role","alert");
      alert.append(button("Retry",()=>load()));
      results.replaceChildren(alert);
      pages.replaceChildren();
      count.textContent = "";
    } finally {
      clearTimeout(skeleton);
      if (!signal.aborted) {
        results.classList.remove("busy");
        results.removeAttribute("aria-busy");
      }
    }
  }
  load();
}
if (find("#records")) listing(find("#records"));
document.querySelectorAll(".work select").forEach(enhance);

const editor = find("#request-editor");
const feedback = find("#feedback");
function validate(field) {
  const {preferred_min_price:min,preferred_max_price:max} = editor.elements;
  max.setCustomValidity(min.valueAsNumber>max.valueAsNumber ? "Maximum must be at least the minimum." : "");
  field.parentElement.querySelector("small").textContent = field.validationMessage;
  if (field===min) max.parentElement.querySelector("small").textContent = max.validationMessage;
  return field.validity.valid;
}
if (editor) {
  editor.noValidate = true;
  for (const field of editor.querySelectorAll("input:not([type=hidden]),select")) {
    for (const type of ["input","blur","change"]) field.addEventListener(type,()=>validate(field));
  }
}
main.addEventListener("click",event=>{
  const target = event.target.closest("button[aria-controls]");
  if (target && find("#decision-state")?.contains(target)) document.getElementById(target.getAttribute("aria-controls")).showModal();
  const dialog = event.target.closest("dialog");
  if (!dialog || dialog.querySelector(":disabled")) return;
  const box = dialog.getBoundingClientRect();
  if (event.target.matches("button[type=button]") || (event.target===dialog &&
      (event.clientX<box.left || event.clientX>box.right || event.clientY<box.top || event.clientY>box.bottom))) dialog.close();
});
main.addEventListener("submit",async event=>{
  const form = event.target;
  if (!form.matches(".decision,#request-editor")) return;
  event.preventDefault();
  if (editor) {
    const invalid = [...editor.querySelectorAll("input:not([type=hidden]),select")].filter(field=>!validate(field));
    if (invalid.length) {
      const first = invalid[0];
      (first.hidden ? first.nextElementSibling : first).focus();
      return;
    }
  }
  const submit = form.querySelector("button.button:not([type=button])");
  if (submit.disabled) return;
  const dialog = form.closest("dialog");
  const data = new FormData(form);
  data.set("csrf",find("#cart-token").value);
  submit.disabled = true;
  submit.setAttribute("aria-busy","true");
  if (dialog) dialog.oncancel = e=>e.preventDefault();
  feedback.hidden = true;
  try {
    const response = await fetch(form.getAttribute("action"),{method:"POST",body:data});
    const result = await response.json();
    if (editor && result.redirect && response.ok) {
      location.assign(result.redirect);
      return;
    }
    feedback.textContent = result.message;
    feedback.setAttribute("role",response.ok?"status":"alert");
    if (editor) {
      for (const [name,error] of Object.entries(result.errors || {})) {
        editor.elements[name].parentElement.querySelector("small").textContent = error;
      }
      if (result.redirect) feedback.append(link(" View request",result.redirect));
    } else if (response.ok || response.status===409) {
      // Reuse the escaped detail template, retaining the existing workspace and scroll position.
      const fresh = await fetch(location.href);
      const state = new DOMParser().parseFromString(await fresh.text(),"text/html").querySelector("#decision-state");
      if (!fresh.ok || !state) throw Error();
      dialog.close();
      find("#decision-state").replaceWith(state);
    }
    submit.disabled = false;
  } catch {
    feedback.setAttribute("role","alert");
    feedback.textContent = "We couldn’t confirm the result. Check the latest status before trying again. ";
    feedback.append(link("Reload",location.href));
    if (editor) submit.disabled = false;
  } finally {
    submit.removeAttribute("aria-busy");
    dialog?.close();
    feedback.hidden = false;
    feedback.tabIndex = -1;
    feedback.focus({preventScroll:true});
    feedback.scrollIntoView({block:"nearest"});
  }
});

const refresh = find("#refresh-status");
if (refresh) {
  const note = find("#refresh-note");
  async function update() {
    if (refresh.disabled || document.hidden) return;
    refresh.disabled = true;
    try {
      const response = await fetch("api/get_order_status.php?id="+refresh.value);
      if (!response.ok) throw Error();
      const order = await response.json();
      if (order.order_status!=="pending") find("#order-placed")?.remove();
      find("#order-status-live").replaceChildren(badge(order.order_status));
      find("#last-update").hidden = order.updated_at===order.created_at;
      find("#last-update p").textContent = order.updated_at;
      note.textContent = "Status checked.";
    } catch {
      note.replaceChildren("Status unavailable. ",button("Retry",update));
    } finally { refresh.disabled = false; }
  }
  refresh.onclick = update;
  window.addEventListener("focus",update);
  window.addEventListener("pageshow",e=>{if(e.persisted) update();});
  document.addEventListener("visibilitychange",update);
  window.addEventListener("notification",update);
  setInterval(update,60000);
}
