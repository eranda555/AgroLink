const work = document.querySelector(".farm-work");
const byId = id => document.getElementById(id);
const section = work.dataset.section;
const feedback = byId("farm-feedback");
const reload = byId("farm-refresh");
const money = n => "LKR "+Number(n).toLocaleString("en-US",{minimumFractionDigits:2,maximumFractionDigits:2});
const label = value => value.replaceAll("_"," ").replace(/^./,c=>c.toUpperCase());
const join = (...parts) => parts.filter(Boolean).join(" · ");

function node(tag,text,cls) {
  const el = document.createElement(tag);
  if (text) el.textContent = text;
  if (cls) el.className = cls;
  return el;
}
function link(text,url) {
  const el = node("a",text);
  el.href = url;
  return el;
}
function status(value) {
  const waiting = ["pending","pending_review"].includes(value);
  const quiet = ["completed","closed","cancelled","rejected","draft","inactive","sold_out"].includes(value);
  return node("span",(waiting?"◷ ":quiet?"– ":"● ")+label(value),"state "+(waiting?"pending":quiet?"neutral":""));
}
function article(title,state) {
  const el = node("article");
  const head = node("div",null,"farm-row");
  head.append(node("strong",title));
  if (state) head.append(status(state));
  el.append(head);
  return el;
}
function bottom(el,price,type,id) {
  const row = node("div",null,"farm-row");
  row.append(node("strong",money(price)));
  if (!section || !new URLSearchParams(location.search).has("id")) {
    row.append(link(type==="orders"?"View order →":"View proposal →",(type==="orders"?"farmer_order_detail.php":"funding_proposal_detail.php")+"?id="+Number(id)));
  }
  el.append(row);
}
function order(data) {
  const el = article("#"+data.number,data.status);
  el.append(node("p",data.buyer));
  for (const item of data.items) {
    el.append(node("p",join(item.crop,Number(item.quantity)+" "+item.unit,item.farm_name,item.district)));
    if (section) el.append(node("p",Number(item.available_quantity)+" "+item.unit+" remaining"));
  }
  if (section && data.note) el.append(node("p","Buyer note: "+data.note));
  bottom(el,data.total,"orders",data.id);
  return el;
}
function proposal(data) {
  const el = article(data.crop_name,data.status);
  el.append(node("p",join(data.farm_name,data.district)));
  if (data.project_description) el.append(node("p",data.project_description),node("p",data.funding_purpose));
  bottom(el,data.requested_amount,"funding",data.id);
  return el;
}
function record(data) {
  const el = article(data.title,data.status);
  el.append(node("p",join(data.farm_name,data.district,Number(data.qty)+" "+data.unit,
    data.price!=null ? money(data.price)+"/"+data.unit : "",data.due)));
  if (data.product_id) el.append(node("p","Approval: "+label(data.approval_status)),
    link("Edit price →","dashboard.php?edit="+Number(data.product_id)));
  return el;
}
function list(id,items,render,empty) {
  const box = byId(id);
  if (!box) return;
  const rows = items.map(render);
  if (!rows.length) {
    rows.push(node("p",empty,"farm-empty"));
    if (id==="farm-orders") {
      const add = link("+ Add product","product_form.php");

      rows.push(add);
    }
  }
  box.replaceChildren(...rows);
}
function update({counts,orders,proposals,notifications,records}) {
  if (!section) {
    for (const key of ["products","harvests","orders","plans","funding"]) {
      const number = byId("kpi-"+key).querySelector("strong");
      const next = String(counts[key])+(key==="products"?" / "+counts.totalProducts:"");
      if (number.textContent!==next) {
        number.textContent = next;
        if (!matchMedia("(prefers-reduced-motion: reduce)").matches) number.animate([{opacity:.35},{opacity:1}],180);
      }
    }
    const card = byId("kpi-orders");
    const pending = card.querySelector("small");
    pending.hidden = !Number(counts.pending);
    pending.textContent = counts.pending+" pending";
    card.href = "farmer_orders.php?status="+(pending.hidden?"active":"pending");
    card.querySelector("span").textContent = pending.hidden?"View active orders →":"View pending orders →";
    byId("demand-count").textContent = counts.procurement+" open";
  }
  list("farm-orders",orders,order,"No incoming orders yet.");
  list("farm-funding",proposals,proposal,"No funding proposals submitted yet.");
  list("farm-records",records,record,"No records available yet.");
  const unread = Number(notifications[0]?.unread);
  byId("unread").textContent = unread?" ("+unread+")":"";
  byId("farm-alerts").replaceChildren(...(notifications.length ? notifications.flatMap(n=>[
    node("strong",(Number(n.is_read)?"":"New · ")+n.title),node("p",n.message)
  ]) : ["No notifications yet."]));
}

let request, loaded = false, hide;
async function refresh(manual=false) {
  request?.abort();
  const current = request = new AbortController();
  clearTimeout(hide);
  feedback.hidden = true;
  work.classList.toggle("loading",manual || !loaded);
  work.setAttribute("aria-busy","true");
  try {
    const response = await fetch("api/get_farmer_dashboard.php"+location.search,{signal:current.signal});
    if (!response.ok) throw Error();
    const data = await response.json();
    if (current.signal.aborted) return;
    update(data);
    loaded = true;
    if (manual) {
      feedback.querySelector("span").setAttribute("role","status");
      feedback.querySelector("span").textContent = "Dashboard refreshed.";
      feedback.querySelector("button").hidden = true;
      feedback.hidden = false;
      hide = setTimeout(()=>feedback.hidden=true,2600);
    }
  } catch {
    if (current.signal.aborted) return;
    if (!loaded) byId("farm-alerts").textContent = "Notifications unavailable.";
    feedback.querySelector("span").setAttribute("role","alert");
    feedback.querySelector("span").textContent = "We couldn't refresh your dashboard right now.";
    feedback.querySelector("button").hidden = false;
    feedback.hidden = false;
  } finally {
    if (current===request) {
      work.classList.remove("loading");
      work.removeAttribute("aria-busy");
    }
  }
}
reload.onclick = feedback.querySelector("button").onclick = ()=>refresh(true);
window.addEventListener("pageshow",event=>{if(event.persisted) refresh();});
document.addEventListener("visibilitychange",()=>{if(!document.hidden) refresh();});
refresh();
