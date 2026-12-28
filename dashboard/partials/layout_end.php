    </main>
</div>

<script>
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');

    function toggleSidebar(forceClose = false) {
        if (forceClose) {
            sidebar.classList.remove('open');
            sidebarOverlay.classList.remove('open');
            return;
        }
        sidebar.classList.toggle('open');
        sidebarOverlay.classList.toggle('open');
    }

    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', () => toggleSidebar());
    }
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', () => toggleSidebar(true));
    }
</script>

</body>
</html>
