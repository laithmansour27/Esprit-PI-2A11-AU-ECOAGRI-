const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const scrollProgress = document.getElementById('scrollProgress');
function updateProjectProgress() {
  const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
  scrollProgress.style.width = (maxScroll > 0 ? window.scrollY / maxScroll * 100 : 0) + '%';
}
window.addEventListener('scroll', updateProjectProgress, { passive: true });
updateProjectProgress();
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
      }, { threshold: 0.15, rootMargin: '0px 0px -40px 0px' });
      revealEls.forEach((el) => io.observe(el));
    } else {
      revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    /* ---------- 5. TILT 3D DOUX SUR LES CARTES 01/02 ---------- */
    if (!prefersReduced && window.matchMedia('(hover: hover)').matches) {
      document.querySelectorAll('.tilt-card').forEach((card) => {
        card.addEventListener('mousemove', (e) => {
          const rect = card.getBoundingClientRect();
          const x = (e.clientX - rect.left) / rect.width - 0.5;
          const y = (e.clientY - rect.top) / rect.height - 0.5;
          card.style.transform = `translateY(-6px) rotateX(${-y * 7}deg) rotateY(${x * 7}deg)`;
        });
        card.addEventListener('mouseleave', () => {
          card.style.transform = '';
        });
      });
    }
