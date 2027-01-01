const PROXIMITY_RADIUS = 145;
const MAX_SCALE = 1.24;
const MAX_LIFT_Y = 2;
const MAX_MAGNET_X = 3;
const PUSH_SPREAD = 10;
const SPRING_LERP = 0.16;

const header = document.querySelector("#masthead");
const dock = header.querySelector(".nav-glass-dock");
const enabled = matchMedia("(min-width:992px) and (hover:hover) and (pointer:fine) and (prefers-reduced-motion:no-preference)");
let dispose;

function updateScrollState() {
  header.classList.toggle("is-scrolled", window.scrollY >= 40);
}
updateScrollState();
window.addEventListener("scroll", updateScrollState, { passive: true });

function mountDock() {
  const lens = dock.querySelector(".nav-glass-lens");
  const account = header.querySelector(".account > a:not(.button)");
  const links = [...dock.querySelectorAll("[data-nav-item]")];
  for (const link of links) {
    link.dataset.ink = link.textContent.trim();
    link.setAttribute("aria-label", link.dataset.ink);
  }
  const items = links.map(link => ({ link, x: 0, p: 0, push: 0, target: 0 }));
  const bubble = { x: 0, width: 100, p: 0, opacity: 0 };
  const login = { p: 0, target: 0 };
  const events = new AbortController();
  const options = { signal: events.signal, passive: true };
  let box, accountX, accountY, pointer, selected, frame, timer;
  let keyboard = links.find(link => link.matches(":focus-visible"));

  function proximity(x, y) {
    if (!pointer || keyboard) return 0;
    const distance = Math.hypot(pointer.x - x, pointer.y - y);
    return distance < PROXIMITY_RADIUS ? Math.cos(distance / PROXIMITY_RADIUS * Math.PI / 2) : 0;
  }

  function targetPositions() {
    let closest = null;
    for (const item of items) {
      item.target = proximity(box.left + item.center, box.top + box.height / 2);
      if (item.target > (closest?.target ?? 0)) closest = item;
      item.push = 0;
    }
    login.target = proximity(accountX, accountY);
    selected = closest || items.find(item => item.link === keyboard);

    if (closest) {
      const localX = pointer.x - box.left;
      const magnet = Math.max(-1, Math.min(1, (localX - closest.center) / 40));
      closest.push = magnet * MAX_MAGNET_X * closest.target;
      // Walk outwards from the focal item. Preserve the gap between scaled hit boxes.
      const pivot = items.indexOf(closest);
      for (const direction of [-1, 1]) {
        let previous = closest;
        for (let i = pivot + direction; items[i]; i += direction) {
          const item = items[i];
          const growth = (previous.width * previous.target + item.width * item.target) * (MAX_SCALE - 1) / 2;
          const gap = Math.abs(item.center - previous.center) - (previous.width + item.width) / 2;
          const shift = Math.max(0, growth + Math.min(2, gap) - gap);
          item.push = direction * Math.max(PUSH_SPREAD * closest.target, previous.push * direction + shift);
          previous = item;
        }
      }
      dock.style.setProperty("--mx", localX + "px");
      dock.style.setProperty("--my", pointer.y - box.top + "px");
    }
    dock.style.setProperty("--sheen-opacity", closest ? "1" : "0");
    if (!frame) frame = requestAnimationFrame(draw);
  }

  function draw() {
    frame = 0;
    let moving = false;
    function ease(state, key, target) {
      const delta = target - state[key];
      if (Math.abs(delta) < .001) state[key] = target;
      else {
        state[key] += delta * SPRING_LERP;
        moving = true;
      }
    }

    for (const item of items) {
      ease(item, "p", item.target);
      ease(item, "x", item.push);
      const scale = 1 + item.p * (MAX_SCALE - 1);
      item.link.style.transform = `translate3d(${item.x}px,${-item.p * MAX_LIFT_Y}px,0) scale(${scale})`;
      item.link.style.setProperty("--ink-opacity", item.p);
    }
    ease(login, "p", login.target);
    account.style.transform = `scale(${1 + .07 * login.p})`;
    account.style.setProperty("--login-light", login.p);

    if (selected) {
      // Start a hidden lens at the new target, then glide between visible links.
      if (bubble.opacity === 0) {
        bubble.x = selected.center;
        bubble.width = selected.width;
        bubble.p = 0;
      }
      ease(bubble, "x", selected.center + selected.push);
      ease(bubble, "width", selected.width);
      ease(bubble, "p", selected.target);
    }
    ease(bubble, "opacity", selected ? 1 : 0);
    // The lens always has a 100px layout width. Only its transform changes.
    const width = bubble.width * (1 + .18 * bubble.p);
    const left = bubble.x - width / 2;
    const top = -22 - MAX_LIFT_Y * bubble.p;
    lens.style.transform = `translate3d(${left}px,${top}px,0) scale(${width / 100},${1 + .1 * bubble.p})`;
    lens.style.opacity = bubble.opacity;
    if (moving) frame = requestAnimationFrame(draw);
  }

  function measure() {
    // offsetLeft and offsetWidth ignore transforms, even mid-spring.
    box = dock.getBoundingClientRect();
    for (const item of items) {
      item.width = item.link.offsetWidth;
      item.center = item.link.offsetLeft + item.width / 2 + dock.clientLeft;
    }
    const rect = account.getBoundingClientRect();
    accountX = rect.left + rect.width / 2;
    accountY = rect.top + rect.height / 2;
    targetPositions();
  }

  function scheduleMeasure() {
    clearTimeout(timer);
    timer = setTimeout(measure, 100);
  }
  function leave() {
    pointer = null;
    targetPositions();
  }
  window.addEventListener("pointermove", event => {
    if (event.pointerType === "touch") return;
    keyboard = null;
    if (event.clientY > box.bottom + PROXIMITY_RADIUS) {
      if (pointer) leave();
      return;
    }
    pointer = { x: event.clientX, y: event.clientY };
    targetPositions();
  }, options);
  document.documentElement.addEventListener("pointerleave", leave, options);
  window.addEventListener("blur", leave, options);
  dock.addEventListener("focusin", event => {
    if (event.target.matches(":focus-visible")) {
      keyboard = event.target;
      leave();
    }
  }, options);
  dock.addEventListener("focusout", () => {
    keyboard = null;
    targetPositions();
  }, options);

  window.addEventListener("resize", scheduleMeasure, options);
  window.addEventListener("scroll", scheduleMeasure, options);
  header.querySelector(".navbar").addEventListener("transitionend", event => {
    if (event.target === event.currentTarget) measure();
  }, options);
  document.fonts.ready.then(() => {
    if (!events.signal.aborted) measure();
  });
  measure();

  return () => {
    events.abort();
    clearTimeout(timer);
    cancelAnimationFrame(frame);
    dock.style.removeProperty("--sheen-opacity");
    for (const link of links) {
      link.style.removeProperty("transform");
      link.style.removeProperty("--ink-opacity");
      delete link.dataset.ink;
      link.removeAttribute("aria-label");
    }
    account.style.removeProperty("transform");
    account.style.removeProperty("--login-light");
    lens.style.removeProperty("opacity");
    lens.style.removeProperty("transform");
  };
}

function applyPreference() {
  dispose?.();
  dispose = dock && enabled.matches ? mountDock() : null;
}
enabled.addEventListener("change", applyPreference);
applyPreference();
