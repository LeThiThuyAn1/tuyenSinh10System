<?php
require_once("Model/mNhapExcel.php");
$pExamData=new MNhapExcel();$examFormat=$pExamData->formats()[$examDataKind];
$examLabels=['MaDiemThi'=>'Mã điểm thi','TenDiemThi'=>'Tên điểm thi','DiaDiem'=>'Địa điểm','SoPhongThi'=>'Số phòng thi','MaHoiDong'=>'Mã hội đồng','TenHoiDong'=>'Tên hội đồng','LoaiHoiDong'=>'Loại hội đồng','SoQuyetDinh'=>'Số quyết định','ThoiGianBatDau'=>'Thời gian bắt đầu','ThoiGianKetThuc'=>'Thời gian kết thúc','MaPhongThi'=>'Mã phòng thi','TenPhong'=>'Tên phòng','SucChua'=>'Sức chứa','MaLichThi'=>'Mã lịch thi','MaMonThi'=>'Môn thi','NgayThi'=>'Ngày thi','BuoiThi'=>'Buổi thi','ThoiLuongPhut'=>'Thời lượng (phút)'];
$examActions=['sites'=>'createSite','councils'=>'createCouncil','rooms'=>'createRoom','schedules'=>'createSchedule'];
if(in_array($_SESSION['user']['VaiTro']??'',$examFormat['roles'],true)):
?>
<button type="button" class="btn btn-primary btn-sm" style="margin-bottom:12px;" onclick="openModal('modalCreate-<?= $examDataKind ?>')">Thêm <?= htmlspecialchars($examFormat['title']) ?></button>
<div id="modalCreate-<?= $examDataKind ?>" class="modal-overlay"><div class="modal-content">
<div class="modal-header"><h4>Thêm <?= htmlspecialchars($examFormat['title']) ?></h4><button type="button" class="modal-close" onclick="closeModal('modalCreate-<?= $examDataKind ?>')">&times;</button></div>
<form method="post" action="index.php?controller=<?= $examDataKind==='schedules'?'coithi':'sogddt' ?>&action=<?= $examActions[$examDataKind] ?>">
<?php foreach($examFormat['headers']as$examIndex=>$examField): ?>
<label class="form-label"><?= htmlspecialchars($examLabels[$examField]) ?></label>
<?php if($examField==='LoaiHoiDong'): ?><select class="form-control" name="LoaiHoiDong"><option value="CoiThi">Coi thi</option><option value="ChamThi">Chấm thi</option><option value="PhucKhao">Phúc khảo</option></select>
<?php elseif($examField==='BuoiThi'): ?><select class="form-control" name="BuoiThi"><option value="Sang">Sáng</option><option value="Chieu">Chiều</option></select>
<?php elseif($examField==='MaDiemThi' && $examDataKind!=='sites'): ?><select class="form-control" name="MaDiemThi"><?php foreach($sites as$examSite): ?><option value="<?= htmlspecialchars($examSite['MaDiemThi']) ?>"><?= htmlspecialchars($examSite['TenDiemThi']) ?></option><?php endforeach; ?></select>
<?php elseif($examField==='MaMonThi'): ?><select class="form-control" name="MaMonThi"><?php foreach($examSubjects as$examSubject): ?><option value="<?= htmlspecialchars($examSubject['MaMonThi']) ?>"><?= htmlspecialchars($examSubject['TenMonThi']) ?></option><?php endforeach; ?></select>
<?php else:
$examInputType=$examField==='NgayThi'?'date':(($examField==='ThoiGianBatDau'&&$examDataKind==='schedules')?'time':(in_array($examField,['ThoiGianBatDau','ThoiGianKetThuc'],true)?'datetime-local':(in_array($examField,['SoPhongThi','SucChua','ThoiLuongPhut'],true)?'number':'text')));
?>
<input class="form-control" type="<?= $examInputType ?>" name="<?= htmlspecialchars($examField) ?>" placeholder="<?= htmlspecialchars($examFormat['sample'][$examIndex]) ?>" required <?= $examInputType==='number'?'min="0" max="1000"':'' ?>>
<?php endif; ?>
<?php endforeach; ?>
<p>Hội đồng được tạo ở trạng thái thành lập; thêm đủ thành viên rồi xác nhận thành lập.</p>
<button class="btn btn-primary" type="submit">Lưu</button></form></div></div>
<?php endif; ?>
