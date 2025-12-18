<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' | CareGiver' : 'CareGiver - Professional Care Services'; ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css?v=2.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>window.BASE_URL = '<?php echo BASE_URL; ?>';</script>
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="<?php echo BASE_URL; ?>">
                    <i class="fas fa-heart"></i> <?php echo htmlspecialchars($lang['brand'] ?? 'CareGiver'); ?>
                </a>
            </div>
            <ul class="navbar-menu">
                <li><a href="<?php echo BASE_URL; ?>"><?php echo htmlspecialchars($lang['nav_home'] ?? 'Home'); ?></a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/services.php"><?php echo htmlspecialchars($lang['nav_services'] ?? 'Services'); ?></a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/about.php"><?php echo htmlspecialchars($lang['nav_about'] ?? 'About'); ?></a></li>
                <li><a href="<?php echo BASE_URL; ?>pages/contact.php"><?php echo htmlspecialchars($lang['nav_contact'] ?? 'Contact'); ?></a></li>
                <li>
                    <?php
                    $current = $_SERVER['REQUEST_URI'];
                    $redirect = urlencode($current);
                    $sel = $GLOBALS['selected_lang'] ?? 'bn';
                    ?>
                    <a href="<?php echo BASE_URL; ?>actions/change_language.php?lang=en&redirect=<?php echo $redirect; ?>"<?php echo $sel === 'en' ? ' style="font-weight:bold;"' : ''; ?>><?php echo htmlspecialchars($lang['language_en'] ?? 'EN'); ?></a>
                    &nbsp;|&nbsp;
                    <a href="<?php echo BASE_URL; ?>actions/change_language.php?lang=bn&redirect=<?php echo $redirect; ?>"<?php echo $sel === 'bn' ? ' style="font-weight:bold;"' : ''; ?>><?php echo htmlspecialchars($lang['language_bn'] ?? 'BN'); ?></a>
                </li>
                
                <?php if (isUserLoggedIn() || isProviderLoggedIn() || isAdminLoggedIn()): ?>
                    <?php
                    // Compute unread notifications count for current user/provider/admin
                    $unreadCount = 0;
                    if (isUserLoggedIn()) {
                        $uid = $_SESSION['user_id'];
                        $r = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE recipient_type='user' AND recipient_id = ? AND is_read = 0");
                        $r->bind_param('i', $uid);
                        $r->execute();
                        $unreadCount = $r->get_result()->fetch_assoc()['c'] ?? 0;
                    } elseif (isProviderLoggedIn()) {
                        $pid = $_SESSION['provider_id'];
                        $r = $conn->prepare("SELECT COUNT(*) as c FROM notifications WHERE recipient_type='provider' AND recipient_id = ? AND is_read = 0");
                        $r->bind_param('i', $pid);
                        $r->execute();
                        $unreadCount = $r->get_result()->fetch_assoc()['c'] ?? 0;
                    } elseif (isAdminLoggedIn()) {
                        $r = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE is_read = 0");
                        $unreadCount = $r->fetch_assoc()['c'] ?? 0;
                    }
                    ?>
                    <li class="nav-notifications">
                        <a href="<?php echo BASE_URL; ?>pages/notifications.php" title="Notifications" style="position:relative;">
                            <i class="fas fa-bell"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="notif-count"><?php echo intval($unreadCount); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <!-- Profile Avatar with Dropdown -->
                    <li class="avatar-container">
                        <?php
                        $profile_pic = isset($_SESSION['profile_pic']) && !empty($_SESSION['profile_pic']) ? $_SESSION['profile_pic'] : null;
                        $user_name = isUserLoggedIn() ? $_SESSION['user_name'] : (isProviderLoggedIn() ? $_SESSION['provider_name'] : 'Admin');
                        $user_type = isUserLoggedIn() ? 'user' : (isProviderLoggedIn() ? 'provider' : 'admin');
                        ?>
                        <button id="avatar-btn" class="avatar-btn" aria-label="User profile menu" title="<?php echo htmlspecialchars($user_name); ?>">
                            <?php if ($profile_pic): ?>
                                <img src="<?php echo BASE_URL; ?>assets/images/profiles/<?php echo htmlspecialchars($profile_pic); ?>" alt="Profile" class="avatar-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="avatar-icon" style="display: none;">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php else: ?>
                                <div class="avatar-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="avatar-dropdown" class="avatar-dropdown">
                            <div class="avatar-dropdown-header">
                                <strong><?php echo htmlspecialchars($user_name); ?></strong>
                                <small><?php echo ucfirst($user_type); ?></small>
                            </div>
                            <hr style="margin: 10px 0; border: none; border-top: 1px solid #eee;">
                            <?php if ($user_type === 'user'): ?>
                                <a href="<?php echo BASE_URL; ?>user/dashboard.php" class="avatar-dropdown-item">
                                    <i class="fas fa-chart-line"></i> My Dashboard
                                </a>
                                <a href="<?php echo BASE_URL; ?>user/bookings.php" class="avatar-dropdown-item">
                                    <i class="fas fa-calendar"></i> My Bookings
                                </a>
                                <a href="<?php echo BASE_URL; ?>user/profile.php" class="avatar-dropdown-item">
                                    <i class="fas fa-user-circle"></i> My Profile
                                </a>
                            <?php elseif ($user_type === 'provider'): ?>
                                <a href="<?php echo BASE_URL; ?>provider/dashboard.php" class="avatar-dropdown-item">
                                    <i class="fas fa-chart-line"></i> Dashboard
                                </a>
                                <a href="<?php echo BASE_URL; ?>provider/bookings.php" class="avatar-dropdown-item">
                                    <i class="fas fa-calendar"></i> Bookings
                                </a>
                                <a href="<?php echo BASE_URL; ?>provider/profile.php" class="avatar-dropdown-item">
                                    <i class="fas fa-user-circle"></i> My Profile
                                </a>
                            <?php else: ?>
                                <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="avatar-dropdown-item">
                                    <i class="fas fa-tachometer-alt"></i> Dashboard
                                </a>
                                <a href="<?php echo BASE_URL; ?>admin/users.php" class="avatar-dropdown-item">
                                    <i class="fas fa-users"></i> Users
                                </a>
                                <a href="<?php echo BASE_URL; ?>admin/providers.php" class="avatar-dropdown-item">
                                    <i class="fas fa-user-tie"></i> Providers
                                </a>
                                <a href="<?php echo BASE_URL; ?>admin/pending-providers.php" class="avatar-dropdown-item">
                                    <i class="fas fa-hourglass-half"></i> Pending Providers
                                </a>
                            <?php endif; ?>
                            <hr style="margin: 10px 0; border: none; border-top: 1px solid #eee;">
                            <a href="<?php echo BASE_URL . lcfirst($user_type) . '/logout.php'; ?>" class="avatar-dropdown-item logout-item">
                                <i class="fas fa-sign-out-alt"></i> Logout
                            </a>
                        </div>
                    </li>
                <?php else: ?>
                    <li><a href="<?php echo BASE_URL; ?>pages/user-login.php" class="btn-login">User Login</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/provider-login.php" class="btn-login">Provider</a></li>
                    <li><a href="<?php echo BASE_URL; ?>pages/admin-login.php" class="btn-login" style="color: var(--primary-color);">Admin</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</body>
</html>
