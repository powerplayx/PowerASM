/**
 * Area Smart Reservation — progressive UI behaviour.
 * Everything degrades gracefully without JavaScript.
 */
(function () {
    'use strict';

    var body = document.body;
    var root = document.documentElement;
    var collapseButton = document.querySelector('[data-sidebar-collapse]');
    var sidebarKey = 'asm.sidebar.collapsed';

    function setSidebarCollapsed(collapsed, persist) {
        root.classList.toggle('is-sidebar-collapsed', collapsed);

        if (collapseButton) {
            collapseButton.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            collapseButton.setAttribute('aria-label', collapsed ? 'Show sidebar' : 'Hide sidebar');
            collapseButton.setAttribute('title', collapsed ? 'Show sidebar' : 'Hide sidebar');
        }

        if (persist) {
            try {
                window.localStorage.setItem(sidebarKey, collapsed ? '1' : '0');
            } catch (error) {
                // Local storage can be unavailable in private browsing.
            }
        }

        window.setTimeout(function () {
            window.dispatchEvent(new Event('resize'));
        }, 240);
    }

    if (collapseButton) {
        setSidebarCollapsed(root.classList.contains('is-sidebar-collapsed'), false);
        collapseButton.addEventListener('click', function () {
            setSidebarCollapsed(!root.classList.contains('is-sidebar-collapsed'), true);
        });
    }

    /* ---------------------------------------------------------------
     | Fullscreen
     * ------------------------------------------------------------ */
    var fullscreenButton = document.querySelector('[data-fullscreen-toggle]');
    var docElement = document.documentElement;
    var requestFullscreen = docElement.requestFullscreen
        || docElement.webkitRequestFullscreen
        || docElement.msRequestFullscreen;

    function fullscreenElement() {
        return document.fullscreenElement
            || document.webkitFullscreenElement
            || document.msFullscreenElement
            || null;
    }

    function updateFullscreenState() {
        var active = !!fullscreenElement();
        body.classList.toggle('is-fullscreen', active);

        if (fullscreenButton) {
            fullscreenButton.setAttribute('aria-pressed', active ? 'true' : 'false');
            fullscreenButton.setAttribute('aria-label', active ? 'Exit fullscreen' : 'Enter fullscreen');
            fullscreenButton.setAttribute('title', active ? 'Exit fullscreen' : 'Enter fullscreen');
        }

        window.setTimeout(function () {
            window.dispatchEvent(new Event('resize'));
        }, 120);
    }

    if (fullscreenButton) {
        if (!requestFullscreen) {
            fullscreenButton.hidden = true;
        } else {
            updateFullscreenState();

            fullscreenButton.addEventListener('click', function () {
                if (fullscreenElement()) {
                    var exit = document.exitFullscreen
                        || document.webkitExitFullscreen
                        || document.msExitFullscreen;
                    if (exit) {
                        var result = exit.call(document);
                        if (result && typeof result.catch === 'function') {
                            result.catch(function () {});
                        }
                    }
                    return;
                }

                try {
                    var result = requestFullscreen.call(docElement);
                    if (result && typeof result.catch === 'function') {
                        result.catch(function () {});
                    }
                } catch (error) {
                    // Fullscreen can be blocked by browser policy.
                }
            });

            document.addEventListener('fullscreenchange', updateFullscreenState);
            document.addEventListener('webkitfullscreenchange', updateFullscreenState);
            document.addEventListener('MSFullscreenChange', updateFullscreenState);
        }
    }

    /* ---------------------------------------------------------------
     | Mobile sidebar
     * ------------------------------------------------------------ */
    var openers = document.querySelectorAll('[data-sidebar-open]');
    var closers = document.querySelectorAll('[data-sidebar-close]');
    var scrim = document.querySelector('.sidebar-scrim');

    function setSidebar(open) {
        body.classList.toggle('is-sidebar-open', open);
        document.documentElement.style.overflow = open ? 'hidden' : '';
        if (scrim) {
            scrim.hidden = !open;
        }
    }

    openers.forEach(function (button) {
        button.addEventListener('click', function () {
            setSidebar(true);
        });
    });

    closers.forEach(function (element) {
        element.addEventListener('click', function () {
            setSidebar(false);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            setSidebar(false);
            closeUserMenu();
        }
    });

    // Close the sidebar when a navigation link is chosen.
    document.querySelectorAll('.sidebar .nav-link').forEach(function (link) {
        link.addEventListener('click', function () {
            if (window.matchMedia('(max-width: 1080px)').matches) {
                setSidebar(false);
            }
        });
    });

    /* ---------------------------------------------------------------
     | User menu (native <details>): close on outside click
     * ------------------------------------------------------------ */
    var userMenu = document.querySelector('.user-menu');

    function closeUserMenu() {
        if (userMenu && userMenu.hasAttribute('open')) {
            userMenu.removeAttribute('open');
        }
    }

    if (userMenu) {
        document.addEventListener('click', function (event) {
            if (!userMenu.contains(event.target)) {
                closeUserMenu();
            }
        });
    }

    /* ---------------------------------------------------------------
     | Password visibility toggle
     * ------------------------------------------------------------ */
    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            if (!input) {
                return;
            }

            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            button.classList.toggle('is-active', show);
        });
    });

    /* ---------------------------------------------------------------
     | Destructive action confirmation
     * ------------------------------------------------------------ */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    /* ---------------------------------------------------------------
     | Auto-submitting selects (filters)
     * ------------------------------------------------------------ */
    document.querySelectorAll('[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    /* ---------------------------------------------------------------
     | Flash messages: dismiss and auto-hide
     * ------------------------------------------------------------ */
    document.querySelectorAll('[data-flash]').forEach(function (flash) {
        var closeButton = flash.querySelector('[data-flash-close]');
        var stack = flash.closest('.flash-stack');

        function hide() {
            if (flash.classList.contains('is-hiding')) {
                return;
            }
            flash.classList.add('is-hiding');
            window.setTimeout(function () {
                flash.remove();
                if (stack && !stack.querySelector('[data-flash]')) {
                    stack.remove();
                }
            }, 240);
        }

        if (closeButton) {
            closeButton.addEventListener('click', hide);
        }

        window.setTimeout(hide, 6000);
    });

    /* ---------------------------------------------------------------
     | Reservation form: live area hint and time sanity
     * ------------------------------------------------------------ */
    var areaSelect = document.querySelector('[data-area-select]');
    var areaHint = document.querySelector('[data-area-hint]');

    function updateAreaHint() {
        if (!areaSelect || !areaHint) {
            return;
        }

        var option = areaSelect.options[areaSelect.selectedIndex];
        if (!option) {
            return;
        }

        var name = areaHint.querySelector('strong');
        var detail = areaHint.querySelector('p > span');
        var dot = areaHint.querySelector('.area-hint__dot');

        if (name) {
            name.textContent = option.getAttribute('data-name') || option.textContent;
        }
        if (detail) {
            detail.textContent = 'Up to ' + (option.getAttribute('data-capacity') || '—') +
                ' people · ' + (option.getAttribute('data-opens') || '') +
                '–' + (option.getAttribute('data-closes') || '');
        }

        var color = option.getAttribute('data-color');
        if (dot && color) {
            areaHint.style.setProperty('--area-color', color);
        }
    }

    if (areaSelect) {
        areaSelect.addEventListener('change', updateAreaHint);
        updateAreaHint();
    }

    var startInput = document.getElementById('start_time');
    var endInput = document.getElementById('end_time');

    if (startInput && endInput) {
        startInput.addEventListener('change', function () {
            if (startInput.value) {
                endInput.min = startInput.value;
                if (endInput.value && endInput.value <= startInput.value) {
                    var parts = startInput.value.split(':');
                    var minutes = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + 60;
                    minutes = Math.min(minutes, 23 * 60 + 59);
                    endInput.value = String(Math.floor(minutes / 60)).padStart(2, '0') + ':' +
                        String(minutes % 60).padStart(2, '0');
                }
            }
        });
    }

    var dateInput = document.getElementById('date');
    if (dateInput) {
        var syncMinEnd = function () {
            if (startInput && startInput.value) {
                endInput.min = startInput.value;
            }
        };
        dateInput.addEventListener('change', syncMinEnd);
        syncMinEnd();
    }
})();
