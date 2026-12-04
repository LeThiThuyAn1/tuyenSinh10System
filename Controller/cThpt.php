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
        $schoolId = $this->schoolScope($user, $_GET['school_id'] ?? '');
        $results = $pXetTuyen->getAllResults(['MaTruong' => $schoolId,'PublishedOnly'=>true]);
        $schoolInfo = $pDonVi->getByLoai('THPT');
        if ($user['VaiTro'] !== 'Admin') $schoolInfo = array_values(array_filter($schoolInfo, function ($school) use ($schoolId) { return $school['MaDonVi'] === $schoolId; }));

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
        $schoolId = $this->schoolScope($user, $_GET['school_id'] ?? '');
        $results = $pXetTuyen->getAllResults(['MaTruong' => $schoolId, 'KetQua' => 'TrungTuyen','PublishedOnly'=>true]);
        $schools = $pDonVi->getByLoai('THPT');
        if ($user['VaiTro'] !== 'Admin') $schools = array_values(array_filter($schools, function ($school) use ($schoolId) { return $school['MaDonVi'] === $schoolId; }));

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
        $schoolId = $this->schoolScope($user, $_GET['school_id'] ?? '');
        $schools = $pDonVi->getByLoai('THPT');
        if ($user['VaiTro'] !== 'Admin') $schools = array_values(array_filter($schools, function ($school) use ($schoolId) { return $school['MaDonVi'] === $schoolId; }));
        $allResults = $pXetTuyen->getAllResults(['BoSung'=>true]);

        $this->render('supplementary', [
            'title' => 'Xét Tuyển Bổ Sung Vào Lớp 10',
            'schools' => $schools,
            'failedCandidates' => $allResults,
            'currentSchool' => $schoolId
        ]);
    }

    public function runSupplementary() {
        $pXetTuyen = new MXetTuyen();
        $user = $this->requireAuth(['THPT', 'Admin']);
        $candidateId = $_POST['candidate_id'] ?? '';
        $schoolId = $this->schoolScope($user, $_POST['school_id'] ?? '');

        if ($candidateId && $schoolId) {
            $ok = $pXetTuyen->admitSupplementary($candidateId, $schoolId, $user['MaTaiKhoan']);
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
