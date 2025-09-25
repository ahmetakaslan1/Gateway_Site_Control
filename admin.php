<?php
session_start();

// --- Configuration ---
//? English
//! Please enter your username and password , its hashed form. To do this, do the following.
//! php must be installed. Paste the php command below into cmd.
//! php -r "echo password_hash('WriteYourPasswordHere', PASSWORD_DEFAULT), PHP_EOL; 
//! as a result, the hash of this password will be given to you. Copy it to the valid_password_hash sections"
//? Türkçe
//! Lütfen kullanıcı Adınızı ve şifrenizin hash halini girin. Bunu yapmak için aşağıdakileri yapın.
//! php kurulu olmalıdır. bu php başlayan komutu cmd ye yapıştırın.
//! php -r "echo password_hash('WriteYourPasswordHere', PASSWORD_DEFAULT), PHP_EOL; 
//! sonuç olarak, bu şifrenin şifresi size verilecektir. Bunu valid_password_hash bölümlerine kopyalayın"


// TODO: Fill these with your own credentials before deploying.
// EN: Set your admin username and the password HASH you generated with the PHP CLI command below.
// TR: Aşağıdaki PHP komutuyla ürettiğiniz şifre HASH değerini ve kullanıcı adınızı buraya girin.
//     Windows PowerShell/CMD:
//       php -r "echo password_hash('BurayaKendiSifreniziYazın', PASSWORD_DEFAULT), PHP_EOL;"
//     macOS/Linux (bash/zsh):
//       php -r "echo password_hash('BurayaKendiSifreniziYazın', PASSWORD_DEFAULT), PHP_EOL;"
//     Not/Note: Çıktı $2y$ ile başlayan uzun bir hash olacaktır. Hash her üretimde farklı görünür; bu normaldir.
$valid_username = '';
$valid_password_hash = ''; 

