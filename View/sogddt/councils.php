<?php foreach(['sites','councils','rooms']as$examDataKind)require("View/shared/create_exam_data.php"); ?>
<?php $excelKind = "sites"; require("View/shared/excel_list.php"); ?>
<?php $excelKind = "councils"; require("View/shared/excel_list.php"); ?>
<?php $excelKind = "rooms"; require("View/shared/excel_list.php"); ?>
<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-building" aria-hidden="true"></span> Danh Sách Điểm Thi Tuyển Sinh</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã Điểm Thi</th>
                    <th>Tên Điểm Thi</th>
                    <th>Địa Điểm</th>
                    <th>Số Phòng Thi</th>
                    <th>Trạng Thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sites as $s): ?>
                <tr>
                    <td><code><?= htmlspecialchars($s['MaDiemThi']) ?></code></td>
                    <td><strong><?= htmlspecialchars($s['TenDiemThi']) ?></strong></td>
                    <td><?= htmlspecialchars($s['DiaDiem']) ?></td>
                    <td><?= htmlspecialchars($s['SoPhongThi']) ?> phòng</td>
                    <td><span class="badge badge-success"><?= htmlspecialchars($s['TrangThai']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-clipboard" aria-hidden="true"></span> Danh Sách Hội Đồng Thi (Coi thi, Chấm thi, Phúc khảo)</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Mã Hội Đồng</th>
                    <th>Tên Hội Đồng</th>
                    <th>Loại Hội Đồng</th>
                    <th>Số Quyết Định</th>
                    <th>Thời Gian Bắt Đầu</th>
                    <th>Thời Gian Kết Thúc</th>
                    <th>Trạng Thái</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($councils as $c): ?>
                <tr>
                    <td><code><?= htmlspecialchars($c['MaHoiDong']) ?></code></td>
                    <td><strong><?= htmlspecialchars($c['TenHoiDong']) ?></strong></td>
                    <td>
                        <span class="badge <?= $c['LoaiHoiDong'] === 'ChamThi' ? 'badge-primary' : ($c['LoaiHoiDong'] === 'CoiThi' ? 'badge-info' : 'badge-warning') ?>">
                            <?= htmlspecialchars($c['LoaiHoiDong']) ?>
                        </span>
                    </td>
                    <td><?= htmlspecialchars($c['SoQuyetDinh']) ?></td>
                    <td><?= htmlspecialchars($c['ThoiGianBatDau']) ?></td>
                    <td><?= htmlspecialchars($c['ThoiGianKetThuc']) ?></td>
                    <td><span class="badge badge-success"><?= htmlspecialchars($c['TrangThai']) ?></span><form method="post" action="index.php?controller=sogddt&action=finalizeCouncil"><input type="hidden" name="council_id" value="<?= htmlspecialchars($c['MaHoiDong']) ?>"><button class="btn btn-outline btn-sm" type="submit">Xác nhận thành lập</button></form></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<div class="card">
    <h3>Phân công chấm thi theo bì bài</h3>
    <form method="post" action="index.php?controller=sogddt&action=assignGrading" class="form-row">
        <div class="form-group"><label class="form-label">Bì bài</label><select class="form-control" name="bag_id" required>
        <?php foreach ($gradingBags as $bag): ?><option value="<?= htmlspecialchars($bag['MaBi']) ?>"><?= htmlspecialchars($bag['MaBi'].' — '.$bag['TenMonThi']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">Cán bộ (cần có tài khoản vai trò chấm thi)</label><select class="form-control" name="officer_id" required>
        <?php foreach ($gradingOfficers as $officer): ?><option value="<?= htmlspecialchars($officer['MaCanBo']) ?>"><?= htmlspecialchars($officer['HoTen']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">Vòng chấm</label><select class="form-control" name="round"><option value="1">Vòng 1</option><option value="2">Vòng 2</option></select></div>
        <button class="btn btn-primary" type="submit">Phân công chấm thi</button>
    </form>
    <table class="table"><thead><tr><th>Bì bài</th><th>Môn</th><th>Cán bộ</th><th>Vòng chấm</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($gradingAssignments as $assignment): ?>
        <tr><td><?= htmlspecialchars($assignment['MaBi']) ?></td><td><?= htmlspecialchars($assignment['TenMonThi']) ?></td><td><?= htmlspecialchars($assignment['HoTen']) ?></td><td><?= (int)$assignment['LanCham'] ?></td><td>
        <form method="post" action="index.php?controller=sogddt&action=cancelGrading"><input type="hidden" name="id" value="<?= htmlspecialchars($assignment['MaPhanCongCham']) ?>"><button class="btn btn-outline btn-sm" type="submit">Hủy</button></form></td></tr>
    <?php endforeach; ?>
    <?php if (!$gradingAssignments): ?><tr><td colspan="5">Chưa có phân công chấm thi.</td></tr><?php endif; ?>
    </tbody></table>
</div>
<div class="card">
    <h3>Thành viên và phạm vi hội đồng</h3>
    <form method="post" action="index.php?controller=sogddt&action=addCouncilMember" class="form-row">
        <div class="form-group"><label class="form-label">Hội đồng</label><select class="form-control" name="council_id" required>
        <?php foreach ($councils as $council): ?><option value="<?= htmlspecialchars($council['MaHoiDong']) ?>"><?= htmlspecialchars($council['TenHoiDong']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">Cán bộ</label><select class="form-control" name="officer_id" required>
        <?php foreach ($gradingOfficers as $officer): ?><option value="<?= htmlspecialchars($officer['MaCanBo']) ?>"><?= htmlspecialchars($officer['HoTen']) ?></option><?php endforeach; ?>
        </select></div>
        <div class="form-group"><label class="form-label">Vai trò trong hội đồng</label><select class="form-control" name="member_role"><option value="ThuKy">Thư ký</option><option value="ChuTich">Chủ tịch</option><option value="PhoChuTich">Phó chủ tịch</option><option value="UyVien">Ủy viên</option></select></div>
        <button class="btn btn-primary" type="submit">Thêm thành viên</button>
    </form>
    <table class="table"><thead><tr><th>Hội đồng</th><th>Cán bộ</th><th>Vai trò</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($councilMembers as $member): ?>
    <tr><td><?= htmlspecialchars($member['TenHoiDong']) ?></td><td><?= htmlspecialchars($member['HoTen']) ?></td><td><?= htmlspecialchars($member['VaiTroTrongHoiDong']) ?></td><td>
        <form method="post" action="index.php?controller=sogddt&action=removeCouncilMember"><input type="hidden" name="id" value="<?= htmlspecialchars($member['MaThanhVien']) ?>"><button class="btn btn-outline btn-sm" type="submit">Thu hồi</button></form></td></tr>
    <?php endforeach; ?>
    </tbody></table>
</div>
<div class="card"><h3>Thời hạn các nghiệp vụ tuyển sinh</h3>
<p>Mở đúng thời hạn đăng ký nguyện vọng, phúc khảo và nhập học. Xét bổ sung cần mở DOT-02 và kết thúc thời hạn nhập học chính thức.</p>
<div class="table-responsive"><table class="table"><thead><tr><th>Đợt / Thời hạn</th><th>Cấu hình</th></tr></thead><tbody>
<?php foreach($periods as$period): ?><tr><td><?= htmlspecialchars($period['TenDot']) ?></td><td><form method="post" action="index.php?controller=sogddt&action=updatePeriod" style="display:flex;flex-wrap:wrap;gap:8px;">
<input type="hidden" name="period_id" value="<?= htmlspecialchars($period['MaDot']) ?>"><label>Từ <input class="form-control" type="date" name="start" value="<?= htmlspecialchars($period['NgayBatDau']) ?>" required></label><label>Đến <input class="form-control" type="date" name="end" value="<?= htmlspecialchars($period['NgayKetThuc']) ?>" required></label>
<select class="form-control" name="status"><?php foreach(['ChuaMo'=>'Chưa mở','DangMo'=>'Đang mở','DaDong'=>'Đã đóng']as$value=>$label): ?><option value="<?= $value ?>" <?= $period['TrangThai']===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select><button class="btn btn-primary btn-sm" type="submit">Lưu thời hạn</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
