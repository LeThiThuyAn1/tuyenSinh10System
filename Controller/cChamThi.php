<?php
/**
 * CONTROLLER: HỘI ĐỒNG CHẤM THI (ChamThiController)
 */
require_once("Model/mBaiThi.php");
require_once("Model/mNhatKy.php");

class CChamThi extends CBase {
    public function __construct() {
        $this->folder = 'chamthi';
    }

    public function index() {
        $pBaiThi = new MBaiThi();
        $user = $this->requireAuth(['ThuKyChamThi', 'HoiDongCham', 'Admin', 'SoGDDT']);
        $subjects = $pBaiThi->getAllSubjects();
        $bags = $pBaiThi->getAllBags();
        $exams = $pBaiThi->getAllExamsWithPhach();

        $this->render('index', [
            'title' => 'Hội Đồng Chấm Thi - Nhập Điểm Theo Phách',
            'subjects' => $subjects,
            'bags' => $bags,
            'exams' => $exams
        ]);
    }

    public function scores() {
        $pBaiThi = new MBaiThi();
        $user = $this->requireAuth(['ThuKyChamThi', 'HoiDongCham', 'Admin']);
        $bagId = $_GET['bag_id'] ?? 'BI-TOAN-01';
        $exams = $pBaiThi->getExamsByBag($bagId);
        $bags = $pBaiThi->getAllBags();

        $this->render('index', [
            'title' => 'Chi Tiết Bì Bài Thi: ' . $bagId,
            'exams' => $exams,
            'bags' => $bags,
            'currentBag' => $bagId
        ]);
    }

    public function saveScore() {
        $pBaiThi = new MBaiThi();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['ThuKyChamThi', 'HoiDongCham', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $examId = $_POST['exam_id'] ?? '';
            $s1 = $_POST['score1'] ?? 0;
            $s2 = $_POST['score2'] ?? 0;
            $s3 = !empty($_POST['score3']) ? $_POST['score3'] : null;
            $reason = trim($_POST['reason'] ?? 'Nhập điểm vòng 1 & 2');

            if ($pBaiThi->updateScore($examId, $s1, $s2, $s3, $reason)) {
                $pNhatKy->log('NhapDieuChinhDiem', $user['MaTaiKhoan'], 'BaiThi', $examId, null, "V1: $s1, V2: $s2, V3: $s3", $reason);
                $this->setFlash('success', 'Đã lưu điểm bài thi mã ' . $examId . ' thành công!');
            } else {
                $this->setFlash('danger', 'Lỗi lưu điểm bài thi.');
            }
        }
        $this->redirect('chamthi', 'index');
    }

    public function lockSubject() {
        $pBaiThi = new MBaiThi();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['ThuKyChamThi', 'HoiDongCham', 'Admin']);
        $subject = $_GET['subject'] ?? '';
        if ($subject) {
            $pBaiThi->lockSubject($subject);
            $pNhatKy->log('KhoaDiemMonThi', $user['MaTaiKhoan'], 'MonThi', $subject, 'DangMo', 'DaKhoa', 'Hoàn tất nhập điểm môn');
            $this->setFlash('success', 'Đã khóa điểm môn thi: ' . $subject);
        }
        $this->redirect('chamthi', 'index');
    }
}
