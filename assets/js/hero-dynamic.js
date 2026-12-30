// Scroll damping, maximum pointer travel in pixels and mid-flight tilt.
const SCROLL_LERP = 0.11;
const MOUSE_SHIFT_MAX = 10;
const FRAME_TILT_DEG = 2.5;

const stage = document.querySelector("#hero-stage");
const hero = stage.closest("#home");
const viewport = stage.querySelector(".hero-sticky-viewport");
const copy = stage.querySelector(".hero-copy");
const panel = stage.querySelector(".hero-story");
const frame = stage.querySelector(".hero-frame");
const photo = frame.querySelector("img");
const blend = frame.querySelector(".hero-blend");
const cream = frame.querySelector(".cream-fade");
const shadow = stage.querySelector(".hero-shadow");
const reduced = matchMedia("(prefers-reduced-motion: reduce)");
const desktop = matchMedia("(min-width: 992px)");
const mouse = matchMedia("(hover: hover) and (pointer: fine)");

let visible = false;
let flight = false;
let width, height, start, distance, targetHeight;
let progress = 0, target = 0;
let x = 0, y = 0, goalX = 0, goalY = 0;
let animation = 0, resizeTimer, events;
const clamp = n => Math.max(0, Math.min(1, n));

function phase(p, from, to) {
  const t = clamp((p - from) / (to - from));
  return t * t * (3 - 2 * t);
}

function approach(value, destination, factor) {
  return Math.abs(destination - value) < .0005 ? destination : value + (destination - value) * factor;
}

function show(element, opacity, transform) {
  element.style.opacity = opacity;
  element.style.transform = transform;
  const hidden = opacity < .15;
  if (hidden !== element.inert) {
    element.inert = hidden;
    element.style.pointerEvents = hidden ? "none" : "";
  }
}

function paint(p) {
  if (!flight) {
    photo.style.transform = `translate3d(0,${(p - .5) * 24}px,0)`;
    return;
  }
  const exit = phase(p, 0, .28);
  const travel = phase(p, .22, .78);
  const enter = phase(p, .68, 1);
  show(copy, 1 - exit, `translate3d(0,${-32 * exit}px,0)`);
  show(panel, enter, `translate3d(${42 * (1 - enter)}px,-50%,0)`);
  blend.style.opacity = (1 - .82 * exit) * (1 - travel);
  cream.style.transform = `scaleY(${1 - .05 * exit})`;
  shadow.style.opacity = phase(p, .71, .8);

  // Crop around 60% of the photograph. Move that point to the card centre at 28vw.
  const scale = 1 - .08 * travel;
  const half = .46 / (2 * .92);
  const left = (.60 - half) * travel;
  const right = (.40 - half) * travel;
  const vertical = (height - targetHeight / .92) / 2 * travel;
  const tilt = -FRAME_TILT_DEG * Math.sin(Math.PI * travel);
  frame.style.clipPath = `inset(${vertical}px ${right * 100}% ${vertical}px ${left * 100}% round calc(var(--frame-target-radius) * ${travel / scale}))`;
  frame.style.transform = `translate3d(${-31.2 * travel}%,${4 * travel}%,0) perspective(1600px) rotateY(${tilt}deg) scale(${scale})`;

  const handoff = Math.max(0, 1 - 3 * p);
  const zoom = 1.12 - .09 * travel;
  const pan = width * .024 * Math.sin(Math.PI * travel);
  photo.style.transform = `translate3d(${x * handoff + pan}px,${y * handoff}px,0) scale(${zoom})`;
}

function draw() {
  animation = 0;
  progress = approach(progress, target, SCROLL_LERP);
  x = approach(x, goalX, .08);
  y = approach(y, goalY, .08);
  paint(progress);
  if (progress !== target || x !== goalX || y !== goalY) schedule();
}

function schedule() {
  if (!animation) animation = requestAnimationFrame(draw);
}

function scroll() {
  target = clamp((scrollY - start) / distance);
  schedule();
}

function track(event) {
  if (event.pointerType !== "mouse") return;
  goalX = (1 - 2 * event.clientX / width) * MOUSE_SHIFT_MAX;
  goalY = (1 - 2 * event.clientY / height) * MOUSE_SHIFT_MAX;
  schedule();
}
function center() {
  goalX = goalY = 0;
  schedule();
}

function pause() {
  events?.abort();
  cancelAnimationFrame(animation);
  animation = goalX = goalY = x = y = 0;
}

function resume() {
  pause();
  if (!visible || reduced.matches || (desktop.matches && !flight)) return;
  events = new AbortController();
  const options = { passive:true, signal:events.signal };
  window.addEventListener("scroll", scroll, options);
  if (flight && mouse.matches) {
    viewport.addEventListener("pointermove", track, options);
    viewport.addEventListener("pointerleave", center, options);
    window.addEventListener("blur", center, options);
  }
  scroll();
}

function measure() {
  // Short landscape windows need natural flow so the search and controls remain reachable.
  flight = desktop.matches && !reduced.matches;
  hero.classList.toggle("flight", flight);
  if (flight && Math.max(copy.offsetHeight + 220, panel.offsetHeight + 150) > innerHeight) {
    flight = false;
    hero.classList.remove("flight");
  }
  width = viewport.clientWidth;
  height = viewport.clientHeight;
  targetHeight = shadow.offsetHeight;
  const bounds = (flight ? stage : frame).getBoundingClientRect();
  start = bounds.top + scrollY - (flight ? 0 : innerHeight);
  distance = Math.max(1, flight ? bounds.height - height : bounds.height + innerHeight);
  if (!flight) {
    for (const element of [copy, panel, frame, photo, blend, cream, shadow]) {
      element.removeAttribute("style");
      element.inert = false;
    }
  }
  progress = target = clamp((scrollY - start) / distance);
  if (flight) paint(progress);
  resume();
}

hero.classList.toggle("entering", scrollY === 0 && !location.hash);
measure();
window.addEventListener("resize", () => {
  clearTimeout(resizeTimer);
  resizeTimer = setTimeout(measure, 100);
});
for (const preference of [desktop, reduced, mouse]) preference.addEventListener("change", measure);
document.fonts.ready.then(measure);
if ("IntersectionObserver" in window) {
  new IntersectionObserver(([entry]) => {
    visible = entry.isIntersecting;
    hero.classList.toggle("in-view", visible);
    if (visible) resume();
    else {
      pause();
      // Finish large anchor jumps even when the browser skips the final frames.
      if (flight) {
        target = entry.boundingClientRect.top < 0 ? 1 : 0;
        progress = target;
        paint(progress);
      }
    }
  }).observe(stage);
} else {
  visible = true;
  resume();
}
