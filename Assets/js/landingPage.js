(() => {
  const gallery = document.getElementById("gallery");
  const view = document.getElementById("galleryView");
  const track = document.getElementById("galleryTrack");
  const prev = document.getElementById("galleryPrev");
  const next = document.getElementById("galleryNext");

  if (!gallery || !view || !track || !prev || !next) return;

  const cards = [...track.children];
  if (!cards.length) return;

  cards.forEach((card) => track.appendChild(card.cloneNode(true)));

  let offset = 0;
  let lastTime = performance.now();
  let animationFrame;
  let paused = false;
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const speed = 0.035;

  const measurements = () => {
    const gap = parseFloat(getComputedStyle(track).gap) || 0;
    const cardWidth = cards[0]?.getBoundingClientRect().width || 0;
    return { step: cardWidth + gap, loopWidth: cards.reduce((total, card) => total + card.getBoundingClientRect().width, 0) + gap * cards.length };
  };

  const normalize = (loopWidth) => {
    if (!loopWidth) return;
    while (offset <= -loopWidth) offset += loopWidth;
    while (offset > 0) offset -= loopWidth;
  };

  const render = () => {
    track.style.transform = `translate3d(${offset}px, 0, 0)`;
  };

  const tick = (time) => {
    const delta = Math.min(time - lastTime, 50);
    lastTime = time;
    const { loopWidth } = measurements();

    if (!paused && !reduceMotion && !document.hidden) {
      offset -= delta * speed;
      normalize(loopWidth);
      render();
    }

    animationFrame = requestAnimationFrame(tick);
  };

  const move = (direction) => {
    const { step, loopWidth } = measurements();
    if (!step || !loopWidth) return;

    offset -= direction * step;
    normalize(loopWidth);
    render();
  };

  next.addEventListener("click", () => {
    move(1);
    paused = true;
    window.setTimeout(() => (paused = false), 700);
  });

  prev.addEventListener("click", () => {
    move(-1);
    paused = true;
    window.setTimeout(() => (paused = false), 700);
  });

  gallery.addEventListener("pointerenter", () => (paused = true));
  gallery.addEventListener("pointerleave", () => (paused = false));
  document.addEventListener("visibilitychange", () => {
    lastTime = performance.now();
  });

  window.addEventListener("resize", () => {
    const { loopWidth } = measurements();
    normalize(loopWidth);
    render();
  });

  render();
  animationFrame = requestAnimationFrame(tick);
})();
