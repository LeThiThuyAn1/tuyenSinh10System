<?php
$user = $_SESSION['user'] ?? null;
$role = $user['VaiTro'] ?? '';
$isLoggedIn = !empty($user);
$dbConnected = ((new Connect())->connect() !== null);
$flash = $_SESSION['flash'] ?? null;
if (isset($_SESSION['flash'])) {
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf_token']??'') ?>">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Hệ Thống Tuyển Sinh Vào Lớp 10') ?></title>
    <!-- CSS Hệ thống -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="<?= $isLoggedIn ? 'app-dashboard' : 'app-auth' ?>">

    <?php if (!$dbConnected): ?>
    <div class="db-alert-banner">
        <span class="ui-icon icon-warning" aria-hidden="true"></span> <strong>Chưa kết nối MySQL XAMPP!</strong> Vui lòng bật module MySQL trong XAMPP và Import tập tin <code>database/tuyensinh10_xampp.sql</code> vào phpMyAdmin.
    </div>
    <?php endif; ?>

    <?php if ($isLoggedIn): ?>
    <div class="app-layout">
        <!-- SIDEBAR -->
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon"><span class="ui-icon icon-graduation" aria-hidden="true"></span></div>
                <div class="brand-info">
                    <span class="brand-title">TUYENSINH10</span>
                    <span class="brand-subtitle">Hệ Thống Lớp 10</span>
                </div>
            </div>

            <div class="user-profile-badge">
                <div class="user-avatar"><?= mb_substr($user['TenDangNhap'] ?? 'U', 0, 1) ?></div>
                <div class="user-meta">
                    <div class="user-name"><?= htmlspecialchars($user['TenDangNhap']) ?></div>
                    <span class="badge badge-role"><?= htmlspecialchars($role) ?></span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <?php if ($role === 'Admin'): ?>
                    <a href="index.php?controller=admin&action=index" class="nav-item <?= ($this->folder === 'admin' && ($_GET['action'] ?? 'index') === 'index') ? 'active' : '' ?>"><span class="ui-icon icon-home" aria-hidden="true"></span> Trang Chủ</a>
                    <a href="index.php?controller=admin&action=users" class="nav-item <?= ($_GET['action'] ?? '') === 'users' ? 'active' : '' ?>"><span class="ui-icon icon-users" aria-hidden="true"></span> Quản Lý Nhân Sự</a>
                    <a href="index.php?controller=admin&action=schools" class="nav-item <?= ($_GET['action'] ?? '') === 'schools' ? 'active' : '' ?>"><span class="ui-icon icon-school" aria-hidden="true"></span> Quản Lý Trường Học</a>
                    <a href="index.php?controller=admin&action=quotas" class="nav-item <?= ($_GET['action'] ?? '') === 'quotas' ? 'active' : '' ?>"><span class="ui-icon icon-chart" aria-hidden="true"></span> Chỉ Tiêu Tuyển Sinh</a>
                    <a href="index.php?controller=admin&action=logs" class="nav-item <?= ($_GET['action'] ?? '') === 'logs' ? 'active' : '' ?>"><span class="ui-icon icon-file" aria-hidden="true"></span> Nhật Ký Hệ Thống</a>
                <?php elseif ($role === 'SoGDDT'): ?>
                    <a href="index.php?controller=thisinh&action=soSearch" class="nav-item <?= ($_GET['action'] ?? '') === 'soSearch' || ($_GET['action'] ?? '') === 'soView' ? 'active' : '' ?>"><span class="ui-icon icon-users" aria-hidden="true"></span> Tra Cứu Hồ Sơ Thí Sinh</a>
                    <a href="index.php?controller=sogddt&action=index" class="nav-item <?= empty($_GET['action']) || $_GET['action'] === 'index' ? 'active' : '' ?>"><span class="ui-icon icon-building" aria-hidden="true"></span> Tổng Quan Sở GD&ĐT</a>
                    <a href="index.php?controller=sogddt&action=councils" class="nav-item <?= ($_GET['action'] ?? '') === 'councils' ? 'active' : '' ?>"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Điểm & Hội Đồng Thi</a>
                    <a href="index.php?controller=sogddt&action=phach" class="nav-item <?= ($_GET['action'] ?? '') === 'phach' ? 'active' : '' ?>"><span class="ui-icon icon-file" aria-hidden="true"></span> Quản Lý Phách</a>
                    <a href="index.php?controller=sogddt&action=admission" class="nav-item <?= ($_GET['action'] ?? '') === 'admission' ? 'active' : '' ?>"><span class="ui-icon icon-gear" aria-hidden="true"></span> Xét Tuyển Tự Động</a>
                    <a href="index.php?controller=sogddt&action=statistics" class="nav-item <?= ($_GET['action'] ?? '') === 'statistics' ? 'active' : '' ?>"><span class="ui-icon icon-chart" aria-hidden="true"></span> Xem Báo Cáo Điểm Thi</a>
                <?php elseif ($role === 'THCS'): ?>
                    <a href="index.php?controller=thcs&action=index" class="nav-item active"><span class="ui-icon icon-book" aria-hidden="true"></span> Quản Lý Hồ Sơ Lớp 9</a>
                <?php elseif ($role === 'THPT'): ?>
                    <a href="index.php?controller=thpt&action=index" class="nav-item <?= empty($_GET['action']) || $_GET['action'] === 'index' ? 'active' : '' ?>"><span class="ui-icon icon-school" aria-hidden="true"></span> Tra Cứu Kết Quả</a>
                    <a href="index.php?controller=thpt&action=results" class="nav-item <?= ($_GET['action'] ?? '') === 'results' ? 'active' : '' ?>"><span class="ui-icon icon-award" aria-hidden="true"></span> Danh Sách Trúng Tuyển</a>
                    <a href="index.php?controller=thpt&action=supplementary" class="nav-item <?= ($_GET['action'] ?? '') === 'supplementary' ? 'active' : '' ?>"><span class="ui-icon icon-target" aria-hidden="true"></span> Xét Tuyển Bổ Sung</a>
                <?php elseif ($role === 'ThuKyCoiThi' || $role === 'HoiDongThi'): ?>
                    <a href="index.php?controller=coithi&action=index" class="nav-item active"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Phân Công Coi Thi</a>
                <?php elseif ($role === 'ThuKyChamThi' || $role === 'HoiDongCham'): ?>
                    <a href="index.php?controller=chamthi&action=assignments" class="nav-item <?= ($_GET['action']??'')==='assignments'?'active':'' ?>"><span class="ui-icon icon-users" aria-hidden="true"></span> Quản lý công tác chấm thi</a>
                    <a href="index.php?controller=chamthi&action=index" class="nav-item <?= in_array($_GET['action']??'index',['index','scores'])?'active':'' ?>"><span class="ui-icon icon-edit" aria-hidden="true"></span> Quản lý điểm bài thi</a>
                <?php elseif ($role === 'ThuKyPhucKhao' || $role === 'HoiDongPhucKhao'): ?>
                    <a href="index.php?controller=phuckhao&action=index" class="nav-item active"><span class="ui-icon icon-search" aria-hidden="true"></span> Xử Lý Phúc Khảo</a>
                <?php elseif ($role === 'ThiSinh'): ?>
                    <a href="index.php?controller=thisinh&action=index" class="nav-item <?= empty($_GET['action']) || $_GET['action'] === 'index' ? 'active' : '' ?>"><span class="ui-icon icon-home" aria-hidden="true"></span> Trang Cá Nhân Thí Sinh</a>
                    <a href="index.php?controller=thisinh&action=profile" class="nav-item <?= ($_GET['action'] ?? '') === 'profile' ? 'active' : '' ?>"><span class="ui-icon icon-file" aria-hidden="true"></span> Xem Hồ Sơ Thí Sinh</a>
                    <a href="index.php?controller=thisinh&action=profileRequests" class="nav-item <?= ($_GET['action'] ?? '') === 'profileRequests' ? 'active' : '' ?>"><span class="ui-icon icon-edit" aria-hidden="true"></span> Chỉnh Sửa Hồ Sơ</a>
                    <a href="index.php?controller=thisinh&action=preferences" class="nav-item <?= ($_GET['action'] ?? '') === 'preferences' ? 'active' : '' ?>"><span class="ui-icon icon-target" aria-hidden="true"></span> Đăng Ký Nguyện Vọng</a>
                    <a href="index.php?controller=thisinh&action=scores" class="nav-item <?= ($_GET['action'] ?? '') === 'scores' ? 'active' : '' ?>"><span class="ui-icon icon-chart" aria-hidden="true"></span> Tra Cứu Điểm Thi</a>
                    <a href="index.php?controller=thisinh&action=admission" class="nav-item <?= ($_GET['action'] ?? '') === 'admission' ? 'active' : '' ?>"><span class="ui-icon icon-graduation" aria-hidden="true"></span> Trúng Tuyển & Nhập Học</a>
                    <a href="index.php?controller=thisinh&action=appeal" class="nav-item <?= ($_GET['action'] ?? '') === 'appeal' ? 'active' : '' ?>"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Đơn Phúc Khảo</a>
                <?php endif; ?>

                <?php if (!in_array($role,['ThuKyChamThi','HoiDongCham'],true)): ?><a class="nav-item" href="index.php?controller=auth&action=changePassword"><span class="ui-icon icon-key" aria-hidden="true"></span> Đổi mật khẩu</a><?php endif; ?>
            </nav>
        </aside>

        <!-- MAIN CONTENT AREA -->
        <div class="main-wrapper">
            <header class="topbar">
                <div class="topbar-title">
                    <h4><?= htmlspecialchars($title ?? 'Hệ Thống Tuyển Sinh Lớp 10') ?></h4>
                </div>
                <div class="topbar-actions">
                    <span class="user-greeting">Xin chào, <strong><?= htmlspecialchars($user['TenDangNhap']) ?></strong></span>
                    <form method="post" action="index.php?controller=auth&action=logout" onsubmit="return confirm('Bạn có chắc chắn muốn đăng xuất?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><button class="btn btn-outline btn-sm" type="submit">Đăng xuất</button></form>
                </div>
            </header>

            <main class="content-body">
                <?php if ($flash): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                    <?= htmlspecialchars($flash['message']) ?>
                </div>
                <?php endif; ?>

                <?= $content ?>
            </main>
        </div>
    </div>
    <?php else: ?>
        <!-- Giao diện khi chưa đăng nhập (Auth Login) -->
        <main class="auth-wrapper">
            <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" style="max-width: 480px; margin: 15px auto;">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
            <?php endif; ?>

            <?= $content ?>
        </main>
    <?php endif; ?>

    <!-- FRONT-END ASSETS: REGEX VALIDATOR & MAIN JS -->
    <script src="assets/js/regex_validator.js"></script>
    <script src="assets/js/main.js"></script>
</body>
</html>
