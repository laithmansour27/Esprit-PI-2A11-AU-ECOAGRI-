(function () {
  var tabs = document.querySelectorAll('.mp-top-tabs .mp-top-tab');
  if (tabs.length < 2) return;

  function activate(index) {
    tabs.forEach(function (tab, i) {
      if (i === index) {
        tab.classList.add('active');
        tab.setAttribute('aria-current', 'page');
      } else {
        tab.classList.remove('active');
        tab.removeAttribute('aria-current');
      }
    });
  }

  var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var progress = document.getElementById('scrollProgress');
  var tabByTarget = {
    '#sec-gestion': 0,
    '#wasteForm': 0,
    '#wasteTracking': 1,
    '#sec-encheres': 2,
    '#auctionList': 2,
    '#auctionForm': 2
  };

  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function (event) {
      var target = document.querySelector(tab.getAttribute('href'));
      if (!target) return;
      event.preventDefault();
      activate(index);
      target.scrollIntoView({
        behavior: reducedMotion ? 'auto' : 'smooth',
        block: 'start'
      });
      window.history.replaceState(null, '', tab.getAttribute('href'));
    });
  });

  document.querySelectorAll('.dechets-module .btn-pill-dark[href^="#"]').forEach(function (link) {
    link.addEventListener('click', function (event) {
      var target = document.querySelector(link.getAttribute('href'));
      if (!target) return;
      event.preventDefault();
      var index = tabByTarget[link.getAttribute('href')];
      if (typeof index === 'number') activate(index);
      target.scrollIntoView({
        behavior: reducedMotion ? 'auto' : 'smooth',
        block: 'start'
      });
      window.history.replaceState(null, '', link.getAttribute('href'));
    });
  });

  function updateProgress() {
    if (!progress) return;
    var documentHeight = document.documentElement.scrollHeight - window.innerHeight;
    var percentage = documentHeight > 0 ? (window.scrollY / documentHeight) * 100 : 0;
    progress.style.width = percentage + '%';
  }

  window.addEventListener('scroll', updateProgress, { passive: true });
  updateProgress();

  var hash = window.location.hash;
  if (hash === '#sec-encheres' || hash === '#auctionList' || hash === '#auctionForm') activate(2);
  else if (hash === '#wasteTracking') activate(1);
  else if (hash === '#sec-gestion' || hash === '#wasteForm') activate(0);
})();
