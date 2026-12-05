<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
class MChamThi {
    public function all($includeCancelled=false) {
        $p=new Connect(); $con=$p->connect();
        if (!$con) return [];
        return $con->query("SELECT pc.*,cb.HoTen,m.TenMonThi FROM PhanCongChamThi pc
            JOIN CanBo cb ON pc.MaCanBo=cb.MaCanBo JOIN BiBaiThi b ON pc.MaBi=b.MaBi
            JOIN MonThi m ON b.MaMonThi=m.MaMonThi WHERE 1=1 ".($includeCancelled?"":" AND pc.TrangThai='DaPhanCong'")." ORDER BY pc.MaBi,pc.LanCham")->fetchAll();
    }
    // Kiểm tra khóa điểm trong cùng transaction với thao tác phân công.
    private function requireOpenSubject($con, $bag) {
        $stmt = $con->prepare("SELECT m.TrangThaiKhoaDiem
            FROM BiBaiThi b JOIN MonThi m ON b.MaMonThi=m.MaMonThi
            WHERE b.MaBi=? FOR UPDATE");
        $stmt->execute([$bag]);
        $status = $stmt->fetchColumn();
        if ($status === false || $status === 'DaKhoa') {
            throw new RuntimeException('Môn thi đã khóa điểm hoặc không tồn tại.');
        }
    }
    public function assign($bag, $officer, $round, $actor) {
        $p=new Connect(); $con=$p->connect();
        if (!$con || !in_array((string)$round,['1','2'],true)) return false;
        try {
            $con->beginTransaction();
            $this->requireOpenSubject($con, $bag);
            $stmt=$con->prepare("SELECT b.MaBi FROM BiBaiThi b WHERE b.MaBi=:id AND b.TrangThaiPhach='DaDanhPhach' AND EXISTS (SELECT 1 FROM BaiThi bt WHERE bt.MaBi=b.MaBi) AND NOT EXISTS (SELECT 1 FROM BaiThi bt WHERE bt.MaBi=b.MaBi AND (bt.MaPhach IS NULL OR bt.MaPhach='' OR bt.MaPhach LIKE 'CHUA-%')) FOR UPDATE");
            $stmt->execute(['id'=>$bag]);
            if (!$stmt->fetch()) throw new RuntimeException('Không có bì bài.');
            if (!$this->eligible($con,$bag,$officer)) throw new RuntimeException('Cán bộ không đúng môn hoặc không hoạt động.');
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
    private function eligible($con,$bag,$officer) {
        $q=$con->prepare("SELECT cb.MonGiangDay,m.MaMonThi,m.TenMonThi FROM CanBo cb JOIN BiBaiThi b ON b.MaBi=? JOIN MonThi m ON m.MaMonThi=b.MaMonThi WHERE cb.MaCanBo=? AND cb.TrangThai<>'KhongHoatDong' AND b.TrangThaiPhach='DaDanhPhach'");$q->execute([$bag,$officer]);$r=$q->fetch();if(!$r)return false;
        $a=mb_strtolower(trim($r['MonGiangDay']??''));$names=[$r['MaMonThi'],$r['TenMonThi']];if($r['MaMonThi']==='ANH')$names[]='Tiếng Anh';if($r['MaMonThi']==='VAN')$names[]='Văn';foreach($names as $n)if($a===mb_strtolower($n))return true;return false;
    }
    public function edit($id,$bag,$officer,$actor){
        $con=(new Connect())->connect();if(!$con)return false;
        try{$con->beginTransaction();$this->requireOpenSubject($con,$bag);$q=$con->prepare('SELECT MaBi FROM BiBaiThi WHERE MaBi=? FOR UPDATE');$q->execute([$bag]);if(!$q->fetch())throw new RuntimeException();$q=$con->prepare("SELECT * FROM PhanCongChamThi WHERE MaPhanCongCham=? AND MaBi=? AND TrangThai='DaPhanCong' FOR UPDATE");$q->execute([$id,$bag]);$old=$q->fetch();if(!$old||!$this->eligible($con,$bag,$officer))throw new RuntimeException();$q=$con->prepare("SELECT COUNT(*) FROM PhanCongChamThi WHERE MaBi=? AND MaCanBo=? AND MaPhanCongCham<>? AND TrangThai='DaPhanCong'");$q->execute([$bag,$officer,$id]);if($q->fetchColumn())throw new RuntimeException();$q=$con->prepare('UPDATE PhanCongChamThi SET MaCanBo=? WHERE MaPhanCongCham=?');$q->execute([$officer,$id]);(new MNhatKy())->log('CapNhatPhanCongChamThi',$actor,'PhanCongChamThi',$id,$old,['MaCanBo'=>$officer],'Đổi người chấm');$con->commit();return true;}catch(Throwable $e){if($con->inTransaction())$con->rollBack();return false;}
    }
    public function cancel($id, $actor, $bag=null) {
        $p=new Connect(); $con=$p->connect(); if (!$con) return false;
        try {
            $con->beginTransaction();
            // Xác định bì trước khi khóa môn, kể cả lời gọi không truyền mã bì.
            if ($bag === null) {
                $stmt = $con->prepare("SELECT MaBi FROM PhanCongChamThi WHERE MaPhanCongCham=:id");
                $stmt->execute(['id'=>$id]);
                $bag = $stmt->fetchColumn();
                if ($bag === false) throw new RuntimeException('Không có phân công.');
            }
            $this->requireOpenSubject($con, $bag);
            $stmt=$con->prepare("SELECT * FROM PhanCongChamThi WHERE MaPhanCongCham=:id FOR UPDATE");
            $stmt->execute(['id'=>$id]); $old=$stmt->fetch();
            if (!$old || ($bag!==null && $old['MaBi']!==$bag) || $old['TrangThai']!=='DaPhanCong') throw new RuntimeException('Không có phân công.');
            $stmt=$con->prepare("UPDATE PhanCongChamThi SET TrangThai='DaHuy',LyDoHuy='Hủy phân công' WHERE MaPhanCongCham=:id");
            $stmt->execute(['id'=>$id]);
            $log=new MNhatKy(); $log->log('HuyPhanCongChamThi',$actor,'PhanCongChamThi',$id,$old,'DaHuy','Hủy phân công chấm');
            $con->commit(); return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }
}
