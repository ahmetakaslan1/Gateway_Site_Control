<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Function to calculate "time ago"
function timeAgo($datetime) {
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return "Invalid date";
    }
    $diff = time() - $timestamp;

    if ($diff < 60) { // less than 1 minute
        return $diff . " seconds ago";
    } elseif ($diff < 3600) { // less than 1 hour
        $minutes = round($diff / 60);
        return $minutes . " minutes ago";
    } elseif ($diff < 86400) { // less than 1 day
        $hours = round($diff / 3600);
        return $hours . " hours ago";
    } elseif ($diff < 2592000) { // less than 30 days
        $days = round($diff / 86400);
        return $days . " days ago";
    } elseif ($diff < 31536000) { // less than 1 year
        $months = round($diff / 2592000);
        return $months . " months ago";
    } else { // years
        $years = round($diff / 31536000);
        return $years . " years ago";
    }
}

// Read font settings
$settings_file = 'settings.json';
$settings = json_decode(file_get_contents($settings_file), true) ?? [];
$font_sizes = $settings['font_sizes'] ?? [
    'category_title' => '1.125rem',
    'content_title' => '1.125rem',
    'content_description' => '0.875rem',
    'content_url' => '0.75rem',
    'added_time' => '0.6875rem',
    'time_ago' => '0.6875rem'
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Link Gateway</title>
    <link rel="icon" href="gateway.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Basitleştirilmiş ve modern link container stilleri */
        .link-container {
            transition: all 0.2s ease-in-out;
            display: flex;
            flex-direction: column;
            justify-content: space-between; /* İçeriği dikeyde yayar */
            height: 100%; /* Tüm grid öğeleri eşit yükseklikte olur */
        }
        .link-container:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 10px -2px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }
        .hidden-by-limit { display: none; }

        /* Dynamic Font Sizes */
        .category-title-text { font-size: <?php echo htmlspecialchars($font_sizes['category_title']); ?>; }
        .content-title-text { font-size: <?php echo htmlspecialchars($font_sizes['content_title']); ?>; }
        .content-description-text { font-size: <?php echo htmlspecialchars($font_sizes['content_description']); ?>; }
        .content-url-text { font-size: <?php echo htmlspecialchars($font_sizes['content_url']); ?>; }
        .added-time-text { font-size: <?php echo htmlspecialchars($font_sizes['added_time']); ?>; }
        .time-ago-text { font-size: <?php echo htmlspecialchars($font_sizes['time_ago']); ?>; }
    </style>
