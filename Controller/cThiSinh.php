<?php
/**
 * CONTROLLER: PHÂN HỆ THÍ SINH & PHỤ HUYNH (ThiSinhController)
 */
require_once("Model/mThiSinh.php");
require_once("Model/mNguyenVong.php");
require_once("Model/mDonVi.php");
require_once("Model/mBaiThi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mPhucKhao.php");
require_once("Model/mNhatKy.php");
require_once("Model/mYeuCauHoSo.php");

class CThiSinh extends CBase {
    public function __construct() {
        $this->folder = 'thisinh';
    }

    private function getStudent() {
        $pThiSinh = new MThiSinh();
        $user = $this->requireAuth(['ThiSinh', 'Admin']);
        $student = $pThiSinh->findByUserId($user['MaTaiKhoan']);
        if (!$student) $this->forbidden();
        return $student;
    }

    public function index() {
        $pNguyenVong = new MNguyenVong();
        $pBaiThi = new MBaiThi();
        $pXetTuyen = new MXetTuyen();
        $student = $this->getStudent();
        $wishes = $student ? $pNguyenVong->getByCandidateId($student['MaThiSinh']) : [];
        $scores = $student ? $pBaiThi->getScoresBySBD($student['SoBaoDanh']) : [];
        $admission = $student ? $pXetTuyen->getResultByCandidateId($student['MaThiSinh']) : null;

        $pYeuCau = new MYeuCauHoSo();
        $this->render('index', [
            'profileRequests' => $pYeuCau->all($student['MaThiSinh']),
            'profileFields' => $pYeuCau->fields(),
            'title' => 'Cổng Thông Tin Thí Sinh - Tuyển Sinh Lớp 10',
            'student' => $student,
            'wishes' => $wishes,
            'scores' => $scores,
            'admission' => $admission
        ]);
    }

    public function profile() {
        $this->index();
    }

    public function profileRequests() {
        $student=$this->getStudent();$p=new MYeuCauHoSo();
        $this->render('profile_requests',[
            'title'=>'Yêu cầu chỉnh sửa hồ sơ',
            'student'=>$student,
            'profileFields'=>$p->fields(),
            'profileRequests'=>$p->all($student['MaThiSinh'])
        ]);
    }

