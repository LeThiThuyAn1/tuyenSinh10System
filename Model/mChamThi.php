<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
class MChamThi {
    public function all() {
        $p=new Connect(); $con=$p->connect();
        if (!$con) return [];
        return $con->query("SELECT pc.*,cb.HoTen,m.TenMonThi FROM PhanCongChamThi pc
            JOIN CanBo cb ON pc.MaCanBo=cb.MaCanBo JOIN BiBaiThi b ON pc.MaBi=b.MaBi
            JOIN MonThi m ON b.MaMonThi=m.MaMonThi WHERE pc.TrangThai='DaPhanCong' ORDER BY pc.MaBi,pc.LanCham")->fetchAll();
    }
    public function assign($bag, $officer, $round, $actor) {
        $p=new Connect(); $con=$p->connect();
        if (!$con || !in_array((string)$round,['1','2'],true)) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT MaBi FROM BiBaiThi WHERE MaBi=:id FOR UPDATE");
            $stmt->execute(['id'=>$bag]);
            if (!$stmt->fetch()) throw new RuntimeException('Không có bì bài.');
            $stmt=$con->prepare("SELECT cb.MaCanBo FROM CanBo cb JOIN TaiKhoan tk ON cb.MaTaiKhoan=tk.MaTaiKhoan
                WHERE cb.MaCanBo=:id AND cb.TrangThai != 'KhongHoatDong' AND tk.TrangThai='KichHoat'
                AND tk.VaiTro IN ('ThuKyChamThi','HoiDongCham')");
            $stmt->execute(['id'=>$officer]);
            if (!$stmt->fetch()) throw new RuntimeException('Cán bộ chưa có quyền chấm thi.');
            $stmt=$con->prepare("SELECT COUNT(*) FROM PhanCongChamThi WHERE MaBi=:bag AND TrangThai='DaPhanCong'
                AND (LanCham=:round OR MaCanBo=:officer)");
            $stmt->execute(['bag'=>$bag,'round'=>$round,'officer'=>$officer]);
            if ($stmt->fetchColumn()>0) throw new RuntimeException('Đã có người chấm vòng này hoặc cán bộ đang chấm vòng khác của cùng bì.');
            $id='PCC-'.bin2hex(random_bytes(6));
            $stmt=$con->prepare("INSERT INTO PhanCongChamThi (MaPhanCongCham,MaBi,MaCanBo,LanCham,TrangThai) VALUES (:id,:bag,:officer,:round,'DaPhanCong')");
            $data=['id'=>$id,'bag'=>$bag,'officer'=>$officer,'round'=>$round]; $stmt->execute($data);
            $log=new MNhatKy(); $log->log('PhanCongChamThi',$actor,'PhanCongChamThi',$id,null,$data,'Phân công theo bì bài và vòng chấm');
            $con->commit(); return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }
    public function cancel($id, $actor) {
        $p=new Connect(); $con=$p->connect(); if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT * FROM PhanCongChamThi WHERE MaPhanCongCham=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $old=$stmt->fetch();
            if (!$old || $old['TrangThai']!=='DaPhanCong') throw new RuntimeException('Không có phân công.');
            $stmt=$con->prepare("UPDATE PhanCongChamThi SET TrangThai='DaHuy',LyDoHuy='Hủy bởi Sở/Admin' WHERE MaPhanCongCham=:id");
            $stmt->execute(['id'=>$id]);
            $log=new MNhatKy(); $log->log('HuyPhanCongChamThi',$actor,'PhanCongChamThi',$id,$old,'DaHuy','Hủy phân công chấm');
            $con->commit(); return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }
}
