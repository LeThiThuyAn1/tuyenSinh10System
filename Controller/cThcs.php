<?php
/**
 * CONTROLLER: PHÂN HỆ TRƯỜNG THCS (ThcsController)
 */
require_once("Model/mThiSinh.php");
require_once("Model/mDonVi.php");
require_once("Model/mNhatKy.php");
require_once("Model/mYeuCauHoSo.php");

class CThcs extends CBase {
    public function __construct() {
        $this->folder = 'thcs';
    }

    public function index() {
        $pThiSinh = new MThiSinh();
        $pDonVi = new MDonVi();
        $user = $this->requireAuth(['THCS', 'Admin']);
        $scope = $this->scope($user);
        if ($user['VaiTro'] !== 'Admin' && !$scope['unit']) $this->forbidden();
        $candidateFilter=$user['VaiTro']==='Admin'?[]:['MaTruongTHCS'=>$scope['unit']];
        $candidateFilter['Keyword']=trim($_GET['q']??'');$candidateTotal=$pThiSinh->countCandidates($candidateFilter);
        $candidatePages=max(1,(int)ceil($candidateTotal/20));$candidatePage=max(1,min((int)($_GET['page']??1),$candidatePages));
        $candidateFilter['Page']=$candidatePage;$candidates=$pThiSinh->all($candidateFilter);
        $thcsSchools = $pDonVi->getByLoai('THCS');
        if ($user['VaiTro'] !== 'Admin') $thcsSchools = array_values(array_filter($thcsSchools, function ($school) use ($scope) { return $school['MaDonVi'] === $scope['unit']; }));

        $importResult = $_SESSION['import_candidates_result_thcs'] ?? null;
        unset($_SESSION['import_candidates_result_thcs']);

        $pYeuCau = new MYeuCauHoSo();
        $this->render('index', [
            'profileRequests' => $pYeuCau->all(null, $user['VaiTro'] === 'Admin' ? null : $scope['unit']),
            'profileFields' => $pYeuCau->fields(),
            'importResult' => $importResult,
            'importSchools' => $pDonVi->all(),
            'title' => 'Quản Lý Hồ Sơ Thí Sinh Lớp 9',
            'candidateTotal'=>$candidateTotal,'candidatePage'=>$candidatePage,'candidatePages'=>$candidatePages,
            'candidates' => $candidates,
            'thcsSchools' => $thcsSchools
        ]);
    }

    public function decideProfileRequest() {
        $user=$this->requireAuth(['THCS','Admin']);$p=new MYeuCauHoSo();
        $ok=$p->decide($_POST['request_id']??'',$_POST['decision']??'',$user);
        $this->setFlash($ok?'success':'danger',$ok?'Đã xử lý yêu cầu.':'Không xử lý được: yêu cầu không hợp lệ, hồ sơ đã đổi hoặc ngoài phạm vi.');
        $this->redirect('thcs');
    }

    public function createCandidate() {
        $pThiSinh = new MThiSinh();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['THCS', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tsId = 'TS-' . strtoupper(substr(uniqid(), -4));
            $sbd = trim($_POST['sbd'] ?? '');
            
            $tsData = [
                'MaThiSinh' => $tsId,
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'NgaySinh' => trim($_POST['dob'] ?? '2011-01-01'),
                'GioiTinh' => trim($_POST['gender'] ?? 'Nam'),
                'CCCD' => trim($_POST['cccd'] ?? ''),
                'DiaChi' => trim($_POST['address'] ?? ''),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? '')
            ];

            $hsData = [
                'MaHoSo' => 'HS-' . $tsId,
                'MaTruongTHCS' => trim($_POST['thcs_id'] ?? 'THCS-01'),
                'LopHoc' => trim($_POST['class_name'] ?? '9A1'),
                'SoBaoDanh' => $sbd,
                'DangKyDuThi' => true,
                'HinhThucDangKy' => 'DuThi',
                'DiemUuTien' => floatval($_POST['priority_score'] ?? 0.0),
                'DiemTrungBinhLop9' => floatval($_POST['gpa9'] ?? 8.0)
            ];

            $this->requireCandidateScope($user, $hsData);
            if ($pThiSinh->create($tsData, $hsData)) {
                $pNhatKy->log('ThemHoSoThiSinh', $user['MaTaiKhoan'], 'ThiSinh', $tsId, null, $tsData, 'Thêm mới thí sinh');
                $this->setFlash('success', 'Thêm hồ sơ thí sinh ' . $tsData['HoTen'] . ' (SBD: ' . $sbd . ') thành công!');
            } else {
                $this->setFlash('danger', 'Lỗi tạo hồ sơ: CCCD hoặc SBD đã tồn tại trong hệ thống.');
            }
        }
        $this->redirect('thcs', 'index');
    }

    public function editCandidate() {
        $pThiSinh = new MThiSinh();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['THCS', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = trim($_POST['candidate_id'] ?? '');
            $this->requireCandidateScope($user, $pThiSinh->find($id));
            $tsData = [
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'NgaySinh' => trim($_POST['dob'] ?? '2011-01-01'),
                'GioiTinh' => trim($_POST['gender'] ?? 'Nam'),
                'CCCD' => trim($_POST['cccd'] ?? ''),
                'DiaChi' => trim($_POST['address'] ?? ''),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? '')
            ];

            $hsData = [
                'LopHoc' => trim($_POST['class_name'] ?? '9A1'),
                'DiemUuTien' => floatval($_POST['priority_score'] ?? 0.0),
                'DiemTrungBinhLop9' => floatval($_POST['gpa9'] ?? 8.0)
            ];

            if ($pThiSinh->update($id, $tsData, $hsData)) {
                $pNhatKy->log('CapNhatHoSoThiSinh', $user['MaTaiKhoan'], 'ThiSinh', $id, null, $tsData, 'Cập nhật hồ sơ');
                $this->setFlash('success', 'Cập nhật hồ sơ thí sinh thành công.');
            } else {
                $this->setFlash('danger', 'Lỗi cập nhật hồ sơ.');
            }
        }
        $this->redirect('thcs', 'index');
    }

    public function deleteCandidate() {
        $pThiSinh = new MThiSinh();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['THCS', 'Admin']);
        $id = $_GET['id'] ?? '';
        if ($id) {
            $this->requireCandidateScope($user, $pThiSinh->find($id));
            $pThiSinh->delete($id);
            $pNhatKy->log('XoaHoSoThiSinh', $user['MaTaiKhoan'], 'ThiSinh', $id, null, null, 'Xóa thí sinh');
            $this->setFlash('success', 'Đã xóa hồ sơ thí sinh.');
        }
        $this->redirect('thcs', 'index');
    }
    public function importCandidates() {
        $this->requireAuth(['THCS', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->upload('thcs');
    }

    public function downloadCandidateTemplate() {
        $this->requireAuth(['THCS', 'Admin']);
        require_once("Controller/cCandidateImport.php");
        $p = new CCandidateImport();
        $p->downloadTemplate();
    }
}
