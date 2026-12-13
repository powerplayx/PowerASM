/**
 * Apply the saved sidebar state before the page paints.
 */
(function () {
    'use strict';
    try {
        if (window.localStorage.getItem('asm.sidebar.collapsed') === '1') {
            document.documentElement.classList.add('is-sidebar-collapsed');
        }
        if (window.localStorage.getItem('asm.floorplan.panel.hidden') === '1') {
            document.documentElement.classList.add('is-floorplan-panel-hidden');
        }
    } catch (error) {
        // Local storage can be unavailable in private browsing.
    }
})();
