<?php
/**
 * CONTROLLER: HỘI ĐỒNG COI THI (CoiThiController)
 */
require_once("Model/mCoiThi.php");
require_once("Model/mCanBo.php");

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

        $this->render('index', [
            'title' => 'Phân Công Cán Bộ Coi Thi & Cảnh Báo Trùng Lịch',
            'assignments' => $assignments,
            'officers' => $officers,
            'rooms' => $rooms,
            'schedules' => $schedules
        ]);
    }

    public function assign() {
        $pCoiThi = new MCoiThi();
        $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaPhanCong' => 'PC-' . strtoupper(substr(uniqid(), -6)),
                'MaCanBo' => trim($_POST['officer_id'] ?? ''),
                'MaPhongThi' => trim($_POST['room_id'] ?? ''),
                'MaLichThi' => trim($_POST['schedule_id'] ?? ''),
                'VaiTroCoiThi' => trim($_POST['role'] ?? 'GiamThi_1')
            ];

            $res = $pCoiThi->assignProctor($data);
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
        $this->requireAuth(['ThuKyCoiThi', 'HoiDongThi', 'Admin']);
        $id = $_GET['id'] ?? '';
        if ($id) {
            $pCoiThi->deleteAssignment($id);
            $this->setFlash('success', 'Đã hủy phân công coi thi.');
        }
        $this->redirect('coithi', 'index');
    }
}
