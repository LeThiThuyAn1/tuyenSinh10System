<?php
require_once("Model/connect.php");
/**
 * MODEL: PHÚC KHẢO BÀI THI (PhucKhao)
 */
class MPhucKhao {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT pk.*, ts.HoTen, hs.SoBaoDanh, m.TenMonThi, cb.HoTen AS TenCanBoXuLy
                FROM PhucKhao pk
                JOIN ThiSinh ts ON pk.MaThiSinh = ts.MaThiSinh
                JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                JOIN MonThi m ON pk.MaMonThi = m.MaMonThi
                LEFT JOIN CanBo cb ON pk.MaCanBo = cb.MaCanBo
                ORDER BY pk.NgayDangKy DESC";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getByCandidateId($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT pk.*, m.TenMonThi
                FROM PhucKhao pk
                JOIN MonThi m ON pk.MaMonThi = m.MaMonThi
                WHERE pk.MaThiSinh = :id
                ORDER BY pk.NgayDangKy DESC";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maThiSinh]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO PhucKhao (MaPhucKhao, MaThiSinh, MaMonThi, TrangThai, DiemTruocPhucKhao, GhiChu)
                VALUES (:MaPhucKhao, :MaThiSinh, :MaMonThi, 'ChoXuLy', :DiemTruoc, :GhiChu)";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaPhucKhao' => $data['MaPhucKhao'],
            'MaThiSinh' => $data['MaThiSinh'],
            'MaMonThi' => $data['MaMonThi'],
            'DiemTruoc' => floatval($data['DiemTruocPhucKhao']),
            'GhiChu' => $data['GhiChu'] ?? ''
        ]);
    }

    public function updateResult($maPhucKhao, $diemMoi, $ghiChu, $maCanBo) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "UPDATE PhucKhao SET 
                DiemSauPhucKhao = :diemMoi,
                TrangThai = 'DaCoKetQua',
                GhiChu = :ghiChu,
                MaCanBo = :maCanBo,
                ThoiGianNhapKetQua = NOW()
                WHERE MaPhucKhao = :id";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'diemMoi' => floatval($diemMoi),
            'ghiChu' => $ghiChu,
            'maCanBo' => $maCanBo,
            'id' => $maPhucKhao
        ]);
    }
}
