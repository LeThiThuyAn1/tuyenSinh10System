<?php
require_once("Model/connect.php");
/**
 * MODEL: NGUYỆN VỌNG DỰ THI (NguyenVong)
 */
class MNguyenVong {
    public function getByCandidateId($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT nv.*, d.TenDonVi AS TenTruongTHPT, d.DiaChi, d.KhuVuc, t.TongChiTieu
                FROM NguyenVong nv
                JOIN TruongTHPT t ON nv.MaTruong = t.MaTruong
                JOIN DonVi d ON t.MaTruong = d.MaDonVi
                WHERE nv.MaThiSinh = :id
                ORDER BY nv.ThuTuNguyenVong ASC";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maThiSinh]);
        return $stmt->fetchAll();
    }

    public function getBySchool($schoolId, $order = '') {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT nv.MaThiSinh, nv.ThuTuNguyenVong, nv.LoaiDien, nv.TrangThai,
                       ts.HoTen, hs.SoBaoDanh, thcs.TenDonVi AS TruongTHCS,
                       wishes.NV1, wishes.NV2, wishes.NV3
                FROM NguyenVong nv
                JOIN ThiSinh ts ON nv.MaThiSinh = ts.MaThiSinh
                LEFT JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi thcs ON hs.MaTruongTHCS = thcs.MaDonVi
                LEFT JOIN (
                    SELECT n.MaThiSinh,
                           MAX(CASE WHEN n.ThuTuNguyenVong = 1 THEN d.TenDonVi END) AS NV1,
                           MAX(CASE WHEN n.ThuTuNguyenVong = 2 THEN d.TenDonVi END) AS NV2,
                           MAX(CASE WHEN n.ThuTuNguyenVong = 3 THEN d.TenDonVi END) AS NV3
                    FROM NguyenVong n
                    JOIN DonVi d ON n.MaTruong = d.MaDonVi
                    GROUP BY n.MaThiSinh
                ) wishes ON ts.MaThiSinh = wishes.MaThiSinh
                WHERE nv.MaTruong = :school";
        $params = ['school' => $schoolId];
        if ($order !== '') {
            $sql .= " AND nv.ThuTuNguyenVong = :nv";
            $params['nv'] = $order;
        }
        $sql .= " ORDER BY nv.ThuTuNguyenVong, hs.SoBaoDanh, ts.HoTen";
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function saveWishes($maThiSinh, $wishes) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Lỗi kết nối CSDL'];
        }

        // Kiểm tra trường trùng lặp giữa các nguyện vọng
        $schoolIds = [];
        foreach ($wishes as $w) {
            if (empty($w['schoolId'])) continue;
            if (in_array($w['schoolId'], $schoolIds)) {
                return ['success' => false, 'message' => 'Các nguyện vọng không được đăng ký cùng một trường THPT!'];
            }
            $schoolIds[] = $w['schoolId'];
        }

        try {
            $con->beginTransaction();
            $stmtDel = $con->prepare("DELETE FROM NguyenVong WHERE MaThiSinh = :id");
            $stmtDel->execute(['id' => $maThiSinh]);

            $stmtIns = $con->prepare("INSERT INTO NguyenVong (MaNguyenVong, MaThiSinh, MaTruong, ThuTuNguyenVong, LoaiDien, TrangThai)
                                     VALUES (:MaNguyenVong, :MaThiSinh, :MaTruong, :ThuTuNguyenVong, :LoaiDien, 'HopLe')");

            foreach ($wishes as $w) {
                if (empty($w['schoolId'])) continue;
                $order = intval($w['order']);
                $code = 'NV-' . $maThiSinh . '-' . $order;
                $stmtIns->execute([
                    'MaNguyenVong' => $code,
                    'MaThiSinh' => $maThiSinh,
                    'MaTruong' => $w['schoolId'],
                    'ThuTuNguyenVong' => $order,
                    'LoaiDien' => $w['type'] ?? 'Thuong'
                ]);
            }

            $con->commit();
            return ['success' => true, 'message' => 'Lưu nguyện vọng thành công.'];
        } catch (Exception $e) {
            $con->rollBack();
            return ['success' => false, 'message' => 'Lỗi lưu nguyện vọng: ' . $e->getMessage()];
        }
    }
}
