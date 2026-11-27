import * as bootstrap from 'bootstrap';
import { createIcons, icons } from 'lucide';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
    // Render all Lucide icons cleanly
    createIcons({ icons });

    // Mobile Navigation Drawer Controls
    const sidebar = document.getElementById('nisSidebar');
    const backdrop = document.getElementById('nisSidebarBackdrop');
    const toggleBtn = document.getElementById('nisMenuToggle');
    const closeBtn = document.getElementById('nisSidebarClose');

    const closeSidebar = () => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('is-open');
        backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    };

    const openSidebar = () => {
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('is-open');
        backdrop.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            if (sidebar && sidebar.classList.contains('is-open')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    // Auto-close mobile drawer after selecting a navigation item
    if (sidebar) {
        sidebar.querySelectorAll('a.nis-nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            });
        });
    }

    // Close drawer with Escape key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSidebar();
        }
    });

    // Dynamic transfer-type conditional fields on Custody & Passport detail pages
    document.querySelectorAll('[data-transfer-type-select]').forEach((select) => {
        const updateVisibility = () => {
            const val = select.value;
            const form = select.closest('form');
            if (!form) return;
            const isExternal = ['formation_transfer', 'foreign_authority_transfer', 'diplomatic_mission_transfer'].includes(val);
            form.querySelectorAll('[data-internal-only]').forEach((el) => {
                el.style.display = isExternal ? 'none' : '';
            });
            form.querySelectorAll('[data-external-only]').forEach((el) => {
                el.style.display = isExternal ? '' : 'none';
            });
        };
        select.addEventListener('change', updateVisibility);
        updateVisibility();
    });

    // Dynamic additional supporting document upload rows on Registration form
    const addDocBtn = document.getElementById('addSupportingDocBtn');
    const docsContainer = document.getElementById('supportingDocsContainer');
    const docTemplate = document.getElementById('supportingDocRowTemplate');

    if (addDocBtn && docsContainer && docTemplate) {
        addDocBtn.addEventListener('click', () => {
            const clone = docTemplate.content.cloneNode(true);
            const removeBtn = clone.querySelector('[data-remove-doc-row]');
            if (removeBtn) {
                removeBtn.addEventListener('click', (e) => {
                    e.target.closest('.nis-doc-row')?.remove();
                });
            }
            docsContainer.appendChild(clone);
            createIcons({ icons });
        });
    }

    // Debounced auto-submit for search forms marked with data-debounced-search
    document.querySelectorAll('input[data-debounced-search]').forEach((input) => {
        let timer = null;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                const form = input.closest('form');
                if (form && (input.value.length === 0 || input.value.length >= 3)) {
                    form.submit();
                }
            }, 600);
        });
    });

    // Prevent double-submit on critical workflow forms
    document.querySelectorAll('form[data-prevent-double-submit]').forEach((form) => {
        form.addEventListener('submit', () => {
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.dataset.submitted) {
                btn.dataset.submitted = 'true';
                btn.setAttribute('aria-busy', 'true');
            }
        });
    });
});
