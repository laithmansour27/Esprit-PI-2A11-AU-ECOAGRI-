/* ========== 1. PRELOADER ========== */
(function preloader() {
  const preloader = document.getElementById('preloader');
  const counter = document.getElementById('counter');
  const barFill = document.getElementById('barFill');
  const stage = document.getElementById('stage');

  let progress = 0;
  const duration = 2000;
  const start = performance.now();

  function tick(now) {
    const elapsed = now - start;
    progress = Math.min(elapsed / duration, 1);
    const pct = Math.floor(progress * 100);
    counter.textContent = String(pct).padStart(2, '0');
    barFill.style.width = pct + '%';
    if (progress < 1) requestAnimationFrame(tick);
    else {
      setTimeout(() => {
        preloader.classList.add('done');
        stage.classList.add('ready');
      }, 350);
    }
  }
  requestAnimationFrame(tick);

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      preloader.classList.add('done');
      stage.classList.add('ready');
    }
  });
})();

/* ========== 2. CUSTOM CURSOR ========== */
(function cursor() {
  const dot = document.getElementById('cursorDot');
  const ring = document.getElementById('cursorRing');
  let mouseX = window.innerWidth / 2, mouseY = window.innerHeight / 2;
  let ringX = mouseX, ringY = mouseY;

  window.addEventListener('mousemove', (e) => {
    mouseX = e.clientX; mouseY = e.clientY;
    dot.style.transform = `translate(${mouseX}px, ${mouseY}px) translate(-50%, -50%)`;
  });

  function animateRing() {
    ringX += (mouseX - ringX) * 0.15;
    ringY += (mouseY - ringY) * 0.15;
    ring.style.transform = `translate(${ringX}px, ${ringY}px) translate(-50%, -50%)`;
    requestAnimationFrame(animateRing);
  }
  animateRing();

  const hoverables = document.querySelectorAll('a, button, .cta, .nav-links a, .brand');
  hoverables.forEach(el => {
    el.addEventListener('mouseenter', () => {
      ring.classList.add('hover');
      dot.classList.add('hover');
    });
    el.addEventListener('mouseleave', () => {
      ring.classList.remove('hover');
      dot.classList.remove('hover');
    });
  });
})();

/* ========== 3. PARALLAX ========== */
(function parallax() {
  const layers = document.querySelectorAll('.parallax-layer');
  let mouseX = 0, mouseY = 0, targetX = 0, targetY = 0;

  window.addEventListener('mousemove', (e) => {
    mouseX = (e.clientX / window.innerWidth - 0.5);
    mouseY = (e.clientY / window.innerHeight - 0.5);
  });

  function animate() {
    targetX += (mouseX - targetX) * 0.06;
    targetY += (mouseY - targetY) * 0.06;
    layers.forEach(layer => {
      const speed = parseFloat(layer.dataset.speed || 0.02);
      layer.style.transform = `translate3d(${targetX * window.innerWidth * speed}px, ${targetY * window.innerHeight * speed}px, 0)`;
    });
    requestAnimationFrame(animate);
  }
  animate();
})();

/* ========== 4. MAGNETIC BUTTON ========== */
(function magnetic() {
  const btn = document.getElementById('magneticBtn');
  if (!btn) return;
  const strength = 0.35;
  btn.addEventListener('mousemove', (e) => {
    const rect = btn.getBoundingClientRect();
    const x = e.clientX - rect.left - rect.width / 2;
    const y = e.clientY - rect.top - rect.height / 2;
    btn.style.transform = `translate(${x * strength}px, ${y * strength}px)`;
  });
  btn.addEventListener('mouseleave', () => {
    btn.style.transform = 'translate(0,0)';
  });
})();

/* ========== 5. COUNTERS ========== */
(function counters() {
  document.querySelectorAll('.counter').forEach((el, i) => {
    const target = parseInt(el.dataset.target, 10);
    const duration = 1400;
    const delay = 2400 + i * 150;
    const startTime = performance.now() + delay;

    function update(now) {
      const t = Math.max(0, now - startTime);
      const progress = Math.min(t / duration, 1);
      const eased = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
      el.textContent = Math.round(eased * target);
      if (progress < 1) requestAnimationFrame(update);
    }
    requestAnimationFrame(update);
  });
})();

/* ========== 6. FLOATING LEAVES ========== */
(function floatingLeaves() {
  const stage = document.getElementById('stage');
  const leafSVG = `<svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg"><path d="M20 36V20C20 10 28 4 36 3C36 14 29 20 20 20Z"/></svg>`;
  for (let i = 0; i < 14; i++) {
    const leaf = document.createElement('div');
    leaf.className = 'floating-leaf' + (Math.random() > 0.7 ? ' gold' : '');
    const size = 14 + Math.random() * 26;
    leaf.style.width = size + 'px';
    leaf.style.height = size + 'px';
    leaf.style.left = (5 + Math.random() * 90) + '%';
    leaf.style.animationDuration = (12 + Math.random() * 14) + 's';
    leaf.style.animationDelay = (Math.random() * 8) + 's';
    leaf.innerHTML = leafSVG;
    stage.appendChild(leaf);
  }
})();

