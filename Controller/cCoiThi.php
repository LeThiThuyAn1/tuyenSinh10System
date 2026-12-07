<?php
/**
 * CONTROLLER: HỘI ĐỒNG COI THI (CoiThiController)
 */
require_once("Model/mCoiThi.php");
require_once("Model/mBaiThi.php");
require_once("Model/mCanBo.php");
require_once("Model/mNhapExcel.php");
require_once("Model/mNhatKy.php");

class CCoiThi extends CBase {
    public function __construct() {
        $this->folder = 'coithi';
    }

    public function index() {
        $pCoiThi = new MCoiThi();
        $pCanBo = new MCanBo();
        $user = $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin', 'SoGDDT']);
        $assignments = $pCoiThi->getAllAssignments();
        $officers = array_values(array_filter($pCanBo->all(), static function ($o) { return ($o['TrangThai'] ?? '') !== 'KhongHoatDong'; }));
        $rooms = $pCoiThi->getAllRooms();
        $schedules = $pCoiThi->getAllSchedules();
        $pBaiThi=new MBaiThi();
        if (!in_array($user['VaiTro'], ['Admin','SoGDDT'], true)) {
            $scope = $this->scope($user);
            $filter = function ($row) use ($scope) { return in_array($row['MaDiemThi'], $scope['sites'], true); };
            $rooms = array_values(array_filter($rooms, $filter));
            $assignments = array_values(array_filter($assignments, $filter));
        }

        $this->render('index', [
            'title' => 'Phân công cán bộ coi thi',
            'assignments' => $assignments,
            'officers' => $officers,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'examSubjects' => $pBaiThi->getAllSubjects(),
            'canModify' => in_array($user['VaiTro'], ['ThuKyCoiThi','HoiDongThi','Admin'], true)
        ]);
    }

    public function createSchedule() {
        $user=$this->requireAuth(['ThuKyCoiThi','HoiDongThi','Admin']);$p=new MNhapExcel();$data=[];
        foreach($p->formats()['schedules']['headers']as$field)$data[$field]=trim($_POST[$field]??'');
        if(strlen($data['ThoiGianBatDau'])===5)$data['ThoiGianBatDau'].=':00';
        try {$p->save('schedules',$data,$user['MaTaiKhoan']);$this->setFlash('success','Đã thêm lịch thi.');}
        catch(Exception $e){$this->setFlash('danger',$e instanceof PDOException?'Mã lịch trùng hoặc dữ liệu không hợp lệ.':$e->getMessage());}
        $this->redirect('coithi');
    }

    public function assign() {
        $pCoiThi = new MCoiThi();
        $user = $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaPhanCong' => 'PC-' . strtoupper(substr(uniqid(), -6)),
                'MaCanBo' => trim($_POST['officer_id'] ?? ''),
                'MaPhongThi' => trim($_POST['room_id'] ?? ''),
                'MaLichThi' => trim($_POST['schedule_id'] ?? ''),
                'VaiTroCoiThi' => trim($_POST['role'] ?? 'GiamThi_1')
            ];

            $scope = $this->scope($user);
            $allowed = $user['VaiTro'] === 'Admin';
            foreach ($pCoiThi->getAllRooms() as $room) {
                if ($room['MaPhongThi'] === $data['MaPhongThi'] && in_array($room['MaDiemThi'], $scope['sites'], true)) $allowed = true;
            }
            if (!$allowed) $this->forbidden();
            $editId = trim($_POST['assignment_id'] ?? '');
            if ($editId !== '') {
                $old = null;
                foreach ($pCoiThi->getAllAssignments() as $row) if ($row['MaPhanCong'] === $editId) $old=$row;
                if (!$old || ($user['VaiTro'] !== 'Admin' && !in_array($old['MaDiemThi'], $scope['sites'], true))) $this->forbidden();
                $data['MaCanBo']=$old['MaCanBo'];
                $data['MaPhanCong']=$editId;
            }
            $res = $pCoiThi->assignProctor($data, $user['MaTaiKhoan'], $editId !== '' ? $editId : null);
            if ($res['success']) {
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('coithi', 'index');
    }

    public function deleteAssign() {
        $pCoiThi = new MCoiThi();
        $user = $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin']);
        $id = trim($_POST['id'] ?? '');
        $reason = trim($_POST['reason'] ?? '');
        if ($id) {
            $scope = $this->scope($user);
            $allowed = $user['VaiTro'] === 'Admin';
            foreach ($pCoiThi->getAllAssignments() as $assignment) {
                if ($assignment['MaPhanCong'] === $id && in_array($assignment['MaDiemThi'], $scope['sites'], true)) $allowed = true;
            }
            if (!$allowed) $this->forbidden();
            $ok = $reason !== '' && $pCoiThi->deleteAssignment($id, $user['MaTaiKhoan'], $reason);
            $this->setFlash($ok?'success':'danger', $ok?'Đã hủy phân công coi thi.':'Không thể hủy. Vui lòng nhập lý do và chọn phân công đang hiệu lực.');
        }
        $this->redirect('coithi', 'index');
    }
}
