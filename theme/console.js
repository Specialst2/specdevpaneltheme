(() => {
    const app = document.getElementById('app');
    if (!app) return;

    const mobile = window.matchMedia('(width < 48rem), (pointer: coarse)');
    const sample = document.body.classList.contains('spec-console-preview');
    const onConsole = () => sample || /^\/server\/[^/]+\/?$/.test(window.location.pathname);
    let controls;
    let collapsed = false;
    let mountFrame;

    const updateCharts = () => {
        const { terminal, charts, button } = controls;
        const resized = terminal.classList.contains('spec-console-expanded') !== collapsed;
        terminal.classList.toggle('spec-console-expanded', collapsed);
        charts.hidden = collapsed;
        button.setAttribute('aria-expanded', String(!collapsed));
        button.textContent = collapsed ? 'Show charts' : 'Hide charts';

        // Pterodactyl fits the xterm viewport on window resize.
        if (resized) window.dispatchEvent(new Event('resize'));
    };

    const mountButton = () => {
        mountFrame = 0;
        if (controls) {
            controls.button.remove();
            controls.charts.hidden = false;
            controls.terminal.classList.remove('spec-console-expanded');
            controls = undefined;
        }
        if (!mobile.matches || !onConsole()) return;

        const row = app.querySelector('section > div > .grid-cols-4:has(> div > h1) + .grid-cols-4');
        const terminal = row?.querySelector(':scope > div:first-child > div:has(> div > .h-full)');
        const charts = row?.nextElementSibling;
        if (!terminal || !charts?.matches('.grid:has(> div > div > h3)')) return;

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'spec-console-charts-toggle';
        if (!charts.id) charts.id = 'spec-console-charts';
        button.setAttribute('aria-controls', charts.id);
        button.addEventListener('click', () => {
            collapsed = !collapsed;
            updateCharts();
        });

        controls = { terminal, charts, button };
        terminal.prepend(button);
        updateCharts();
    };

    const scheduleMount = () => {
        const onMobileConsole = mobile.matches && onConsole();
        const mounted = controls?.button.isConnected && controls.charts.isConnected;
        if (!mountFrame && (onMobileConsole ? !mounted : controls)) {
            mountFrame = window.requestAnimationFrame(mountButton);
        }
    };

    new MutationObserver(scheduleMount).observe(app, { childList: true, subtree: true });
    mobile.addEventListener('change', scheduleMount);
    scheduleMount();

    const viewport = window.visualViewport;
    if (!viewport) return;

    let docked;
    let viewportFrame;
    const alignCommand = () => {
        viewportFrame = 0;
        const input = document.activeElement;
        const focusedCommand = mobile.matches && onConsole() && app.contains(input)
            && input.matches('input[aria-label="Console command input."]:enabled');
        // The keyboard can shrink the visible area while fixed positioning still uses the layout viewport.
        const keyboardHeight = focusedCommand && viewport.scale === 1 ? window.innerHeight - viewport.height : 0;
        const command = keyboardHeight > 80 ? input.parentElement : null;

        if (docked && docked !== command) {
            docked.classList.remove('spec-console-command-docked');
            docked.style.removeProperty('--spec-console-keyboard-inset');
        }
        docked = command;
        if (docked) {
            const inset = Math.max(0, Math.round(keyboardHeight - viewport.offsetTop));
            docked.style.setProperty('--spec-console-keyboard-inset', `${inset}px`);
            docked.classList.add('spec-console-command-docked');
        }
    };

    const scheduleAlignment = () => {
        if (!viewportFrame) viewportFrame = window.requestAnimationFrame(alignCommand);
    };

    app.addEventListener('focusin', scheduleAlignment);
    app.addEventListener('focusout', scheduleAlignment);
    viewport.addEventListener('resize', scheduleAlignment);
    viewport.addEventListener('scroll', scheduleAlignment);
    mobile.addEventListener('change', scheduleAlignment);
})();
