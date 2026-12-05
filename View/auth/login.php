<div class="auth-card">
    <div class="auth-header">
        <div class="logo"><span class="ui-icon icon-graduation" aria-hidden="true"></span></div>
        <h3>TUYỂN SINH VÀO LỚP 10</h3>
        <p>Hệ thống Quản lý Tuyển sinh - Kiến trúc MVC Chuẩn</p>
    </div>

    <form action="index.php?controller=auth&action=processLogin" method="POST">
        <div class="form-group">
            <label class="form-label">Tên đăng nhập / Số báo danh</label>
            <input type="text" name="username" class="form-control" placeholder="Nhập tên đăng nhập hoặc SBD" required data-validate="username">
        </div>

        <div class="form-group">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="password" class="form-control" placeholder="Mật khẩu mặc định: 123" required data-validate="password">
        </div>

        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; margin-top: 8px;">
            <span class="ui-icon icon-lock" aria-hidden="true"></span> Đăng Nhập Hệ Thống
        </button>
    </form>

    <div class="quick-roles-container">
        <div class="quick-roles-title"><span class="ui-icon icon-bolt" aria-hidden="true"></span> ĐĂNG NHẬP NHANH 8 VAI TRÒ KIỂM THỬ</div>
        <div class="quick-roles-grid">
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=admin_system"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-crown" aria-hidden="true"></span></span> Admin
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=canbo_sogddt"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-building" aria-hidden="true"></span></span> Sở GD&ĐT
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=thcs_votruongtoan"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-school" aria-hidden="true"></span></span> THCS
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=thpt_lehongphong"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-graduation" aria-hidden="true"></span></span> THPT
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=thuky_coithi"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-clipboard" aria-hidden="true"></span></span> Coi thi
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=thuky_chamthi"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-edit" aria-hidden="true"></span></span> Chấm thi
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=thuky_phuckhao"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-search" aria-hidden="true"></span></span> Phúc khảo
            </button></form>
            <form method="post" action="index.php?controller=auth&action=quickLogin&user=100101"><button type="submit" class="btn-role-quick" style="width:100%;">
                <span><span class="ui-icon icon-user" aria-hidden="true"></span></span> Thí sinh
            </button></form>
        </div>
        <p style="font-size: 11px; color: #94a3b8; text-align: center; margin-top: 10px;">
            Mật khẩu dùng chung cho tất cả tài khoản mẫu: <strong>123</strong>
        </p>
    </div>
</div>