</head>
<body class="bg-gray-100 flex flex-col min-h-screen font-sans">
    <header class="w-full bg-blue-600 text-white p-4 shadow-lg">
        <div class="container mx-auto px-4 py-3 flex justify-between items-center">
            <div class="flex items-center space-x-3">
                <img src="gateway.png" alt="Gateway Logo" class="h-8 w-8">
                <h1 class="text-2xl font-bold text-white">Gateway</h1>
            </div>
            <div class="hidden md:flex items-center space-x-4 text-sm text-white">
                <span id="total-categories">0 Categories</span>
                <span id="total-links">0 Links</span>
                <a href="admin.php" class="bg-white text-blue-600 hover:bg-gray-100 px-4 py-2 rounded-md transition duration-200">Admin Panel</a>
            </div>
            <div class="md:hidden">
                <button id="mobile-menu-button" class="text-white hover:text-gray-200 focus:outline-none focus:ring-2 focus:ring-white rounded-md p-2">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                </button>
            </div>
        </div>
        <div id="mobile-menu" class="md:hidden hidden bg-white shadow-md rounded-b-lg pb-2">
            <div class="flex flex-col items-center space-y-2 px-4 py-2">
                <span class="text-gray-700 text-sm" id="mobile-total-categories">0 Categories</span>
                <span class="text-gray-700 text-sm" id="mobile-total-links">0 Links</span>
                <a href="admin.php" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition duration-200 w-full text-center">Admin Panel</a>
            </div>
        </div>
    </header>

    <div class="container mx-auto p-6 flex-grow">
        <h1 class="text-4xl font-extrabold text-gray-800 text-center mb-10">My Awesome Links</h1>
        
        <div class="flex flex-col sm:flex-row gap-4 mb-8">
            <input type="text" id="search-input" placeholder="Link başlığına göre ara..." class="flex-grow p-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            
            <select id="category-filter" class="p-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="all">All Categories</option>
                <?php
                $categories_file = 'categories.json';
                $categories_data = json_decode(file_get_contents($categories_file), true) ?? [];
                foreach ($categories_data as $category) {
                    echo '<option value="' . htmlspecialchars($category['name']) . '">' . htmlspecialchars($category['name']) . '</option>';
                }
                ?>
            </select>

            <select id="sort-by" class="p-3 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="created_at_desc">Latest</option>
                <option value="title_asc">Title (A-Z)</option>
                <option value="title_desc">Title (Z-A)</option>
                <option value="category_asc">Category (A-Z)</option>
                <option value="category_desc">Category (Z-A)</option>
            </select>
        </div>

        <!-- Context menu for category actions -->
        <div id="category-menu" class="hidden absolute bg-white border border-gray-200 rounded-md shadow-lg z-50">
            <button data-action="rename" class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100">Rename</button>
            <button data-action="delete" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">Delete</button>
        </div>

        <div id="links-grid" class="space-y-6">
            <?php
            $links_file = 'links.json';
            $links = json_decode(file_get_contents($links_file), true);
            
            if (empty($links)) {
                echo '<div class="bg-white p-8 rounded-lg shadow-md text-center border border-gray-200">';
                echo '    <p class="text-gray-700 text-lg mb-4">Henüz link eklenmemiş.</p>';
                echo '    <a href="admin.php" class="bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 px-5 rounded-md text-md transition duration-200">Yönetici Paneline Git</a>';
                echo '</div>';
            } else {
                // Store the raw PHP-generated HTML for categories and links
                ob_start(); // Start output buffering
                // Group links by category for display (moved inside output buffering)
                $categorizedLinks = [];
                foreach ($links as $link) {
                    $categoryName = $link['category'] ?? 'Uncategorized';
                    $categorizedLinks[$categoryName][] = $link;
                }

                // Get sorted category names based on admin panel order (if applicable)
                // Fallback to alphabetical if no order defined in categories.json
                $sortedCategoryNamesFromAdmin = array_map(function($cat) { return $cat['name']; }, $categories_data);

                // Ensure all categories with links are included, even if not in categories.json
                $allCategoryNames = array_unique(array_merge($sortedCategoryNamesFromAdmin, array_keys($categorizedLinks)));

                // Re-sort $allCategoryNames to respect admin order first, then alphabetical for new/uncategorized
                usort($allCategoryNames, function($a, $b) use ($sortedCategoryNamesFromAdmin) {
                    $posA = array_search($a, $sortedCategoryNamesFromAdmin);
                    $posB = array_search($b, $sortedCategoryNamesFromAdmin);

                    if ($posA === false && $posB === false) {
                        return strcasecmp($a, $b); // Both not in admin order, sort alphabetically
                    } elseif ($posA === false) {
                        return 1; // A not in admin order, move to end
                    } elseif ($posB === false) {
                        return -1; // B not in admin order, move to end
                    }
                    return $posA - $posB; // Both in admin order, sort by their positions
                });


                foreach ($allCategoryNames as $categoryName) {
                    if (!isset($categorizedLinks[$categoryName])) continue; // Skip categories with no links
                    $catLinks = $categorizedLinks[$categoryName];

                    // find category id for context ops (match by name from categories.json)
                    $catId = '';
                    $catColor = '';
                    foreach (($categories_data ?? []) as $c) { 
                        if (($c['name'] ?? '') === $categoryName) { 
                            $catId = $c['id'] ?? ''; 
                            $catColor = $c['color'] ?? ''; 
                            break; 
                        }
                    }
                    // Determine a lighter shade for the category header background
                    $headerBgColor = $catColor ? $catColor : '#E5E7EB'; // Default to light gray if no color
                    $headerTextColor = empty($catColor) ? '#1F2937' : '#ffffff'; // Default to dark gray, white if colored

                    echo '<section class="bg-white rounded-lg shadow-md border border-gray-200 mb-6" data-category-name="' . htmlspecialchars($categoryName) . '">'; // Added data-category-name for sorting
                    echo '  <button type="button" class="w-full flex items-center justify-between px-4 py-3 text-left category-toggle focus:outline-none rounded-t-lg" data-category-section="' . htmlspecialchars($categoryName) . '" data-category-id="' . htmlspecialchars($catId) . '" style="background-color: ' . htmlspecialchars($headerBgColor) . '; color: ' . htmlspecialchars($headerTextColor) . ';">';
                    echo '    <span class="category-title-text font-semibold">' . htmlspecialchars($categoryName) . '</span>';
                    echo '    <span class="text-sm opacity-90"><span class="category-count">' . count($catLinks) . '</span> items</span>';
                    echo '  </button>';
                    echo '  <div class="category-content px-4 py-4 hidden" data-category-content="' . htmlspecialchars($categoryName) . '">'; // Changed pb-4 to py-4
                    echo '    <div class="grid sm:grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 auto-rows-fr">';
                    $idx = 0;
                    foreach ($catLinks as $link) {
                        $createdTs = strtotime($link['created_at'] ?? '');
                        $clicks = htmlspecialchars($link['clicks'] ?? 0);
                        $urlEsc = htmlspecialchars($link['url']);
                        $limitClass = ($idx >= 4) ? ' hidden-by-limit' : '';
                        echo '<div class="relative' . $limitClass . '">';
                        echo '  <a href="' . $urlEsc . '" target="_blank" class="link-container link-card block pt-8 sm:pt-9 md:pt-10 p-4 sm:p-5 md:p-6 rounded-lg shadow-md hover:shadow-xl relative overflow-hidden" style="background-color: ' . htmlspecialchars($link['color']) . ';" data-category="' . htmlspecialchars($link['category'] ?? '') . '" data-title="' . htmlspecialchars($link['title']) . '" data-created-at="' . $createdTs . '" data-id="' . htmlspecialchars($link['id']) . '">';
                        echo '    <span class="absolute top-2 right-2 inline-flex items-center px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-medium bg-black/30 text-white clicks-badge" title="Clicks">' . $clicks . '</span>';
                        echo '    <div>';
                        echo '      <h2 class="content-title-text font-semibold text-white mb-2 break-words">' . htmlspecialchars($link['title']) . '</h2>';
                        echo '      <p class="content-description-text text-white opacity-90 mb-3 break-words">' . nl2br(htmlspecialchars($link['description'] ?? '')) . '</p>';
                        echo '    </div>';
                        echo '    <p class="content-url-text text-white opacity-70 mt-auto break-all">' . $urlEsc . '</p>';
                        echo '    <p class="added-time-text text-white opacity-60 mt-2">Added: ' . date('Y-m-d H:i', $createdTs ?: time()) . '</p>';
                        echo '    <p class="time-ago-text text-white opacity-60">(' . timeAgo($link['created_at'] ?? '') . ')</p>';
                        echo '  </a>';
                        // copy icon button
                        echo '  <button type="button" class="absolute top-2 left-2 bg-black/30 hover:bg-black/40 text-white rounded px-2 py-1 text-[10px] sm:text-xs copy-btn" data-url="' . $urlEsc . '" title="Copy URL">Copy</button>';
                        echo '</div>';
                        $idx++;
                    }
                    echo '    </div>
  </div>
</section>';
                }
                $initial_links_grid_html = ob_get_clean(); // Get the buffered output and clean the buffer
            }
            ?>
        </div>
    </div>

    <script>
        const initialLinksGridHTML = `<?php echo addslashes($initial_links_grid_html ?? ''); ?>`; // Pass PHP generated HTML to JS

        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('search-input');
            const categoryFilter = document.getElementById('category-filter');
            const sortBy = document.getElementById('sort-by');
            const linksGrid = document.getElementById('links-grid');
            const categoryMenu = document.getElementById('category-menu');
            let currentCatBtn = null;

            // Context menu (right click) for categories
            document.addEventListener('contextmenu', (e) => {
                const btn = e.target.closest('.category-toggle');
                if (btn) {
                    e.preventDefault();
                    currentCatBtn = btn;
                    categoryMenu.style.left = e.pageX + 'px';
                    categoryMenu.style.top = e.pageY + 'px';
                    categoryMenu.classList.remove('hidden');
                } else {
                    categoryMenu.classList.add('hidden');
                }
            });
            document.addEventListener('click', () => categoryMenu.classList.add('hidden'));
            categoryMenu.addEventListener('click', async (e) => {
                const action = e.target.getAttribute('data-action');
                if (!action || !currentCatBtn) return;
                const catId = currentCatBtn.getAttribute('data-category-id');
                if (!catId) { alert('This category cannot be modified here. Use admin panel.'); return; }

                if (action === 'rename') {
                    const currentName = currentCatBtn.getAttribute('data-category-section');
                    const name = prompt('New category name:', currentName);
                    if (!name) return;
                    await fetch('category_action.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'rename', id: catId, name }) });
                    location.reload();
                }
                if (action === 'delete') {
                    if (!confirm('Delete this category? Links will keep their data but category will be cleared.')) return;
                    await fetch('category_action.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action: 'delete', id: catId }) });
                    location.reload();
                }
            });

            // Collapsible category behavior + close others
            document.querySelectorAll('.category-toggle').forEach(btn => {
                btn.addEventListener('click', () => {
                    const key = btn.getAttribute('data-category-section');
                    const content = document.querySelector('[data-category-content="' + key.replace(/"/g, '\\"') + '"]');
                    if (!content) return;
                    // close others
                    document.querySelectorAll('.category-content').forEach(c => { if (c !== content) c.classList.add('hidden'); });
                    document.querySelectorAll('.category-toggle').forEach(b => { if (b !== btn) b.classList.remove('bg-gray-50'); });
                    content.classList.toggle('hidden');
                    btn.classList.toggle('bg-gray-50');
                });
            });

            const getAllLinkCards = (context = document) => Array.from(context.querySelectorAll('.link-card'));

            const trackClick = async (linkEl) => {
                const linkId = linkEl.dataset.id;
                if (!linkId) return;
                try {
                    const res = await fetch('track_click.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `link_id=${encodeURIComponent(linkId)}`
                    });
                    const data = await res.json();
                    if (data.status === 'success') {
                        const badge = linkEl.querySelector('.clicks-badge');
                        if (badge) { badge.textContent = data.clicks; }
                    }
                } catch (e) { console.error('Error tracking click:', e); }
            };

            linksGrid.addEventListener('click', (event) => {
                const linkEl = event.target.closest('.link-card');
                if (linkEl) { trackClick(linkEl); }
            });

            // Copy URL buttons
            const showToast = (msg, ok=true) => {
                const t = document.createElement('div');
                t.textContent = msg;
                t.className = `fixed bottom-4 left-1/2 -translate-x-1/2 px-3 py-2 rounded text-sm shadow ${ok ? 'bg-green-600 text-white' : 'bg-red-600 text-white'}`;
                document.body.appendChild(t);
                setTimeout(()=>{ t.remove(); }, 1200);
            };
            linksGrid.addEventListener('click', async (e) => {
                const btn = e.target.closest('.copy-btn');
                if (btn) {
                    e.preventDefault();
                    const url = btn.getAttribute('data-url');
                    try {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            await navigator.clipboard.writeText(url);
                        } else {
                            const ta = document.createElement('textarea');
                            ta.value = url; document.body.appendChild(ta); ta.select();
                            document.execCommand('copy'); ta.remove();
                        }
                        btn.textContent = 'Copied';
                        showToast('Copied');
                        setTimeout(() => btn.textContent = 'Copy', 1500);
                    } catch (_) {
                        btn.textContent = 'Failed';
                        showToast('Copy failed', false);
                        setTimeout(() => btn.textContent = 'Copy', 1500);
                    }
                }
            });

            const applyFiltersAndSorting = () => {
                // Use the initial HTML to build the working DOM structure for filtering/sorting
                const tempDiv = document.createElement('div');
                tempDiv.innerHTML = initialLinksGridHTML; // Populate with all links and categories from PHP

                let allLinks = getAllLinkCards(tempDiv); // Get all link cards from the temporary div
                const selectedCategory = categoryFilter.value;
                const searchTerm = searchInput.value.toLowerCase();
                const sortValue = sortBy.value;

                // Filter links based on search term and selected category
                allLinks.forEach(linkEl => {
                    const matchesCategory = selectedCategory === 'all' || linkEl.dataset.category === selectedCategory;
                    const matchesSearch = !searchTerm || (linkEl.dataset.title || '').toLowerCase().includes(searchTerm);
                    
                    if (matchesCategory && matchesSearch) {
                        linkEl.closest('div').style.display = 'block'; // Show link wrapper
                        if (searchTerm && matchesSearch) linkEl.classList.add('ring-4','ring-yellow-300'); // Highlight search matches
                    } else {
                        linkEl.closest('div').style.display = 'none'; // Hide link wrapper
                        linkEl.classList.remove('ring-4','ring-yellow-300'); // Remove highlight
                    }
                });

                // Group links by their category, considering only visible links after filtering
                const categorizedVisibleLinks = {};
                allLinks.filter(linkEl => linkEl.closest('div').style.display !== 'none').forEach(linkEl => {
                    const categoryName = linkEl.dataset.category || 'Uncategorized';
                    if (!categorizedVisibleLinks[categoryName]) {
                        categorizedVisibleLinks[categoryName] = [];
                    }
                    categorizedVisibleLinks[categoryName].push(linkEl);
                });

                // Sort links within each category
                const cmp = (a, b) => {
                    if (sortValue === 'title_asc') return a.dataset.title.localeCompare(b.dataset.title);
                    if (sortValue === 'title_desc') return b.dataset.title.localeCompare(a.dataset.title);
                    if (sortValue === 'created_at_desc') return parseInt(b.dataset.createdAt||'0') - parseInt(a.dataset.createdAt||'0');
                    if (sortValue === 'category_asc') return (a.dataset.category || '').localeCompare(b.dataset.category || '');
                    if (sortValue === 'category_desc') return (b.dataset.category || '').localeCompare(a.dataset.category || '');
                    return 0;
                };

                Object.values(categorizedVisibleLinks).forEach(links => links.sort(cmp));

                // Sort category sections themselves
                let sortedCategoryNames = Object.keys(categorizedVisibleLinks).sort((catA, catB) => {
                    if (sortValue === 'category_asc') {
                        return catA.localeCompare(catB);
                    } else if (sortValue === 'category_desc') {
                        return catB.localeCompare(catA);
                    }
                    return 0; // Default: maintain original order of categories if not sorting by category
                });

                // Rebuild linksGrid HTML
                linksGrid.innerHTML = '';
                sortedCategoryNames.forEach(categoryName => {
                    const catSection = tempDiv.querySelector(`section[data-category-name="${categoryName.replace(/"/g, '\\"')}"]`);
                    if (catSection) {
                        const clonedSection = catSection.cloneNode(true);
                        const contentDiv = clonedSection.querySelector('.category-content');
                        const linksContainer = contentDiv.querySelector('div.grid');
                        linksContainer.innerHTML = ''; // Clear existing links in cloned section

                        // Append sorted and visible links
                        categorizedVisibleLinks[categoryName].forEach(linkEl => {
                            const wrapperDiv = linkEl.closest('div').cloneNode(true); // Clone the wrapper div
                            linksContainer.appendChild(wrapperDiv);
                        });

                        linksGrid.appendChild(clonedSection);

                        // Update category count and initial visibility (ensure category is collapsed by default)
                        const toggleBtn = clonedSection.querySelector('.category-toggle');
                        const contentDivToToggle = clonedSection.querySelector('.category-content');

                        if (toggleBtn && contentDivToToggle) {
                            const currentCategoryLinks = categorizedVisibleLinks[categoryName];
                            toggleBtn.querySelector('.category-count').textContent = currentCategoryLinks ? currentCategoryLinks.length : 0; // Update count based on visible links
                            // Ensure text color is set correctly based on its custom background
                            const bgColor = toggleBtn.style.backgroundColor;
                            if (!bgColor || bgColor === 'rgb(229, 231, 235)') { // Default light gray
                                toggleBtn.style.color = '#1F2937'; // Dark gray
                            } else {
                                toggleBtn.style.color = '#ffffff'; // White
                            }
                            // Ensure category starts collapsed
                            contentDivToToggle.classList.add('hidden');

                            // Re-attach the collapsible category behavior
                            toggleBtn.addEventListener('click', () => {
                                document.querySelectorAll('.category-content').forEach(c => { if (c !== contentDivToToggle) c.classList.add('hidden'); });
                                document.querySelectorAll('.category-toggle').forEach(b => { if (b !== toggleBtn) b.classList.remove('bg-gray-50'); });
                                contentDivToToggle.classList.toggle('hidden');
                                toggleBtn.classList.toggle('bg-gray-50');
                            });
                        }

                    }
                });

                // Update total counts in app bar AFTER all filtering/sorting
                let currentVisibleCategories = 0;
                let currentVisibleLinks = 0;
                document.querySelectorAll('section[data-category-name]').forEach(catSection => {
                    const linksInCat = catSection.querySelectorAll('.link-card');
                    const visibleLinksInCat = Array.from(linksInCat).filter(linkEl => linkEl.closest('div').style.display !== 'none').length;
                    if (visibleLinksInCat > 0) {
                        currentVisibleCategories++;
                        currentVisibleLinks += visibleLinksInCat;
                    }
                });

                document.getElementById('total-categories').textContent = `${currentVisibleCategories} Categories`;
                document.getElementById('mobile-total-categories').textContent = `${currentVisibleCategories} Categories`;
                document.getElementById('total-links').textContent = `${currentVisibleLinks} Links`;
                document.getElementById('mobile-total-links').textContent = `${currentVisibleLinks} Links`;

            };


            // Event Listeners for Filters and Sorting
            searchInput.addEventListener('keyup', applyFiltersAndSorting);
            categoryFilter.addEventListener('change', applyFiltersAndSorting);
            sortBy.addEventListener('change', applyFiltersAndSorting);

            // Initial call to apply filters and sorting on page load
            applyFiltersAndSorting();

            // Mobile menu toggle
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenuButton && mobileMenu) {
                mobileMenuButton.addEventListener('click', () => {
                    mobileMenu.classList.toggle('hidden');
                });
            }

        });
    </script>
</body>
</html>
