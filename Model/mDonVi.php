<?php
require_once("Model/connect.php");
/**
 * MODEL: ĐƠN VỊ & TRƯỜNG HỌC (DonVi, TruongTHPT)
 */
class MDonVi {
    public function all() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $dl = $con->query("SELECT * FROM DonVi ORDER BY LoaiDonVi, TenDonVi");
        return $dl->fetchAll();
    }

    public function getByLoai($loai) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $stmt = $con->prepare("SELECT * FROM DonVi WHERE LoaiDonVi = :loai ORDER BY TenDonVi");
        $stmt->execute(['loai' => $loai]);
        return $stmt->fetchAll();
    }

    public function getTHPTWithQuota() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT d.*, t.TongChiTieu, t.TrangThaiHoatDong 
                FROM DonVi d
                JOIN TruongTHPT t ON d.MaDonVi = t.MaTruong
                WHERE d.LoaiDonVi = 'THPT'
                ORDER BY d.TenDonVi";
        $dl = $con->query($sql);
        return $dl->fetchAll();
    }

    public function find($id) {
        $p=new Connect();$con=$p->connect();if (!$con) return null;
        $stmt=$con->prepare('SELECT * FROM DonVi WHERE MaDonVi=:id');$stmt->execute(['id'=>$id]);return $stmt->fetch()?:null;
    }
    public function update($id,$data) {
        $old=$this->find($id);if (!$old) return false;
        $data['MaDonVi']=$id;$data['LoaiDonVi']=$old['LoaiDonVi'];$data['TongChiTieu']='0';
        if ($this->validateImportRow($data)!=='') return false;
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        $stmt=$con->prepare('UPDATE DonVi SET TenDonVi=:name,DiaChi=:address,KhuVuc=:region,SDT=:phone,Email=:email WHERE MaDonVi=:id');
        return $stmt->execute(['name'=>$data['TenDonVi'],'address'=>$data['DiaChi'],'region'=>$data['KhuVuc'],'phone'=>$data['SDT'],'email'=>$data['Email'],'id'=>$id]);
    }

    public function create($data) {
        if ($this->validateImportRow($data)!=='') return false;
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        try {
            $con->beginTransaction();
            $stmt1 = $con->prepare("INSERT INTO DonVi (MaDonVi, TenDonVi, LoaiDonVi, DiaChi, KhuVuc, SDT, Email, TrangThai)
                                   VALUES (:MaDonVi, :TenDonVi, :LoaiDonVi, :DiaChi, :KhuVuc, :SDT, :Email, 'HoatDong')");
            $stmt1->execute([
                'MaDonVi' => $data['MaDonVi'],
                'TenDonVi' => $data['TenDonVi'],
                'LoaiDonVi' => $data['LoaiDonVi'],
                'DiaChi' => $data['DiaChi'] ?? '',
                'KhuVuc' => $data['KhuVuc'] ?? 'KhuVuc_1',
                'SDT' => $data['SDT'] ?? '',
                'Email' => $data['Email'] ?? ''
            ]);

            if ($data['LoaiDonVi'] === 'THPT') {
                $stmt2 = $con->prepare("INSERT INTO TruongTHPT (MaTruong, TongChiTieu, TrangThaiHoatDong)
                                       VALUES (:MaTruong, :TongChiTieu, 'HoatDong')");
                $stmt2->execute([
                    'MaTruong' => $data['MaDonVi'],
                    'TongChiTieu' => intval($data['TongChiTieu'] ?? 0)
                ]);
            }
            $con->commit();
            return true;
        } catch (Exception $e) {
            $con->rollBack();
            return false;
        }
    }

    public function importHeaders() {
        return ['MaDonVi', 'TenDonVi', 'LoaiDonVi', 'DiaChi', 'KhuVuc', 'SDT', 'Email', 'TongChiTieu'];
    }

    public function importRows($rows) {
        $result = ['successCount' => 0, 'errors' => []];
        for ($i = 1; $i < count($rows); $i++) {
            $row = array_map(function ($value) { return trim((string) $value); }, $rows[$i]);
            if (implode('', $row) === '') continue;
            $row = array_pad($row, count($this->importHeaders()), '');
            if (count($row) !== count($this->importHeaders())) {
                $result['errors'][] = ['line' => $i + 1, 'message' => 'Số cột không đúng mẫu.'];
                continue;
            }
            $data = array_combine($this->importHeaders(), $row);
            $error = $this->validateImportRow($data);
            if ($error === '' && !$this->create($data)) {
                $error = 'Mã đơn vị đã tồn tại hoặc không lưu được dữ liệu.';
            }
            if ($error !== '') {
                $result['errors'][] = ['line' => $i + 1, 'message' => $error];
            } else {
                $result['successCount']++;
            }
        }
        return $result;
    }

    public function validateImportRow(&$data) {
        if (!preg_match('/^[A-Za-z0-9_-]{2,50}$/', $data['MaDonVi'])) return 'Mã đơn vị gồm 2–50 ký tự chữ, số, gạch ngang hoặc gạch dưới.';
        if ($data['TenDonVi'] === '' || mb_strlen($data['TenDonVi']) > 150) return 'Tên đơn vị bắt buộc và tối đa 150 ký tự.';
        if (!in_array($data['LoaiDonVi'], ['THPT', 'THCS', 'So'], true)) return 'Loại đơn vị phải là THPT, THCS hoặc So.';
        if (mb_strlen($data['DiaChi']) > 255 || mb_strlen($data['KhuVuc']) > 50) return 'Địa chỉ tối đa 255 ký tự, khu vực tối đa 50 ký tự.';
        if ($data['KhuVuc'] === '') $data['KhuVuc'] = 'KhuVuc_1';
        if ($data['SDT'] !== '' && !preg_match('/^0[0-9]{8,10}$/', $data['SDT'])) return 'Số điện thoại phải có 9–11 chữ số, bắt đầu bằng 0.';
        if ($data['Email'] !== '' && (strlen($data['Email']) > 150 || !filter_var($data['Email'], FILTER_VALIDATE_EMAIL))) return 'Email không hợp lệ.';
        if ($data['TongChiTieu'] === '') $data['TongChiTieu'] = '0';
        $quota = filter_var($data['TongChiTieu'], FILTER_VALIDATE_INT);
        if ($quota === false || $quota < 0 || $quota > 100000) return 'Tổng chỉ tiêu phải là số nguyên từ 0 đến 100000.';
        if ($data['LoaiDonVi'] !== 'THPT' && $quota !== 0) return 'Đơn vị THCS/Sở để tổng chỉ tiêu bằng 0 hoặc để trống.';
        return '';
    }

    public function delete($id) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $stmt = $con->prepare("DELETE FROM DonVi WHERE MaDonVi = :id");
        return $stmt->execute(['id' => $id]);
    }
}
