<?php
require_once("Model/mExcel.php");
require_once("Model/mNhapExcel.php");
class CExcel extends CBase {
    private function format() {
        $kind=$_GET['kind'] ?? '';
        $p=new MNhapExcel();$formats=$p->formats();
        if (!is_string($kind) || !isset($formats[$kind])) $this->redirect('pages','error');
        $user=$this->requireAuth($formats[$kind]['roles']);
        if ($kind==='wishes' && $user['VaiTro']==='THCS') $formats[$kind]['page']=['thcs','index'];
        return [$kind,$formats[$kind]];
    }
public function downloadTemplate() {
    [$kind, $format] = $this->format();

    $excel = new MExcel();

    // Tạo mẫu nhập điểm theo bì bài thi
    if ($kind === 'scores' && !empty($_GET['bag_id'])) {

        $bagId = $_GET['bag_id'];

        // Kiểm tra quyền quản lý bì bài thi
        $this->requireBagScope($_SESSION['user'], $bagId);

        require_once("Model/mBaiThi.php");

        $p = new MBaiThi();

        // Lấy toàn bộ bài thi đã cấp phách trong bì
        $exams = $p->getAllExamsWithPhach(
            null, null, $bagId
        );

        // Dòng tiêu đề Excel
        $rows = [$format['headers']];

        foreach ($exams as $e) {

            // Bỏ qua bài đã có điểm kết luận
            if ($e['DiemSo'] !== null) {
                continue;
            }

            $rows[] = [
                $e['MaPhach'],
                $e['DiemVong1'] ?? '',
                $e['DiemVong2'] ?? '',
                $e['DiemVong3'] ?? '',
                ''
            ];
        }

        $excel->download(
            'mau_nhap_diem_'.$bagId,
            $rows
        );

        return;
    }

    // Giữ nguyên mẫu Excel của các chức năng khác
    $excel->download('mau_'.$kind, [
        $format['headers'],
        $format['sample']
    ]);
}
    public function upload() {
        [$kind,$format]=$this->format();
        [$controller,$action]=$format['page'];
        $params=[];$bag=null;
        if($kind==='scores' && !empty($_POST['bag_id'])){$bag=$_POST['bag_id'];$this->requireBagScope($_SESSION['user'],$bag);$action='scores';$params=['bag_id'=>$bag,'mode'=>'input'];}
        if ($_SERVER['REQUEST_METHOD']!=='POST') $this->redirect($controller,$action,$params);
        $token=$_POST['excel_token'] ?? '';
        if (!is_string($token) || empty($_SESSION['excel_token']) || !hash_equals($_SESSION['excel_token'],$token)) {
            $this->setFlash('danger','Phiên nhập đã hết hạn. Vui lòng tải lại trang.');
            $this->redirect($controller,$action,$params);
        }
        try {
            $excel=new MExcel();
            $rows=$excel->read($_FILES['list_file'] ?? [],$format['headers']);
            $p=new MNhapExcel();
            $result=$p->import($kind,$rows,$_SESSION['user']['MaTaiKhoan'],$bag);
            $_SESSION['excel_result_'.$kind]=$result;
            if ($kind === 'scores') {

    $this->setFlash(
        empty($result['errors']) ? 'success' : 'warning',
        'Thành công: '.$result['successCount'].' dòng. '
        .'Bỏ qua: '.($result['skippedCount'] ?? 0).' dòng. '
        .'Lỗi: '.count($result['errors']).' dòng.'
    );

} else {

    $this->setFlash(
        empty($result['errors']) ? 'success' : 'warning',
        'Đã xử lý '.$result['successCount'].' dòng; '
        .count($result['errors']).' dòng lỗi.'
    );

}
        } catch (Exception $e) {
            $this->setFlash('danger',$e->getMessage());
        }
        $this->redirect($controller,$action,$params);
    }
}
