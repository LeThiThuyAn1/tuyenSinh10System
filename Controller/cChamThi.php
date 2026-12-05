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
        $scope=$this->scope($user);$allowedBags=in_array($user['VaiTro'],['Admin','SoGDDT'],true)?null:$scope['bags'];
        if ($allowedBags!==null) $bags=array_values(array_filter($bags,function($bag)use($allowedBags){return in_array($bag['MaBi'],$allowedBags,true);}));
        $examKeyword=trim($_GET['phach_q']??'');$examTotal=$pBaiThi->countExams($allowedBags,null,$examKeyword);
        $examPages=max(1,(int)ceil($examTotal/20));$examPage=max(1,min((int)($_GET['page']??1),$examPages));
        $exams=$pBaiThi->getAllExamsWithPhach($allowedBags,$examPage,null,$examKeyword);

        $this->render('index', [
            'title' => 'Hội Đồng Chấm Thi - Nhập Điểm Theo Phách',
            'examTotal'=>$examTotal,'examPages'=>$examPages,'examPage'=>$examPage,'examKeyword'=>$examKeyword,
            'subjects' => $subjects,
            'bags' => $bags,
            'exams' => $exams
        ]);
    }

    public function scores() {
        $pBaiThi = new MBaiThi();
        $user = $this->requireAuth(['ThuKyChamThi', 'HoiDongCham', 'Admin']);
        $bagId = $_GET['bag_id'] ?? 'BI-TOAN-01';
        $this->requireBagScope($user, $bagId);
        $examKeyword=trim($_GET['phach_q']??'');$examTotal=$pBaiThi->countExams(null,$bagId,$examKeyword);
        $examPages=max(1,(int)ceil($examTotal/20));$examPage=max(1,min((int)($_GET['page']??1),$examPages));
        $exams=$pBaiThi->getAllExamsWithPhach(null,$examPage,$bagId,$examKeyword);
        $bags = $pBaiThi->getAllBags();

        $this->render('index', [
            'title' => 'Chi Tiết Bì Bài Thi: ' . $bagId,
            'examTotal'=>$examTotal,'examPages'=>$examPages,'examPage'=>$examPage,'examKeyword'=>$examKeyword,
            'exams' => $exams,
            'bags' => $bags,
            'currentBag' => $bagId,
            'subjects' => $pBaiThi->getAllSubjects(),
            'subjects' => $pBaiThi->getAllSubjects()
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
            $s3 = isset($_POST['score3']) && $_POST['score3'] !== '' ? $_POST['score3'] : null;
            $reason = trim($_POST['reason'] ?? 'Nhập điểm vòng 1 & 2');

            $exam = $pBaiThi->findByPhach($examId);
            if (!$exam) $this->forbidden();
            $this->requireBagScope($user, $exam['MaBi']);
            if ($pBaiThi->updateScore($exam['MaBaiThi'], $s1, $s2, $s3, $reason, $user['MaTaiKhoan'])) {
                $this->setFlash('success', 'Đã lưu điểm bài thi mã ' . $examId . ' thành công!');
            } else {
                $this->setFlash('danger', 'Không lưu được: môn đã khóa, điểm không hợp lệ hoặc thiếu lý do.');
            }
        }
        // Quay lại đúng trang / bộ lọc đang xem
        $params = [];
        if (($_POST['back_q'] ?? '') !== '') $params['phach_q'] = $_POST['back_q'];
        if ((int)($_POST['back_page'] ?? 1) > 1) $params['page'] = (int)$_POST['back_page'];
        if (($_POST['back_bag'] ?? '') !== '') {
            $params['bag_id'] = $_POST['back_bag'];
            $this->redirect('chamthi', 'scores', $params);
        }
        $this->redirect('chamthi', 'index', $params);
    }

    public function publishSubject() {
        $user=$this->requireAuth(['Admin','SoGDDT']);$p=new MBaiThi();$ok=$p->publishSubject($_POST['subject']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã công bố điểm môn thi.':'Cần nhập đủ và khóa điểm trước khi công bố.');$this->redirect('chamthi');
    }

    public function lockSubject() {
        $pBaiThi = new MBaiThi();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['ThuKyChamThi', 'HoiDongCham', 'Admin']);
        $subject = $_GET['subject'] ?? '';
        if ($subject) {
            if ($user['VaiTro'] !== 'Admin') {
                foreach ($pBaiThi->getAllBags() as $bag) {
                    if ($bag['MaMonThi'] === $subject) $this->requireBagScope($user, $bag['MaBi']);
                }
            }
            if (!$pBaiThi->lockSubject($subject)) {
                $this->setFlash('danger', 'Không khóa được: còn điểm lệch hoặc chưa nhập.');
                $this->redirect('chamthi');
            }
            $this->setFlash('success', 'Đã khóa điểm môn thi: ' . $subject);
        }
        $this->redirect('chamthi', 'index');
    }
}