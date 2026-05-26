            <footer style="margin-top: 3rem; padding: 1.5rem 0; text-align: center; color: var(--gray-500); font-size: 0.85rem; border-top: 1px solid var(--gray-200);">
                <p>สงวนสิทธิ์ กองการประปา เทศบาลนครภูเก็ต @2026 จัดทำและพัฒนาโดย นายบัณฑิต ปานแก้ว นักวิชาการคอมพิวเตอร์ชำนาญการ</p>
            </footer>
        </main>
    </div>
    
    <script>
        document.getElementById('toggleSidebar')?.addEventListener('click', function() {
            document.querySelector('.sidebar')?.classList.add('open');
            document.getElementById('sidebarOverlay')?.classList.add('active');
        });

        const closeSidebar = () => {
            document.querySelector('.sidebar')?.classList.remove('open');
            document.getElementById('sidebarOverlay')?.classList.remove('active');
        };

        document.getElementById('closeSidebar')?.addEventListener('click', closeSidebar);
        document.getElementById('sidebarOverlay')?.addEventListener('click', closeSidebar);
    </script>
    <script src="../assets/js/app.js"></script>
</body>
</html>
