import Dropdown from 'bootstrap/js/dist/dropdown';
import Tab from 'bootstrap/js/dist/tab';
import Collapse from 'bootstrap/js/dist/collapse';
import Modal from 'bootstrap/js/dist/modal';
import Alert from 'bootstrap/js/dist/alert';
import {
    createIcons,
    AlertOctagon,
    AlertTriangle,
    Archive,
    ArrowLeftRight,
    ArrowRightCircle,
    BarChart3,
    Bell,
    BellOff,
    BookOpen,
    Camera,
    CheckCircle,
    CheckCircle2,
    CheckSquare,
    ClipboardCheck,
    ClipboardList,
    Clock,
    ClockAlert,
    Download,
    Eye,
    EyeOff,
    FileCheck,
    FileCheck2,
    FileLock2,
    FilePlus2,
    FileSpreadsheet,
    FileText,
    Filter,
    FolderPlus,
    Globe,
    Globe2,
    History,
    IdCard,
    Inbox,
    Info,
    KeyRound,
    Landmark,
    LayoutDashboard,
    List,
    ListChecks,
    Lock,
    LogOut,
    MapPin,
    Menu,
    Paperclip,
    PieChart,
    Plus,
    PlusCircle,
    PlusSquare,
    QrCode,
    Save,
    Search,
    Send,
    Settings,
    ShieldAlert,
    ShieldCheck,
    SlidersHorizontal,
    Square,
    Trash2,
    TrendingUp,
    Upload,
    UserCheck,
    UserPlus,
    Users,
    X,
} from 'lucide';

// Expose only needed Bootstrap modules (keeps bundle tiny for slow networks)
window.bootstrap = { Dropdown, Tab, Collapse, Modal, Alert };

const USED_ICONS = {
    AlertOctagon,
    AlertTriangle,
    Archive,
    ArrowLeftRight,
    ArrowRightCircle,
    BarChart3,
    Bell,
    BellOff,
    BookOpen,
    Camera,
    CheckCircle,
    CheckCircle2,
    CheckSquare,
    ClipboardCheck,
    ClipboardList,
    Clock,
    ClockAlert,
    Download,
    Eye,
    EyeOff,
    FileCheck,
    FileCheck2,
    FileLock2,
    FilePlus2,
    FileSpreadsheet,
    FileText,
    Filter,
    FolderPlus,
    Globe,
    Globe2,
    History,
    IdCard,
    Inbox,
    Info,
    KeyRound,
    Landmark,
    LayoutDashboard,
    List,
    ListChecks,
    Lock,
    LogOut,
    MapPin,
    Menu,
    Paperclip,
    PieChart,
    Plus,
    PlusCircle,
    PlusSquare,
    QrCode,
    Save,
    Search,
    Send,
    Settings,
    ShieldAlert,
    ShieldCheck,
    SlidersHorizontal,
    Square,
    Trash2,
    TrendingUp,
    Upload,
    UserCheck,
    UserPlus,
    Users,
    X,
};

const renderIcons = () => createIcons({ icons: USED_ICONS });

const ALLOWED_CONTROL_KEYS = new Set([
    'Backspace', 'Delete', 'Tab', 'Escape', 'Enter',
    'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End',
]);