/* ========== 7. CANVAS PARTICLES ========== */
(function canvasField() {
  const canvas = document.getElementById('webgl');
  const ctx = canvas.getContext('2d');
  let w, h, dpr;
  const particles = [];
  let time = 0;
  const mouse = { x: 0, y: 0, active: false };

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = canvas.width = window.innerWidth * dpr;
    h = canvas.height = window.innerHeight * dpr;
    canvas.style.width = window.innerWidth + 'px';
    canvas.style.height = window.innerHeight + 'px';
  }
  resize();
  window.addEventListener('resize', resize);

  window.addEventListener('mousemove', (e) => {
    mouse.x = e.clientX * dpr; mouse.y = e.clientY * dpr;
    mouse.active = true;
  });
  window.addEventListener('mouseleave', () => { mouse.active = false; });

  for (let i = 0; i < 100; i++) {
    particles.push({
      x: Math.random() * w, y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.18 * dpr,
      vy: (Math.random() - 0.5) * 0.18 * dpr,
      r: (Math.random() * 1.4 + 0.4) * dpr,
      alpha: Math.random() * 0.42 + 0.14,
      pulse: Math.random() * Math.PI * 2,
      hue: Math.random() > 0.72 ? 'gold' : 'green'
    });
  }

  function draw() {
    time += 0.005;
    ctx.clearRect(0, 0, w, h);

    ctx.strokeStyle = 'rgba(27, 77, 46, 0.055)';
    ctx.lineWidth = 1;
    const spacing = 85 * dpr;
    const offset = (time * 22) % spacing;
    for (let x = offset; x < w; x += spacing) {
      ctx.beginPath(); ctx.moveTo(x, 0); ctx.lineTo(x, h); ctx.stroke();
    }
    for (let y = offset; y < h; y += spacing) {
      ctx.beginPath(); ctx.moveTo(0, y); ctx.lineTo(w, y); ctx.stroke();
    }

    particles.forEach(p => {
      p.x += p.vx; p.y += p.vy; p.pulse += 0.018;
      if (p.x < 0) p.x = w; if (p.x > w) p.x = 0;
      if (p.y < 0) p.y = h; if (p.y > h) p.y = 0;

      const alpha = p.alpha * (0.6 + 0.4 * Math.sin(p.pulse));
      const color = p.hue === 'gold' ? '184, 155, 62' : '47, 138, 77';

      const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 9);
      grad.addColorStop(0, `rgba(${color}, ${alpha * 0.35})`);
      grad.addColorStop(1, `rgba(${color}, 0)`);
      ctx.fillStyle = grad;
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 9, 0, Math.PI * 2); ctx.fill();

      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${color}, ${alpha})`;
      ctx.fill();

      if (mouse.active) {
        const dx = p.x - mouse.x, dy = p.y - mouse.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        const force = 110 * dpr;
        if (dist < force && dist > 0.01) {
          const push = (1 - dist / force) * 1.6 * dpr;
          p.x += (dx / dist) * push;
          p.y += (dy / dist) * push;
        }
      }
    });

    for (let i = 0; i < particles.length; i++) {
      for (let j = i + 1; j < particles.length; j++) {
        const dx = particles[i].x - particles[j].x;
        const dy = particles[i].y - particles[j].y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        const maxDist = 150 * dpr;
        if (dist < maxDist) {
          const alpha = (1 - dist / maxDist) * 0.14;
          ctx.strokeStyle = `rgba(47, 138, 77, ${alpha})`;
          ctx.lineWidth = 0.6 * dpr;
          ctx.beginPath();
          ctx.moveTo(particles[i].x, particles[i].y);
          ctx.lineTo(particles[j].x, particles[j].y);
          ctx.stroke();
        }
      }
    }
    requestAnimationFrame(draw);
  }
  draw();
})();

/* ========== 8. CINEMATIC PAGE TRANSITION ========== */
(function pageTransition() {
  const curtain = document.getElementById('pageCurtain');
  const stage = document.getElementById('stage');
  const cta = document.getElementById('magneticBtn');
  if (!cta) return;

  cta.addEventListener('click', function(e) {
    const href = this.getAttribute('href');
    if (!href) return;
    e.preventDefault();
    stage.classList.add('exiting');
    curtain.classList.add('animate');
    setTimeout(() => window.location.href = href, 1050);
  });
})();
