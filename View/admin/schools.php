<button type="button" class="btn btn-outline btn-sm" style="margin-bottom:16px;" onclick="openModal('modalImportSchools')"><span class="ui-icon icon-download" aria-hidden="true"></span> Nhập danh sách</button>
<div id="modalImportSchools" class="modal-overlay <?= !empty($importResult) ? 'active' : '' ?>">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Nhập danh sách đơn vị / trường học</h4>
            <button type="button" class="modal-close" onclick="closeModal('modalImportSchools')">&times;</button>
        </div>
    <p style="margin-top:12px;">Tải mẫu, thay dữ liệu minh họa rồi tải lên file .xlsx hoặc CSV UTF-8. Giữ nguyên tiêu đề; tối đa 5 MB và 2000 dòng mỗi lần.</p>
    <a class="btn btn-outline btn-sm" href="index.php?controller=admin&action=downloadSchoolTemplate"><span class="ui-icon icon-download" aria-hidden="true"></span> Tải mẫu Excel (.xlsx)</a>
    <form action="index.php?controller=admin&action=importSchools" method="post" enctype="multipart/form-data" style="margin-top:16px;">
        <label class="form-label" for="school-file">File danh sách đơn vị và trường học</label>
        <input id="school-file" class="form-control" type="file" name="school_file" accept=".xlsx,.csv" required>
        <p>Loại đơn vị: THPT, THCS hoặc So. Số điện thoại giữ dạng Text để không mất số 0 đầu. Tổng chỉ tiêu dành cho THPT; THCS/Sở để trống hoặc nhập 0.</p>
        <button class="btn btn-primary" type="submit">Tải lên &amp; nhập danh sách</button>
    </form>
<?php if (!empty($importResult)): ?>
<div>
    <p>Đã thêm <?= (int) $importResult['successCount'] ?> đơn vị. Mã đơn vị trùng không bị ghi đè.</p>
    <?php if (!empty($importResult['errors'])): ?>
    <table class="table"><thead><tr><th>Dòng Excel</th><th>Lý do</th></tr></thead><tbody>
    <?php foreach ($importResult['errors'] as $error): ?>
        <tr><td><?= (int) $error['line'] ?></td><td><?= htmlspecialchars($error['message']) ?></td></tr>
    <?php endforeach; ?>
    </tbody></table>
    <?php endif; ?>
</div>
<?php endif; ?>
    </div>
</div>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-school" aria-hidden="true"></span> Danh Sách Đơn Vị & Trường Học</h3>
        <button class="btn btn-primary btn-sm" onclick="openModal('modalAddSchool')">+ Thêm Trường Học Mới</button>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã Đơn Vị</th>
                    <th>Tên Trường / Cơ Quan</th>
                    <th>Loại</th>
                    <th>Khu Vực</th>
                    <th>Địa Chỉ</th>
                    <th>Số Điện Thoại</th>
                    <th>Trạng Thái</th>
                    <th>Thao Tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schools as $s): ?>
                <tr>
                    <td><code><?= htmlspecialchars($s['MaDonVi']) ?></code></td>
                    <td><strong><?= htmlspecialchars($s['TenDonVi']) ?></strong></td>
                    <td>
                        <span class="badge <?= $s['LoaiDonVi'] === 'THPT' ? 'badge-primary' : ($s['LoaiDonVi'] === 'THCS' ? 'badge-info' : 'badge-warning') ?>">
                            <?= htmlspecialchars($s['LoaiDonVi']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($s['KhuVuc'] ?? '') ?></td>
                    <td><?= htmlspecialchars($s['DiaChi'] ?? '') ?></td>
                    <td><?= htmlspecialchars($s['SDT'] ?? '') ?></td>
                    <td><span class="badge badge-success"><?= htmlspecialchars($s['TrangThai']) ?></span></td>
                    <td>
                        <button class="btn btn-outline btn-sm" type="button" data-school='<?= htmlspecialchars(json_encode($s, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>' onclick="openEditSchool(this)">Chỉnh sửa</button>
                        <a href="index.php?controller=admin&action=deleteSchool&id=<?= $s['MaDonVi'] ?>" 
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Bạn có chắc muốn xóa đơn vị này?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM TRƯỜNG HỌC MỚI (ÁP DỤNG REGEX VALIDATION) -->
<div id="modalAddSchool" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Thêm Đơn Vị / Trường Học Mới</h4>
            <button class="modal-close" onclick="closeModal('modalAddSchool')">&times;</button>
        </div>
        <form action="index.php?controller=admin&action=createSchool" method="POST">
            <div class="form-group">
                <label class="form-label">Mã trường (*)</label>
                <input type="text" name="school_id" class="form-control" required data-validate="school_id" placeholder="THPT-04 hoặc THCS-03">
            </div>
            <div class="form-group">
                <label class="form-label">Tên trường (*)</label>
                <input type="text" name="school_name" class="form-control" required placeholder="THPT Nguyễn Du">
            </div>
            <div class="form-group">
                <label class="form-label">Loại đơn vị (*)</label>
                <select name="school_type" class="form-control" required>
                    <option value="THPT">Trường THPT</option>
                    <option value="THCS">Trường THCS</option>
                    <option value="So">Sở GD&ĐT</option>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Khu vực</label>
                    <input type="text" name="region" class="form-control" value="KhuVuc_1">
                </div>
                <div class="form-group">
                    <label class="form-label">Tổng chỉ tiêu (nếu là THPT)</label>
                    <input type="number" name="quota" class="form-control" value="600">
                </div>
            </div>
            <div class="form-group">
                <label class="form-label">Địa chỉ</label>
                <input type="text" name="address" class="form-control" placeholder="Quận 1, TP.HCM">
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" data-validate="phone" placeholder="0901234567">
                </div>
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" data-validate="email" placeholder="c3.nguyendu@hcm.edu.vn">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAddSchool')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Lưu Trường Học</button>
            </div>
        </form>
    </div>
</div>

<div id="modalEditSchool" class="modal-overlay"><div class="modal-content"><div class="modal-header"><h4>Chỉnh sửa đơn vị / trường học</h4><button class="modal-close" type="button" onclick="closeModal('modalEditSchool')">&times;</button></div>
<form method="post" action="index.php?controller=admin&action=editSchool"><input type="hidden" name="school_id" id="edit-school-id">
<?php foreach(['school_name'=>'Tên đơn vị','address'=>'Địa chỉ','region'=>'Khu vực','phone'=>'Số điện thoại','email'=>'Email']as$field=>$label): ?><label class="form-label"><?= $label ?></label><input class="form-control" id="edit-school-<?= $field ?>" name="<?= $field ?>" <?= $field==='school_name'?'required':'' ?> type="<?= $field==='email'?'email':'text' ?>"><?php endforeach; ?>
<button class="btn btn-primary" type="submit">Lưu thay đổi</button></form></div></div>
<script>
function openEditSchool(button) {
    const school=JSON.parse(button.dataset.school);
    document.getElementById('edit-school-id').value=school.MaDonVi;
    const fields={school_name:'TenDonVi',address:'DiaChi',region:'KhuVuc',phone:'SDT',email:'Email'};
    Object.entries(fields).forEach(([input,key])=>document.getElementById('edit-school-'+input).value=school[key]||'');
    openModal('modalEditSchool');
}
</script>
