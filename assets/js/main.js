// MZU Faculty Information System - Main JS

document.addEventListener('DOMContentLoaded', () => {

    // ---- Navbar scroll effect ----
    const navbar = document.getElementById('navbar');
    if (navbar) {
        window.addEventListener('scroll', () => {
            navbar.classList.toggle('scrolled', window.scrollY > 50);
        });
    }

    // ---- Mobile nav toggle ----
    const navToggle = document.getElementById('navToggle');
    const navLinks = document.getElementById('navLinks');
    if (navToggle && navLinks) {
        navToggle.addEventListener('click', () => {
            navLinks.classList.toggle('open');
        });
    }

    // ---- Active nav link ----
    const currentPath = window.location.pathname;
    document.querySelectorAll('.nav-link').forEach(link => {
        if (link.getAttribute('href') && link.getAttribute('href').includes(currentPath.split('/').pop())) {
            link.classList.add('active');
        }
    });

    // ---- Tabs ----
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const group = btn.closest('.tab-group') || document;
            const target = btn.dataset.tab;
            group.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            group.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            const el = document.getElementById(target);
            if (el) el.classList.add('active');
        });
    });

    // ---- Animated counters ----
    const counters = document.querySelectorAll('.stat-number[data-count]');
    if (counters.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    const target = parseInt(el.dataset.count);
                    animateCounter(el, 0, target, 1800);
                    observer.unobserve(el);
                }
            });
        }, { threshold: 0.2 });
        counters.forEach(c => observer.observe(c));
    }

    function animateCounter(el, start, end, duration) {
        const startTime = performance.now();
        const update = (now) => {
            const elapsed = now - startTime;
            const progress = Math.min(elapsed / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = Math.round(start + (end - start) * eased);
            if (progress < 1) requestAnimationFrame(update);
        };
        requestAnimationFrame(update);
    }

    // ---- Live search (faculty list page) ----
    const searchInput = document.getElementById('facultySearch');
    if (searchInput) {
        searchInput.addEventListener('input', debounce(filterFaculty, 300));
    }

    function filterFaculty() {
        const q = searchInput.value.toLowerCase().trim();
        const deptFilter = document.getElementById('deptFilter')?.value || '';
        const designFilter = document.getElementById('designFilter')?.value || '';

        document.querySelectorAll('.faculty-card[data-name]').forEach(card => {
            const name = card.dataset.name || '';
            const dept = card.dataset.dept || '';
            const design = card.dataset.designation || '';
            const tags = card.dataset.tags || '';

            const matchQ = !q || name.includes(q) || dept.includes(q) || tags.includes(q);
            const matchDept = !deptFilter || dept === deptFilter;
            const matchDesign = !designFilter || design === designFilter;

            card.style.display = (matchQ && matchDept && matchDesign) ? '' : 'none';
        });
        updateNoResults();
    }

    function updateNoResults() {
        const grid = document.getElementById('facultyGrid');
        if (!grid) return;
        const visible = grid.querySelectorAll('.faculty-card:not([style*="none"])').length;
        let noRes = grid.querySelector('.no-results');
        if (visible === 0) {
            if (!noRes) {
                noRes = document.createElement('div');
                noRes.className = 'no-results empty-state';
                noRes.innerHTML = '<i class="fas fa-search"></i><h3>No results found</h3><p>Try a different search term or filter</p>';
                grid.appendChild(noRes);
            }
        } else {
            if (noRes) noRes.remove();
        }
    }

    // ---- Dept/designation filter buttons ----
    document.querySelectorAll('.filter-btn[data-dept]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.filter-btn[data-dept]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const deptFilter = document.getElementById('deptFilter');
            if (deptFilter) { deptFilter.value = btn.dataset.dept; filterFaculty(); }
        });
    });

    // ---- Scroll reveal ----
    const reveals = document.querySelectorAll('.reveal');
    if (reveals.length > 0) {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('revealed');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });
        reveals.forEach(el => revealObserver.observe(el));
    }

    // ---- Generate floating particles ----
    const particleBg = document.getElementById('particles');
    if (particleBg) {
        for (let i = 0; i < 20; i++) {
            const dot = document.createElement('div');
            dot.style.cssText = `
                position: absolute;
                width: ${Math.random() * 3 + 1}px;
                height: ${Math.random() * 3 + 1}px;
                background: rgba(0, 200, 83, ${Math.random() * 0.4 + 0.1});
                border-radius: 50%;
                top: ${Math.random() * 100}%;
                left: ${Math.random() * 100}%;
                animation: floatDot ${Math.random() * 8 + 6}s ease-in-out infinite;
                animation-delay: ${Math.random() * 5}s;
            `;
            particleBg.appendChild(dot);
        }
        const style = document.createElement('style');
        style.textContent = `
            @keyframes floatDot {
                0%, 100% { transform: translate(0, 0) scale(1); opacity: 0.5; }
                33% { transform: translate(${Math.random()*40-20}px, ${Math.random()*40-20}px) scale(1.5); opacity: 1; }
                66% { transform: translate(${Math.random()*40-20}px, ${Math.random()*40-20}px) scale(0.8); opacity: 0.3; }
            }
        `;
        document.head.appendChild(style);
    }

    // ---- Modals ----
    document.querySelectorAll('[data-modal-open]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.modalOpen);
            if (modal) modal.classList.add('open');
        });
    });
    document.querySelectorAll('[data-modal-close], .modal-close').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-overlay')?.classList.remove('open');
        });
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', e => {
            if (e.target === overlay) overlay.classList.remove('open');
        });
    });

    // ---- Delete confirm ----
    document.querySelectorAll('.confirm-delete').forEach(btn => {
        btn.addEventListener('click', e => {
            if (!confirm('Are you sure you want to delete this record? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ---- Alert auto-dismiss ----
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 300);
        }, 4000);
    });
});

function debounce(fn, delay) {
    let timer;
    return function(...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
}
