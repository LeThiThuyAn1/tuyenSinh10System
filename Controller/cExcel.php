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
        [$kind,$format]=$this->format();
        $excel=new MExcel();
        $excel->download('mau_'.$kind,[$format['headers'],$format['sample']]);
    }
    public function upload() {
        [$kind,$format]=$this->format();
        [$controller,$action]=$format['page'];
        if ($_SERVER['REQUEST_METHOD']!=='POST') $this->redirect($controller,$action);
        $token=$_POST['excel_token'] ?? '';
        if (!is_string($token) || empty($_SESSION['excel_token']) || !hash_equals($_SESSION['excel_token'],$token)) {
            $this->setFlash('danger','Phiên nhập đã hết hạn. Vui lòng tải lại trang.');
            $this->redirect($controller,$action);
        }
        try {
            $excel=new MExcel();
            $rows=$excel->read($_FILES['list_file'] ?? [],$format['headers']);
            $p=new MNhapExcel();
            $result=$p->import($kind,$rows,$_SESSION['user']['MaTaiKhoan']);
            $_SESSION['excel_result_'.$kind]=$result;
            $this->setFlash(empty($result['errors'])?'success':'warning','Đã xử lý '.$result['successCount'].' dòng; '.count($result['errors']).' dòng lỗi.');
        } catch (Exception $e) {
            $this->setFlash('danger',$e->getMessage());
        }
        $this->redirect($controller,$action);
    }
}
