<?php
/**
 * CONTROLLER: HỘI ĐỒNG COI THI (CoiThiController)
 */
require_once("Model/mCoiThi.php");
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
        $officers = $pCanBo->all();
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
            'title' => 'Phân Công Cán Bộ Coi Thi & Cảnh Báo Trùng Lịch',
            'assignments' => $assignments,
            'officers' => $officers,
            'rooms' => $rooms,
            'schedules' => $schedules,
            'examSubjects' => $pBaiThi->getAllSubjects()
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
            $res = $pCoiThi->assignProctor($data, $user['MaTaiKhoan']);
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
        $id = $_GET['id'] ?? '';
        if ($id) {
            $scope = $this->scope($user);
            $allowed = $user['VaiTro'] === 'Admin';
            foreach ($pCoiThi->getAllAssignments() as $assignment) {
                if ($assignment['MaPhanCong'] === $id && in_array($assignment['MaDiemThi'], $scope['sites'], true)) $allowed = true;
            }
            if (!$allowed) $this->forbidden();
            $pCoiThi->deleteAssignment($id, $user['MaTaiKhoan']);
            $this->setFlash('success', 'Đã hủy phân công coi thi.');
        }
        $this->redirect('coithi', 'index');
    }
}