// --- Authentication Logic ---
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (isset($_POST['username']) && isset($_POST['password'])) {
    $input_username = $_POST['username'];
    $input_password = $_POST['password'];

    if ($input_username === $valid_username && password_verify($input_password, $valid_password_hash)) {
        $_SESSION['loggedin'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $login_error = "Invalid username or password.";
    }
}

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // Display login form
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="icon" href="gateway.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
        <h2 class="text-3xl font-bold text-gray-800 text-center mb-6">Admin Login</h2>
        <?php if (isset($login_error)) { echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert"><span class="block sm:inline">' . $login_error . '</span></div>'; } ?>
        <form method="POST" action="admin.php" class="space-y-5">
            <div>
                <label for="username" class="block text-gray-700 text-sm font-semibold mb-2">Username:</label>
                <input type="text" id="username" name="username" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" required autocomplete="username">
            </div>
            <div>
                <label for="password" class="block text-gray-700 text-sm font-semibold mb-2">Password:</label>
                <input type="password" id="password" name="password" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" required autocomplete="current-password">
            </div>
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-md transition duration-200">Login</button>
        </form>
        <div class="mt-6 text-center">
            <a href="index.php" class="text-gray-600 hover:text-gray-800 underline">Go Back to Homepage</a>
        </div>
    </div>
</body>
</html>
<?php
    exit; // Stop execution if not logged in
}

// --- Rest of the Admin Panel Code (only accessible if logged in) ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="icon" href="gateway.png" type="image/png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8 font-sans">
    <div class="container mx-auto bg-white rounded-lg shadow-xl p-8">
        <h1 class="text-4xl font-extrabold text-gray-800 mb-6">Admin Panel</h1>
        <a href="admin.php?logout=true" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-5 rounded-lg transition duration-200 float-right mb-6">Logout</a>
        <div class="clearfix mb-8"></div>

        <?php
        // --- PHP Logic Start ---
        $links_file = 'links.json';
        $links = json_decode(file_get_contents($links_file), true) ?? [];

        $edit_link = null;
        if (isset($_GET['edit'])) {
            $edit_id = $_GET['edit'];
            foreach ($links as $key => $link) {
                if (($link['id'] ?? '') === $edit_id) {
                    $edit_link = $link;
                    break;
                }
            }
        }

        if (isset($_POST['add_link']) || isset($_POST['update_link'])) {
            $new_title = trim($_POST['title']);
            $new_url = trim($_POST['url']);
            $new_color = ($_POST['color'] === 'custom' && !empty($_POST['custom_color'])) ? trim($_POST['custom_color']) : trim($_POST['color']);
            $new_description = trim($_POST['description'] ?? '');
            $new_category = trim($_POST['category'] ?? '');

            if (empty($new_title) || empty($new_url) || empty($new_color)) {
                $message = "All fields are required!";
            } else if (!filter_var($new_url, FILTER_VALIDATE_URL)) {
                $message = "Invalid URL format!";
            } else {
                if (isset($_POST['update_link']) && isset($_POST['id'])) {
                    $update_id = $_POST['id'];
                    $link_found = false;
                    foreach ($links as $key => $link) {
                        if (($link['id'] ?? '') === $update_id) {
                            $links[$key]['title'] = $new_title;
                            $links[$key]['url'] = $new_url;
                            $links[$key]['color'] = $new_color;
                            $links[$key]['description'] = $new_description;
                            $links[$key]['category'] = $new_category;
                            $message = "Link updated successfully!";
                            $link_found = true;
                            break;
                        }
                    }
                    if (!$link_found) { $message = "Error: Link not found for update!"; }
                } else {
                    $new_link = [
                        'id' => uniqid(),
                        'title' => $new_title,
                        'url' => $new_url,
                        'color' => $new_color,
                        'description' => $new_description,
                        'created_at' => date('Y-m-d H:i:s'),
                        'clicks' => 0,
                        'category' => $new_category
                    ];
                    $links[] = $new_link;
                    $message = "Link added successfully!";
                }
                file_put_contents($links_file, json_encode($links, JSON_PRETTY_PRINT));
                header('Location: admin.php');
                exit;
            }
        }

        if (isset($_POST['delete_link'])) {
            $delete_id = $_POST['link_id'] ?? '';
            $initial_links_count = count($links);
            if ($delete_id !== '') {
                $links = array_filter($links, function($link) use ($delete_id) {
                    return ($link['id'] ?? '') !== $delete_id;
                });
                if (count($links) < $initial_links_count) {
                    file_put_contents($links_file, json_encode($links, JSON_PRETTY_PRINT));
                    $message = "Link deleted successfully!";
                } else {
                    $message = "Link not found for deletion.";
                }
            } else {
                $message = "Error: Missing link ID for deletion.";
            }
            header('Location: admin.php');
            exit;
        }

        // Category Management Logic
        $categories_file = 'categories.json';
        $categories = json_decode(file_get_contents($categories_file), true) ?? [];

        $edit_category = null;
        if (isset($_GET['edit_category'])) {
            $edit_cat_id = $_GET['edit_category'];
            foreach ($categories as $key => $cat) {
                if (($cat['id'] ?? '') === $edit_cat_id) {
                    $edit_category = $cat;
                    break;
                }
            }
        }

        if (isset($_POST['add_category']) || isset($_POST['update_category'])) {
            $new_cat_name = trim($_POST['category_name']);
            $new_cat_color = ($_POST['category_color'] === 'custom' && !empty($_POST['custom_category_color'])) ? trim($_POST['custom_category_color']) : trim($_POST['category_color']);

            if (empty($new_cat_name) || empty($new_cat_color)) {
                $cat_message = "Category name and color are required!";
            } else {
                if (isset($_POST['update_category']) && isset($_POST['cat_id'])) {
                    $update_cat_id = $_POST['cat_id'];
                    foreach ($categories as $key => $cat) {
                        if (($cat['id'] ?? '') === $update_cat_id) {
                            $old_cat_name = $categories[$key]['name']; // Get old name for links update
                            $categories[$key]['name'] = $new_cat_name;
                            $categories[$key]['color'] = $new_cat_color;
                            $cat_message = "Category updated successfully!";
                            
                            // Update category name in affected links
                            foreach ($links as $link_key => $link) {
                                if (($link['category'] ?? '') === $old_cat_name) {
                                    $links[$link_key]['category'] = $new_cat_name;
                                }
                            }
                            file_put_contents($links_file, json_encode($links, JSON_PRETTY_PRINT)); // Save updated links

                            break;
                        }
                    }
                } else {
                    $new_category_data = [
                        'id' => uniqid(),
                        'name' => $new_cat_name,
                        'color' => $new_cat_color
                    ];
                    $categories[] = $new_category_data;
                    $cat_message = "Category added successfully!";
                }
                file_put_contents($categories_file, json_encode($categories, JSON_PRETTY_PRINT));
                header('Location: admin.php');
                exit;
            }
        }

        if (isset($_GET['delete_category'])) {
            $delete_cat_id = $_GET['delete_category'];
            $old_cat_name = '';
            $categories = array_filter($categories, function($cat) use ($delete_cat_id, &$old_cat_name) {
                if (($cat['id'] ?? '') === $delete_cat_id) {
                    $old_cat_name = $cat['name'];
                    return false; // remove category
                }
                return true;
            });
            file_put_contents($categories_file, json_encode($categories, JSON_PRETTY_PRINT));
            $cat_message = "Category deleted successfully!";
            
            // Clear category from affected links
            foreach ($links as $link_key => $link) {
                if (($link['category'] ?? '') === $old_cat_name) {
                    $links[$link_key]['category'] = ''; // Set to empty string
                }
            }
            file_put_contents($links_file, json_encode($links, JSON_PRETTY_PRINT)); // Save updated links

            header('Location: admin.php');
            exit;
        }

        // --- Font Settings Logic ---
        $settings_file = 'settings.json';
        $settings = json_decode(file_get_contents($settings_file), true) ?? [];
        $default_font_sizes = [
            'category_title' => '1.125rem',
            'content_title' => '1.125rem',
            'content_description' => '0.875rem',
            'content_url' => '0.75rem',
            'added_time' => '0.6875rem',
            'time_ago' => '0.6875rem'
        ];

        if (!isset($settings['font_sizes'])) {
            $settings['font_sizes'] = $default_font_sizes;
            file_put_contents($settings_file, json_encode($settings, JSON_PRETTY_PRINT));
        }

        if (isset($_POST['update_font_settings'])) {
            foreach ($default_font_sizes as $key => $defaultValue) {
                if (isset($_POST[$key . '_font_size'])) {
                    $settings['font_sizes'][$key] = trim($_POST[$key . '_font_size']);
                }
            }
            file_put_contents($settings_file, json_encode($settings, JSON_PRETTY_PRINT));
            $font_message = "Font settings updated successfully!";
            header('Location: admin.php');
            exit;
        }

        if (isset($_POST['reset_font_settings'])) {
            $settings['font_sizes'] = $default_font_sizes;
            file_put_contents($settings_file, json_encode($settings, JSON_PRETTY_PRINT));
            $font_message = "Font settings reset to defaults!";
            header('Location: admin.php');
            exit;
        }

        // --- PHP Logic End ---
        ?>

        <?php if (isset($message)) { echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert"><span class="block sm:inline">' . $message . '</span></div>'; } ?>
        <?php if (isset($cat_message)) { echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert"><span class="block sm:inline">' . $cat_message . '</span></div>'; } ?>
        <?php if (isset($font_message)) { echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-6" role="alert"><span class="block sm:inline">' . $font_message . '</span></div>'; } ?>

        <div class="mb-6 p-4 bg-gray-100 rounded-lg shadow-sm flex justify-around items-center text-gray-700 font-medium">
            <span>Total Categories: <span class="font-bold text-gray-800"><?php echo count($categories); ?></span></span>
            <span>Total Links: <span class="font-bold text-gray-800"><?php echo count($links); ?></span></span>
        </div>

        <!-- Font Settings Section -->
        <div id="font-settings-section" class="bg-gray-50 p-6 rounded-lg shadow-inner mb-8">
            <button type="button" class="w-full flex items-center justify-between text-2xl font-bold text-gray-800 mb-5 border-b pb-3 collapsible-toggle" data-target="#font-settings-content" data-key="font-settings-open">
                <div class="flex items-center">
                    <span class="color-display w-6 h-6 rounded-full border border-gray-300 mr-3 cursor-pointer" data-key="font-settings-color" style="background-color: #000000;"></span>
                    <span class="section-title" style="color: black;">Font Settings</span>
                </div>
                <div class="color-palette hidden absolute z-10 bg-white shadow-lg rounded-md p-2 mt-1">
                    <div class="flex space-x-2">
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-red-600" data-color="#DC2626"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-blue-600" data-color="#2563EB"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-green-600" data-color="#059669"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-black" data-color="#000000"></div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
            </button>
            <div id="font-settings-content" class="space-y-4 hidden">
                <form method="POST" action="admin.php" class="space-y-4">
                    <?php foreach ($default_font_sizes as $key => $defaultValue): ?>
                        <div>
                            <label for="<?php echo $key; ?>_font_size" class="block text-gray-700 text-sm font-semibold mb-2">
                                <?php echo ucwords(str_replace('_', ' ', $key)); ?> Font Size:
                                <span class="text-gray-500 text-xs">(Default: <?php echo htmlspecialchars($defaultValue); ?>)</span>
                            </label>
                            <input type="text" id="<?php echo $key; ?>_font_size" name="<?php echo $key; ?>_font_size"
                                class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                value="<?php echo htmlspecialchars($settings['font_sizes'][$key] ?? $defaultValue); ?>" placeholder="e.g., 1rem, 16px, 1.2em">
                        </div>
                    <?php endforeach; ?>
                    <button type="submit" name="update_font_settings" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-md transition duration-200 mt-4">Save Font Settings</button>
                    <button type="submit" name="reset_font_settings" class="w-full bg-gray-500 hover:bg-gray-600 text-white font-semibold py-3 px-6 rounded-md transition duration-200 mt-2" onclick="return confirm('Are you sure you want to reset font settings to default?');">Reset to Defaults</button>
                </form>
            </div>
        </div>

        <!-- Category Management Section -->
        <div id="category-management-section" class="bg-gray-50 p-6 rounded-lg shadow-inner mb-8">
            <button type="button" class="w-full flex items-center justify-between text-2xl font-bold text-gray-800 mb-5 border-b pb-3 collapsible-toggle" data-target="#category-management-content" data-key="category-management-open">
                <div class="flex items-center">
                    <span class="color-display w-6 h-6 rounded-full border border-gray-300 mr-3 cursor-pointer" data-key="category-management-color" style="background-color: #000000;"></span>
                    <span class="section-title" style="color: black;">Category Management</span>
                </div>
                <div class="color-palette hidden absolute z-10 bg-white shadow-lg rounded-md p-2 mt-1">
                    <div class="flex space-x-2">
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-red-600" data-color="#DC2626"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-blue-600" data-color="#2563EB"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-green-600" data-color="#059669"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-black" data-color="#000000"></div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
            </button>
            <div id="category-management-content" class="space-y-4 hidden">
                <form method="POST" action="admin.php" class="space-y-4">
                    <?php if ($edit_category): ?>
                        <input type="hidden" name="cat_id" value="<?php echo htmlspecialchars($edit_category['id']); ?>">
                    <?php endif; ?>
                    <div>
                        <label for="category_name" class="block text-gray-700 text-sm font-semibold mb-2">Category Name:</label>
                        <input type="text" id="category_name" name="category_name" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" value="<?php echo htmlspecialchars($edit_category['name'] ?? ''); ?>" required>
                    </div>
                    <div>
                        <label for="category_color" class="block text-gray-700 text-sm font-semibold mb-2">Category Color (select or custom hex):</label>
                        <select id="category_color" name="category_color" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent mb-2" onchange="toggleCustomCategoryColorInput()">
                            <?php
                            $colors_for_categories = [
                                '#EF4444' => 'Red',
                                '#F97316' => 'Orange',
                                '#F59E0B' => 'Amber',
                                '#EAB308' => 'Yellow',
                                '#84CC16' => 'Lime',
                                '#22C55E' => 'Green',
                                '#10B981' => 'Emerald',
                                '#06B6D4' => 'Cyan',
                                '#0EA5E9' => 'Sky',
                                '#3B82F6' => 'Blue',
                                '#6366F1' => 'Indigo',
                                '#8B5CF6' => 'Violet',
                                '#A855F7' => 'Purple',
                                '#D946EF' => 'Fuchsia',
                                '#EC4899' => 'Pink',
                                '#F43F5E' => 'Rose',
                                '#6B7280' => 'Gray',
                                '#1F2937' => 'Dark Gray',
                                'custom' => 'Custom Color...'
                            ];
                            foreach ($colors_for_categories as $hex => $name) {
                                $selected = (($edit_category['color'] ?? '') === $hex) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($hex) . '" ' . $selected . '>' . htmlspecialchars($name) . '</option>';
                            }
                            ?>
                        </select>
                        <input type="text" id="custom-category-color-input" name="custom_category_color" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent mt-2"
                            placeholder="Enter custom color (e.g., #RRGGBB)" style="display: none;"
                            value="<?php echo !in_array(($edit_category['color'] ?? ''), array_keys($colors_for_categories)) ? htmlspecialchars($edit_category['color'] ?? '') : ''; ?>">
                    </div>
                    <script>
                        function toggleCustomCategoryColorInput() {
                            const colorSelect = document.getElementById('category_color');
                            const customColorInput = document.getElementById('custom-category-color-input');
                            if (colorSelect.value === 'custom') {
                                customColorInput.style.display = 'block';
                                customColorInput.setAttribute('required', 'required');
                            } else {
                                customColorInput.style.display = 'none';
                                customColorInput.removeAttribute('required');
                                customColorInput.value = '';
                            }
                        }

                        document.addEventListener('DOMContentLoaded', () => {
                            const categoryColorSelect = document.getElementById('category_color');
                            const editCategoryColor = "<?php echo htmlspecialchars($edit_category['color'] ?? ''); ?>";
                            const predefinedCategoryColors = <?php echo json_encode(array_keys($colors_for_categories)); ?>;

                            if (editCategoryColor && !predefinedCategoryColors.includes(editCategoryColor)) {
                                categoryColorSelect.value = 'custom';
                                toggleCustomCategoryColorInput();
                                document.getElementById('custom-category-color-input').value = editCategoryColor;
                            }
                            toggleCustomCategoryColorInput();
                        });
                    </script>
                    <button type="submit" name="<?php echo $edit_category ? 'update_category' : 'add_category'; ?>" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-md transition duration-200 mt-4">
                        <?php echo $edit_category ? 'Update Category' : 'Add Category'; ?>
                    </button>
                </form>

                <!-- Existing Categories Table (now collapsible) -->
                <div id="existing-categories-section" class="mt-4">
                    <h3 class="text-xl font-bold text-gray-800 mb-3 collapsible-toggle" data-target="#existing-categories-content" data-key="existing-categories-open">
                        Existing Categories <svg class="w-4 h-4 inline-block ml-1 transition-transform transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
                    </h3>
                    <div id="existing-categories-content" class="overflow-x-auto hidden">
                        <?php if (empty($categories)): ?>
                            <p class="text-gray-600">No categories added yet.</p>
                        <?php else: ?>
                            <table class="min-w-full bg-white rounded-lg overflow-hidden">
                                <thead class="bg-gray-200">
                                    <tr>
                                        <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Category Name</th>
                                        <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Color</th>
                                        <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200" id="categories-sortable">
                                    <?php foreach ($categories as $category): ?>
                                        <tr class="hover:bg-gray-50" draggable="true" data-id="<?php echo htmlspecialchars($category['id']); ?>">
                                            <td class="py-3 px-4 font-medium text-gray-800"><?php echo htmlspecialchars($category['name']); ?></td>
                                            <td class="py-3 px-4">
                                                <div class="w-5 h-5 rounded-full inline-block align-middle mr-2 border border-gray-300" style="background-color: <?php echo htmlspecialchars($category['color'] ?? ''); ?>;"></div>
                                                <span class="text-xs text-gray-700"><?php echo htmlspecialchars($category['color'] ?? 'N/A'); ?></span>
                                            </td>
                                            <td class="py-3 px-4 whitespace-nowrap">
                                                <a href="admin.php?edit_category=<?php echo htmlspecialchars($category['id']); ?>" class="bg-yellow-500 hover:bg-yellow-600 text-white font-semibold py-1.5 px-3 rounded-md text-xs transition duration-200">Edit</a>
                                                <a href="admin.php?delete_category=<?php echo htmlspecialchars($category['id']); ?>" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-1.5 px-3 rounded-md text-xs ml-2 transition duration-200" onclick="return confirm('Are you sure you want to delete this category? Links will keep their data but category will be cleared.');">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add/Edit Link Section -->
        <div id="add-edit-link-section" class="bg-gray-50 p-6 rounded-lg shadow-inner mb-8">
            <button type="button" class="w-full flex items-center justify-between text-2xl font-bold text-gray-800 mb-5 border-b pb-3 collapsible-toggle" data-target="#add-edit-link-content" data-key="add-edit-link-open">
                <div class="flex items-center">
                    <span class="color-display w-6 h-6 rounded-full border border-gray-300 mr-3 cursor-pointer" data-key="add-edit-link-color" style="background-color: #000000;"></span>
                    <span class="section-title" style="color: black;"><?php echo $edit_link ? 'Edit Link' : 'Add New Link'; ?></span>
                </div>
                <div class="color-palette hidden absolute z-10 bg-white shadow-lg rounded-md p-2 mt-1">
                    <div class="flex space-x-2">
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-red-600" data-color="#DC2626"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-blue-600" data-color="#2563EB"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-green-600" data-color="#059669"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-black" data-color="#000000"></div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
            </button>
            <div id="add-edit-link-content" class="space-y-4 hidden">
                <form method="POST" action="admin.php" class="space-y-4">
                    <?php if ($edit_link): ?>
                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($edit_link['id']); ?>">
                    <?php endif; ?>
                    <div>
                        <label for="title" class="block text-gray-700 text-sm font-semibold mb-2">Title:</label>
                        <input type="text" id="title" name="title" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" value="<?php echo htmlspecialchars($edit_link['title'] ?? ''); ?>" required>
                    </div>
                    <div>
                        <label for="description" class="block text-gray-700 text-sm font-semibold mb-2">Description:</label>
                        <textarea id="description" name="description" rows="3" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent"><?php echo htmlspecialchars($edit_link['description'] ?? ''); ?></textarea>
                    </div>
                    <div>
                        <label for="category" class="block text-gray-700 text-sm font-semibold mb-2">Category:</label>
                        <select id="category" name="category" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Select Category</option>
                            <?php
                            // Use the categories_data from above
                            foreach ($categories as $category) {
                                $selected = (($edit_link['category'] ?? '') === $category['name']) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($category['name']) . '" ' . $selected . '>' . htmlspecialchars($category['name']) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div>
                        <label for="url" class="block text-gray-700 text-sm font-semibold mb-2">URL:</label>
                        <input type="url" id="url" name="url" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent" value="<?php echo htmlspecialchars($edit_link['url'] ?? ''); ?>" required>
                    </div>
                    <div>
                        <label for="color" class="block text-gray-700 text-sm font-semibold mb-2">Color (select or custom hex):</label>
                        <select id="color" name="color" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent mb-2" onchange="toggleCustomColorInput()">
                            <?php
                            $colors = [
                                '#EF4444' => 'Red',
                                '#F97316' => 'Orange',
                                '#F59E0B' => 'Amber',
                                '#EAB308' => 'Yellow',
                                '#84CC16' => 'Lime',
                                '#22C55E' => 'Green',
                                '#10B981' => 'Emerald',
                                '#06B6D4' => 'Cyan',
                                '#0EA5E9' => 'Sky',
                                '#3B82F6' => 'Blue',
                                '#6366F1' => 'Indigo',
                                '#8B5CF6' => 'Violet',
                                '#A855F7' => 'Purple',
                                '#D946EF' => 'Fuchsia',
                                '#EC4899' => 'Pink',
                                '#F43F5E' => 'Rose',
                                '#6B7280' => 'Gray',
                                '#1F2937' => 'Dark Gray',
                                'custom' => 'Custom Color...'
                            ];
                            foreach ($colors as $hex => $name) {
                                $selected = (($edit_link['color'] ?? '') === $hex) ? 'selected' : '';
                                echo '<option value="' . htmlspecialchars($hex) . '" ' . $selected . '>' . htmlspecialchars($name) . '</option>';
                            }
                            ?>
                        </select>
                        <input type="text" id="custom-color-input" name="custom_color" class="w-full p-3 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent mt-2"
                            placeholder="Enter custom color (e.g., #RRGGBB)" style="display: none;"
                            value="<?php echo !in_array(($edit_link['color'] ?? ''), array_keys($colors)) ? htmlspecialchars($edit_link['color'] ?? '') : ''; ?>">
                    </div>
                    <script>
                        function toggleCustomColorInput() {
                            const colorSelect = document.getElementById('color');
                            const customColorInput = document.getElementById('custom-color-input');
                            if (colorSelect.value === 'custom') {
                                customColorInput.style.display = 'block';
                                customColorInput.setAttribute('required', 'required');
                            } else {
                                customColorInput.style.display = 'none';
                                customColorInput.removeAttribute('required');
                                customColorInput.value = '';
                            }
                        }

                        document.addEventListener('DOMContentLoaded', () => {
                            const colorSelect = document.getElementById('color');
                            const editColor = "<?php echo htmlspecialchars($edit_link['color'] ?? ''); ?>";
                            const predefinedColors = <?php echo json_encode(array_keys($colors)); ?>;

                            if (editColor && !predefinedColors.includes(editColor)) {
                                colorSelect.value = 'custom';
                                toggleCustomColorInput();
                                document.getElementById('custom-color-input').value = editColor;
                            }
                            toggleCustomColorInput();
                        });
                    </script>
                    <button type="submit" name="<?php echo $edit_link ? 'update_link' : 'add_link'; ?>" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-md transition duration-200 mt-4">
                        <?php echo $edit_link ? 'Update Link' : 'Add Link'; ?>
                    </button>
                    <div class="mt-3 text-sm text-gray-600">
                        <span>Need a color? Use the color picker: </span>
                        <a href="https://htmlcolorcodes.com/" target="_blank" rel="noopener" class="text-blue-600 hover:text-blue-800 underline">htmlcolorcodes.com</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Existing Links Section -->
        <div id="existing-links-section" class="bg-gray-50 p-6 rounded-lg shadow-inner">
            <button type="button" class="w-full flex items-center justify-between text-2xl font-bold text-gray-800 mb-5 border-b pb-3 collapsible-toggle" data-target="#existing-links-content" data-key="existing-links-open">
                <div class="flex items-center">
                    <span class="color-display w-6 h-6 rounded-full border border-gray-300 mr-3 cursor-pointer" data-key="existing-links-color" style="background-color: #000000;"></span>
                    <span class="section-title" style="color: black;">Existing Links</span>
                </div>
                <div class="color-palette hidden absolute z-10 bg-white shadow-lg rounded-md p-2 mt-1">
                    <div class="flex space-x-2">
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-red-600" data-color="#DC2626"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-blue-600" data-color="#2563EB"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-green-600" data-color="#059669"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-black" data-color="#000000"></div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
            </button>
            <div id="existing-links-content" class="space-y-4 hidden">
                <?php if (empty($links)): ?>
                    <p class="text-gray-600">No links added yet.</p>
                <?php else:
                    // Group links by category
                    $categorizedLinks = [];
                    foreach ($links as $link) {
                        $categoryName = $link['category'] ?? 'Uncategorized';
                        if (!isset($categorizedLinks[$categoryName])) {
                            $categorizedLinks[$categoryName] = [];
                        }
                        $categorizedLinks[$categoryName][] = $link;
                    }

                    // Sort categories based on their order in $categories array
                    $sortedCategoryNames = array_map(fn($cat) => $cat['name'], $categories);
                    // Add 'Uncategorized' to the end if it exists and wasn't a formal category
                    if (isset($categorizedLinks['Uncategorized']) && !in_array('Uncategorized', $sortedCategoryNames)) {
                        $sortedCategoryNames[] = 'Uncategorized';
                    }

                    foreach ($sortedCategoryNames as $categoryName):
                        if (!isset($categorizedLinks[$categoryName])) continue; // Skip if category has no links

                        $catLinks = $categorizedLinks[$categoryName];
                        $catId = '';
                        $catColor = '#6B7280'; // Default gray for uncategorized or if color is missing

                        foreach ($categories as $c) {
                            if (($c['name'] ?? '') === $categoryName) {
                                $catId = $c['id'] ?? '';
                                $catColor = $c['color'] ?? '';
                                break;
                            }
                        }

                        $headerBgColor = $catColor ? $catColor : '#6B7280'; // Use category color or default gray
                        $headerTextColor = (empty($catColor) || $catColor === '#6B7280' || $catColor === '#1F2937') ? '#ffffff' : '#1F2937'; // White for dark, dark for light

                        // Allow dropping links on category headers
                        echo '<section class="bg-white rounded-lg shadow-md border border-gray-200 mb-6 dropzone-category" data-category-name="' . htmlspecialchars($categoryName) . '" data-category-id="' . htmlspecialchars($catId) . '" style="border-color:' . htmlspecialchars($headerBgColor) . ';">';
                        echo '  <button type="button" class="w-full flex items-center justify-between px-4 py-3 text-left category-toggle-admin focus:outline-none rounded-t-lg" data-category-section-toggle="' . htmlspecialchars($categoryName) . '" style="background-color: ' . htmlspecialchars($headerBgColor) . '; color: ' . htmlspecialchars($headerTextColor) . ';">';
                        echo '    <span class="text-lg font-semibold">' . htmlspecialchars($categoryName) . '</span>';
                        echo '    <span class="text-sm opacity-90"><span class="category-link-count-admin">' . count($catLinks) . '</span> items</span>';
                        echo '  </button>';
                        echo '  <div class="category-content-admin px-4 py-4 hidden" data-category-content-admin="' . htmlspecialchars($categoryName) . '">';
                        echo '    <div class="overflow-x-auto">';
                        echo '      <table class="min-w-full bg-white rounded-lg overflow-hidden">';
                        echo '        <thead class="bg-gray-100">';
                        echo '          <tr>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Title</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Description</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Category</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">URL</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Color</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Added On</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Clicks</th>';
                        echo '            <th class="py-3 px-4 text-left text-xs font-semibold text-gray-700 uppercase tracking-wider">Actions</th>';
                        echo '          </tr>';
                        echo '        </thead>';
                        echo '        <tbody class="divide-y divide-gray-200 links-sortable-by-category" id="links-sortable-' . htmlspecialchars($catId ?: $categoryName) . '">';
                        foreach ($catLinks as $link): ?>
                            <tr class="hover:bg-gray-50" draggable="true" data-id="<?php echo htmlspecialchars($link['id']); ?>">
                                <td class="py-3 px-4 font-medium text-gray-800"><?php echo htmlspecialchars($link['title']); ?></td>
                                <td class="py-3 px-4 text-sm text-gray-600"><?php echo nl2br(htmlspecialchars($link['description'] ?? '')); ?></td>
                                <td class="py-3 px-4 text-sm text-gray-600"><?php echo htmlspecialchars($link['category'] ?? 'N/A'); ?></td>
                                <td class="py-3 px-4"><a href="<?php echo htmlspecialchars($link['url']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800 hover:underline text-sm"><?php echo htmlspecialchars($link['url']); ?></a></td>
                                <td class="py-3 px-4">
                                    <div class="w-5 h-5 rounded-full inline-block align-middle mr-2 border border-gray-300" style="background-color: <?php echo htmlspecialchars($link['color']); ?>;"></div>
                                    <span class="text-xs text-gray-700"><?php echo htmlspecialchars($link['color']); ?></span>
                                </td>
                                <td class="py-3 px-4 text-sm text-gray-600"><?php echo date('Y-m-d', strtotime($link['created_at'] ?? '')); ?></td>
                                <td class="py-3 px-4 text-sm text-gray-600"><?php echo htmlspecialchars($link['clicks'] ?? 0); ?></td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <a href="admin.php?edit=<?php echo htmlspecialchars($link['id']); ?>" class="bg-yellow-500 hover:bg-yellow-600 text-white font-semibold py-1.5 px-3 rounded-md text-xs transition duration-200">Edit</a>
                                    <form method="POST" action="admin.php" class="inline-block ml-2" onsubmit="return confirm('Are you sure you want to delete this link?');">
                                        <input type="hidden" name="delete_link" value="true">
                                        <input type="hidden" name="link_id" value="<?php echo htmlspecialchars($link['id']); ?>">
                                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-1.5 px-3 rounded-md text-xs transition duration-200">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach;
                        echo '        </tbody>';
                        echo '      </table>';
                        echo '    </div>';
                        echo '  </div>';
                        echo '</section>';
                    endforeach;
                endif; ?>
            </div>
        </div>

        <!-- Data Import / Export Section -->
        <div id="data-import-export-section" class="bg-gray-50 p-6 rounded-lg shadow-inner mb-8">
            <button type="button" class="w-full flex items-center justify-between text-2xl font-bold text-gray-800 mb-5 border-b pb-3 collapsible-toggle" data-target="#data-import-export-content" data-key="data-import-export-open">
                <div class="flex items-center">
                    <span class="color-display w-6 h-6 rounded-full border border-gray-300 mr-3 cursor-pointer" data-key="data-import-export-color" style="background-color: #000000;"></span>
                    <span class="section-title" style="color: black;">Data Import / Export</span>
                </div>
                <div class="color-palette hidden absolute z-10 bg-white shadow-lg rounded-md p-2 mt-1">
                    <div class="flex space-x-2">
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-red-600" data-color="#DC2626"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-blue-600" data-color="#2563EB"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-green-600" data-color="#059669"></div>
                        <div class="color-option w-6 h-6 rounded-full cursor-pointer bg-black" data-color="#000000"></div>
                    </div>
                </div>
                <svg class="w-5 h-5 transition-transform transform" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path></svg>
            </button>
            <div id="data-import-export-content" class="space-y-4 hidden">
                <div class="space-y-4">
                    <div>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Export Data</h3>
                        <p class="text-gray-600 mb-3">Download all your links and categories as a single JSON file.</p>
                        <a href="export_data.php" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-5 rounded-md transition duration-200 inline-flex items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zm3.293-7.707a1 1 0 011.414 0L9 10.586V3a1 1 0 112 0v7.586l1.293-1.293a1 1 0 111.414 1.414l-3 3a1 1 0 01-1.414 0l-3-3a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                            Export to JSON
                        </a>
                    </div>
                    
                    <div>
                        <h3 class="text-xl font-semibold text-gray-800 mb-2">Import Data</h3>
                        <p class="text-gray-600 mb-3">Upload a JSON file to restore or update your links and categories. This will overwrite existing data.</p>
                        <form id="import-form" method="POST" enctype="multipart/form-data" class="flex flex-col space-y-3">
                            <input type="file" name="import_file" id="import_file" accept=".json" class="block w-full text-sm text-gray-500
                                file:mr-4 file:py-2 file:px-4
                                file:rounded-md file:border-0
                                file:text-sm file:font-semibold
                                file:bg-blue-50 file:text-blue-700
                                hover:file:bg-blue-100" required>
                            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-2.5 px-5 rounded-md transition duration-200 inline-flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                </svg>
                                Import from JSON
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

    </div>
    <script>
        console.log('admin.php JavaScript started.'); // Initial log for script start
        // Toast helper
        function toast(msg, ok=true){
            const t=document.createElement('div');
            t.textContent=msg; t.className=`fixed bottom-4 left-1/2 -translate-x-1/2 px-3 py-2 rounded text-sm shadow ${ok?'bg-green-600 text-white':'bg-red-600 text-white'}`;
            document.body.appendChild(t); setTimeout(()=>t.remove(),1500);
        }

        // Simple confirm modal
        function confirmModal(message){
            return new Promise(resolve=>{
                const overlay=document.createElement('div');
                overlay.className='fixed inset-0 bg-black/40 flex items-center justify-center z-50';
                const box=document.createElement('div');
                box.className='bg-white rounded-md p-5 shadow-lg w-80';
                box.innerHTML=`<p class="text-gray-800 mb-4">${message}</p>
                    <div class="text-right space-x-2">
                      <button id="cm-cancel" class="px-3 py-1.5 rounded bg-gray-200 text-gray-800">Cancel</button>
                      <button id="cm-ok" class="px-3 py-1.5 rounded bg-blue-600 text-white">OK</button>
                    </div>`;
                overlay.appendChild(box); document.body.appendChild(overlay);
                overlay.querySelector('#cm-cancel').onclick=()=>{ overlay.remove(); resolve(false); };
                overlay.querySelector('#cm-ok').onclick=()=>{ overlay.remove(); resolve(true); };
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            console.log('DOMContentLoaded fired in admin.php.');

            // --- Collapsible Sections Logic ---
            const collapsibleToggles = document.querySelectorAll('.collapsible-toggle');
            collapsibleToggles.forEach(toggle => {
                const targetSelector = toggle.dataset.target;
                const storageKey = 'admin_' + (toggle.dataset.key || targetSelector.replace(/[^a-zA-Z0-9]/g, '')) + '_open'; // Generate key from data-key or data-target
                const content = document.querySelector(targetSelector);
                const arrow = toggle.querySelector('svg');
                const sectionTitleSpan = toggle.querySelector('.section-title');
                const colorDisplay = toggle.querySelector('.color-display');
                const colorPalette = toggle.querySelector('.color-palette');
                const colorOptions = toggle.querySelectorAll('.color-option');
                const colorStorageKey = 'admin_' + (colorDisplay ? colorDisplay.dataset.key : '') + '_color';


                if (content && arrow) {
                    // Initial state from localStorage
                    const isOpen = localStorage.getItem(storageKey) === 'true';
                    if (isOpen) {
                        content.classList.remove('hidden');
                        arrow.classList.add('rotate-180');
                    } else {
                        content.classList.add('hidden');
                        arrow.classList.remove('rotate-180');
                    }

                    toggle.addEventListener('click', (e) => {
                        // Check if the click originated from the color display or color palette
                        if (colorDisplay && colorDisplay.contains(e.target) || colorPalette && colorPalette.contains(e.target)) {
                            return; // Do not toggle collapsible if clicking on color picker
                        }
                        const isCurrentlyOpen = !content.classList.contains('hidden');
                        if (isCurrentlyOpen) {
                            content.classList.add('hidden');
                            arrow.classList.remove('rotate-180');
                            localStorage.setItem(storageKey, 'false');
                        } else {
                            content.classList.remove('hidden');
                            arrow.classList.add('rotate-180');
                            localStorage.setItem(storageKey, 'true');
                        }
                    });
                }

                // Color picker logic
                if (colorDisplay && sectionTitleSpan && colorPalette && colorOptions) {
                    // Load stored color on page load
                    const storedColor = localStorage.getItem(colorStorageKey);
                    if (storedColor) {
                        sectionTitleSpan.style.color = storedColor;
                        colorDisplay.style.backgroundColor = storedColor;
                    }

                    colorDisplay.addEventListener('click', (e) => {
                        e.stopPropagation(); // Prevent collapsible from toggling
                        colorPalette.classList.toggle('hidden');
                    });

                    colorOptions.forEach(option => {
                        option.addEventListener('click', (e) => {
                            e.stopPropagation(); // Prevent collapsible from toggling
                            const selectedColor = e.target.dataset.color;
                            sectionTitleSpan.style.color = selectedColor;
                            colorDisplay.style.backgroundColor = selectedColor;
                            localStorage.setItem(colorStorageKey, selectedColor);
                            colorPalette.classList.add('hidden'); // Hide palette after selection
                        });
                    });

                    // Hide color palette when clicking outside
                    document.addEventListener('click', (e) => {
                        if (!colorPalette.contains(e.target) && !colorDisplay.contains(e.target)) {
                            colorPalette.classList.add('hidden');
                        }
                    });
                }
            });

            // Handle Import Form Submission via AJAX (Moved to the top)
            const importForm = document.getElementById('import-form');
            if (importForm) {
                importForm.addEventListener('submit', async (e) => {
                    e.preventDefault();

                    const fileInput = document.getElementById('import_file');
                    if (!fileInput.files.length) {
                        toast('Please select a JSON file to import.', false);
                        return;
                    }

                    const confirmImport = await confirmModal('Are you sure you want to import data? This will overwrite existing links and categories!');
                    if (!confirmImport) {
                        return;
                    }

                    const formData = new FormData(importForm);

                    try {
                        const response = await fetch('import_data.php', {
                            method: 'POST',
                            body: formData
                        });
                        const data = await response.json();

                        if (data.status === 'success') {
                            toast(data.message || 'Data imported successfully!');
                            location.reload(); // Reload to show updated data
                        } else {
                            toast(data.message || 'Data import failed.', false);
                        }
                    } catch (error) {
                        console.error('Import network error:', error);
                        toast('Network error during data import.', false);
                    }
                });
            }

            const categories = <?php echo json_encode(json_decode(file_get_contents('categories.json'), true) ?? []); ?>;
            const colors = ['#3B82F6','#10B981','#F59E0B','#EF4444','#8B5CF6','#06B6D4','#84CC16','#F43F5E'];

            // Build a dropbar element with listeners
            const buildDropbar = () => {
                const bar = document.createElement('div');
                bar.className = 'flex flex-wrap gap-3 mb-4 sticky top-0 z-40 bg-white/70 backdrop-blur px-2 py-2 rounded';
                categories.forEach((cat,i) => {
                    const dz = document.createElement('div');
                    dz.className = 'px-3 py-1.5 rounded-md text-white cursor-copy shadow';
                    dz.style.backgroundColor = colors[i % colors.length];
                    dz.textContent = cat.name;
                    dz.dataset.category = cat.name;
                    dz.addEventListener('dragover', (e) => { e.preventDefault(); dz.classList.add('ring-4','ring-white/60'); });
                    dz.addEventListener('dragleave', () => dz.classList.remove('ring-4','ring-white/60'));
                    dz.addEventListener('drop', async (e) => {
                        e.preventDefault(); dz.classList.remove('ring-4','ring-white/60');
                        const linkId = e.dataTransfer.getData('text/x-link-id');
                        console.log('Drop event - Received linkId:', linkId);
                        if (!linkId) { toast('No row selected (missing ID in drag data)', false); return; }
                        const ok = await confirmModal(`Move selected link to “${dz.dataset.category}”?`);
                        if (!ok) return;
                        try {
                            const r = await fetch('update_link_category.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: linkId, category: dz.dataset.category }) });
                            const data = await r.json();
                            if (data.status === 'success') { toast('Category updated'); location.reload(); }
                            else { toast(data.message||'Update failed', false); }
                        } catch (err) { toast('Network error', false); }
                    });
                    bar.appendChild(dz);
                });
                // Add 'Uncategorized' drop zone
                const uncategorizedDz = document.createElement('div');
                uncategorizedDz.className = 'px-3 py-1.5 rounded-md text-white cursor-copy shadow';
                uncategorizedDz.style.backgroundColor = '#6B7280'; // Gray color for uncategorized
                uncategorizedDz.textContent = 'Uncategorized';
                uncategorizedDz.dataset.category = ''; // Empty string for uncategorized
                uncategorizedDz.addEventListener('dragover', (e) => { e.preventDefault(); uncategorizedDz.classList.add('ring-4','ring-white/60'); });
                uncategorizedDz.addEventListener('dragleave', () => uncategorizedDz.classList.remove('ring-4','ring-white/60'));
                uncategorizedDz.addEventListener('drop', async (e) => {
                    e.preventDefault(); uncategorizedDz.classList.remove('ring-4','ring-white/60');
                    const linkId = e.dataTransfer.getData('text/x-link-id');
                    if (!linkId) { toast('No row selected (missing ID in drag data)', false); return; }
                    const ok = await confirmModal(`Move selected link to “Uncategorized”?`);
                    if (!ok) return;
                    try {
                        const r = await fetch('update_link_category.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: linkId, category: '' }) });
                        const data = await r.json();
                        if (data.status === 'success') { toast('Category updated'); location.reload(); }
                        else { toast(data.message||'Update failed', false); }
                    } catch (err) { toast('Network error', false); }
                });
                bar.appendChild(uncategorizedDz);
                console.log('Dropbar built with', categories.length, 'categories and Uncategorized.');
                return bar;
            };

            // Insert one dropbar just under the page title
            const pageTitle = document.querySelector('h1.text-4xl.font-extrabold.text-gray-800');
            if (pageTitle && pageTitle.parentElement) {
                const dropbar1 = buildDropbar();
                pageTitle.parentElement.insertBefore(dropbar1, pageTitle.nextSibling);
                console.log('Dropbar 1 inserted after page title.');
            }

            // Insert another dropbar directly under the "Existing Links" heading
            const existingHeader = Array.from(document.querySelectorAll('h2')).find(el => el.textContent.trim() === 'Existing Links');
            if (existingHeader) {
                const dropbar2 = buildDropbar();
                existingHeader.parentElement.insertBefore(dropbar2, existingHeader.nextSibling);
                console.log('Dropbar 2 inserted after Existing Links header.');
            }

            // Make rows draggable and set a nicer drag image
            // 1) Stamp each row with its link id
            // This part now needs to iterate over all `links-sortable-by-category` tbodies
            document.querySelectorAll('.links-sortable-by-category').forEach(tbody => {
                tbody.querySelectorAll('tr').forEach(tr => {
                    const editLink = tr.querySelector('a[href*="admin.php?edit="]');
                    let id = '';
                    if (editLink) {
                        try {
                            const url = new URL(editLink.href, window.location.href);
                            id = url.searchParams.get('edit') || '';
                        } catch (e) {
                            console.error('URL parsing error for editLink:', e, editLink.href);
                            id = '';
                        }
                    }
                    tr.dataset.id = id;
                    tr.setAttribute('draggable','true');
                    // console.log(`Row ID stamped: ${id} for TR:`, tr); // Uncomment for detailed debugging
                });

                // 2) Delegate dragstart/dragend so it works no matter where you grab the row
                tbody.addEventListener('dragstart', (e) => {
                    const tr = e.target.closest('tr');
                    // console.log('Dragstart initiated by:', e.target); // Uncomment for detailed debugging
                    // console.log('Closest TR found:', tr); // Uncomment for detailed debugging
                    if (!tr || !tr.dataset.id) {
                        console.error('DRAGSTART ERROR: TR not found or dataset.id missing.', { tr, id: tr?.dataset.id });
                        toast('Failed to start drag: Link ID missing.', false);
                        e.preventDefault(); // Prevent default drag if ID is missing
                        return;
                    }
                    tr.classList.add('dragging');
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/x-link-id', tr.dataset.id);
                    // console.log('Dragstart - Link ID set in dataTransfer:', tr.dataset.id); // Uncomment for detailed debugging
                    const ghost = document.createElement('div');
                    ghost.textContent = tr.querySelector('td')?.textContent || 'Link';
                    ghost.style.cssText = 'position:absolute; top:-1000px; left:-1000px; padding:4px 8px; background:#111; color:#fff; border-radius:4px; font-size:12px;';
                    document.body.appendChild(ghost);
                    e.dataTransfer.setDragImage(ghost, 0, 0);
                    setTimeout(()=>ghost.remove(),0);
                });
                tbody.addEventListener('dragend', (e) => {
                    const tr = e.target.closest('tr');
                    if (tr) tr.classList.remove('dragging');
                    // console.log('Dragend event fired.'); // Uncomment for detailed debugging
                });

                // Add dragover and drop for reordering within the same category
                tbody.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    const draggingTr = document.querySelector('tr.dragging');
                    const targetTr = e.target.closest('tr');

                    if (draggingTr && targetTr && draggingTr !== targetTr) {
                        const rect = targetTr.getBoundingClientRect();
                        const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                        tbody.insertBefore(draggingTr, next && targetTr.nextSibling || targetTr);
                    }
                });

                tbody.addEventListener('drop', async (e) => {
                    e.preventDefault();
                    const draggedLinkId = e.dataTransfer.getData('text/x-link-id');
                    const newOrder = Array.from(tbody.children).map(tr => tr.dataset.id);
                    const currentCategoryName = tbody.closest('.dropzone-category').dataset.categoryName || '';
                    
                    // Only send update if the order actually changed
                    // (This check is simplified; a more robust check would compare with initial order)
                    // For now, assume if drop occurred, we might need to update.
                    // To avoid unnecessary reloads, we'll reload only if the category actually changed via the dropbar
                    // Reordering within the same category: handle with a separate fetch to `update_link_order.php`
                    try {
                        const r = await fetch('update_link_order.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ category_name: currentCategoryName, link_ids: newOrder })
                        });
                        const data = await r.json();
                        if (data.status === 'success') {
                            toast('Link order updated!');
                            // No full reload needed for order change within the same category
                        } else {
                            toast(data.message||'Update link order failed', false);
                        }
                    } catch (err) {
                        toast('Network error updating link order', false);
                    }
                });

            });

            // Add event listeners for category toggles
            document.querySelectorAll('.category-toggle-admin').forEach(button => {
                button.addEventListener('click', () => {
                    const content = button.nextElementSibling;
                    if (content && content.classList.contains('category-content-admin')) {
                        content.classList.toggle('hidden');
                        button.classList.toggle('rounded-b-lg'); // Adjust rounded corners
                    }
                });
                // Add dragover/dragleave/drop to category headers to allow changing link category
                const categorySection = button.closest('.dropzone-category');
                if (categorySection) {
                    categorySection.addEventListener('dragover', (e) => {
                        e.preventDefault();
                        categorySection.classList.add('ring-4', 'ring-blue-300'); // Visual feedback
                    });
                    categorySection.addEventListener('dragleave', () => {
                        categorySection.classList.remove('ring-4', 'ring-blue-300');
                    });
                    categorySection.addEventListener('drop', async (e) => {
                        e.preventDefault();
                        categorySection.classList.remove('ring-4', 'ring-blue-300');
                        const linkId = e.dataTransfer.getData('text/x-link-id');
                        const newCategoryName = categorySection.dataset.categoryName === 'Uncategorized' ? '' : categorySection.dataset.categoryName;

                        if (!linkId) { toast('No link selected to move.', false); return; }

                        const ok = await confirmModal(`Move link to “${newCategoryName || 'Uncategorized'}” category?`);
                        if (!ok) return;

                        try {
                            const r = await fetch('update_link_category.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({ id: linkId, category: newCategoryName })
                            });
                            const data = await r.json();
                            if (data.status === 'success') {
                                toast('Link category updated!');
                                location.reload(); // Reload to reflect changes across categories
                            } else {
                                toast(data.message||'Failed to update link category', false);
                            }
                        } catch (err) {
                            toast('Network error updating link category', false);
                        }
                    });
                }
            });

        });


        const categoriesSortable = document.getElementById('categories-sortable');
        if (categoriesSortable) {
            let draggingCategory = null;

            categoriesSortable.addEventListener('dragstart', (e) => {
                const tr = e.target.closest('tr');
                if (!tr) return;
                draggingCategory = tr;
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', tr.dataset.id);
                tr.classList.add('dragging');
            });

            categoriesSortable.addEventListener('dragover', (e) => {
                e.preventDefault();
                const tr = e.target.closest('tr');
                if (tr && tr !== draggingCategory) {
                    const rect = tr.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    categoriesSortable.insertBefore(draggingCategory, next && tr.nextSibling || tr);
                }
            });

            categoriesSortable.addEventListener('dragend', () => {
                if (draggingCategory) {
                    draggingCategory.classList.remove('dragging');
                    draggingCategory = null;
                }
                const newOrder = Array.from(categoriesSortable.children).map(tr => tr.dataset.id);
                // Send newOrder to server
                fetch('update_category_order.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ category_ids: newOrder })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        toast('Category order updated!');
                        // Optionally, reload or update UI without full reload if needed
                    } else {
                        toast(data.message || 'Failed to update category order.', false);
                    }
                })
                .catch(error => {
                    console.error('Error updating category order:', error);
                    toast('Network error updating category order.', false);
                });
            });
        }
    </script>
</body>
</html>
