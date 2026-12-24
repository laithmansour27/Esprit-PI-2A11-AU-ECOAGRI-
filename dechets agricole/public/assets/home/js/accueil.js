/* ========== 1. NAVBAR ========== */
(function navbar() {
  const nav = document.getElementById('navbar');
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 12);
  }, { passive: true });

  const menuBtn = document.getElementById('menuBtn');
  const navLinks = document.getElementById('navLinks');
  menuBtn.addEventListener('click', () => navLinks.classList.toggle('open'));

  const links = document.querySelectorAll('.nav-links a');
  links.forEach(link => {
    link.addEventListener('click', () => {
      links.forEach(l => l.classList.remove('active'));
      link.classList.add('active');
      navLinks.classList.remove('open');
    });
  });
})();

/* ========== 2. TILT CARD ========== */
(function tiltCard() {
  const card = document.getElementById('sceneCard');
  const visual = document.querySelector('.hero-visual');
  if (!card) return;
  let targetRX = 0, targetRY = 0, currentRX = 0, currentRY = 0;

  window.addEventListener('mousemove', (e) => {
    const rect = visual.getBoundingClientRect();
    const cx = rect.left + rect.width / 2;
    const cy = rect.top + rect.height / 2;
    const dx = (e.clientX - cx) / window.innerWidth;
    const dy = (e.clientY - cy) / window.innerHeight;
    targetRY = dx * 10;
    targetRX = -dy * 10;
  });

  function animate() {
    currentRX += (targetRX - currentRX) * 0.08;
    currentRY += (targetRY - currentRY) * 0.08;
    card.style.transform = `perspective(900px) rotateX(${currentRX}deg) rotateY(${currentRY}deg)`;
    requestAnimationFrame(animate);
  }
  animate();
})();

/* ========== 3. MAGNETIC BUTTON ========== */
(function magneticBtn() {
  const btn = document.getElementById('ctaBtn');
  if (!btn) return;
  btn.addEventListener('mousemove', (e) => {
    const rect = btn.getBoundingClientRect();
    const x = e.clientX - rect.left - rect.width / 2;
    const y = e.clientY - rect.top - rect.height / 2;
    btn.style.transform = `translate(${x * 0.22}px, ${y * 0.28}px) translateY(-3px)`;
  });
  btn.addEventListener('mouseleave', () => { btn.style.transform = ''; });
})();

/* ========== 4. SCROLL REVEAL ========== */
(function scrollReveal() {
  const items = document.querySelectorAll('.reveal');
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        const siblings = Array.from(entry.target.parentNode.children);
        const delay = (siblings.indexOf(entry.target) % 4) * 90;
        setTimeout(() => entry.target.classList.add('visible'), delay);
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.15 });
  items.forEach(el => observer.observe(el));
})();

/* ========== 5. FLOATING LEAVES ========== */
(function floatingLeaves() {
  const layer = document.getElementById('leafLayer');
  const leafSVG = `
    <svg viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%">
      <path d="M20 36V20C20 10 28 4 36 3C36 14 29 20 20 20Z" fill="#7fb587"/>
      <path d="M20 20C20 12 14 7 8 6C8 14 14 20 20 20Z" fill="#3f764a"/>
    </svg>`;
  for (let i = 0; i < 12; i++) {
    const leaf = document.createElement('div');
    leaf.className = 'float-leaf';
    const size = 14 + Math.random() * 20;
    leaf.style.width = size + 'px';
    leaf.style.height = size + 'px';
    leaf.style.left = (Math.random() * 96) + '%';
    leaf.style.animationDuration = (14 + Math.random() * 14) + 's';
    leaf.style.animationDelay = (Math.random() * 12) + 's';
    leaf.innerHTML = leafSVG;
    layer.appendChild(leaf);
  }
})();

/* ========== 6. AMBIENT CANVAS ========== */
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

  for (let i = 0; i < 60; i++) {
    particles.push({
      x: Math.random() * w, y: Math.random() * h,
      vx: (Math.random() - 0.5) * 0.22 * dpr,
      vy: (Math.random() - 0.5) * 0.22 * dpr,
      r: (Math.random() * 1.6 + 0.5) * dpr,
      alpha: Math.random() * 0.35 + 0.12,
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

/* ========== 7. BACK TO WELCOME PAGE ========== */
(function backToWelcome() {
  const backLink = document.querySelector('[data-back-link]');
  if (!backLink) return;
  backLink.addEventListener('click', function(e) {
    e.preventDefault();
    const href = this.getAttribute('href');
    if (!href) return;
    document.body.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    document.body.style.opacity = '0';
    document.body.style.transform = 'translateY(-14px)';
    setTimeout(() => window.location.href = href, 500);
  });
})();

/* ========== 8. SMOOTH NAVIGATION TO LOGIN PAGE ========== */
(function smoothLoginLinks() {
  document.querySelectorAll('[data-login-link]').forEach(link => {
    link.addEventListener('click', function(e) {
      e.preventDefault();
      const href = this.getAttribute('href');
      document.body.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
      document.body.style.opacity = '0';
      document.body.style.transform = 'translateY(-14px)';
      setTimeout(() => window.location.href = href, 500);
    });
  });
})();
