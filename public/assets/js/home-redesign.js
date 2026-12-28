/* ---------- 3. BARRE DE PROGRESSION & HEADER ---------- */
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const scrollProgress = document.getElementById('scrollProgress');
    const header = document.getElementById('header');

    function onScroll() {
      const top = window.scrollY;
      const docH = document.documentElement.scrollHeight - window.innerHeight;
      const pct = docH > 0 ? (top / docH) * 100 : 0;
      scrollProgress.style.width = pct + '%';
      header.classList.toggle('scrolled', top > 30);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    /* ---------- 4. REVEAL AU SCROLL ---------- */
    const revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
      const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      }, { threshold: 0.14, rootMargin: '0px 0px -40px 0px' });
      revealEls.forEach((el) => io.observe(el));
    } else {
      revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    /* ---------- 5. COMPTEURS ANIMÉS ---------- */
    const counters = document.querySelectorAll('.counter');
    function animateCounter(el) {
      const target = parseInt(el.dataset.target, 10);
      const duration = 1400;
      const start = performance.now();

      function tick(now) {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.floor(eased * target);
        if (p < 1) requestAnimationFrame(tick);
        else el.textContent = target;
      }
      requestAnimationFrame(tick);
    }

    if ('IntersectionObserver' in window && !prefersReduced) {
      const counterIO = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            animateCounter(entry.target);
            counterIO.unobserve(entry.target);
          }
        });
      }, { threshold: 0.5 });
      counters.forEach((c) => counterIO.observe(c));
    } else {
      counters.forEach((c) => (c.textContent = c.dataset.target));
    }

    /* ---------- 6. TILT 3D SUR LES CARTES & VISUEL ---------- */
    if (!prefersReduced && window.matchMedia('(hover: hover)').matches) {
      document.querySelectorAll('.tilt-card').forEach((card) => {
        card.addEventListener('mousemove', (e) => {
          const rect = card.getBoundingClientRect();
          const x = (e.clientX - rect.left) / rect.width - 0.5;
          const y = (e.clientY - rect.top) / rect.height - 0.5;
          card.style.transform = `translateY(-6px) rotateX(${-y * 8}deg) rotateY(${x * 8}deg)`;
        });
        card.addEventListener('mouseleave', () => {
          card.style.transform = '';
        });
      });

      const tiltVisual = document.getElementById('tiltVisual');
      const heroVisual = document.getElementById('heroVisual');
      if (tiltVisual && heroVisual) {
        heroVisual.addEventListener('mousemove', (e) => {
          const rect = heroVisual.getBoundingClientRect();
          const x = (e.clientX - rect.left) / rect.width - 0.5;
          const y = (e.clientY - rect.top) / rect.height - 0.5;
          tiltVisual.style.transform = `rotateX(${-y * 6}deg) rotateY(${x * 6}deg)`;
        });
        heroVisual.addEventListener('mouseleave', () => {
          tiltVisual.style.transform = '';
        });
      }
    }
