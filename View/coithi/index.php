<?php
$coiThiRoleLabels = ['GiamThi_1' => 'Giám thị 1', 'GiamThi_2' => 'Giám thị 2', 'GiamSat' => 'Giám sát hành lang'];
$coiThiSessionLabels = ['Sang' => 'Sáng', 'Chieu' => 'Chiều', 'Toi' => 'Tối'];
?>
<?php $examDataKind='schedules';require("View/shared/create_exam_data.php"); ?>
<?php $excelKind = "schedules"; require("View/shared/excel_list.php"); ?>
<?php $excelKind = "proctors"; require("View/shared/excel_list.php"); ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Danh Sách Phân Công Cán Bộ Coi Thi</h3>
        <?php if ($canModify): ?><button class="btn btn-primary btn-sm" onclick="editProctor(null)">+ Phân công mới</button><?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã PC</th>
                    <th>Cán Bộ Coi Thi</th>
                    <th>Môn Giảng Dạy</th>
                    <th>Điểm Thi</th>
                    <th>Phòng Thi</th>
                    <th>Môn Thi</th>
                    <th>Ngày Thi & Buổi</th>
                    <th>Vai Trò</th>
                    <th>Trạng thái</th><th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $a): ?>
                <tr>
                    <td><code><?= htmlspecialchars($a['MaPhanCong']) ?></code></td>
                    <td><strong><?= htmlspecialchars($a['TenCanBo']) ?></strong></td>
                    <td><?= htmlspecialchars($a['MonGiangDay'] ?? '') ?></td>
                    <td><?= htmlspecialchars($a['TenDiemThi']) ?></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($a['TenPhong']) ?></span></td>
                    <td><span class="badge badge-primary"><?= htmlspecialchars($a['TenMonThi']) ?></span></td>
                    <td><?= !empty($a['NgayThi']) ? date('d/m/Y',strtotime($a['NgayThi'])) : '—' ?> (<?= htmlspecialchars($coiThiSessionLabels[$a['BuoiThi']] ?? $a['BuoiThi']) ?>)</td>
                    <td><?= htmlspecialchars($coiThiRoleLabels[$a['VaiTroCoiThi']] ?? $a['VaiTroCoiThi']) ?></td>
                    <td><span class="badge <?= $a['TrangThai']==='DaPhanCong'?'badge-success':'badge-danger' ?>"><?= $a['TrangThai']==='DaPhanCong'?'Đã phân công':($a['TrangThai']==='DaHuy'?'Đã hủy':htmlspecialchars($a['TrangThai']??'')) ?></span><?php if (!empty($a['LyDoHuy'])): ?><div style="font-size:12px;color:#64748b"><?= htmlspecialchars($a['LyDoHuy']) ?></div><?php endif; ?></td>
                    <td><?php if ($canModify && $a['TrangThai']==='DaPhanCong'): ?>
                        <div style="display:flex;gap:6px;flex-wrap:wrap">
                        <button type="button" class="btn btn-outline btn-sm" onclick='editProctor(<?= htmlspecialchars(json_encode($a,JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT),ENT_QUOTES) ?>)'>Chỉnh sửa</button>
                        <button type="button" class="btn btn-danger btn-sm" onclick='cancelProctor(<?= htmlspecialchars(json_encode($a['MaPhanCong']),ENT_QUOTES) ?>)'>Hủy</button>
                        </div><?php else: ?>—<?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$assignments): ?><tr><td colspan="10" style="text-align:center">Chưa có phân công coi thi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL PHÂN CÔNG COI THI (CẢNH BÁO TRÙNG LỊCH) -->
<div id="modalAssignProctor" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4 id="proctorTitle">Phân công cán bộ coi thi mới</h4>
            <button class="modal-close" onclick="closeModal('modalAssignProctor')">&times;</button>
        </div>
        <form id="proctorForm" action="index.php?controller=coithi&action=assign" method="POST">
            <input type="hidden" name="assignment_id" value="">
            <div class="form-group">
                <label class="form-label">Chọn cán bộ / giáo viên (*)</label>
                <select name="officer_id" class="form-control" required>
                    <?php foreach ($officers as $o): ?>
                    <option value="<?= htmlspecialchars($o['MaCanBo']) ?>">
                        <?= htmlspecialchars($o['HoTen']) ?> (Môn: <?= htmlspecialchars($o['MonGiangDay'] ?? 'Tất cả') ?> - <?= htmlspecialchars($o['TenDonVi'] ?? '') ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Chọn phòng thi (*)</label>
                <select name="room_id" class="form-control" required>
                    <?php foreach ($rooms as $r): ?>
                    <option value="<?= htmlspecialchars($r['MaPhongThi']) ?>">
                        <?= htmlspecialchars($r['TenPhong']) ?> - <?= htmlspecialchars($r['TenDiemThi']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Chọn lịch thi & buổi thi (*)</label>
                <select name="schedule_id" class="form-control" required>
                    <?php foreach ($schedules as $sc): ?>
                    <option value="<?= htmlspecialchars($sc['MaLichThi']) ?>">
                        Môn <?= htmlspecialchars($sc['TenMonThi']) ?> (<?= !empty($sc['NgayThi']) ? date('d/m/Y',strtotime($sc['NgayThi'])) : '—' ?> - Buổi <?= htmlspecialchars($coiThiSessionLabels[$sc['BuoiThi']] ?? $sc['BuoiThi']) ?> - <?= !empty($sc['ThoiGianBatDau']) ? date('H:i',strtotime($sc['ThoiGianBatDau'])) : '—' ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Vai trò coi thi (*)</label>
                <select name="role" class="form-control" required>
                    <option value="GiamThi_1">Giám thị 1 (Chính)</option>
                    <option value="GiamThi_2">Giám thị 2</option>
                    <option value="GiamSat">Giám sát hành lang</option>
                </select>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAssignProctor')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary" id="proctorSubmit">Xác nhận phân công</button>
            </div>
        </form>
    </div>
</div>

<div id="modalCancelProctor" class="modal-overlay"><div class="modal-content">
    <div class="modal-header"><h4>Hủy phân công coi thi</h4><button type="button" class="modal-close" onclick="closeModal('modalCancelProctor')">&times;</button></div>
    <form action="index.php?controller=coithi&action=deleteAssign" method="post" id="cancelProctorForm">
        <input type="hidden" name="id"><div class="form-group"><label class="form-label">Lý do hủy (*)</label><textarea class="form-control" name="reason" required maxlength="500" rows="3" placeholder="Nhập lý do hủy phân công"></textarea></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline" onclick="closeModal('modalCancelProctor')">Quay lại</button><button type="submit" class="btn btn-danger">Xác nhận hủy</button></div>
    </form></div></div>
<script>
function editProctor(row) {
 const f=document.getElementById('proctorForm'); f.reset();
 f.elements.assignment_id.value=row?row.MaPhanCong:'';
 document.getElementById('proctorTitle').textContent=row?'Cập nhật phân công coi thi':'Phân công cán bộ coi thi mới';
 document.getElementById('proctorSubmit').textContent=row?'Lưu thay đổi':'Xác nhận phân công';
 f.elements.officer_id.disabled=false;
 if(row){f.elements.officer_id.value=row.MaCanBo; f.elements.officer_id.disabled=true; f.elements.room_id.value=row.MaPhongThi; f.elements.schedule_id.value=row.MaLichThi; f.elements.role.value=row.VaiTroCoiThi;}
 openModal('modalAssignProctor');
}
function cancelProctor(id){const f=document.getElementById('cancelProctorForm');f.reset();f.elements.id.value=id;openModal('modalCancelProctor');}
</script>
