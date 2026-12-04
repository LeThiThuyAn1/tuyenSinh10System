<?php
require_once("Model/connect.php");
/**
 * MODEL: TÀI KHOẢN (TaiKhoan)
 * Tương tác CSDL qua (new Connect())->connect() theo cấu trúc projectCaNhan
 */
class MTaiKhoan {
    public function authenticate($username, $password) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }

        $stmt = $con->prepare("SELECT * FROM TaiKhoan WHERE TenDangNhap = :u AND TrangThai = 'KichHoat' LIMIT 1");
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if (!$user) return null;

        $hash = $user['MatKhauBam'];

        // Dữ liệu SQL mẫu phiên bản cũ có hash không khớp mật khẩu 123.
        $oldDemoHash = '$2y$10$w8T9H6V2T5p/7Pq8Qz9jOeh5E6MvYq3wZt0mK5l8y4G1b3a2s5d6e';
        $demoAccounts = [
            'TK-ADMIN' => 'admin_system',
            'TK-SOGDDT' => 'canbo_sogddt',
            'TK-THCS01' => 'thcs_votruongtoan',
            'TK-THPT01' => 'thpt_lehongphong',
            'TK-COITHI' => 'thuky_coithi',
            'TK-CHAMTHI' => 'thuky_chamthi',
            'TK-PHUCKHAO' => 'thuky_phuckhao',
            'TK-STUDENT01' => '100101',
            'TK-STUDENT02' => '100102',
            'TK-STUDENT03' => '100103'
        ];
        $demoUsername = $demoAccounts[$user['MaTaiKhoan']] ?? null;
        if ($password === '123' && $hash === $oldDemoHash && $username === $demoUsername) {
            $hash = password_hash('123', PASSWORD_BCRYPT);
            $sql = "UPDATE TaiKhoan SET MatKhauBam = :newHash
                    WHERE MaTaiKhoan = :id AND MatKhauBam = :oldHash";
            $stmt = $con->prepare($sql);
            $stmt->execute([
                'newHash' => $hash,
                'id' => $user['MaTaiKhoan'],
                'oldHash' => $oldDemoHash
            ]);
            // Nếu mật khẩu vừa được đổi bởi yêu cầu khác, xác thực lại giá trị hiện tại.
            $stmt = $con->prepare("SELECT * FROM TaiKhoan WHERE MaTaiKhoan = :id AND TrangThai = 'KichHoat'");
            $stmt->execute(['id' => $user['MaTaiKhoan']]);
            $user = $stmt->fetch();
            if (!$user) {
                return null;
            }
            $hash = $user['MatKhauBam'];
        }
        $isValid = password_verify($password, $hash);

        return $isValid ? $user : null;
    }

    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $stmt = $con->query("SELECT MaTaiKhoan, TenDangNhap, VaiTro, QuyenTruyCap, Email, Sdt, TrangThai, NgayCap FROM TaiKhoan ORDER BY NgayCap DESC");
        return $stmt->fetchAll();
    }

    public function find($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $stmt = $con->prepare("SELECT * FROM TaiKhoan WHERE MaTaiKhoan = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function create($data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO TaiKhoan (MaTaiKhoan, TenDangNhap, MatKhauBam, VaiTro, QuyenTruyCap, Email, Sdt, TrangThai)
                VALUES (:MaTaiKhoan, :TenDangNhap, :MatKhauBam, :VaiTro, :QuyenTruyCap, :Email, :Sdt, :TrangThai)";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaTaiKhoan' => $data['MaTaiKhoan'],
            'TenDangNhap' => $data['TenDangNhap'],
            'MatKhauBam' => password_hash($data['MatKhau'], PASSWORD_BCRYPT),
            'VaiTro' => $data['VaiTro'],
            'QuyenTruyCap' => $data['QuyenTruyCap'] ?? 'ALL',
            'Email' => $data['Email'] ?? null,
            'Sdt' => $data['Sdt'] ?? null,
            'TrangThai' => $data['TrangThai'] ?? 'KichHoat'
        ]);
    }

    public function delete($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $stmt = $con->prepare("DELETE FROM TaiKhoan WHERE MaTaiKhoan = :id");
        return $stmt->execute(['id' => $id]);
    }
}
