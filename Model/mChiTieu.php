<?php
require_once("Model/connect.php");
/**
 * MODEL: CHỈ TIÊU & ĐIỂM CHUẨN (ChiTieuTuyenSinh, DiemChuan)
 */
class MChiTieu {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT c.*, d.TenDonVi, d.KhuVuc
                FROM ChiTieuTuyenSinh c
                JOIN DonVi d ON c.MaTruong = d.MaDonVi
                ORDER BY c.NamHoc DESC, d.TenDonVi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function create($data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO ChiTieuTuyenSinh (MaChiTieu, MaTruong, NamHoc, TongChiTieu, LoaiDien, SoLuong, TrangThai)
                VALUES (:MaChiTieu, :MaTruong, :NamHoc, :TongChiTieu, :LoaiDien, :SoLuong, 'HieuLuc')";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaChiTieu' => $data['MaChiTieu'],
            'MaTruong' => $data['MaTruong'],
            'NamHoc' => intval($data['NamHoc']),
            'TongChiTieu' => intval($data['TongChiTieu']),
            'LoaiDien' => $data['LoaiDien'] ?? 'Thuong',
            'SoLuong' => intval($data['SoLuong'])
        ]);
    }

    public function find($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return null;
        $stmt = $con->prepare("SELECT * FROM ChiTieuTuyenSinh WHERE MaChiTieu = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function updateQuantity($id, $quantity) {
        $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
        if ($quantity === false || $quantity < 0 || $quantity > 100000) return false;
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return false;
        try {
            $con->beginTransaction();
            $quota = $this->find($id);
            if (!$quota) throw new RuntimeException('Không tìm thấy chỉ tiêu.');
            $stmt = $con->prepare("SELECT MaTruong FROM TruongTHPT WHERE MaTruong = :school FOR UPDATE");
            $stmt->execute(['school' => $quota['MaTruong']]);
            if (!$stmt->fetch()) throw new RuntimeException('Không tìm thấy trường THPT.');
            $stmt = $con->prepare("UPDATE ChiTieuTuyenSinh SET SoLuong = :quantity WHERE MaChiTieu = :id");
            $stmt->execute(['quantity' => $quantity, 'id' => $id]);
            $stmt = $con->prepare("SELECT COALESCE(SUM(SoLuong), 0) FROM ChiTieuTuyenSinh
                WHERE MaTruong = :school AND NamHoc = :year AND TrangThai = 'HieuLuc'");
            $stmt->execute(['school' => $quota['MaTruong'], 'year' => $quota['NamHoc']]);
            $total = (int) $stmt->fetchColumn();
            $stmt = $con->prepare("UPDATE ChiTieuTuyenSinh SET TongChiTieu = :total WHERE MaTruong = :school AND NamHoc = :year");
            $stmt->execute(['total' => $total, 'school' => $quota['MaTruong'], 'year' => $quota['NamHoc']]);
            $stmt = $con->prepare("SELECT MAX(NamHoc) FROM ChiTieuTuyenSinh WHERE MaTruong = :school AND TrangThai = 'HieuLuc'");
            $stmt->execute(['school' => $quota['MaTruong']]);
            if ((int) $stmt->fetchColumn() === (int) $quota['NamHoc']) {
                $stmt = $con->prepare("UPDATE TruongTHPT SET TongChiTieu = :total WHERE MaTruong = :school");
                $stmt->execute(['total' => $total, 'school' => $quota['MaTruong']]);
            }
            $con->commit();
            return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }

    public function getAdmissionCounts() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT t.MaTruong, d.TenDonVi, c.SoLuong AS ChiTieu,
                       COUNT(DISTINCT kq.MaThiSinh) AS DaTrungTuyen
                FROM TruongTHPT t
                JOIN DonVi d ON t.MaTruong = d.MaDonVi
                LEFT JOIN ChiTieuTuyenSinh c ON c.MaTruong = t.MaTruong
                    AND c.LoaiDien = 'Thuong' AND c.TrangThai = 'HieuLuc'
                    AND c.NamHoc = (SELECT MAX(c2.NamHoc) FROM ChiTieuTuyenSinh c2
                        WHERE c2.MaTruong = t.MaTruong AND c2.LoaiDien = 'Thuong'
                        AND c2.TrangThai = 'HieuLuc')
                LEFT JOIN KetQuaXetTuyen kq ON kq.MaTruong = t.MaTruong
                    AND kq.KetQua IN ('TrungTuyenNV1', 'TrungTuyenNV2', 'TrungTuyenNV3', 'TrungTuyenBoSung')
                WHERE t.TrangThaiHoatDong = 'HoatDong'
                GROUP BY t.MaTruong, d.TenDonVi, c.SoLuong
                ORDER BY d.TenDonVi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllDiemChuan() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT dc.*, d.TenDonVi 
                FROM DiemChuan dc
                JOIN DonVi d ON dc.MaTruong = d.MaDonVi
                ORDER BY d.TenDonVi, dc.ThuTuNguyenVong";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }
}
