<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");

class MCoiThi {
    public function getAllSites() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $dl = $con->query("SELECT * FROM DiemThi ORDER BY TenDiemThi");
        return $dl->fetchAll();
    }

    public function getAllCouncils() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT h.*, d.TenDiemThi 
                FROM HoiDongThi h
                LEFT JOIN DiemThi d ON h.MaDiemThi = d.MaDiemThi
                ORDER BY h.ThoiGianBatDau DESC";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllRooms() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT p.*, d.TenDiemThi 
                FROM PhongThi p
                JOIN DiemThi d ON p.MaDiemThi = d.MaDiemThi
                ORDER BY d.TenDiemThi, p.TenPhong";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllSchedules() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT l.*, m.TenMonThi 
                FROM LichThi l
                JOIN MonThi m ON l.MaMonThi = m.MaMonThi
                ORDER BY l.NgayThi, l.ThoiGianBatDau";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function getAllAssignments() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT pc.*, p.MaDiemThi, cb.HoTen AS TenCanBo, cb.MonGiangDay, p.TenPhong, dt.TenDiemThi, m.TenMonThi, lt.NgayThi, lt.BuoiThi, lt.ThoiGianBatDau
                FROM PhanCongCoiThi pc
                JOIN CanBo cb ON pc.MaCanBo = cb.MaCanBo
                JOIN PhongThi p ON pc.MaPhongThi = p.MaPhongThi
                JOIN DiemThi dt ON p.MaDiemThi = dt.MaDiemThi
                JOIN LichThi lt ON pc.MaLichThi = lt.MaLichThi
                JOIN MonThi m ON lt.MaMonThi = m.MaMonThi
                ORDER BY lt.NgayThi, lt.ThoiGianBatDau, p.TenPhong";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function councilMembers() {
        $p=new Connect(); $con=$p->connect();
        if (!$con) return [];
        return $con->query("SELECT tv.*,hd.TenHoiDong,cb.HoTen FROM ThanhVienHoiDong tv
            JOIN HoiDongThi hd ON tv.MaHoiDong=hd.MaHoiDong JOIN CanBo cb ON tv.MaCanBo=cb.MaCanBo ORDER BY hd.TenHoiDong,cb.HoTen")->fetchAll();
    }
    public function addCouncilMember($council, $officer, $role, $actor) {
        $p=new Connect(); $con=$p->connect();
        if (!$con || !in_array($role,['ChuTich','PhoChuTich','ThuKy','UyVien'],true)) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT MaHoiDong FROM HoiDongThi WHERE MaHoiDong=:id FOR UPDATE");
            $stmt->execute(['id'=>$council]); if (!$stmt->fetch()) throw new RuntimeException('Không có hội đồng.');
            $stmt=$con->prepare("SELECT COUNT(*) FROM ThanhVienHoiDong WHERE MaHoiDong=:council AND MaCanBo=:officer");
            $stmt->execute(['council'=>$council,'officer'=>$officer]);
            if ($stmt->fetchColumn()>0) throw new RuntimeException('Thành viên trùng.');
            $stmt=$con->prepare("SELECT COUNT(*) FROM ThanhVienHoiDong tv JOIN HoiDongThi old ON tv.MaHoiDong=old.MaHoiDong
                JOIN HoiDongThi target ON target.MaHoiDong=:council
                WHERE tv.MaCanBo=:officer AND old.MaHoiDong!=target.MaHoiDong
                AND old.ThoiGianBatDau<target.ThoiGianKetThuc AND target.ThoiGianBatDau<old.ThoiGianKetThuc");
            $stmt->execute(['council'=>$council,'officer'=>$officer]);if ($stmt->fetchColumn()>0) throw new RuntimeException('Cán bộ có lịch hội đồng trùng.');
            $data=['id'=>'TV-'.bin2hex(random_bytes(6)),'council'=>$council,'officer'=>$officer,'role'=>$role];
            $stmt=$con->prepare("INSERT INTO ThanhVienHoiDong (MaThanhVien,MaHoiDong,MaCanBo,VaiTroTrongHoiDong) VALUES (:id,:council,:officer,:role)");
            $stmt->execute($data);
            $log=new MNhatKy(); $log->log('ThemThanhVienHoiDong',$actor,'ThanhVienHoiDong',$data['id'],null,$data,'Cấp phạm vi theo hội đồng');
            $con->commit(); return true;
        } catch (Exception $e) { if ($con->inTransaction()) $con->rollBack(); return false; }
    }
    public function removeCouncilMember($id, $actor) {
        $p=new Connect(); $con=$p->connect(); if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT * FROM ThanhVienHoiDong WHERE MaThanhVien=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $old=$stmt->fetch(); if (!$old) throw new RuntimeException('Không có thành viên.');
            $stmt=$con->prepare("DELETE FROM ThanhVienHoiDong WHERE MaThanhVien=:id"); $stmt->execute(['id'=>$id]);
            $log=new MNhatKy(); $log->log('XoaThanhVienHoiDong',$actor,'ThanhVienHoiDong',$id,$old,null,'Thu hồi phạm vi hội đồng');
            $con->commit(); return true;
        } catch (Exception $e) { if ($con->inTransaction()) $con->rollBack(); return false; }
    }

    public function finalizeCouncil($id,$actor) {
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$stmt=$con->prepare('SELECT * FROM HoiDongThi WHERE MaHoiDong=:id FOR UPDATE');$stmt->execute(['id'=>$id]);$council=$stmt->fetch();
            if (!$council || !$council['ThoiGianBatDau'] || !$council['ThoiGianKetThuc']) throw new RuntimeException('Thiếu thông tin thời gian.');
            $stmt=$con->prepare("SELECT COUNT(DISTINCT VaiTroTrongHoiDong) FROM ThanhVienHoiDong WHERE MaHoiDong=:id AND VaiTroTrongHoiDong IN ('ChuTich','PhoChuTich','ThuKy')");$stmt->execute(['id'=>$id]);
            if ((int)$stmt->fetchColumn()!==3) throw new RuntimeException('Thiếu Chủ tịch, Phó chủ tịch hoặc Thư ký.');
            $stmt=$con->prepare("UPDATE HoiDongThi SET TrangThai='HoatDong' WHERE MaHoiDong=:id");$stmt->execute(['id'=>$id]);
            $log=new MNhatKy();$log->log('ThanhLapHoiDong',$actor,'HoiDongThi',$id,$council,'HoatDong','Xác nhận đủ thành phần hội đồng');$con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }

    public function checkConflict($maCanBo, $maLichThi, $exclude = '') {
        $p = new Connect(); $con = $p->connect();
        if (!$con) return true;
        $stmt = $con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi pc
            JOIN LichThi old ON pc.MaLichThi=old.MaLichThi
            JOIN LichThi target ON target.MaLichThi=:schedule
            WHERE pc.MaCanBo=:officer AND pc.TrangThai='DaPhanCong' AND pc.MaPhanCong<>:exclude
                AND old.NgayThi=target.NgayThi
                AND old.ThoiGianBatDau < ADDTIME(target.ThoiGianBatDau, SEC_TO_TIME(target.ThoiLuongPhut*60))
                AND target.ThoiGianBatDau < ADDTIME(old.ThoiGianBatDau, SEC_TO_TIME(old.ThoiLuongPhut*60))");
        $stmt->execute(['schedule'=>$maLichThi,'officer'=>$maCanBo,'exclude'=>$exclude]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function assignProctor($data, $actor = null, $editId = null) {
        $p = new Connect(); $con = $p->connect();
        if (!$con) return ['success'=>false,'message'=>'Lỗi kết nối CSDL'];
        try {
            $ownTransaction = !$con->inTransaction();
            if ($ownTransaction) $con->beginTransaction();
            $old = null;
            if ($editId !== null) {
                $stmt = $con->prepare("SELECT * FROM PhanCongCoiThi WHERE MaPhanCong=:id FOR UPDATE");
                $stmt->execute(['id'=>$editId]); $old=$stmt->fetch();
                if (!$old || $old['TrangThai'] !== 'DaPhanCong' || $old['MaCanBo'] !== $data['MaCanBo']) throw new RuntimeException('Phân công không còn hiệu lực hoặc cán bộ không hợp lệ.');
            }
            $stmt = $con->prepare("SELECT MaCanBo FROM CanBo WHERE MaCanBo=:id AND TrangThai != 'KhongHoatDong' FOR UPDATE");
            $stmt->execute(['id'=>$data['MaCanBo']]);
            if (!$stmt->fetch()) throw new RuntimeException('Cán bộ không hợp lệ.');
            if (!in_array($data['VaiTroCoiThi'], ['GiamThi_1','GiamThi_2','GiamSat'], true)) throw new RuntimeException('Vai trò coi thi không hợp lệ.');
            $stmt=$con->prepare('SELECT MaPhongThi FROM PhongThi WHERE MaPhongThi=:id FOR UPDATE');$stmt->execute(['id'=>$data['MaPhongThi']]);
            if (!$stmt->fetch()) throw new RuntimeException('Phòng thi không tồn tại.');
            if ($this->checkConflict($data['MaCanBo'], $data['MaLichThi'], $editId ?? '')) throw new RuntimeException('Cán bộ đã có lịch coi thi trùng giờ.');
            $stmt = $con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi WHERE MaPhongThi=:room AND MaLichThi=:schedule AND VaiTroCoiThi=:role AND TrangThai='DaPhanCong' AND MaPhanCong<>:exclude");
            $stmt->execute(['room'=>$data['MaPhongThi'],'schedule'=>$data['MaLichThi'],'role'=>$data['VaiTroCoiThi'],'exclude'=>$editId ?? '']);
            if ($stmt->fetchColumn() > 0) throw new RuntimeException('Phòng thi đã có người đảm nhiệm vai trò này.');
            if ($data['VaiTroCoiThi']!=='GiamSat') {
                $stmt=$con->prepare("SELECT COUNT(*) FROM PhanCongCoiThi pc JOIN LichThi current ON pc.MaLichThi=current.MaLichThi
                    JOIN LichThi target ON target.MaLichThi=:schedule WHERE pc.MaPhongThi=:room AND pc.TrangThai='DaPhanCong'
                    AND pc.MaPhanCong<>:exclude AND pc.VaiTroCoiThi IN ('GiamThi_1','GiamThi_2') AND current.NgayThi=target.NgayThi AND current.BuoiThi=target.BuoiThi");
                $stmt->execute(['schedule'=>$data['MaLichThi'],'room'=>$data['MaPhongThi'],'exclude'=>$editId ?? '']);if ($stmt->fetchColumn()>=2) throw new RuntimeException('Phòng đã đủ hai giám thị trong buổi thi.');
            }
            $params=['id'=>$editId ?? $data['MaPhanCong'],'officer'=>$data['MaCanBo'],'room'=>$data['MaPhongThi'],'schedule'=>$data['MaLichThi'],'role'=>$data['VaiTroCoiThi']];
            if ($editId !== null) {
                $stmt=$con->prepare("UPDATE PhanCongCoiThi SET MaCanBo=:officer,MaPhongThi=:room,MaLichThi=:schedule,VaiTroCoiThi=:role WHERE MaPhanCong=:id");
            } else {
                $stmt=$con->prepare("INSERT INTO PhanCongCoiThi (MaPhanCong,MaCanBo,MaPhongThi,MaLichThi,VaiTroCoiThi,TrangThai) VALUES (:id,:officer,:room,:schedule,:role,'DaPhanCong')");
            }
            $stmt->execute($params);
            $log = new MNhatKy();
            $log->log($editId !== null?'CapNhatPhanCongCoiThi':'PhanCongCoiThi',$actor,'PhanCongCoiThi',$params['id'],$old,$data,$editId !== null?'Cập nhật phân công':'Phân công cán bộ coi thi');
            if ($ownTransaction) $con->commit();
            return ['success'=>true,'message'=>$editId !== null?'Cập nhật phân công coi thi thành công.':'Phân công cán bộ coi thi thành công.'];
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) $con->rollBack();
            return ['success'=>false,'message'=>$e instanceof RuntimeException ? $e->getMessage() : 'Không lưu được phân công.'];
        }
    }

    public function deleteAssignment($id, $actor = null, $reason = 'Hủy bởi người quản lý') {
        $p = new Connect(); $con = $p->connect();
        if (!$con) return false;
        try {
            $ownTransaction = !$con->inTransaction();
            if ($ownTransaction) $con->beginTransaction();
            $stmt = $con->prepare("SELECT * FROM PhanCongCoiThi WHERE MaPhanCong=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $old=$stmt->fetch();
            if (!$old || $old['TrangThai'] !== 'DaPhanCong' || trim($reason)==='' || strlen($reason)>2000) throw new RuntimeException('Phân công hoặc lý do hủy không hợp lệ.');
            $stmt = $con->prepare("UPDATE PhanCongCoiThi SET TrangThai='DaHuy',LyDoHuy=:reason WHERE MaPhanCong=:id");
            $stmt->execute(['id'=>$id,'reason'=>trim($reason)]);
            $log = new MNhatKy();
            $log->log('HuyPhanCongCoiThi',$actor,'PhanCongCoiThi',$id,$old,'DaHuy',trim($reason));
            if ($ownTransaction) $con->commit(); return true;
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) $con->rollBack();
            return false;
        }
    }
}
