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

  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () { activate(index); });
  });

  var hash = window.location.hash;
  if (hash === '#auctionList' || hash === '#auctionForm') activate(2);
  else if (hash === '#wasteTracking') activate(1);
  else if (hash === '#wasteForm') activate(0);
})();
