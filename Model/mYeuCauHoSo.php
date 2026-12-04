<?php
require_once("Model/connect.php");
require_once("Model/mNhatKy.php");
require_once("Model/mQuyen.php");
class MYeuCauHoSo {
    public function fields() {
        return ['HoTen'=>'Họ tên','NgaySinh'=>'Ngày sinh','GioiTinh'=>'Giới tính','CCCD'=>'CCCD','DiaChi'=>'Địa chỉ','Email'=>'Email','Sdt'=>'Số điện thoại'];
    }
    public function all($studentId = null, $unit = null) {
        $p=new Connect();$con=$p->connect();if (!$con) return [];
        $sql='SELECT yc.*,hs.MaThiSinh,hs.MaTruongTHCS,hs.SoBaoDanh,ts.HoTen FROM YeuCauChinhSuaHoSo yc JOIN HoSoThiSinh hs ON yc.MaHoSo=hs.MaHoSo JOIN ThiSinh ts ON hs.MaThiSinh=ts.MaThiSinh WHERE 1=1';$params=[];
        if ($studentId!==null) {$sql.=' AND hs.MaThiSinh=:student';$params['student']=$studentId;}
        if ($unit!==null) {$sql.=' AND hs.MaTruongTHCS=:unit';$params['unit']=$unit;}
        $sql.=' ORDER BY yc.NgayTao DESC';$stmt=$con->prepare($sql);$stmt->execute($params);return $stmt->fetchAll();
    }
    private function valid($field,$value) {
        if (!isset($this->fields()[$field]) || trim($value)==='') return false;
        $limits=['HoTen'=>150,'CCCD'=>12,'DiaChi'=>255,'Email'=>150,'Sdt'=>20,'GioiTinh'=>3,'NgaySinh'=>10];
        if (mb_strlen($value)>$limits[$field]) return false;
        if ($field==='NgaySinh') {$d=DateTime::createFromFormat('!Y-m-d',$value);return $d && $d->format('Y-m-d')===$value && $value<date('Y-m-d');}
        if ($field==='GioiTinh') return in_array($value,['Nam','Nu'],true);
        if ($field==='CCCD') return preg_match('/^\d{12}$/',$value)===1;
        if ($field==='Sdt') return preg_match('/^0\d{9}$/',$value)===1;
        if ($field==='Email') return filter_var($value,FILTER_VALIDATE_EMAIL)!==false;
        return true;
    }
    public function send($studentId,$field,$value,$reason,$actor) {
        if (!is_string($field)||!is_string($value)||!is_string($reason)||!$this->valid($field,$value)||trim($reason)===''||mb_strlen($reason)>1000) return false;
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        $stmt=$con->prepare('SELECT ts.*,hs.MaHoSo FROM ThiSinh ts JOIN HoSoThiSinh hs ON ts.MaThiSinh=hs.MaThiSinh WHERE ts.MaThiSinh=:id');$stmt->execute(['id'=>$studentId]);$student=$stmt->fetch();
        if (!$student || $student[$field]===$value) return false;
        try {
            $con->beginTransaction();
            $id='YC-'.bin2hex(random_bytes(6));
            $content=json_encode(['field'=>$field,'old'=>$student[$field],'new'=>$value,'reason'=>$reason],JSON_UNESCAPED_UNICODE);
            $stmt=$con->prepare("INSERT INTO YeuCauChinhSuaHoSo (MaYeuCau,MaHoSo,NoiDungYeuCau,TrangThai) VALUES (:id,:profile,:content,'ChoDuyet')");$stmt->execute(['id'=>$id,'profile'=>$student['MaHoSo'],'content'=>$content]);
            $log=new MNhatKy();$log->log('GuiYeuCauSuaHoSo',$actor,'YeuCauChinhSuaHoSo',$id,null,$content,$reason);
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }
    public function decide($id,$decision,$user) {
        if (!in_array($decision,['DaDuyet','TuChoi'],true)) return false;
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT yc.*,hs.MaThiSinh,hs.MaTruongTHCS FROM YeuCauChinhSuaHoSo yc JOIN HoSoThiSinh hs ON yc.MaHoSo=hs.MaHoSo WHERE yc.MaYeuCau=:id AND yc.TrangThai='ChoDuyet' FOR UPDATE");$stmt->execute(['id'=>$id]);$request=$stmt->fetch();
            if (!$request) throw new RuntimeException('Không có yêu cầu đang chờ.');
            if ($user['VaiTro']!=='Admin') {$q=new MQuyen();$scope=$q->getScope($user);if (!$scope['unit']||$scope['unit']!==$request['MaTruongTHCS']) throw new RuntimeException('Ngoài phạm vi.');}
            $change=json_decode($request['NoiDungYeuCau'],true);
            if ($decision==='DaDuyet') {
                if (!$change || !$this->valid($change['field']??'', $change['new']??'')) throw new RuntimeException('Nội dung yêu cầu không hợp lệ.');
                $stmt=$con->prepare('SELECT * FROM ThiSinh WHERE MaThiSinh=:id FOR UPDATE');$stmt->execute(['id'=>$request['MaThiSinh']]);$old=$stmt->fetch();
                if (($old[$change['field']]??null)!==$change['old']) throw new RuntimeException('Hồ sơ đã thay đổi, cần gửi yêu cầu mới.');
                $stmt=$con->prepare('UPDATE ThiSinh SET '.$change['field'].'=:value WHERE MaThiSinh=:id');$stmt->execute(['value'=>$change['new'],'id'=>$request['MaThiSinh']]);
            }
            $stmt=$con->prepare('UPDATE YeuCauChinhSuaHoSo SET TrangThai=:status,NgayXuLy=NOW(),NguoiXuLy=:actor WHERE MaYeuCau=:id');$stmt->execute(['status'=>$decision,'actor'=>$user['MaTaiKhoan'],'id'=>$id]);
            $log=new MNhatKy();$log->log('XuLyYeuCauSuaHoSo',$user['MaTaiKhoan'],'YeuCauChinhSuaHoSo',$id,$request,$decision,'Xử lý đề nghị chỉnh sửa');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }
}
