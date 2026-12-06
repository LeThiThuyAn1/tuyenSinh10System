<?php
require_once('Model/mBaiThi.php');
require_once('Model/mChamThi.php');
require_once('Model/mCanBo.php');
require_once('Model/mExcel.php');
class CChamThi extends CBase {
    public function __construct(){ $this->folder='chamthi'; }
    private function roles(){return ['ThuKyChamThi','HoiDongCham','Admin'];}
    private function bags($user,$p){$all=$p->getAllBags();if(in_array($user['VaiTro'],['Admin','SoGDDT'],true))return $all;$ids=$this->scope($user)['bags'];return array_values(array_filter($all,fn($b)=>in_array($b['MaBi'],$ids,true)));}
    public function index(){
        $user=$this->requireAuth(array_merge($this->roles(),['SoGDDT']));$p=new MBaiThi();$bags=$this->bags($user,$p);$subjects=$p->getAllSubjects();$subject=$_GET['subject']??'';
        $selected=null;foreach($subjects as $s)if($s['MaMonThi']===$subject)$selected=$s;
        $allBags=$p->getAllBags();$stats=$p->bagStats();$this->render('index',['allBags'=>$allBags,'stats'=>$stats,'title'=>'Quản lý điểm bài thi','subjects'=>$subjects,'bags'=>$bags,'selected'=>$selected,'user'=>$user]);
    }
    public function scores(){
        $user=$this->requireAuth(array_merge($this->roles(),['SoGDDT']));$p=new MBaiThi();$bagId=$_GET['bag_id']??'';$this->requireBagScope($user,$bagId);$bag=null;foreach($this->bags($user,$p) as $b)if($b['MaBi']===$bagId)$bag=$b;if(!$bag)$this->forbidden();
        $subject=null;foreach($p->getAllSubjects() as $s)if($s['MaMonThi']===$bag['MaMonThi'])$subject=$s;
        $mode=$_GET['mode']??'view';if(!in_array($mode,['view','input','adjust','history'],true))$mode='view';if(($subject['TrangThaiKhoaDiem']==='DaKhoa'||$user['VaiTro']==='SoGDDT'||$bag['TrangThaiPhach']!=='DaDanhPhach')&&$mode!=='history')$mode='view';
        $keyword=trim($_GET['phach_q']??'');$total = $p->countExams(null, $bagId, $keyword, $mode);$pages=max(1,(int)ceil($total/20));$page=max(1,min((int)($_GET['page']??1),$pages));
        $exams = $p->getAllExamsWithPhach(null, $page, $bagId, $keyword, $mode);$history=$mode==='history'?$p->history($bagId):[];
        $draft=$_SESSION['score_batch_draft'][$bagId]??[];unset($_SESSION['score_batch_draft'][$bagId]);$this->render('scores',['title'=>'Quản lý điểm theo bì','bag'=>$bag,'subject'=>$subject,'mode'=>$mode,'exams'=>$exams,'history'=>$history,'keyword'=>$keyword,'page'=>$page,'pages'=>$pages,'total'=>$total,'draft'=>$draft,'stats'=>$p->bagStats()[$bagId]??['total'=>0,'done'=>0]]);
    }
    public function saveBatch(){
        $u=$this->requireAuth($this->roles());$p=new MBaiThi();$bag=$_POST['bag_id']??'';$this->requireBagScope($u,$bag);$con=(new Connect())->connect();$rows=[];
        try{foreach($_POST as $key=>$value){if(!preg_match('/^phach_(\d+)$/D',$key,$m))continue;$i=$m[1];$a=$_POST['s1_'.$i]??'';$b=$_POST['s2_'.$i]??'';$c=$_POST['s3_'.$i]??'';if($a===''&&$b===''&&$c==='')continue;$e=$p->findByPhach($value);if(!$e||$e['MaBi']!==$bag)throw new RuntimeException('Mã phách không thuộc bì.');$rows[]=[$e,$a,$b,$c];}if(!$rows)throw new RuntimeException('Vui lòng nhập ít nhất một bài.');$con->beginTransaction();foreach($rows as [$e,$a,$b,$c]){if(!$p->updateScore($e['MaBaiThi'],$a,$b,$c===''?null:$c,'Nhập điểm theo bì',$u['MaTaiKhoan'],'input'))throw new RuntimeException('Không lưu được mã phách '.$e['MaPhach'].': kiểm tra điểm, trạng thái hoặc môn đã khóa.');}$con->commit();$this->setFlash('success','Đã lưu '.count($rows).' bài thi.');}catch(Throwable $e){if($con&&$con->inTransaction())$con->rollBack();$_SESSION['score_batch_draft'][$bag]=$_POST;$this->setFlash('danger',$e instanceof RuntimeException?$e->getMessage():'Không lưu được dữ liệu.');}
        $this->redirect('chamthi','scores',['bag_id'=>$bag,'mode'=>'input','page'=>max(1,(int)($_POST['return_page']??1)),'phach_q'=>$_POST['return_q']??'']);
    }
    public function saveScore(){
        $u=$this->requireAuth($this->roles());$p=new MBaiThi();$e=$p->findByPhach($_POST['exam_id']??'');if(!$e)$this->forbidden();$this->requireBagScope($u,$e['MaBi']);$mode=$_POST['mode']??'adjust';if(!in_array($mode,['adjust','third','input'],true))$this->forbidden();$reason=trim($_POST['reason']??'');if($mode==='third')$reason='Bổ sung điểm vòng 3';if($mode==='input')$reason='Nhập điểm bài thi';
        $ok=$p->updateScore($e['MaBaiThi'],$_POST['score1']??'',$_POST['score2']??'',($_POST['score3']??'')===''?null:$_POST['score3'],$reason,$u['MaTaiKhoan'],$mode);$this->setFlash($ok?'success':'danger',$ok?'Đã lưu điểm.':'Không lưu được: kiểm tra điểm, lý do và trạng thái khóa.');$this->redirect('chamthi','scores',['bag_id'=>$e['MaBi'],'mode'=>$mode==='adjust'?'adjust':'input']);
    }
    public function lockSubject(){ $u=$this->requireAuth($this->roles());$p=new MBaiThi();$id=$_POST['subject']??'';if($id==='')$this->forbidden();foreach($p->getAllBags() as $b)if($b['MaMonThi']===$id)$this->requireBagScope($u,$b['MaBi']);$ok=$p->lockSubject($id);$this->setFlash($ok?'success':'danger',$ok?'Đã khóa điểm môn thi.':'Chưa thể khóa: còn bài chưa có điểm kết luận hoặc môn đã khóa.');$this->redirect('chamthi','index',['subject'=>$id]); }
    public function publishSubject(){ $u=$this->requireAuth(['Admin','SoGDDT']);$p=new MBaiThi();$id=$_POST['subject']??'';$ok=$p->publishSubject($id,$u['MaTaiKhoan']);$this->setFlash($ok?'success':'danger',$ok?'Đã công bố điểm.':'Cần nhập đủ và khóa điểm.');$this->redirect('chamthi','index',['subject'=>$id]); }
    public function assignments(){ $u=$this->requireAuth($this->roles());$p=new MBaiThi();$m=new MChamThi();$bags=$this->bags($u,$p);$ids=array_column($bags,'MaBi');$rows=array_values(array_filter($m->all(true),fn($a)=>in_array($a['MaBi'],$ids,true)));$this->render('assignments',['title'=>'Quản lý công tác chấm thi','bags'=>$bags,'rows'=>$rows,'officers'=>(new MCanBo())->all(),'subjects'=>$p->getAllSubjects()]); }
    public function saveAssignment(){ $u=$this->requireAuth($this->roles());$m=new MChamThi();$bag=$_POST['bag_id']??'';$this->requireBagScope($u,$bag);$id=$_POST['id']??'';$ok=$id===''?$m->assign($bag,$_POST['officer_id']??'',$_POST['round']??'',$u['MaTaiKhoan']):$m->edit($id,$bag,$_POST['officer_id']??'',$u['MaTaiKhoan']);$this->setFlash($ok?'success':'danger',$ok?'Đã lưu phân công.':'Không lưu được: kiểm tra mã phách, môn chuyên môn và phân công trùng.');$this->redirect('chamthi','assignments'); }
    public function cancelAssignment(){ $u=$this->requireAuth($this->roles());$m=new MChamThi();$id=$_POST['id']??'';$bag=$_POST['bag_id']??'';$this->requireBagScope($u,$bag);$ok=$m->cancel($id,$u['MaTaiKhoan'],$bag);$this->setFlash($ok?'success':'danger',$ok?'Đã hủy phân công.':'Không hủy được phân công.');$this->redirect('chamthi','assignments'); }
    public function exportScores(){
        $u=$this->requireAuth(array_merge($this->roles(),['SoGDDT']));$p=new MBaiThi();
        $subject=$_GET['subject']??'';$bag=$_GET['bag_id']??'';
        if($bag!=='')$this->requireBagScope($u,$bag);
        $ids=[];foreach($this->bags($u,$p) as $b){if(($bag!==''&&$b['MaBi']===$bag)||($bag===''&&$subject!==''&&$b['MaMonThi']===$subject))$ids[]=$b['MaBi'];}
        if(!$ids)$this->forbidden();
        $rows=[['STT','Môn thi','Mã bì','Mã phách','Vòng 1','Vòng 2','Vòng 3','Điểm kết luận','Trạng thái']];
        $labels=['KhopDiem'=>'Hoàn thành','LechDiem'=>'Chờ vòng 3','ChuaNhap'=>'Chưa nhập'];
        foreach($p->getAllExamsWithPhach($ids) as $e)$rows[]=[count($rows),$e['TenMonThi'],$e['MaBi'],$e['MaPhach'],$e['DiemVong1'],$e['DiemVong2'],$e['DiemVong3'],$e['DiemSo'],$labels[$e['TrangThaiNhapDiem']]??$e['TrangThaiNhapDiem']];
        (new MExcel())->download('BangDiem_'.preg_replace('/[^a-zA-Z0-9_-]/','_',$bag?:$subject),$rows);
    }
    public function exportAssignments(){
        $u=$this->requireAuth($this->roles());$ids=array_column($this->bags($u,new MBaiThi()),'MaBi');
        $rows=[['Mã bì','Môn thi','Người chấm','Vòng','Trạng thái']];
        foreach((new MChamThi())->all(true) as $r)if(in_array($r['MaBi'],$ids,true))$rows[]=[$r['MaBi'],$r['TenMonThi'],$r['HoTen'],$r['LanCham'],$r['TrangThai']==='DaPhanCong'?'Đã phân công':'Đã hủy'];
        (new MExcel())->download('DanhSachPhanCong',$rows);
    }
}