    public function requestProfileChange() {
        $student=$this->getStudent();$p=new MYeuCauHoSo();
        $ok=$p->send($student['MaThiSinh'],$_POST['field']??'',trim($_POST['new_value']??''),trim($_POST['reason']??''),$_SESSION['user']['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã gửi yêu cầu chỉnh sửa hồ sơ.':'Không gửi được: kiểm tra dữ liệu, lý do và giá trị thay đổi.');
        $this->redirect('thisinh','profileRequests');
    }

    public function preferences() {
        $pNguyenVong = new MNguyenVong();
        $pDonVi = new MDonVi();
        $student = $this->getStudent();
        $wishes = $student ? $pNguyenVong->getByCandidateId($student['MaThiSinh']) : [];
        $schools = $pDonVi->getActiveByLoai('THPT');

        $period=new MThoiHan();
        $this->render('preferences', [
            'registrationOpen'=>$period->isOpen('HAN-NV'),
            'title' => 'Đăng Ký & Điều Chỉnh Nguyện Vọng',
            'student' => $student,
            'wishes' => $wishes,
            'schools' => $schools
        ]);
    }

    public function savePreferences() {
        $pNguyenVong = new MNguyenVong();
        $student = $this->getStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
            $wishes = [
                ['order' => 1, 'schoolId' => trim($_POST['nv1'] ?? ''), 'type' => 'Thuong'],
                ['order' => 2, 'schoolId' => trim($_POST['nv2'] ?? ''), 'type' => 'Thuong'],
                ['order' => 3, 'schoolId' => trim($_POST['nv3'] ?? ''), 'type' => 'Thuong']
            ];

            $res = $pNguyenVong->saveWishes($student['MaThiSinh'], $wishes, ($_POST['participate'] ?? '1') === '1');
            if ($res['success']) {
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('thisinh', 'preferences');
    }

    public function scores() {
        $pBaiThi = new MBaiThi();
        $student = $this->getStudent();
        $scores = $student ? $pBaiThi->getScoresBySBD($student['SoBaoDanh']) : [];

        $this->render('scores', [
            'title' => 'Tra Cứu Kết Quả Điểm Thi',
            'student' => $student,
            'scores' => $scores
        ]);
    }

    public function admission() {
        $pXetTuyen = new MXetTuyen();
        $student = $this->getStudent();
        $admission = $student ? $pXetTuyen->getResultByCandidateId($student['MaThiSinh']) : null;

        $this->render('admission', [
            'title' => 'Kết Quả Trúng Tuyển & Xác Nhận Nhập Học',
            'student' => $student,
            'admission' => $admission
        ]);
    }

    public function confirmEnrollment() {
        $pXetTuyen = new MXetTuyen();
        $student = $this->getStudent();
        $admission = $student ? $pXetTuyen->getResultByCandidateId($student['MaThiSinh']) : null;
        if ($student && $admission) {
            $status = $_POST['status'] ?? 'DaNhapHoc';
            $ok=$pXetTuyen->confirmEnrollment($student['MaThiSinh'], $admission['MaKetQuaXetTuyen'], $status);
            $this->setFlash($ok?'success':'danger',$ok?($status==='DaNhapHoc'?'Đã xác nhận nhập học.':'Đã ghi nhận không nhập học.'):'Cần kết quả trúng tuyển đã công bố và đang trong thời hạn nhập học.');
        }
        $this->redirect('thisinh', 'admission');
    }

    public function appeal() {
        $pPhucKhao = new MPhucKhao();
        $pBaiThi = new MBaiThi();
        $student = $this->getStudent();
        $appeals = $student ? $pPhucKhao->getByCandidateId($student['MaThiSinh']) : [];
        $subjects = $pBaiThi->getAllSubjects();
        $scores = $student ? $pBaiThi->getScoresBySBD($student['SoBaoDanh']) : [];

        $this->render('appeal', [
            'title' => 'Đăng Ký & Theo Dõi Đơn Phúc Khảo',
            'student' => $student,
            'appeals' => $appeals,
            'subjects' => $subjects,
            'scores' => $scores
        ]);
    }

    public function appealHistory() {
        $pPhucKhao = new MPhucKhao();
        $student = $this->getStudent();
        $appeals = $student ? $pPhucKhao->getByCandidateId($student['MaThiSinh']) : [];

        $this->render('appeal_history', [
            'title' => 'Xem Lại Đơn Đăng Ký Phúc Khảo',
            'student' => $student,
            'appeals' => $appeals
        ]);
    }

    public function sendAppeal() {
        $pPhucKhao = new MPhucKhao();
        $student = $this->getStudent();
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
            $subject = trim($_POST['subject'] ?? 'TOAN');
            $currentScore = floatval($_POST['current_score'] ?? 0.0);
            $reason = trim($_POST['reason'] ?? '');

            $data = [
                'MaPhucKhao' => 'PK-' . strtoupper(substr(uniqid(), -6)),
                'MaThiSinh' => $student['MaThiSinh'],
                'MaMonThi' => $subject,
                'DiemTruocPhucKhao' => $currentScore,
                'GhiChu' => $reason
            ];

            if ($pPhucKhao->create($data)) {
                $this->setFlash('success', 'Đã nộp đơn phúc khảo môn ' . $subject . ' thành công!');
            } else {
                $this->setFlash('danger', 'Không nộp được: môn chưa công bố, đã có đơn hoặc ngoài thời hạn phúc khảo.');
            }
        }
        $this->redirect('thisinh', 'appeal');
    }
}
