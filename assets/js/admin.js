// MZU Faculty Information System - Admin JS

document.addEventListener('DOMContentLoaded', () => {

    // ---- Sidebar toggle (mobile) ----
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('adminSidebar');
    if (sidebarToggle && sidebar) {
        sidebarToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', e => {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !sidebarToggle.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // ---- Active sidebar link ----
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.sidebar-link').forEach(link => {
        const href = link.getAttribute('href') || '';
        if (href.includes(currentPage) && currentPage !== '') link.classList.add('active');
    });

    // ---- Photo preview ----
    const photoInput = document.getElementById('photoInput');
    const photoPreview = document.getElementById('photoPreview');
    if (photoInput && photoPreview) {
        photoInput.addEventListener('change', e => {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = ev => {
                    photoPreview.src = ev.target.result;
                    photoPreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // ---- Dynamic rows (qualifications, publications, etc.) ----
    document.querySelectorAll('[data-add-row]').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.dataset.addRow;
            const template = document.getElementById(target + '_template');
            const container = document.getElementById(target + '_container');
            if (template && container) {
                const count = container.querySelectorAll('.dynamic-row').length;
                const clone = template.innerHTML.replace(/__INDEX__/g, count);
                const div = document.createElement('div');
                div.className = 'dynamic-row';
                div.innerHTML = clone;
                container.appendChild(div);
                attachRemoveHandlers(div);
            }
        });
    });

    function attachRemoveHandlers(container) {
        container.querySelectorAll('.remove-row').forEach(btn => {
            btn.addEventListener('click', () => btn.closest('.dynamic-row').remove());
        });
    }

    document.querySelectorAll('.dynamic-row').forEach(row => attachRemoveHandlers(row));

    // ---- Delete confirm ----
    document.querySelectorAll('.confirm-delete').forEach(btn => {
        btn.addEventListener('click', e => {
            if (!confirm('Are you sure you want to delete this? This action cannot be undone.')) {
                e.preventDefault();
            }
        });
    });

    // ---- Alert auto-dismiss ----
    document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 4000);
    });

    // ---- Search in admin tables ----
    const tableSearch = document.getElementById('tableSearch');
    if (tableSearch) {
        tableSearch.addEventListener('input', () => {
            const q = tableSearch.value.toLowerCase();
            document.querySelectorAll('.data-table tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }

    // ---- Modals ----
    document.querySelectorAll('[data-modal-open]').forEach(btn => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.modalOpen;
            document.getElementById(id)?.classList.add('open');
        });
    });
    document.querySelectorAll('.modal-close, [data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-overlay')?.classList.remove('open');
        });
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', e => { if (e.target === overlay) overlay.classList.remove('open'); });
    });

    // ---- Form validation ----
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', e => {
            let valid = true;
            form.querySelectorAll('[required]').forEach(field => {
                field.classList.remove('form-error-border');
                if (!field.value.trim()) {
                    field.classList.add('form-error-border');
                    valid = false;
                }
            });
            if (!valid) {
                e.preventDefault();
                showAlert('Please fill in all required fields.', 'error');
                form.querySelector('.form-error-border')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });

    function showAlert(msg, type = 'success') {
        const existing = document.querySelector('.floating-alert');
        if (existing) existing.remove();
        const div = document.createElement('div');
        div.className = `alert alert-${type} floating-alert`;
        div.style.cssText = 'position:fixed;top:80px;right:24px;z-index:9999;min-width:280px;animation:slideIn 0.3s ease;';
        div.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${msg}`;
        document.body.appendChild(div);
        setTimeout(() => { div.style.opacity = '0'; setTimeout(() => div.remove(), 300); }, 4000);
    }

    // ---- Stats number animation ----
    document.querySelectorAll('.stat-card-value[data-count]').forEach(el => {
        const target = parseInt(el.dataset.count);
        let current = 0;
        const increment = Math.ceil(target / 40);
        const timer = setInterval(() => {
            current = Math.min(current + increment, target);
            el.textContent = current;
            if (current >= target) clearInterval(timer);
        }, 30);
    });
});
