<!-- Top Navigation Bar -->
<div class="bg-white dark:bg-gray-800 shadow-md h-16 fixed top-0 right-0 left-0 lg:left-64 z-30 no-print">
    <div class="h-full px-6 flex items-center justify-between">
        <!-- Left: Mobile menu button & Search -->
        <div class="flex items-center gap-4 flex-1">
            <!-- Mobile Menu Toggle -->
            <button id="mobileSidebarToggle" class="lg:hidden text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                <i data-lucide="menu" class="w-6 h-6"></i>
            </button>
            
            <!-- Search Bar -->
            <div class="hidden md:flex items-center flex-1 max-w-md">
                <div class="relative w-full">
                    <input 
                        type="text" 
                        id="globalSearch"
                        placeholder="Search products, customers, transactions..."
                        class="w-full pl-10 pr-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-blue-500 dark:bg-gray-700 dark:text-white"
                    >
                    <i data-lucide="search" class="w-5 h-5 absolute left-3 top-2.5 text-gray-400"></i>
                </div>
            </div>
        </div>
        
        <!-- Right: Date/Time, Notifications, Theme Toggle, User Profile -->
        <div class="flex items-center gap-4">
            <!-- Current Date & Time -->
            <div class="hidden md:flex flex-col items-end text-sm">
                <span id="currentDate" class="text-gray-700 dark:text-gray-300 font-medium"></span>
                <span id="currentTime" class="text-gray-500 dark:text-gray-400 text-xs"></span>
            </div>
            
            <!-- Notifications -->
            <button class="relative text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                <i data-lucide="bell" class="w-6 h-6"></i>
                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-5 h-5 flex items-center justify-center">3</span>
            </button>
            
            <!-- Theme Toggle -->
            <button id="themeToggle" class="text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white">
                <i data-lucide="sun" class="w-6 h-6 dark:hidden"></i>
                <i data-lucide="moon" class="w-6 h-6 hidden dark:inline"></i>
            </button>
            
            <!-- User Profile Dropdown -->
            <div class="relative">
                <button id="userMenuButton" class="flex items-center gap-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg px-3 py-2">
                    <div class="w-8 h-8 bg-blue-600 rounded-full flex items-center justify-center text-white font-semibold">
                        <?php echo strtoupper(substr($_SESSION['full_name'], 0, 1)); ?>
                    </div>
                    <div class="hidden md:block text-left">
                        <p class="text-sm font-medium text-gray-700 dark:text-gray-300"><?php echo $_SESSION['full_name']; ?></p>
                        <p class="text-xs text-gray-500 dark:text-gray-400"><?php echo $_SESSION['role_name']; ?></p>
                    </div>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-gray-500"></i>
                </button>
                
                <!-- Dropdown Menu -->
                <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg py-2 z-50">
                    <a href="<?php echo $baseURL; ?>/profile.php" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i data-lucide="user" class="w-4 h-4"></i>
                        <span>My Profile</span>
                    </a>
                    <a href="<?php echo $baseURL; ?>/settings.php" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i data-lucide="settings" class="w-4 h-4"></i>
                        <span>Settings</span>
                    </a>
                    <hr class="my-2 border-gray-200 dark:border-gray-700">
                    <a href="<?php echo APP_URL; ?>/auth/logout.php" class="flex items-center gap-2 px-4 py-2 text-sm text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700">
                        <i data-lucide="log-out" class="w-4 h-4"></i>
                        <span>Logout</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Update date and time
    function updateDateTime() {
        const now = new Date();
        const dateEl = document.getElementById('currentDate');
        const timeEl = document.getElementById('currentTime');
        
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('en-US', {
                weekday: 'short',
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }
        
        if (timeEl) {
            timeEl.textContent = now.toLocaleTimeString('en-US', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
        }
    }
    
    updateDateTime();
    setInterval(updateDateTime, 1000);
    
    // User menu toggle
    document.getElementById('userMenuButton')?.addEventListener('click', function(e) {
        e.stopPropagation();
        document.getElementById('userMenu').classList.toggle('hidden');
    });
    
    // Close menu when clicking outside
    document.addEventListener('click', function(e) {
        const menu = document.getElementById('userMenu');
        const button = document.getElementById('userMenuButton');
        if (menu && !menu.contains(e.target) && !button.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });
    
    // Theme toggle
    document.getElementById('themeToggle')?.addEventListener('click', function() {
        document.documentElement.classList.toggle('dark');
        
        if (document.documentElement.classList.contains('dark')) {
            localStorage.setItem('darkMode', 'enabled');
        } else {
            localStorage.setItem('darkMode', 'disabled');
        }
        
        // Reinitialize icons after theme change
        lucide.createIcons();
    });
    
    // Mobile sidebar toggle
    document.getElementById('mobileSidebarToggle')?.addEventListener('click', function() {
        document.getElementById('sidebar').classList.toggle('-translate-x-full');
        document.getElementById('sidebarOverlay').classList.toggle('hidden');
    });
</script>
