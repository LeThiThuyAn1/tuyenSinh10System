<?php
require_once("Model/connect.php");
class MQuyen {
    public function getScope($user) {
        $p = new Connect(); $con = $p->connect();
        $scope = ['unit'=>null, 'officer'=>null, 'sites'=>[], 'bags'=>[]];
        if (!$con) return $scope;
        $stmt = $con->prepare("SELECT MaCanBo, MaDonVi FROM CanBo WHERE MaTaiKhoan=:id AND TrangThai != 'KhongHoatDong' ORDER BY MaCanBo LIMIT 1");
        $stmt->execute(['id'=>$user['MaTaiKhoan']]);
        $staff = $stmt->fetch();
        if (!$staff) return $scope;
        $scope['unit'] = $staff['MaDonVi']; $scope['officer'] = $staff['MaCanBo'];
        $type = in_array($user['VaiTro'], ['ThuKyCoiThi','HoiDongThi'], true) ? 'CoiThi' : (in_array($user['VaiTro'], ['ThuKyPhucKhao','HoiDongPhucKhao'], true) ? 'PhucKhao' : 'ChamThi');
        $stmt = $con->prepare("SELECT DISTINCT hd.MaDiemThi FROM ThanhVienHoiDong tv JOIN HoiDongThi hd ON tv.MaHoiDong=hd.MaHoiDong WHERE tv.MaCanBo=:id AND hd.LoaiHoiDong=:type");
        $stmt->execute(['id'=>$staff['MaCanBo'],'type'=>$type]);
        $scope['sites'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $stmt = $con->prepare("SELECT DISTINCT MaBi FROM PhanCongChamThi WHERE MaCanBo=:id AND TrangThai='DaPhanCong'");
        $stmt->execute(['id'=>$staff['MaCanBo']]);
        $scope['bags'] = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return $scope;
    }
}
