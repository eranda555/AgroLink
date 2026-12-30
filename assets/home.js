"use strict";

const dialog = document.querySelector("dialog");
const search = document.querySelector("input");
const [district, sort] = document.querySelectorAll("select");
const grid = document.querySelector("#grid");
const captions = document.querySelector("track");

function openDetails(title, description, extra, image, note = "") {
  $("#title").text(title);
  $("#description").text(description);
  $("#extra").text(extra);
  if (note) $("#extra").append(document.createElement("br"), document.createTextNode(note));
  $("dialog img").prop("hidden", !image);
  if (image) $("dialog img").attr("src", image);
  dialog.showModal();
}

$("#close").on("click", () => dialog.close());
$("#back").on("click", () => {
  dialog.close();
  location.hash = "market";
});
$("[data-account]").on("click", function () {
  openDetails(this.dataset.account,
    "Account access is unavailable in this homepage preview.",
    "You can browse produce and compare prices without signing in.");
});

function listingCard(item) {
  const card = document.querySelector("#card").content.cloneNode(true);
  const image = item.image_path || "assets/" + item.name.toLowerCase() + ".jpg";
  const unit = item.unit || "kg";
  const price = "LKR " + Number(item.price).toLocaleString("en-US") + "/" + unit;
  const origin = [item.farm, item.district].filter(Boolean).join(" · ");
  const stock = Number(item.quantity ?? item.kg).toLocaleString("en-US") + " " + unit + " available";
  card.querySelector("img").src = image;
  card.querySelector("strong").textContent = item.name;
  card.querySelector("b").textContent = price;
  card.querySelector(".farm").textContent = origin;
  card.querySelector(".stock").textContent = stock;
  card.querySelector("button").onclick = () => openDetails(item.name, origin, price + " · " + stock, image, item.description);
  return card;
}

$("form").on("submit", event => {
  event.preventDefault();
  document.querySelector("#market").scrollIntoView();
});

function showListings(items) {
  const districts = new Set(items.map(item => item.district));
  for (const name of [...districts].sort()) district.add(new Option(name, name));

  function refresh() {
    const query = search.value.trim().toLowerCase();
    const matches = items.filter(item => {
      const fields = [item.name, item.farm, item.district].join(" ").toLowerCase();
      return fields.includes(query) && (!district.value || district.value === item.district);
    });
    if (sort.value) {
      const direction = sort.value === "asc" ? 1 : -1;
      matches.sort((a, b) => direction * (a.price - b.price));
    }
    grid.replaceChildren(...matches.map(listingCard));
    const filtered = Boolean(query || district.value || sort.value);
    $("#clear").prop("hidden", !filtered);
    $("#empty").prop("hidden", matches.length > 0);
    $("#matches").text(filtered ? matches.length + (matches.length === 1 ? " result" : " results") : "");
  }

  $(search).on("input", refresh);
  $("select").on("change", refresh);
  $("#clear").on("click", () => {
    search.value = district.value = sort.value = "";
    refresh();
    district.focus();
  });
  refresh();
}

function liveCatalogue(initial) {
  let request;
  let timer;
  let currentPage = 1;

  function render(data) {
    const selected = district.value;
    district.replaceChildren(new Option("All districts", ""));
    for (const name of data.districts) district.add(new Option(name, name));
    // Retain the user's selection if a district just ran out of stock.
    if (selected && !data.districts.includes(selected)) district.add(new Option(selected, selected));
    district.value = selected;
    grid.replaceChildren(...data.products.map(listingCard));
    currentPage = data.page;
    $("#pagination").prop("hidden", data.pages <= 1);
    $("#page").text("Page " + data.page + " of " + data.pages);
    $("#previous").prop("disabled", data.page <= 1);
    $("#next").prop("disabled", data.page >= data.pages);
    $("#empty").prop("hidden", data.total > 0);
    const filtered = Boolean(search.value || district.value || sort.value);
    $("#clear").prop("hidden", !filtered);
    $("#matches").text(filtered ? data.total + (data.total === 1 ? " result" : " results") : "");
  }

  function unavailable() {
    grid.replaceChildren();
    $("#empty, #pagination").prop("hidden", true);
    $("#matches").text("Products are temporarily unavailable. Please try again.");
    $("#retry").prop("hidden", false);
  }

  function load(page = 1, delay = 0) {
    // Cancel pending work immediately so a slower response cannot overwrite new filters.
    clearTimeout(timer);
    if (request) request.abort();
    $("#retry").prop("hidden", true);
    $("#matches").text("Loading products…");
    grid.setAttribute("aria-busy", "true");
    timer = setTimeout(() => {
      request = $.ajax({
        url: "api/get_products.php?view=home",
        data: { q: search.value.trim(), district: district.value, sort: sort.value, page },
        dataType: "json",
        timeout: 10000
      }).done(render).fail((xhr, status) => {
        if (status !== "abort") unavailable();
      }).always(() => grid.removeAttribute("aria-busy"));
    }, delay);
  }

  $(search).on("input", () => load(1, 250));
  $("form").on("submit", () => load());
  $("select").on("change", () => load());
  $("#clear").on("click", () => {
    search.value = district.value = sort.value = "";
    load();
    district.focus();
  });
  $("#previous").on("click", () => load(currentPage - 1));
  $("#next").on("click", () => load(currentPage + 1));
  $("#retry").on("click", () => load());
  if (initial) render(initial);
  else unavailable();
}

const initialData = document.querySelector("#initial-products");
if (initialData) {
  liveCatalogue(JSON.parse(initialData.textContent));
} else if (location.protocol === "file:") {
  // Browsers restrict loading sibling caption files in a local preview.
  const lines = [
    "AgroLink connects Sri Lankan growers and buyers.",
    "Search by crop or district and compare prices per kilogram.",
    "Buyers can request produce and review farmers’ offers.",
    "Farmers can plan cultivation and share project updates."
  ];
  lines.forEach((line, index) => {
    captions.track.addCue(new VTTCue(index * 5, index * 5 + 5, line));
  });
  captions.track.mode = "showing";
  const localData = document.createElement("script");
  localData.src = "assets/listings.js";
  document.head.append(localData);
} else {
  captions.src = "assets/tour.vtt";
  $.getScript("assets/listings.js").fail(() => {
    $("#matches").text("Listings could not load. Refresh the page to try again.");
  });
}
