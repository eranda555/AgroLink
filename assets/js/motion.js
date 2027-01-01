"use strict";

// Loaded in the head. Entrance animations end in the normal, visible CSS state.
document.documentElement.classList.add("js-motion");

document.addEventListener("DOMContentLoaded", () => {
  const root = document.documentElement;
  const header = document.querySelector("#masthead");
  const reduced = matchMedia("(prefers-reduced-motion: reduce)");
  const desktop = matchMedia("(min-width: 992px)");
  const drawer = document.querySelector("#drawer");
  if (drawer && window.bootstrap?.Collapse) {
    root.classList.add("has-drawer");
    const menu = bootstrap.Collapse.getOrCreateInstance(drawer, { toggle: false });
    drawer.addEventListener("click", event => {
      if (!desktop.matches && event.target.closest("a")) menu.hide();
    });
    header.addEventListener("keydown", event => {
      if (event.key === "Escape" && drawer.classList.contains("show")) {
        menu.hide();
        header.querySelector(".toggle").focus();
      }
    });
  }

  const tour = document.querySelector("#tour");
  document.querySelector("#watch").onclick = () => tour.showModal();
  tour.onclose = () => tour.querySelector("video").pause();

  const hero = document.querySelector("#home");
  if (!hero) return;
  const bar = document.querySelector(".scroll-progress");
  const rail = document.querySelector(".rail");
  const steps = [...rail.querySelectorAll("a")];
  const chapters = [...document.querySelectorAll(".chapter")];
  const links = [...drawer.querySelectorAll(".links a")];
  const sections = [...document.querySelectorAll("main > section[id]")];
  const clamp = n => Math.min(1, Math.max(0, n));
  let queued = false;
  let activeSection;
  let currentStep = -1;

  function scrollSpy() {
    const current = sections.filter(section => section !== hero && section.getBoundingClientRect().top <= innerHeight * .38).pop() || hero;
    if (current === activeSection) return;
    activeSection = current;
    for (const link of links) {
      if (link.hash === "#" + current.id || link.dataset.section === current.id) link.setAttribute("aria-current", "location");
      else link.removeAttribute("aria-current");
    }
  }

  function activeStep() {
    const distances = chapters.map(card => {
      const rect = card.getBoundingClientRect();
      return Math.abs(rect.top + rect.height / 2 - innerHeight / 2);
    });
    const index = distances.indexOf(Math.min(...distances));
    if (index === currentStep) return;
    currentStep = index;
    steps.forEach((step, i) => {
      if (index === i) step.setAttribute("aria-current", "step");
      else step.removeAttribute("aria-current");
      chapters[i].classList.toggle("active", index === i);
    });
  }

  function draw() {
    queued = false;
    const max = root.scrollHeight - innerHeight;
    const y = scrollY;
    const first = chapters[0].getBoundingClientRect();
    const last = chapters[2].getBoundingClientRect();
    const start = first.top + first.height / 2;
    const end = last.top + last.height / 2;
    // A fast anchor jump may skip an observer band between consecutive frames.
    scrollSpy();
    if (desktop.matches && first.top < innerHeight && last.bottom > 0) activeStep();
    if (reduced.matches) return;
    bar.style.transform = "scaleX(" + clamp(y / Math.max(1, max)) + ")";
    if (!desktop.matches) return;
    rail.style.setProperty("--fill", clamp((innerHeight / 2 - start) / (end - start)));
  }

  function schedule() {
    if (!queued) requestAnimationFrame(draw);
    queued = true;
  }

  function reset() {
    rail.style.removeProperty("--fill");
    activeStep();
    scrollSpy();
    schedule();
  }
  addEventListener("scroll", schedule, {passive:true});
  addEventListener("resize", reset);
  reduced.addEventListener("change", reset);
  if ("ResizeObserver" in window) new ResizeObserver(schedule).observe(document.body);
  reset();

  function count(element) {
    const total = Number(element.dataset.target);
    const start = performance.now();
    if (!total || reduced.matches) return;
    function tick(now) {
      const t = reduced.matches ? 1 : clamp((now - start) / 900);
      element.textContent = Math.round(total * (1 - (1 - t) ** 3)).toLocaleString("en-US");
      if (t < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }

  const meters = document.querySelectorAll("[data-ratio]");
  const fill = meter => meter.style.setProperty("--ratio", meter.dataset.ratio);
  if (!("IntersectionObserver" in window)) {
    meters.forEach(fill);
    return;
  }

  // Build a viewport-height band in pixels since percentage root margins use root width.
  let spy, story;
  function observeBands() {
    spy?.disconnect();
    story?.disconnect();
    const band = innerHeight * .35;
    spy = new IntersectionObserver(scrollSpy, {rootMargin:`-${band}px 0px -${innerHeight * .6}px 0px`});
    sections.forEach(section => spy.observe(section));
    story = new IntersectionObserver(activeStep, {rootMargin:`-${band}px 0px -${band}px 0px`});
    chapters.forEach(card => story.observe(card));
    document.querySelector(".story").classList.add("tracking");
  }
  observeBands();
  addEventListener("resize", observeBands);

  function revealOnce(elements, threshold, show) {
    const observer = new IntersectionObserver(entries => {
      for (const entry of entries) {
        if (!entry.isIntersecting || entry.intersectionRatio < threshold) continue;
        observer.unobserve(entry.target);
        show(entry.target);
      }
    }, {threshold});
    elements.forEach(element => observer.observe(element));
  }
  revealOnce([document.querySelector(".snapshot")], .3, strip => strip.querySelectorAll("[data-target]").forEach(count));
  revealOnce(meters, .35, fill);
  document.querySelectorAll(".product").forEach((card, i) => card.style.setProperty("--i", Math.min(i, 5)));
  revealOnce(document.querySelectorAll(".product,.join,.project,.chapter"), .12, element => {
    if (!desktop.matches || !element.matches(".chapter")) element.classList.add("reveal");
  });
});
