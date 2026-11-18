/* No referrer, cookies or storage: the same cached HTML supports every context. */
(function () {
    'use strict';
    var config = window.cdcServiceNavigation;
    var root = document.documentElement;
    if (!config) return;

    function selectGroup() {
        var group = 'default';
        if (location.pathname === config.path && window.URLSearchParams) {
            var params = new URLSearchParams(location.search);
            var values = params.getAll('service_context');
            var arrayKey = false;
            params.forEach(function (value, key) {
                if (key.indexOf('service_context[') === 0) arrayKey = true;
            });
            if (!arrayKey && values.length === 1 && Object.prototype.hasOwnProperty.call(config.contexts, values[0])) {
                group = config.contexts[values[0]];
            }
        }
        root.setAttribute('data-cdc-service-context', group);
        // History traversal must not leave keyboard focus in a newly hidden group.
        var active = document.activeElement;
        var widget = active && active.closest && active.closest('[data-cdc-context-group]');
        if (widget && getComputedStyle(widget).display === 'none') {
            var main = document.getElementById('main');
            if (main) { main.tabIndex = -1; main.focus({ preventScroll: true }); }
        }
    }
    selectGroup();
    window.addEventListener('pageshow', selectGroup);
    window.addEventListener('popstate', selectGroup);

    document.addEventListener('DOMContentLoaded', function () {
        var desktop = window.matchMedia('(min-width: 800px)');
        Array.prototype.forEach.call(document.querySelectorAll('[data-cdc-context-group]'), function (widget) {
            var heading = widget.querySelector('.title--widget');
            var menu = widget.querySelector('ul.menu');
            if (!heading || !menu) return;
            var button = document.createElement('button');
            var expanded = false;
            button.type = 'button';
            button.className = 'menu__toggle--page';
            button.textContent = heading.textContent + ' Menu';
            button.setAttribute('aria-controls', menu.id);
            heading.parentNode.appendChild(button);
            widget.setAttribute('data-cdc-menu-ready', '');
            function update() {
                var open = desktop.matches || expanded;
                button.hidden = desktop.matches;
                button.setAttribute('aria-expanded', String(open));
                menu.hidden = !open;
                button.classList.toggle('active', open);
                menu.classList.toggle('active', open);
            }
            button.addEventListener('click', function () { expanded = !expanded; update(); });
            if (desktop.addEventListener) desktop.addEventListener('change', update);
            else desktop.addListener(update);
            update();
        });
    });
})();
