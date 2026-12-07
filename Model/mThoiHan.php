<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
/** Các thời hạn nghiệp vụ dùng chung bảng DotTuyenSinh hiện có. */
class MThoiHan {
    // Lấy thông tin kỳ tuyển sinh để hiển thị, không thay đổi dữ liệu.
    public function getCycles() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) return [];
        return $con->query('SELECT * FROM KyTuyenSinh ORDER BY NamTuyenSinh DESC, MaKy')->fetchAll();
    }

    public function all() {
        $p=new Connect();$con=$p->connect();return $con?$con->query('SELECT * FROM DotTuyenSinh ORDER BY MaKy,MaDot')->fetchAll():[];
    }
    public function find($id) {
        $p=new Connect();$con=$p->connect();if (!$con) return null;
        $stmt=$con->prepare('SELECT * FROM DotTuyenSinh WHERE MaDot=:id');$stmt->execute(['id'=>$id]);return $stmt->fetch()?:null;
    }
    public function isOpen($id) {
        $row=$this->find($id);$today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        return $row && $row['TrangThai']==='DangMo' && $row['NgayBatDau']<=$today && $today<=$row['NgayKetThuc'];
    }
    public function supplementaryOpen() {
        $period=$this->find('HAN-NHAPHOC');$today=(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        return $this->isOpen('DOT-02') && $period && ($period['TrangThai']==='DaDong' || $period['NgayKetThuc']<$today);
    }
    public function update($id,$start,$end,$status,$actor) {
        foreach([$start,$end]as$value){$date=DateTime::createFromFormat('!Y-m-d',$value);if(!$date||$date->format('Y-m-d')!==$value)return false;}
        if($start>$end||!in_array($status,['ChuaMo','DangMo','DaDong'],true))return false;
        $p=new Connect();$con=$p->connect();if(!$con)return false;
        try {
            $con->beginTransaction();$old=$this->find($id);if(!$old)throw new RuntimeException('Không có đợt.');
            $stmt=$con->prepare('UPDATE DotTuyenSinh SET NgayBatDau=:start,NgayKetThuc=:end,TrangThai=:status WHERE MaDot=:id');$data=['start'=>$start,'end'=>$end,'status'=>$status,'id'=>$id];$stmt->execute($data);
            $log=new MNhatKy();$log->log('CapNhatThoiHan',$actor,'DotTuyenSinh',$id,$old,$data,'Điều chỉnh thời hạn nghiệp vụ');$con->commit();return true;
        }catch(Exception $e){if($con->inTransaction())$con->rollBack();return false;}
    }
}
