import './bootstrap';
import 'bootstrap';

const isDesktop = () => window.matchMedia('(min-width: 768px)').matches;

const syncToggleExpanded = (expanded) => {
    document.getElementById('sidebarToggle')?.setAttribute('aria-expanded', String(expanded));
};

document.addEventListener('click', (event) => {
    const shell = document.getElementById('appShell');
    if (!shell) return;

    if (event.target.closest('#sidebarToggle')) {
        if (isDesktop()) {
            const collapsed = shell.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebar_collapsed', collapsed ? '1' : '0');
            syncToggleExpanded(!collapsed);
        } else {
            const opened = shell.classList.toggle('sidebar-mobile-open');
            syncToggleExpanded(opened);
        }

        return;
    }

    if (event.target.closest('#sidebarBackdrop, #sidebarClose')) {
        shell.classList.remove('sidebar-mobile-open');
        syncToggleExpanded(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        document.getElementById('appShell')?.classList.remove('sidebar-mobile-open');
        syncToggleExpanded(false);
    }
});
