/* ========== 1. FLOATING LEAVES ========== */
(function floatingLeaves() {
  const layer = document.getElementById('leafLayer');
  const leafSVG = `
    <svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
      <path d="M20 36V20C20 10 28 4 36 3C36 14 29 20 20 20Z" fill="#7fb587"/>
      <path d="M20 20C20 12 14 7 8 6C8 14 14 20 20 20Z" fill="#3f764a"/>
    </svg>`;
  for (let i = 0; i < 10; i++) {
    const leaf = document.createElement('div');
    leaf.className = 'float-leaf';
    const size = 14 + Math.random() * 18;
    leaf.style.width = size + 'px';
    leaf.style.height = size + 'px';
    leaf.style.left = (Math.random() * 96) + '%';
    leaf.style.animationDuration = (14 + Math.random() * 14) + 's';
    leaf.style.animationDelay = (Math.random() * 12) + 's';
    leaf.innerHTML = leafSVG;
    layer.appendChild(leaf);
  }
})();

/* ========== 2. AMBIENT CANVAS ========== */
(function ambientCanvas() {
  const canvas = document.getElementById('bg-canvas');
  const ctx = canvas.getContext('2d');
  let w, h, dpr;
  const particles = [];

  function resize() {
    dpr = Math.min(window.devicePixelRatio || 1, 2);
    w = canvas.width = window.innerWidth * dpr;
    h = canvas.height = window.innerHeight * dpr;
    canvas.style.width = window.innerWidth + 'px';
    canvas.style.height = window.innerHeight + 'px';
  }
  resize();
  window.addEventListener('resize', resize);

  for (let i = 0; i < 50; i++) {
    particles.push({
      x: Math.random() * w, y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.2 * dpr,
      vy: (Math.random() - 0.5) * 0.2 * dpr,
      r: (Math.random() * 1.5 + 0.5) * dpr,
      alpha: Math.random() * 0.32 + 0.12,
      pulse: Math.random() * Math.PI * 2,
      gold: Math.random() > 0.78
    });
  }

  function draw() {
    ctx.clearRect(0, 0, w, h);
    particles.forEach(p => {
      p.x += p.vx; p.y += p.vy; p.pulse += 0.016;
      if (p.x < 0) p.x = w; if (p.x > w) p.x = 0;
      if (p.y < 0) p.y = h; if (p.y > h) p.y = 0;

      const alpha = p.alpha * (0.55 + 0.45 * Math.sin(p.pulse));
      const rgb = p.gold ? '212, 189, 106' : '79, 146, 98';

      const grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 8);
      grad.addColorStop(0, `rgba(${rgb}, ${alpha * 0.38})`);
      grad.addColorStop(1, `rgba(${rgb}, 0)`);
      ctx.fillStyle = grad;
      ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 8, 0, Math.PI * 2); ctx.fill();

      ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${rgb}, ${alpha})`;
      ctx.fill();
    });
    requestAnimationFrame(draw);
  }
  draw();
})();

/* ========== 4. BACK TO HOMEPAGE ========== */
document.querySelector('[data-back-link]')?.addEventListener('click', function(e) {
  e.preventDefault();
  const href = this.getAttribute('href');
  document.body.style.transition = 'opacity 0.45s ease, transform 0.45s ease';
  document.body.style.opacity = '0';
  document.body.style.transform = 'translateY(-14px)';
  setTimeout(() => window.location.href = href, 450);
});

