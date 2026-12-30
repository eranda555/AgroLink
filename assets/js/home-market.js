"use strict";

(() => {
  const hero = document.querySelector("#hero-search");
  const filters = document.querySelector("#filters");
  const market = document.querySelector("#market");
  const grid = document.querySelector("#grid");
  const dialog = document.querySelector("#product-dialog");
  const template = document.querySelector("#card");
  const reduced = matchMedia("(prefers-reduced-motion: reduce)");
  let request;
  let debounce;
  let transition;
  let page = Number(document.querySelector("#pagination").dataset.page);

  function cardFor(item, index) {
    const card = template.content.firstElementChild.cloneNode(true);
    card.querySelector("img").src = item.image_path;
    card.querySelector("h3").textContent = item.name;
    card.querySelector("b").textContent = "LKR " + Number(item.price).toLocaleString("en-US") + "/" + item.unit;
    card.querySelector(".origin").textContent = [item.farm, item.district].filter(Boolean).join(" · ");
    card.querySelector(".stock").textContent = Number(item.quantity).toLocaleString("en-US") + " " + item.unit + " available";
    const details = card.querySelector(".details");
    details.dataset.description = item.description || "";
    details.setAttribute("aria-label", "Details for " + item.name);
    card.style.setProperty("--i", Math.min(index, 5));
    card.classList.add("arrive");
    return card;
  }

  grid.addEventListener("click", event => {
    const card = event.target.closest(".product");
    if (!card || grid.classList.contains("loading")) return;
    dialog.querySelector("img").src = card.querySelector("img").src;
    dialog.querySelector("h2").textContent = card.querySelector("h3").textContent;
    dialog.querySelector(".origin").textContent = card.querySelector(".origin").textContent;
    dialog.querySelector(".summary").textContent = card.querySelector("b").textContent + " · " + card.querySelector(".stock").textContent;
    dialog.querySelector(".description").textContent = card.querySelector(".details").dataset.description;
    dialog.showModal();
  });

  if (!window.jQuery) return;
  filters.classList.add("enhanced");
  function busy(value) {
    grid.classList.toggle("loading", value);
    grid.setAttribute("aria-busy", String(value));
    grid.inert = value;
  }

  function render(data) {
    const district = filters.elements.district;
    const selected = district.value;
    const options = data.districts.map(name => new Option(name, name));
    district.replaceChildren(new Option("All districts", ""), ...options);
    if (selected && !data.districts.includes(selected)) district.add(new Option(selected, selected));
    district.value = selected;
    grid.replaceChildren(...data.products.map(cardFor));
    page = data.page;
    $("#pagination").prop("hidden", data.pages <= 1);
    $("#page").text("Page " + page + " of " + data.pages);
    $("#previous").prop("hidden", page <= 1);
    $("#next").prop("hidden", page >= data.pages);
    $("#empty").prop("hidden", data.total > 0);
    const count = data.products.length;
    const label = count < data.total ? count + " of " + data.total : data.total;
    $("#matches").text("Showing " + label + (data.total === 1 ? " product" : " products"));
    busy(false);
  }

  function load(target = 1, delay = 0) {
    clearTimeout(debounce);
    clearTimeout(transition);
    request?.abort();
    $("#error").prop("hidden", true);
    debounce = setTimeout(() => {
      const params = new URLSearchParams(new FormData(filters));
      params.set("page", target);
      params.set("view", "home");
      const start = performance.now();
      busy(true);
      $("#matches").text("Loading products…");
      request = $.ajax({
        url: "api/get_products.php",
        data: params.toString(),
        dataType: "json",
        timeout: 10000
      }).done(data => {
        const wait = reduced.matches ? 0 : Math.max(0, 150 - (performance.now() - start));
        transition = setTimeout(() => {
          params.set("page", data.page);
          params.delete("view");
          history.replaceState(null, "", "?" + params + location.hash);
          render(data);
        }, wait);
      }).fail((xhr, status) => {
        if (status === "abort") return;
        busy(false);
        $("#retry").data("page", target);
        $("#matches").text("Results could not be updated.");
        $("#error span").text(xhr.responseJSON?.error || "Could not load products. Please try again.");
        $("#error").prop("hidden", false);
      });
    }, delay);
  }

  function jump() {
    market.scrollIntoView({behavior: reduced.matches ? "instant" : "smooth"});
  }
  function sync(input) {
    hero.elements.q.value = filters.elements.q.value = input.value;
  }
  for (const form of [hero, filters]) {
    form.elements.q.addEventListener("input", event => {
      sync(event.target);
      load(1, 250);
    });
    form.addEventListener("submit", event => {
      event.preventDefault();
      sync(form.elements.q);
      load();
      if (form === hero) jump();
    });
  }
  $("#filters select").on("change", () => load());
  $("#retry").on("click", event => {
    event.preventDefault();
    load($("#retry").data("page") || page);
  });
  $("#previous,#next").on("click", event => {
    event.preventDefault();
    load(page + (event.currentTarget.id === "next" ? 1 : -1));
    jump();
  });
  $("#clear").on("click", event => {
    event.preventDefault();
    hero.elements.q.value = filters.elements.q.value = "";
    filters.elements.sort.value = "featured";
    filters.elements.district.value = "";
    load();
    jump();
    filters.elements.q.focus({preventScroll:true});
  });
})();
