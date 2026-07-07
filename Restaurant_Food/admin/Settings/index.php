<?php
session_start();
require_once "../../config/db.php";

// ===== UPDATE SETTINGS =====
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = str_replace('setting_', '', $key);

            // Handle checkbox (boolean)
            if (is_array($value)) {
                $value = implode(',', $value);
            }

            $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->bind_param("ss", $value, $setting_key);
            $stmt->execute();
            $stmt->close();
        }
    }
    $_SESSION['success'] = "Settings updated successfully!";
    header("Location: index.php");
    exit();
}

// ===== GET SETTINGS =====
$settings = [];
$result = $conn->query("SELECT * FROM settings ORDER BY setting_group, setting_key");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $settings[$row['setting_group']][] = $row;
    }
}

// ===== GROUPS =====
$groups = ['general', 'restaurant', 'payment', 'notification'];
$groupLabels = [
    'general' => 'General Settings',
    'restaurant' => 'Restaurant Settings',
    'payment' => 'Payment Settings',
    'notification' => 'Notification Settings'
];
$groupIcons = [
    'general' => 'bi-gear',
    'restaurant' => 'bi-building',
    'payment' => 'bi-credit-card',
    'notification' => 'bi-bell'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Foodies · Settings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,400;14..32,500;14..32,600;14..32,700&display=swap"
        rel="stylesheet" />
    <style>
        /* ---- global reset & base ---- */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            display: flex;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f4f6f9;
            min-height: 100vh;
        }

        /* ---- sidebar ---- */
        .sidebar {
            width: 260px;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            background: #1a1a2e;
            padding: 28px 20px;
            overflow-y: auto;
            z-index: 1050;
            transition: all 0.25s ease;
        }

        .sidebar .logo {
            text-align: center;
            padding: 15px 0 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin: 0 20px 15px;
        }

        .sidebar .logo h3 {
            font-size: 22px;
            font-weight: 800;
            color: #fff;
        }

        .sidebar .logo h3 span {
            color: #e94560;
        }

        .sidebar .logo small {
            color: rgba(255, 255, 255, 0.4);
            font-size: 12px;
            display: block;
            margin-top: 2px;
        }

        .sidebar .nav-label {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255, 255, 255, 0.3);
            padding: 15px 25px 8px;
            font-weight: 600;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: #b0b0c8;
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 6px;
            font-weight: 500;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .sidebar a i {
            font-size: 1.2rem;
            width: 26px;
        }

        .sidebar a:hover {
            background: rgba(99, 102, 241, 0.18);
            color: #fff;
            transform: translateX(6px);
        }

        .sidebar a.active {
            background: rgba(99, 102, 241, 0.18);
            color: #fff;
        }

        .sidebar a .badge {
            background: #e94560;
            color: white;
            font-size: 10px;
            padding: 2px 8px;
            border-radius: 50px;
            margin-left: auto;
        }

        .sidebar hr {
            border: none;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            margin: 15px 20px;
        }

        .sidebar .logout-btn {
            margin-top: 40px;
            background: #dc2626;
            color: white;
            border: none;
            border-radius: 12px;
            padding: 12px;
            font-weight: 600;
            justify-content: center;
            transition: all 0.25s ease;
            text-align: center;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar .logout-btn:hover {
            background: #b91c1c;
            transform: translateX(6px);
            color: white;
        }

        /* ---- main content ---- */
        .main {
            margin-left: 260px;
            padding: 32px 38px;
            min-height: 100vh;
            flex: 1;
        }

        /* ---- header ---- */
        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .header-section h2 {
            font-weight: 700;
            color: #1a1a2e;
            font-size: 1.9rem;
        }

        .header-section h2 span {
            color: #e94560;
        }

        .header-section p {
            color: #6b7280;
            font-weight: 400;
            margin-bottom: 0;
        }

        /* ---- settings card ---- */
        .settings-card {
            background: white;
            border-radius: 20px;
            border: 1px solid #edf0f5;
            overflow: hidden;
            margin-bottom: 25px;
            transition: all 0.25s ease;
        }

        .settings-card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.06);
        }

        .settings-card .card-header {
            padding: 18px 24px;
            border-bottom: 1px solid #edf0f5;
            display: flex;
            align-items: center;
            gap: 14px;
            background: #f9fafc;
        }

        .settings-card .card-header .icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            background: #eef2ff;
            color: #6366f1;
        }

        .settings-card .card-header h5 {
            font-size: 16px;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
        }

        .settings-card .card-body {
            padding: 24px;
        }

        /* ---- form ---- */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group:last-child {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .form-group .help-text {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
        }

        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="number"],
        .form-group input[type="url"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #e5e9f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f9fafc;
            font-family: 'Inter', sans-serif;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #6366f1;
            background: white;
            box-shadow: 0 0 0 4px rgba(99, 102, 241, 0.1);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #9ca3af;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 60px;
        }

        /* ---- toggle ---- */
        .toggle-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .toggle-wrapper input[type="checkbox"] {
            width: 44px;
            height: 24px;
            -webkit-appearance: none;
            appearance: none;
            background: #d1d5db;
            border-radius: 50px;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
            flex-shrink: 0;
        }

        .toggle-wrapper input[type="checkbox"]:checked {
            background: #6366f1;
        }

        .toggle-wrapper input[type="checkbox"]::before {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 20px;
            height: 20px;
            background: white;
            border-radius: 50%;
            transition: all 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .toggle-wrapper input[type="checkbox"]:checked::before {
            left: 22px;
        }

        .toggle-wrapper .toggle-label {
            font-size: 14px;
            color: #1a1a2e;
        }

        .toggle-wrapper .toggle-label .on {
            display: none;
            color: #10b981;
        }

        .toggle-wrapper .toggle-label .off {
            display: inline;
            color: #6b7280;
        }

        .toggle-wrapper input[type="checkbox"]:checked~.toggle-label .on {
            display: inline;
        }

        .toggle-wrapper input[type="checkbox"]:checked~.toggle-label .off {
            display: none;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 600px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        /* ---- button ---- */
        .btn-submit {
            background: #6366f1;
            color: white;
            border: none;
            padding: 14px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            font-family: 'Inter', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background: #4f46e5;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(99, 102, 241, 0.3);
        }

        /* ---- alert ---- */
        .alert-custom {
            border-radius: 12px;
            border: none;
            padding: 12px 16px;
            font-size: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success-custom {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }

        .alert-danger-custom {
            background: #fef2f2;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }

        /* ---- responsive ---- */
        @media (max-width: 992px) {
            .sidebar {
                width: 220px;
                padding: 20px 14px;
            }

            .main {
                margin-left: 220px;
                padding: 24px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 16px;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .header-section {
                flex-direction: column;
                align-items: flex-start;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .sidebar {
                position: fixed;
                width: 280px;
                height: 100vh;
                transform: translateX(-100%);
                padding: 20px;
                z-index: 9999;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main {
                padding: 15px;
                margin-left: 0;
                padding-top: 70px;
            }

            .toggle-btn {
                display: block !important;
            }
        }

        .toggle-btn {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            background: #1a1a2e;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 20px;
            cursor: pointer;
            z-index: 10000;
            transition: all 0.3s ease;
        }

        .toggle-btn:hover {
            background: #6366f1;
        }
    </style>
</head>

<body>

    <!-- ===== TOGGLE BUTTON (Mobile) ===== -->
    <button class="toggle-btn" onclick="toggleSidebar()">
        <i class="bi bi-list"></i>
    </button>

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar" id="sidebar">
        <div class="logo">
            <h3><span>Restaurant</span></h3>
            <small>Admin Dashboard</small>
        </div>

        <div class="nav-label">Main Menu</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/dashboard.php">
            <i class="bi bi-grid"></i> <span>Dashboard</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/orders/index.php">
            <i class="bi bi-bag"></i> <span>Orders</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/payments/index.php">
            <i class="bi bi-credit-card"></i> <span>Payments</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/categories/index.php">
            <i class="bi bi-tags"></i> <span>Categories</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/products/index.php">
            <i class="bi bi-box"></i> <span>Products</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/customers/index.php">
            <i class="bi bi-people"></i> <span>Customers</span>
        </a>
        
        <hr>

        <div class="nav-label">Management</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/reservations/index.php">
            <i class="bi bi-calendar-check"></i> <span>Reservations</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/reviews/index.php">
            <i class="bi bi-star"></i> <span>Reviews</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/admin/Report/index.php">
            <i class="bi bi-file-earmark-text"></i> <span>Reports</span>
        </a>

        <hr>

        <div class="nav-label">System</div>

        <a href="/Restaurant-Food/Restaurant_Food/admin/settings/index.php" class="active">
            <i class="bi bi-gear"></i> <span>Settings</span>
        </a>

        <a href="/Restaurant-Food/Restaurant_Food/auth/logout.php" class="logout-btn">
            <i class="bi bi-box-arrow-right"></i> <span>Logout</span>
        </a>
    </div>

    <!-- ===== MAIN ===== -->
    <div class="main">

        <!-- ===== HEADER ===== -->
        <div class="header-section">
            <div>
                <h2><span>Settings</span></h2>
                <p class="mb-0">Manage your restaurant system settings</p>
            </div>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert-custom alert-success-custom">
                <i class="bi bi-check-circle-fill"></i>
                <?= $_SESSION['success'] ?>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert-custom alert-danger-custom">
                <i class="bi bi-exclamation-circle-fill"></i>
                <?= $_SESSION['error'] ?>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <!-- ===== SETTINGS FORM ===== -->
        <form method="POST" action="">

            <?php foreach ($groups as $group): ?>
                <?php if (isset($settings[$group]) && count($settings[$group]) > 0): ?>
                    <div class="settings-card">
                        <div class="card-header">
                            <div class="icon">
                                <i class="<?= $groupIcons[$group] ?? 'bi-gear' ?>"></i>
                            </div>
                            <h5><?= $groupLabels[$group] ?? ucfirst($group) ?></h5>
                        </div>
                        <div class="card-body">

                            <?php foreach ($settings[$group] as $setting): ?>
                                <?php
                                $value = $setting['setting_value'];
                                $key = $setting['setting_key'];
                                $type = $setting['setting_type'];
                                $label = $setting['setting_label'] ?? ucwords(str_replace('_', ' ', $key));
                                $description = $setting['setting_description'] ?? '';
                                $options = $setting['setting_options'] ?? '';
                                ?>

                                <div class="form-group">
                                    <label for="setting_<?= $key ?>">
                                        <?= htmlspecialchars($label) ?>
                                    </label>

                                    <?php if ($type == 'textarea'): ?>
                                        <textarea name="setting_<?= $key ?>" id="setting_<?= $key ?>"
                                            rows="3"><?= htmlspecialchars($value) ?></textarea>

                                    <?php elseif ($type == 'select'): ?>
                                        <select name="setting_<?= $key ?>" id="setting_<?= $key ?>">
                                            <?php
                                            $optionsArray = explode('|', $options);
                                            foreach ($optionsArray as $option):
                                                $selected = ($option == $value) ? 'selected' : '';
                                                ?>
                                                <option value="<?= htmlspecialchars($option) ?>" <?= $selected ?>>
                                                    <?= htmlspecialchars($option) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                    <?php elseif ($type == 'boolean'): ?>
                                        <div class="toggle-wrapper">
                                            <input type="checkbox" name="setting_<?= $key ?>" id="setting_<?= $key ?>" value="1"
                                                <?= ($value == '1' || $value == 1) ? 'checked' : '' ?>>
                                            <label class="toggle-label" for="setting_<?= $key ?>">
                                                <span class="on">Enabled</span>
                                                <span class="off">Disabled</span>
                                            </label>
                                        </div>

                                    <?php else: ?>
                                        <input
                                            type="<?= $type == 'number' ? 'number' : ($type == 'email' ? 'email' : ($type == 'url' ? 'url' : 'text')) ?>"
                                            name="setting_<?= $key ?>" id="setting_<?= $key ?>" value="<?= htmlspecialchars($value) ?>"
                                            <?= $type == 'number' ? 'step="0.01"' : '' ?>>
                                    <?php endif; ?>

                                    <?php if (!empty($description)): ?>
                                        <div class="help-text"><?= htmlspecialchars($description) ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- ===== SAVE BUTTON ===== -->
            <button type="submit" class="btn-submit">
                <i class="bi bi-check-circle"></i> Save All Settings
            </button>

        </form>

    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('open');
        }

        document.addEventListener('click', function (event) {
            const sidebar = document.getElementById('sidebar');
            const toggleBtn = document.querySelector('.toggle-btn');
            if (sidebar && toggleBtn) {
                const isClickInsideSidebar = sidebar.contains(event.target);
                const isClickOnToggle = toggleBtn.contains(event.target);
                if (!isClickInsideSidebar && !isClickOnToggle && window.innerWidth <= 480) {
                    sidebar.classList.remove('open');
                }
            }
        });
    </script>
</body>
</html>