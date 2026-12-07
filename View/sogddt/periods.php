<?php
$periodStatuses = ['ChuaMo' => 'Chưa mở', 'DangMo' => 'Đang mở', 'DaDong' => 'Đã đóng'];
$cycleStatuses = ['ChuaBatDau' => 'Chưa bắt đầu', 'DangDienRa' => 'Đang diễn ra', 'DaKetThuc' => 'Đã kết thúc'];
?>
<?php if (empty($cycles)): ?>
    <div class="card">Chưa có thông tin kỳ tuyển sinh.</div>
<?php endif; ?>

<?php foreach ($cycles as $cycle): ?>
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Thông tin kỳ tuyển sinh</h3>
            <span class="badge <?= $cycle['TrangThai'] === 'DangDienRa' ? 'badge-success' : 'badge-info' ?>">
                <?= htmlspecialchars($cycleStatuses[$cycle['TrangThai']] ?? $cycle['TrangThai'] ?? '') ?>
            </span>
        </div>
        <strong><?= htmlspecialchars($cycle['TenKy']) ?></strong>
        <p style="margin-top:8px;color:#64748b;">Mã kỳ: <?= htmlspecialchars($cycle['MaKy']) ?> &nbsp; | &nbsp; Năm tuyển sinh: <?= (int)$cycle['NamTuyenSinh'] ?></p>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Danh sách đợt và thời hạn tuyển sinh</h3>
        </div>
        <p style="color:#64748b;margin-bottom:16px;">Thiết lập ngày bắt đầu, ngày kết thúc và trạng thái của từng đợt. Xét tuyển bổ sung cần mở đợt bổ sung và kết thúc thời hạn nhập học chính thức.</p>
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Đợt / Thời hạn</th>
                        <th>Ngày bắt đầu</th>
                        <th>Ngày kết thúc</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $hasPeriods = false; ?>
                    <?php foreach ($periods as $i => $period): ?>
                        <?php if ($period['MaKy'] !== $cycle['MaKy']) continue; ?>
                        <?php $hasPeriods = true; $formId = 'period-' . $i; ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($period['TenDot']) ?></strong></td>
                            <td><input class="form-control" type="date" name="start" form="<?= $formId ?>" aria-label="Ngày bắt đầu" value="<?= htmlspecialchars($period['NgayBatDau']) ?>" required></td>
                            <td><input class="form-control" type="date" name="end" form="<?= $formId ?>" aria-label="Ngày kết thúc" value="<?= htmlspecialchars($period['NgayKetThuc']) ?>" required></td>
                            <td>
                                <select class="form-control" name="status" form="<?= $formId ?>" aria-label="Trạng thái">
                                    <?php foreach ($periodStatuses as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $period['TrangThai'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <form id="<?= $formId ?>" method="post" action="index.php?controller=sogddt&action=updatePeriod">
                                    <input type="hidden" name="period_id" value="<?= htmlspecialchars($period['MaDot']) ?>">
                                    <button class="btn btn-primary btn-sm" type="submit">Lưu</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$hasPeriods): ?>
                        <tr><td colspan="5">Chưa có đợt hoặc thời hạn tuyển sinh.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>
