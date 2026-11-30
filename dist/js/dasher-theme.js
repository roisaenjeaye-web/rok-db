/* RoK Joki x Dasher Theme, Sidebar Collapse & Quick Command Engine */
(() => {
    'use strict';

    const getStoredTheme = () => localStorage.getItem('rok_theme');
    const setStoredTheme = (theme) => localStorage.setItem('rok_theme', theme);

    const resolveEffectiveTheme = (theme) => {
        if (theme === 'auto') {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return theme === 'dark' ? 'dark' : 'light';
    };

    const getPreferredTheme = () => getStoredTheme() || 'light';

    const applyTheme = (theme) => {
        document.documentElement.setAttribute('data-bs-theme', resolveEffectiveTheme(theme));
    };

    const updateThemeUI = (theme) => {
        const activeIcon = document.querySelector('.theme-icon-active');
        const activeItem = document.querySelector(`[data-bs-theme-value="${theme}"] .theme-icon`);

        if (activeIcon && activeItem) {
            activeIcon.className = activeItem.className.replace('me-2', '') + ' theme-icon-active fs-5 lh-1';
        }

        document.querySelectorAll('[data-bs-theme-value]').forEach((btn) => {
            const isActive = btn.getAttribute('data-bs-theme-value') === theme;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    };

    applyTheme(getPreferredTheme());

    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (getPreferredTheme() === 'auto') {
            applyTheme('auto');
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        updateThemeUI(getPreferredTheme());

        // Theme switchers
        document.querySelectorAll('[data-bs-theme-value]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const theme = toggle.getAttribute('data-bs-theme-value');
                setStoredTheme(theme);
                applyTheme(theme);
                updateThemeUI(theme);
            });
        });

        // Desktop sidebar collapse toggle
        document.querySelectorAll('.sidebar-toggle').forEach((btn) => {
            btn.addEventListener('click', () => {
                const isCollapsed = document.documentElement.classList.contains('collapsed');
                if (isCollapsed) {
                    document.documentElement.classList.remove('collapsed');
                    document.documentElement.classList.add('expanded');
                    localStorage.setItem('sidebarExpanded', 'true');
                } else {
                    document.documentElement.classList.add('collapsed');
                    document.documentElement.classList.remove('expanded');
                    localStorage.setItem('sidebarExpanded', 'false');
                }
            });
        });

        // Quick Navigation Search (Ctrl+K / Cmd+K)
        const quickNavModalEl = document.getElementById('modalQuickNav');
        const quickNavInput = document.getElementById('globalSearchInput');

        if (quickNavModalEl && quickNavInput) {
            quickNavModalEl.addEventListener('shown.bs.modal', () => {
                quickNavInput.value = '';
                quickNavModalEl.querySelectorAll('.quick-nav-item').forEach((el) => el.classList.remove('d-none'));
                quickNavInput.focus();
            });

            quickNavInput.addEventListener('input', () => {
                const q = quickNavInput.value.trim().toLowerCase();
                quickNavModalEl.querySelectorAll('.quick-nav-item').forEach((el) => {
                    const text = (el.textContent || '').toLowerCase();
                    el.classList.toggle('d-none', q && !text.includes(q));
                });
            });

            document.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (window.bootstrap) {
                        bootstrap.Modal.getOrCreateInstance(quickNavModalEl).toggle();
                    }
                }
            });
        }
    });
})();
