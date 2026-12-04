<?php
/**
 * CONTROLLER: HỘI ĐỒNG PHÚC KHẢO (PhucKhaoController)
 */
require_once("Model/mPhucKhao.php");
require_once("Model/mCanBo.php");

class CPhucKhao extends CBase {
    public function __construct() {
        $this->folder = 'phuckhao';
    }

    public function index() {
        $pPhucKhao = new MPhucKhao();
        $pCanBo = new MCanBo();
        $user = $this->requireAuth(['ThuKyPhucKhao', 'HoiDongPhucKhao', 'Admin', 'SoGDDT']);
        $appeals = $pPhucKhao->all();
        if (!in_array($user['VaiTro'], ['Admin','SoGDDT'], true)) {
            $scope = $this->scope($user);
            $appeals = array_values(array_filter($appeals, function ($appeal) use ($scope) { return in_array($appeal['MaDiemThi'], $scope['sites'], true); }));
        }
        $officers = $pCanBo->all();

        $this->render('index', [
            'title' => 'Hội Đồng Phúc Khảo - Xử Lý Điểm Sau Phúc Khảo',
            'appeals' => $appeals,
            'officers' => $officers
        ]);
    }

    public function updateAppeal() {
        $pPhucKhao = new MPhucKhao();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['ThuKyPhucKhao', 'HoiDongPhucKhao', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $pkId = trim($_POST['appeal_id'] ?? '');
            $newScore = $_POST['new_score'] ?? '';
            $note = trim($_POST['note'] ?? 'Cập nhật điểm đối thoại hội đồng');
            $officerId = trim($_POST['officer_id'] ?? 'CB-05');

            if ($user['VaiTro'] !== 'Admin') {
                $scope = $this->scope($user);
                $allowed = false;
                foreach ($pPhucKhao->all() as $appeal) {
                    if ($appeal['MaPhucKhao'] === $pkId && in_array($appeal['MaDiemThi'], $scope['sites'], true)) $allowed=true;
                }
                if (!$allowed) $this->forbidden();
                $officerId = $scope['officer'];
            }
            if ($pPhucKhao->updateResult($pkId, $newScore, $note, $officerId, $user['MaTaiKhoan'])) {
                $this->setFlash('success', 'Đã cập nhật kết quả phúc khảo thành công!');
            } else {
                $this->setFlash('danger', 'Lỗi cập nhật kết quả phúc khảo.');
            }
        }
        $this->redirect('phuckhao', 'index');
    }
}
