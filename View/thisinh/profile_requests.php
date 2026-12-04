<div class="card">
    <h3 class="card-title">Yêu cầu chỉnh sửa hồ sơ</h3>
    <p style="margin-top:12px;"><?= htmlspecialchars($student['HoTen']) ?> — Số báo danh: <?= htmlspecialchars($student['SoBaoDanh'] ?? 'Chưa cấp') ?></p>
    <p>Vui lòng chọn thông tin cần chỉnh sửa, nhập giá trị mới và nêu rõ lý do.</p>
</div>
<button type="button" class="btn btn-outline" onclick="openModal('modalProfileChange')">Gửi yêu cầu chỉnh sửa hồ sơ</button>
<div id="modalProfileChange" class="modal-overlay"><div class="modal-content">
    <div class="modal-header"><h4>Gửi yêu cầu chỉnh sửa hồ sơ</h4><button type="button" class="modal-close" onclick="closeModal('modalProfileChange')">&times;</button></div>
    <form method="post" action="index.php?controller=thisinh&action=requestProfileChange">
        <label class="form-label">Thông tin cần sửa</label><select class="form-control" name="field"><?php foreach ($profileFields as $field=>$label): ?><option value="<?= htmlspecialchars($field) ?>"><?= htmlspecialchars($label) ?></option><?php endforeach; ?></select>
        <label class="form-label">Giá trị mới (ngày sinh dạng YYYY-MM-DD)</label><input class="form-control" name="new_value" required maxlength="255">
        <label class="form-label">Lý do đề nghị</label><textarea class="form-control" name="reason" required maxlength="1000"></textarea>
        <button type="submit" class="btn btn-primary">Gửi yêu cầu</button>
    </form>
</div></div>
<?php require("View/shared/profile_requests.php"); ?>
