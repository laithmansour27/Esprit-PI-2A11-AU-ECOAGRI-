(function () {
    'use strict';

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function animateCircles(selector, valueAttribute, radius, circleSelector) {
        document.querySelectorAll(selector).forEach(function (element) {
            const circle = element.querySelector(circleSelector);
            if (!circle) {
                return;
            }

            const percent = Math.max(0, Math.min(100, Number(element.dataset[valueAttribute]) || 0));
            const circumference = 2 * Math.PI * radius;
            circle.style.strokeDasharray = String(circumference);

            function setProgress() {
                circle.style.strokeDashoffset = String(circumference * (1 - percent / 100));
            }

            if (reduceMotion) {
                setProgress();
            } else {
                window.requestAnimationFrame(function () {
                    window.requestAnimationFrame(setProgress);
                });
            }
        });
    }

    animateCircles('.dashboard-donut', 'dashboardDonut', 30, '.dashboard-donut-fill');
    animateCircles('.dashboard-mini-donut', 'dashboardMini', 16, '.dashboard-mini-fill');

    const tabs = Array.from(document.querySelectorAll('[data-dashboard-tab]'));
    const panels = Array.from(document.querySelectorAll('.dashboard-tab-panel'));

    function activateTab(tab) {
        const targetId = tab.dataset.dashboardTab;
        tabs.forEach(function (item) {
            const isActive = item === tab;
            item.classList.toggle('is-active', isActive);
            item.setAttribute('aria-selected', String(isActive));
            item.tabIndex = isActive ? 0 : -1;
        });

        panels.forEach(function (panel) {
            const isActive = panel.id === targetId;
            panel.classList.toggle('is-active', isActive);
            panel.hidden = !isActive;
        });
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () {
            activateTab(tab);
        });

        tab.addEventListener('keydown', function (event) {
            let nextIndex = index;
            if (event.key === 'ArrowRight') {
                nextIndex = (index + 1) % tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (index - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            tabs[nextIndex].focus();
            activateTab(tabs[nextIndex]);
        });
    });

    const initialTab = tabs.find(function (tab) {
        return tab.classList.contains('is-active');
    });
    if (initialTab) {
        activateTab(initialTab);
    }
}());
