<?php
require_once("Model/mExcel.php");
require_once("Model/mNhapHoSo.php");
require_once("Model/mNhatKy.php");
class CCandidateImport extends CBase {
    public function __construct() { $this->folder = 'candidates'; }

    public function index() {
        $user = $this->requireAuth(['THPT','THCS','Admin']);
        $this->redirect($user['VaiTro'] === 'THPT' ? 'thpt' : 'thcs');
    }

    public function downloadTemplate() {
        $this->requireAuth(['THPT','THCS','Admin']);
        $p = new MNhapHoSo();
        $excel = new MExcel();
        $excel->download('mau_ho_so_thi_sinh', [
            $p->headers(),
            ['Nguyễn Minh An','2011-06-15','Nam','099900999901','TP.HCM','an@example.test','0909999901','THCS-01','9A1','900001','0.5','8.5','THPT-01','THPT-02','THPT-03'],
            ['Trần Ngọc Hà','2011-09-20','Nu','099900999902','TP.HCM','ha@example.test','0909999902','THCS-02','9A2','900002','0','9','THPT-03','THPT-01','THPT-02']
        ]);
    }

    public function upload($target = null) {
        $user = $this->requireAuth(['THPT','THCS','Admin']);
        if ($target === null) $target = $user['VaiTro'] === 'THPT' ? 'thpt' : 'thcs';
        if (!in_array($target, ['thpt','thcs'], true)) $target = 'thcs';
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') $this->redirect($target);
        if (!hash_equals($_SESSION['import_token'] ?? '', $_POST['import_token'] ?? '') || empty($_SESSION['import_token'])) {
            $this->setFlash('danger', 'Phiên nhập đã hết hạn. Vui lòng tải lại trang.');
            $this->redirect($target);
        }
        try {
            $p = new MNhapHoSo();
            $excel = new MExcel();
            $rows = $excel->read($_FILES['candidate_file'] ?? [], $p->headers());
            $scope = $this->scope($user);
            $result = $p->import($rows, $scope['unit'], $user['VaiTro']);
            $_SESSION['import_candidates_result_' . $target] = $result;
            if ($result['successCount'] > 0) {
                $pNhatKy = new MNhatKy();
                $pNhatKy->log('NhapHoSoExcel', $user['MaTaiKhoan'], 'ThiSinh', 'BATCH', null, $result['successCount'], 'Nhập hồ sơ từ Excel');
            }
            $this->setFlash(empty($result['errors']) ? 'success' : 'warning', 'Đã thêm ' . $result['successCount'] . ' hồ sơ; ' . count($result['errors']) . ' dòng lỗi.');
        } catch (Exception $e) {
            $this->setFlash('danger', $e->getMessage());
        }
        $this->redirect($target);
    }
}