document.addEventListener('DOMContentLoaded', () => {
    renderIcons();

    // ------------------------------------------------------------------
    // Site-Wide Rotating NIS Logo Page Transition (1.25s total duration)
    // ------------------------------------------------------------------
    const pageLoader = document.getElementById('nisPageLoader');
    if (pageLoader) {
        const NAV_KEY = 'nis_page_nav_ts';
        const TARGET_MS = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 400 : 1250;
        let hideTimer = null;
        let failsafeTimer = null;

        const clearTimers = () => {
            if (hideTimer) {
                window.clearTimeout(hideTimer);
                hideTimer = null;
            }
            if (failsafeTimer) {
                window.clearTimeout(failsafeTimer);
                failsafeTimer = null;
            }
        };

        const hideLoader = () => {
            clearTimers();
            pageLoader.classList.remove('is-active');
        };

        const showLoader = () => {
            clearTimers();
            pageLoader.classList.add('is-active');
            failsafeTimer = window.setTimeout(hideLoader, 3500);
        };

        const scheduleHideOnEntry = () => {
            let navStart = 0;
            try {
                navStart = parseInt(sessionStorage.getItem(NAV_KEY) || '0', 10) || 0;
                sessionStorage.removeItem(NAV_KEY);
            } catch (_) {
                navStart = 0;
            }

            const elapsed = navStart > 0 ? Math.max(0, Date.now() - navStart) : 0;
            const remaining = Math.min(1600, Math.max(0, TARGET_MS - elapsed));

            hideTimer = window.setTimeout(hideLoader, remaining);
            failsafeTimer = window.setTimeout(hideLoader, 2400);
        };

        scheduleHideOnEntry();

        // Handle browser Back/Forward bfcache restoration cleanly
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                hideLoader();
            }
        });

        // Show rotating logo transition on internal page link navigation
        document.addEventListener('click', (event) => {
            if (event.defaultPrevented) return;
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            const anchor = event.target.closest('a[href]');
            if (!anchor) return;
            if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-loader')) return;
            if (anchor.hasAttribute('data-bs-toggle')) return;
            if (anchor.target && anchor.target !== '_self') return;

            const rawHref = anchor.getAttribute('href') || '';
            if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('javascript:') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:')) {
                return;
            }

            let targetUrl;
            try {
                targetUrl = new URL(anchor.href, window.location.href);
            } catch (_) {
                return;
            }

            if (targetUrl.origin !== window.location.origin) return;

            // Skip same-page hash navigation
            if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search && targetUrl.hash) {
                return;
            }

            // Skip file downloads / exports (PDF, Excel, CSV, encrypted document downloads)
            const lowerPath = targetUrl.pathname.toLowerCase();
            if (
                lowerPath.includes('/export') ||
                lowerPath.includes('/download') ||
                targetUrl.searchParams.get('pdf') === '1'
            ) {
                return;
            }

            event.preventDefault();
            showLoader();
            try {
                sessionStorage.setItem(NAV_KEY, String(Date.now()));
            } catch (_) {}

            window.setTimeout(() => {
                window.location.assign(targetUrl.href);
            }, 90);
        });

        // Show rotating logo transition on standard form submissions (login, password change, MFA, CRUD, filters)
        document.addEventListener('submit', (event) => {
            if (event.defaultPrevented) return;
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            if (form.hasAttribute('data-no-loader') || (form.target && form.target !== '_self')) return;
            if (typeof form.checkValidity === 'function' && !form.noValidate && !form.checkValidity()) return;

            showLoader();
            try {
                sessionStorage.setItem(NAV_KEY, String(Date.now()));
            } catch (_) {}
        });
    }

    // Register static-asset Service Worker for instant loads across slow/mobile networks
    if ('serviceWorker' in navigator && window.isSecureContext) {
        navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(() => {});
    }

    // ------------------------------------------------------------------
    // Mobile App Navigation Drawer + Swipe-to-Close Gesture
    // ------------------------------------------------------------------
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

    document.querySelectorAll('[data-open-sidebar]').forEach((btn) => {
        btn.addEventListener('click', openSidebar);
    });

    if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if (backdrop) backdrop.addEventListener('click', closeSidebar);

    if (sidebar) {
        sidebar.querySelectorAll('a.nis-nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) closeSidebar();
            });
        });

        // Native mobile swipe-left to dismiss drawer
        let touchStartX = null;
        sidebar.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0]?.clientX ?? null;
        }, { passive: true });
        sidebar.addEventListener('touchend', (e) => {
            if (touchStartX === null) return;
            const deltaX = (e.changedTouches[0]?.clientX ?? touchStartX) - touchStartX;
            if (deltaX < -60) closeSidebar();
            touchStartX = null;
        }, { passive: true });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeSidebar();
    });

    // ------------------------------------------------------------------
    // Animated Multi-Image Showcase (Login, MFA & Change Password pages)
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-nis-showcase]').forEach((showcase) => {
        const slides = Array.from(showcase.querySelectorAll('[data-slide-index]'));
        const dots = Array.from(showcase.querySelectorAll('[data-showcase-dot]'));
        const thumbs = Array.from(showcase.querySelectorAll('[data-showcase-thumb]'));
        const titleEl = showcase.querySelector('[data-showcase-title]');
        const subtitleEl = showcase.querySelector('[data-showcase-subtitle]');
        const captionEl = showcase.querySelector('[data-showcase-caption]');
        const progressEl = showcase.querySelector('[data-showcase-progress]');

        if (slides.length <= 1) return;

        const intervalMs = Math.max(3000, parseInt(showcase.dataset.interval || '5000', 10));
        let current = 0;
        let timer = null;

        const restartProgress = () => {
            if (!progressEl) return;
            progressEl.classList.remove('is-running');
            void progressEl.offsetWidth; // trigger reflow for smooth restart
            progressEl.style.animationDuration = `${intervalMs}ms`;
            progressEl.classList.add('is-running');
        };

        const goToSlide = (nextIdx) => {
            const target = ((nextIdx % slides.length) + slides.length) % slides.length;
            slides.forEach((s, i) => s.classList.toggle('is-active', i === target));
            dots.forEach((d, i) => {
                d.classList.toggle('is-active', i === target);
                d.setAttribute('aria-selected', i === target ? 'true' : 'false');
            });
            thumbs.forEach((t, i) => t.classList.toggle('is-active', i === target));

            const dotMeta = dots[target];
            if (dotMeta && captionEl && titleEl && subtitleEl) {
                captionEl.classList.add('is-fading');
                window.setTimeout(() => {
                    titleEl.textContent = dotMeta.dataset.title || '';
                    subtitleEl.textContent = dotMeta.dataset.subtitle || '';
                    captionEl.classList.remove('is-fading');
                }, 180);
            }

            current = target;
            restartProgress();
        };

        const startAuto = () => {
            stopAuto();
            restartProgress();
            timer = window.setInterval(() => goToSlide(current + 1), intervalMs);
        };

        const stopAuto = () => {
            if (timer) {
                window.clearInterval(timer);
                timer = null;
            }
        };

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                goToSlide(parseInt(dot.dataset.showcaseDot || '0', 10));
                startAuto();
            });
        });

        thumbs.forEach((thumb) => {
            thumb.addEventListener('click', () => {
                goToSlide(parseInt(thumb.dataset.showcaseThumb || '0', 10));
                startAuto();
            });
        });

        showcase.addEventListener('mouseenter', stopAuto);
        showcase.addEventListener('mouseleave', startAuto);

        startAuto();
    });

    // ------------------------------------------------------------------
    // Strict Numeric / Digit-Only Input Enforcement Across Application
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-digits-only]').forEach((input) => {
        const maxLen = parseInt(input.dataset.digitsOnly || input.getAttribute('maxlength') || '0', 10);

        const sanitize = () => {
            let cleaned = input.value.replace(/[^0-9]/g, '');
            if (maxLen > 0) cleaned = cleaned.slice(0, maxLen);
            if (input.value !== cleaned) input.value = cleaned;
        };

        input.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey || e.altKey || ALLOWED_CONTROL_KEYS.has(e.key)) return;
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        });
        input.addEventListener('input', sanitize);
        input.addEventListener('paste', () => window.setTimeout(sanitize, 0));
    });

    document.querySelectorAll('[data-integer-only]').forEach((input) => {
        const sanitize = () => {
            const cleaned = input.value.replace(/[^0-9]/g, '');
            if (input.value !== cleaned) input.value = cleaned;
        };

        input.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey || e.altKey || ALLOWED_CONTROL_KEYS.has(e.key)) return;
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        });
        input.addEventListener('input', sanitize);
        input.addEventListener('paste', () => window.setTimeout(sanitize, 0));
    });

    document.querySelectorAll('[data-phone-only]').forEach((input) => {
        const sanitize = () => {
            const raw = input.value;
            const hasPlus = raw.startsWith('+');
            const digits = raw.replace(/[^0-9]/g, '').slice(0, 15);
            const cleaned = (hasPlus ? '+' : '') + digits;
            if (input.value !== cleaned) input.value = cleaned;
        };

        input.addEventListener('keydown', (e) => {
            if (e.ctrlKey || e.metaKey || e.altKey || ALLOWED_CONTROL_KEYS.has(e.key)) return;
            if (e.key === '+' && input.selectionStart === 0 && !input.value.includes('+')) return;
            if (!/^[0-9]$/.test(e.key)) {
                e.preventDefault();
            }
        });
        input.addEventListener('input', sanitize);
        input.addEventListener('paste', () => window.setTimeout(sanitize, 0));
    });

    // ------------------------------------------------------------------
    // MFA Challenge Mode Toggle (6-Digit Google Authenticator vs Recovery Code)
    // ------------------------------------------------------------------
    const mfaToggle = document.querySelector('[data-mfa-mode-toggle]');
    const mfaInput = document.querySelector('[data-mfa-code-input]');
    const mfaLabel = document.querySelector('[data-mfa-label]');
    const mfaHelp = document.querySelector('[data-mfa-help]');
    if (mfaToggle && mfaInput) {
        let recoveryMode = false;
        mfaToggle.addEventListener('click', () => {
            recoveryMode = !recoveryMode;
            mfaInput.value = '';
            if (recoveryMode) {
                mfaInput.removeAttribute('data-digits-only');
                mfaInput.setAttribute('inputmode', 'text');
                mfaInput.setAttribute('maxlength', '9');
                mfaInput.setAttribute('pattern', '[A-Za-z0-9]{4}-[A-Za-z0-9]{4}');
                mfaInput.setAttribute('placeholder', 'XXXX-XXXX');
                mfaToggle.textContent = 'Use 6-digit authenticator code';
                if (mfaLabel) mfaLabel.innerHTML = 'One-Time Recovery Code <span class="text-danger">*</span>';
                if (mfaHelp) mfaHelp.textContent = 'Enter one of your saved XXXX-XXXX backup recovery codes.';
            } else {
                mfaInput.setAttribute('data-digits-only', '6');
                mfaInput.setAttribute('inputmode', 'numeric');
                mfaInput.setAttribute('maxlength', '6');
                mfaInput.setAttribute('pattern', '[0-9]{6}');
                mfaInput.setAttribute('placeholder', '000000');
                mfaToggle.textContent = 'Use recovery code';
                if (mfaLabel) mfaLabel.innerHTML = '6-Digit Google Authenticator Code <span class="text-danger">*</span>';
                if (mfaHelp) mfaHelp.textContent = 'Enter the 6 numeric digits shown in Google Authenticator.';
            }
            mfaInput.focus();
        });
        // Re-bind dynamic filter when in TOTP numeric mode
        mfaInput.addEventListener('input', () => {
            if (!recoveryMode) {
                mfaInput.value = mfaInput.value.replace(/[^0-9]/g, '').slice(0, 6);
            } else {
                mfaInput.value = mfaInput.value.toUpperCase().replace(/[^A-Z0-9-]/g, '').slice(0, 9);
            }
        });
    }

    // ------------------------------------------------------------------
    // Password Show/Hide Toggle & Live Policy Checklist
    // ------------------------------------------------------------------
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.dataset.togglePassword;
            const field = targetId ? document.getElementById(targetId) : null;
            if (!field) return;
            const isPwd = field.type === 'password';
            field.type = isPwd ? 'text' : 'password';
            btn.innerHTML = `<i data-lucide="${isPwd ? 'eye-off' : 'eye'}" style="width:16px;height:16px;"></i>`;
            renderIcons();
        });
    });

    document.querySelectorAll('form[data-password-policy]').forEach((form) => {
        const pwd = form.querySelector('[data-policy-input]');
        const confirm = form.querySelector('[data-policy-confirm]');
        const matchEl = form.querySelector('[data-policy-match]');
        const minLen = parseInt(form.dataset.minLength || '6', 10);

        const updateChecklist = () => {
            if (!pwd) return;
            const val = pwd.value || '';
            const checks = {
                length: val.length >= minLen,
                letter: /[A-Za-z]/.test(val),
                number: /[0-9]/.test(val),
                symbol: /[^A-Za-z0-9]/.test(val),
            };
            Object.entries(checks).forEach(([key, ok]) => {
                const item = form.querySelector(`[data-check="${key}"]`);
                if (item) item.classList.toggle('is-pass', ok);
            });

            if (confirm && matchEl) {
                if (!confirm.value) {
                    matchEl.textContent = '';
                    matchEl.className = 'nis-pwd-match small mt-1';
                } else if (confirm.value === val) {
                    matchEl.textContent = '✓ Passwords match';
                    matchEl.className = 'nis-pwd-match small mt-1 is-ok';
                } else {
                    matchEl.textContent = 'Passwords do not match yet';
                    matchEl.className = 'nis-pwd-match small mt-1 is-bad';
                }
            }
        };

        if (pwd) pwd.addEventListener('input', updateChecklist);
        if (confirm) confirm.addEventListener('input', updateChecklist);
    });

    // ------------------------------------------------------------------
    // Instant Navigation Prefetch on Hover/Touch (Super Fast Across Any Network)
    // ------------------------------------------------------------------
    const prefetched = new Set();
    const prefetchUrl = (href) => {
        if (!href || prefetched.has(href) || !href.startsWith(window.location.origin)) return;
        prefetched.add(href);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.href = href;
        document.head.appendChild(link);
    };

    document.querySelectorAll('a[data-prefetch]').forEach((anchor) => {
        const trigger = () => prefetchUrl(anchor.href);
        anchor.addEventListener('pointerenter', trigger, { once: true, passive: true });
        anchor.addEventListener('touchstart', trigger, { once: true, passive: true });
    });

    // ------------------------------------------------------------------
    // Dynamic transfer-type conditional fields on Custody & Passport detail pages
    // ------------------------------------------------------------------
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
            renderIcons();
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
