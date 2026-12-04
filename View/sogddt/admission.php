<?php $excelKind = "wishes"; require("View/shared/excel_list.php"); ?>
<div class="card" style="background: linear-gradient(135deg, #f0fdf4 0%, #e0e7ff 100%); border-color: #c7d2fe;">
    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
        <div>
            <h3 style="font-size: 20px; font-weight: 800; color: #1e1b4b; margin-bottom: 6px;">
                <span class="ui-icon icon-bolt" aria-hidden="true"></span> Thuật Toán Xét Tuyển Tự Động Lớp 10 (Chuẩn TH1, TH2, TH3)
            </h3>
            <p style="font-size: 14px; color: #4338ca; max-width: 750px;">
                Hệ thống tự động phân loại nguyện vọng, xét tuyển theo chỉ tiêu từng trường THPT: lấy 50% NV1, 30% NV2, 20% NV3 (TH1), tự động bù trừ tỷ lệ 60/40 khi NV1 thiếu (TH2), và vét cạn NV3 (TH3).
            </p>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="index.php?controller=sogddt&action=runAdmission" 
               class="btn btn-primary" 
               onclick="return confirm('Chạy thuật toán xét tuyển tự động cho toàn bộ kỳ thi?')">
                <span class="ui-icon icon-gear" aria-hidden="true"></span> Chạy Xét Tuyển Tự Động
            </a>
            <form method="post" action="index.php?controller=sogddt&action=approveAdmission"><button class="btn btn-outline" type="submit" onclick="return confirm('Duyệt toàn bộ kết quả xét tuyển?')">Duyệt kết quả</button></form>
            <a href="index.php?controller=sogddt&action=publish" 
               class="btn btn-success" 
               onclick="return confirm('Công bố kết quả trúng tuyển và điểm chuẩn đến toàn bộ thí sinh?')">
                <span class="ui-icon icon-megaphone" aria-hidden="true"></span> Công Bố Kết Quả
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-users" aria-hidden="true"></span> Thí Sinh Đăng Ký Theo Trường THPT</h3>
    </div>
    <form action="index.php" method="get" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: end; margin-bottom: 16px;">
        <input type="hidden" name="controller" value="sogddt">
        <input type="hidden" name="action" value="admission">
        <div>
            <label class="form-label" for="admission-school">Trường THPT</label>
            <select class="form-control" id="admission-school" name="school_id">
                <?php foreach ($schools as $school): ?>
                    <option value="<?= htmlspecialchars($school['MaDonVi']) ?>" <?= $schoolId === $school['MaDonVi'] ? 'selected' : '' ?>><?= htmlspecialchars($school['TenDonVi']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label" for="admission-wish">Nguyện vọng đăng ký vào trường</label>
            <select class="form-control" id="admission-wish" name="wish_order">
                <option value="">Tất cả nguyện vọng</option>
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <option value="<?= $i ?>" <?= $wishOrder === (string) $i ? 'selected' : '' ?>>NV<?= $i ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Xem danh sách</button>
    </form>
    <?php if ($selectedSchool): ?>
        <p><strong><?= htmlspecialchars($selectedSchool['TenDonVi']) ?></strong> — <?= count($schoolWishes) ?> lượt đăng ký theo bộ lọc.</p>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>SBD</th><th>Họ và tên</th><th>Trường THCS</th><th>NV vào trường đang chọn</th><th>NV1</th><th>NV2</th><th>NV3</th><th>Loại diện</th><th>Trạng thái NV</th></tr></thead>
            <tbody>
                <?php foreach ($schoolWishes as $wish): ?>
                    <tr>
                        <td><?= htmlspecialchars($wish['SoBaoDanh'] ?? 'Chưa cấp') ?></td>
                        <td><?= htmlspecialchars($wish['HoTen']) ?></td>
                        <td><?= htmlspecialchars($wish['TruongTHCS'] ?? '—') ?></td>
                        <td><span class="badge badge-info">NV<?= (int) $wish['ThuTuNguyenVong'] ?></span></td>
                        <td><?= htmlspecialchars($wish['NV1'] ?? 'Chưa đăng ký') ?></td>
                        <td><?= htmlspecialchars($wish['NV2'] ?? 'Chưa đăng ký') ?></td>
                        <td><?= htmlspecialchars($wish['NV3'] ?? 'Chưa đăng ký') ?></td>
                        <td><?= htmlspecialchars($wish['LoaiDien']) ?></td>
                        <td><?= htmlspecialchars($wish['TrangThai']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($schoolWishes)): ?>
                    <tr><td colspan="9"><?= $selectedSchool ? 'Chưa có thí sinh đăng ký phù hợp với bộ lọc.' : 'Chưa có trường THPT hoặc trường được chọn không hợp lệ.' ?></td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-target" aria-hidden="true"></span> Điểm Chuẩn Trúng Tuyển Các Trường THPT</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>Trường THPT</th>
                    <th>Loại Diện</th>
                    <th>Điểm Chuẩn NV1</th>
                    <th>Điểm Chuẩn NV2</th>
                    <th>Điểm Chuẩn NV3</th>
                    <th>Đã Trúng Tuyển / Chỉ Tiêu</th>
                    <th>Tình Trạng Chỉ Tiêu</th>
                    <th>Trạng Thái</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $grouped = [];
                foreach ($cutoffs as $c) {
                    $grouped[$c['MaTruong']][$c['ThuTuNguyenVong']] = $c['MucDiem'];
                    $cutoffStatus[$c['MaTruong']]=$c['TrangThai'];
                }
                foreach ($admissionCounts as $schoolCount):
                    $scores = $grouped[$schoolCount['MaTruong']] ?? [];
                    $admitted = (int) $schoolCount['DaTrungTuyen'];
                    $quota = $schoolCount['ChiTieu'];
                    $remaining = $quota === null ? null : (int) $quota - $admitted;
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($schoolCount['TenDonVi']) ?></strong></td>
                    <td><span class="badge badge-info">Thường</span></td>
                    <td><strong style="color: var(--primary); font-size: 15px;"><?= $scores[1] ?? '—' ?></strong></td>
                    <td><strong style="color: var(--warning); font-size: 15px;"><?= $scores[2] ?? '—' ?></strong></td>
                    <td><strong style="color: var(--danger); font-size: 15px;"><?= $scores[3] ?? '—' ?></strong></td>
                    <td><strong><?= $admitted ?> / <?= $quota === null ? 'Chưa đặt' : (int) $quota ?></strong></td>
                    <td>
                        <?php if ($remaining === null): ?>
                            <span class="badge badge-warning">Chưa có chỉ tiêu</span>
                        <?php elseif ($remaining > 0): ?>
                            <span class="badge badge-warning">Còn thiếu <?= $remaining ?></span>
                        <?php elseif ($remaining === 0): ?>
                            <span class="badge badge-success">Đủ chỉ tiêu</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Vượt <?= -$remaining ?></span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-info"><?= empty($scores) ? 'Chưa có điểm chuẩn' : (($cutoffStatus[$schoolCount['MaTruong']]??'')==='ChinhThuc'?'Chính thức':'Tạm thời') ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><span class="ui-icon icon-award" aria-hidden="true"></span> Danh Sách Kết Quả Xét Tuyển Toàn Tỉnh</h3>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th>SBD</th>
                    <th>Họ và Tên</th>
                    <th>Trường THCS</th>
                    <th>Điểm Xét Tuyển</th>
                    <th>Trường Trúng Tuyển</th>
                    <th>Kết Quả Xét Tuyển</th>
                    <th>Phê Duyệt / Công Bố</th>
                    <th>Xác Nhận Nhập Học</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td><code><?= htmlspecialchars($r['SoBaoDanh']) ?></code></td>
                    <td><strong><?= htmlspecialchars($r['HoTen']) ?></strong></td>
                    <td><?= htmlspecialchars($r['TruongTHCS'] ?? '') ?></td>
                    <td><strong style="color: var(--primary); font-size: 16px;"><?= htmlspecialchars($r['DiemXetTuyen']) ?></strong></td>
                    <td><?= htmlspecialchars($r['TruongTrungTuyen'] ?? '—') ?></td>
                    <td>
                        <span class="badge <?= str_starts_with($r['KetQua'], 'TrungTuyen') ? 'badge-success' : 'badge-danger' ?>">
                            <?= htmlspecialchars($r['KetQua']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= $r['TrangThaiCongBo'] === 'DaCongBo' ? 'badge-success' : 'badge-warning' ?>">
                            <?= htmlspecialchars($r['TrangThaiDuyet'].' / '.$r['TrangThaiCongBo']) ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge <?= ($r['TrangThaiXacNhan'] ?? '') === 'DaNhapHoc' ? 'badge-primary' : 'badge-outline' ?>">
                            <?= htmlspecialchars($r['TrangThaiXacNhan'] ?? 'Chưa xác nhận') ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<p>Tổng <?= (int)$resultTotal ?> kết quả — Trang <?= (int)$resultPage ?>/<?= (int)$resultPages ?></p>
<?php foreach ([-1=>'Trang trước',1=>'Trang sau'] as $step=>$label): $page=$resultPage+$step;if($page<1||$page>$resultPages)continue; ?>
<a class="btn btn-outline btn-sm" href="index.php?<?= htmlspecialchars(http_build_query(['controller'=>'sogddt','action'=>'admission','result_page'=>$page,'school_id'=>$schoolId,'wish_order'=>$wishOrder])) ?>"><?= $label ?></a>
<?php endforeach; ?>
