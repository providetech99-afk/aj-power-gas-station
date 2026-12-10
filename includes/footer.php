    <!-- HTML2Canvas Library for Image Generation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="<?php echo APP_URL; ?>/assets/js/main.js"></script>
    
    <!-- Initialize Lucide Icons -->
    <script>
        if (typeof lucide !== 'undefined') {
            lucide.createIcons();
        }
        
        // Initialize dark mode from localStorage
        if (localStorage.getItem('darkMode') === 'enabled') {
            document.documentElement.classList.add('dark');
        }
    </script>
    
    <!-- Toast Notification & Loading Container -->
    <div id="toastContainer" class="fixed top-4 right-4 z-50 space-y-2"></div>
    <div id="loadingOverlay" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-40 hidden">
        <div class="bg-white dark:bg-gray-800 rounded-lg p-8">
            <div class="spinner mx-auto mb-4"></div>
            <p class="text-gray-700 dark:text-gray-300">Loading...</p>
        </div>
    </div>
</body>
</html>
