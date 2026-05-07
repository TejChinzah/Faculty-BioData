        </div><!-- end page-content -->
    </div><!-- end admin-main -->
</div><!-- end admin-layout -->

<script src="<?= BASE_URL ?>/assets/js/admin.js"></script>
<script>
// Show sidebar toggle on mobile
document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('sidebarToggle');
    if (toggle) toggle.style.display = window.innerWidth <= 900 ? 'flex' : 'none';
    window.addEventListener('resize', () => {
        if (toggle) toggle.style.display = window.innerWidth <= 900 ? 'flex' : 'none';
    });
});
</script>
</body>
</html>
