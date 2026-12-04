<?php
/**
 * CONTROLLER: PHÂN HỆ TRƯỜNG THPT (ThptController)
 */
require_once("Model/mDonVi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mChiTieu.php");
require_once("Model/mThiSinh.php");

class CThpt extends CBase {
    public function __construct() {
        $this->folder = 'thpt';
    }

    public function index() {
        $pXetTuyen = new MXetTuyen();
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = 'THPT-01'; // Mặc định THPT Lê Hồng Phong
        $results = $pXetTuyen->getAllResults(['MaTruong' => $schoolId]);
        $schoolInfo = $pDonVi->getByLoai('THPT');

        $importResult = $_SESSION['import_candidates_result_thpt'] ?? null;
        unset($_SESSION['import_candidates_result_thpt']);

        $this->render('index', [
            'importResult' => $importResult,
            'importSchools' => $pDonVi->all(),
            'title' => 'Trường THPT - Tra Cứu Kết Quả Tuyển Sinh',
            'results' => $results,
            'schools' => $schoolInfo,
            'currentSchool' => $schoolId
        ]);
    }

    public function results() {
        $pXetTuyen = new MXetTuyen();
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = 'THPT-01'; // Mặc định THPT Lê Hồng Phong
        $results = $pXetTuyen->getAllResults(['MaTruong' => $schoolId, 'KetQua' => 'TrungTuyen']);
        $schools = $pDonVi->getByLoai('THPT');

        $this->render('results', [
            'title' => 'Danh Sách Thí Sinh Trúng Tuyển Vào Trường',
            'results' => $results,
            'schools' => $schools,
            'currentSchool' => $schoolId
        ]);
    }

    public function supplementary() {
        $pDonVi = new MDonVi();
        $pXetTuyen = new MXetTuyen();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $schoolId = 'THPT-01'; // Mặc định THPT Lê Hồng Phong
        $schools = $pDonVi->getByLoai('THPT');
        $allResults = $pXetTuyen->getAllResults(['KetQua' => 'KhongTrungTuyen']);

        $this->render('supplementary', [
            'title' => 'Xét Tuyển Bổ Sung Vào Lớp 10',
            'schools' => $schools,
            'failedCandidates' => $allResults,
            'currentSchool' => $schoolId
        ]);
    }

    public function runSupplementary() {
        $pXetTuyen = new MXetTuyen();
        $this->requireAuth(['THPT', 'Admin']);
        $candidateId = $_POST['candidate_id'] ?? '';
        $schoolId = $_POST['school_id'] ?? 'THPT-01';

        if ($candidateId && $schoolId) {
            $ok = $pXetTuyen->admitSupplementary($candidateId, $schoolId);
            if (!$ok) {
                $this->setFlash('danger', 'Không thể lưu kết quả xét tuyển bổ sung.');
                $this->redirect('thpt', 'supplementary');
            }
            $this->setFlash('success', 'Đã xét tuyển bổ sung thành công cho thí sinh vào trường!');
        }
        $this->redirect('thpt', 'supplementary');
    }
    public function importCandidates() {
        $this->requireAuth(['THPT', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->upload('thpt');
    }

    public function downloadCandidateTemplate() {
        $this->requireAuth(['THPT', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->downloadTemplate();
    }
}
