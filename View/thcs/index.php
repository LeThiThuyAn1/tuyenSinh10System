<style>
.thcs-search { display:flex; gap:8px; align-items:center; margin-bottom:16px; }
.thcs-search .form-control { flex:1; min-width:0; }
.thcs-search .btn { flex-shrink:0; white-space:nowrap; }
.thcs-card-header { flex-wrap:wrap; gap:12px; }
.thcs-actions { display:flex; align-items:center; justify-content:flex-end; flex-wrap:wrap; gap:8px; }
.thcs-actions > .btn { margin-bottom:0 !important; }
</style>
<form class="thcs-search" method="get" action="index.php"><input type="hidden" name="controller" value="thcs"><input class="form-control" name="q" value="<?= htmlspecialchars($_GET['q']??'') ?>" placeholder="Tìm họ tên, SBD hoặc CCCD"><button class="btn btn-outline" type="submit">Tìm hồ sơ</button></form>
<div class="card">
    <div class="card-header thcs-card-header">
        <h3 class="card-title"><span class="ui-icon icon-book" aria-hidden="true"></span> Danh sách hồ sơ thí sinh</h3>
        <div class="thcs-actions">
<?php $excelKind="wishes"; require("View/shared/excel_list.php"); ?>
<?php
$importController = 'thcs';
require("View/shared/import_candidates.php");
?>
            <button class="btn btn-primary btn-sm" onclick="openModal('modalAddCandidate')">+ Thêm hồ sơ</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>SBD</th>
                    <th>Họ và tên</th>
                    <th>Lớp</th>
                    <th>CCCD</th>
                    <th>Ngày sinh</th>
                    <th>Giới tính</th>
                    <th>Trường THCS</th>
                    <th>Điểm UT</th>
                    <th>ĐTB lớp 9</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($candidates as $c): ?>
                <tr>
                    <td><code><?= htmlspecialchars($c['SoBaoDanh'] ?? 'Chưa cấp') ?></code></td>
                    <td><strong><?= htmlspecialchars($c['HoTen']) ?></strong></td>
                    <td><span class="badge badge-info"><?= htmlspecialchars($c['LopHoc'] ?? '') ?></span></td>
                    <td><?= htmlspecialchars($c['CCCD']) ?></td>
                    <td><?= $c['NgaySinh'] ? date('d/m/Y', strtotime($c['NgaySinh'])) : '—' ?></td>
                    <td><?= htmlspecialchars($c['GioiTinh'] === 'Nu' ? 'Nữ' : $c['GioiTinh']) ?></td>
                    <td><?= htmlspecialchars($c['TenTruongTHCS'] ?? '') ?></td>
                    <td><?= htmlspecialchars($c['DiemUuTien'] ?? '0.0') ?></td>
                    <td><strong style="color: var(--primary);"><?= htmlspecialchars($c['DiemTrungBinhLop9'] ?? '0.0') ?></strong></td>
                    <td><span class="badge badge-success"><?= htmlspecialchars(($c['TrangThaiHoSo'] ?? 'DaDuyet') === 'DaDuyet' ? 'Đã duyệt' : $c['TrangThaiHoSo']) ?></span></td>
                    <td>
                        <a href="index.php?controller=thcs&action=deleteCandidate&id=<?= $c['MaThiSinh'] ?>" 
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Bạn có chắc muốn xóa hồ sơ thí sinh này?')">Xóa</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL THÊM HỒ SƠ THÍ SINH (QUY ĐỊNH CÁC REGEX CHẶT CHẼ) -->
<div id="modalAddCandidate" class="modal-overlay">
    <div class="modal-content">
        <div class="modal-header">
            <h4>Thêm hồ sơ thí sinh</h4>
            <button class="modal-close" onclick="closeModal('modalAddCandidate')">&times;</button>
        </div>
        <form action="index.php?controller=thcs&action=createCandidate" method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Họ và tên thí sinh (*)</label>
                    <input type="text" name="fullname" class="form-control" required data-validate="fullname" placeholder="Nguyễn Văn A">
                </div>
                <div class="form-group">
                    <label class="form-label">Số báo danh (6 số) (*)</label>
                    <input type="text" name="sbd" class="form-control" required data-validate="sbd" placeholder="100109">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Căn cước công dân (12 số) (*)</label>
                    <input type="text" name="cccd" class="form-control" required data-validate="cccd" placeholder="079208001234">
                </div>
                <div class="form-group">
                    <label class="form-label">Ngày sinh (*)</label>
                    <input type="date" name="dob" class="form-control" required value="2011-05-15">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Giới tính (*)</label>
                    <select name="gender" class="form-control">
                        <option value="Nam">Nam</option>
                        <option value="Nu">Nữ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Lớp học (bắt đầu bằng 9) (*)</label>
                    <input type="text" name="class_name" class="form-control" required data-validate="class_name" placeholder="9A1">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Trường THCS (*)</label>
                    <select name="thcs_id" class="form-control" required>
                        <?php foreach ($thcsSchools as $ts): ?>
                        <option value="<?= $ts['MaDonVi'] ?>"><?= htmlspecialchars($ts['TenDonVi']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Điểm ưu tiên (0 - 5)</label>
                    <input type="text" name="priority_score" class="form-control" value="0.0" data-validate="priority_score">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Điểm TB lớp 9 (0 - 10)</label>
                    <input type="text" name="gpa9" class="form-control" value="8.5" data-validate="gpa">
                </div>
                <div class="form-group">
                    <label class="form-label">Số điện thoại phụ huynh</label>
                    <input type="text" name="phone" class="form-control" data-validate="phone" placeholder="0901234567">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Email liên hệ</label>
                <input type="email" name="email" class="form-control" data-validate="email" placeholder="hocsinh@gmail.com">
            </div>

            <div class="form-group">
                <label class="form-label">Địa chỉ thường trú</label>
                <input type="text" name="address" class="form-control" placeholder="Quận 1, TP.HCM">
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('modalAddCandidate')">Hủy bỏ</button>
                <button type="submit" class="btn btn-primary">Lưu hồ sơ thí sinh</button>
            </div>
        </form>
    </div>
</div>
<?php require("View/shared/profile_requests.php"); ?>

<p>Tổng <?= (int)$candidateTotal ?> hồ sơ — Trang <?= (int)$candidatePage ?>/<?= (int)$candidatePages ?></p>
<?php foreach ([-1=>'Trang trước',1=>'Trang sau'] as $step=>$label): $page=$candidatePage+$step;if($page<1||$page>$candidatePages)continue; ?><a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'thcs','q'=>$_GET['q']??'','page'=>$page])) ?>"><?= $label ?></a><?php endforeach; ?>
