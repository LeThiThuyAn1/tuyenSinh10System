<?php
/**
 * CONTROLLER: PHÂN HỆ SỞ GIÁO DỤC VÀ ĐÀO TẠO (SoGddtController)
 */
require_once("Model/mDonVi.php");
require_once("Model/mNguyenVong.php");
require_once("Model/mCoiThi.php");
require_once("Model/mBaiThi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mChiTieu.php");
require_once("Model/mThiSinh.php");
require_once("Model/mNhatKy.php");

class CSoGddt extends CBase {
    public function __construct() {
        $this->folder = 'sogddt';
    }

    public function index() {
        $pCoiThi = new MCoiThi();
        $pThiSinh = new MThiSinh();
        $pXetTuyen = new MXetTuyen();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $sites = $pCoiThi->getAllSites();
        $councils = $pCoiThi->getAllCouncils();
        $candidates = $pThiSinh->all();
        $results = $pXetTuyen->getAllResults();

        $this->render('index', [
            'title' => 'Sở GD&ĐT - Tổng Quan Quản Lý Tuyển Sinh 10',
            'siteCount' => count($sites),
            'councilCount' => count($councils),
            'candidateCount' => count($candidates),
            'admittedCount' => count(array_filter($results, fn($r) => str_starts_with($r['KetQua'], 'TrungTuyen')))
        ]);
    }

    public function councils() {
        $pCoiThi = new MCoiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);
        $sites = $pCoiThi->getAllSites();
        $councils = $pCoiThi->getAllCouncils();
        $rooms = $pCoiThi->getAllRooms();

        $this->render('councils', [
            'title' => 'Thành Lập Điểm Thi & Hội Đồng Thi',
            'sites' => $sites,
            'councils' => $councils,
            'rooms' => $rooms
        ]);
    }

    public function phach() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);
        $sites = $pBaiThi->getExamSitesForPhach();
        $selectedSite = trim($_GET['diem_thi'] ?? '');
        $selectedSubject = trim($_GET['mon_thi'] ?? '');

        $subjects = [];
        $siteInfo = null;
        if ($selectedSite !== '') {
            foreach ($sites as $st) {
                if ($st['MaDiemThi'] === $selectedSite) {
                    $siteInfo = $st;
                    break;
                }
            }
            if ($siteInfo) {
                $subjects = $pBaiThi->getSubjectsBySiteForPhach($selectedSite);
            }
        }

        $lastPhachResult = $_SESSION['last_phach_codes'] ?? null;
        if (isset($_SESSION['last_phach_codes'])) {
            unset($_SESSION['last_phach_codes']);
        }

        $this->render('phach', [
            'title' => 'Quản Lý Phách Bài Thi',
            'sites' => $sites,
            'selectedSite' => $selectedSite,
            'siteInfo' => $siteInfo,
            'subjects' => $subjects,
            'selectedSubject' => $selectedSubject,
            'lastPhachResult' => $lastPhachResult
        ]);
    }

    public function assignPhach() {
        $pBaiThi = new MBaiThi();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $diemThi = trim($_POST['diem_thi'] ?? '');
            $monThi = trim($_POST['mon_thi'] ?? '');

            $res = $pBaiThi->assignPhachForSubject($diemThi, $monThi, $user['MaTaiKhoan']);
            if ($res['success']) {
                $_SESSION['last_phach_codes'] = [
                    'diem_thi' => $diemThi,
                    'mon_thi' => $monThi,
                    'codes' => $res['codes']
                ];
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
            header('Location: index.php?controller=sogddt&action=phach&diem_thi=' . urlencode($diemThi) . '&mon_thi=' . urlencode($monThi));
            exit;
        }
        $this->redirect('sogddt', 'phach');
    }

    public function printPhach() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);
        $diemThi = trim($_GET['diem_thi'] ?? '');
        $monThi = trim($_GET['mon_thi'] ?? '');

        if ($diemThi === '' || $monThi === '') {
            $this->setFlash('danger', 'Vui lòng chọn điểm thi và môn thi đã cấp phách để in danh sách.');
            $this->redirect('sogddt', 'phach');
        }

        $sites = $pBaiThi->getExamSitesForPhach();
        $siteInfo = null;
        foreach ($sites as $st) {
            if ($st['MaDiemThi'] === $diemThi) {
                $siteInfo = $st;
                break;
            }
        }

        $handoverList = $pBaiThi->getPhachHandoverList($diemThi, $monThi);
        if (empty($handoverList)) {
            $this->setFlash('danger', 'Môn thi này chưa có bài thi nào được cấp mã phách tại điểm thi đã chọn.');
            header('Location: index.php?controller=sogddt&action=phach&diem_thi=' . urlencode($diemThi));
            exit;
        }

        $this->render('print_phach', [
            'title' => 'In Phiếu Bàn Giao Bài Thi (Danh Sách Phách)',
            'siteInfo' => $siteInfo,
            'monThi' => $monThi,
            'tenMonThi' => $handoverList[0]['TenMonThi'],
            'handoverList' => $handoverList
        ]);
    }

    public function admission() {
        $pXetTuyen = new MXetTuyen();
        $pChiTieu = new MChiTieu();
        $this->requireAuth(['SoGDDT', 'Admin']);
        $results = $pXetTuyen->getAllResults();
        $cutoffs = $pChiTieu->getAllDiemChuan();
        $pDonVi = new MDonVi();
        $pNguyenVong = new MNguyenVong();
        $schools = $pDonVi->getByLoai('THPT');
        $schoolId = $_GET['school_id'] ?? '';
        $wishOrder = $_GET['wish_order'] ?? '';
        if (!is_string($schoolId)) {
            $schoolId = '';
        }
        if (!in_array($wishOrder, ['', '1', '2', '3'], true)) {
            $wishOrder = '';
        }
        $selectedSchool = null;
        if ($schoolId === '' && !empty($schools)) {
            $schoolId = $schools[0]['MaDonVi'];
        }
        foreach ($schools as $school) {
            if ($school['MaDonVi'] === $schoolId) {
                $selectedSchool = $school;
                break;
            }
        }
        $schoolWishes = [];
        if ($selectedSchool) {
            $schoolWishes = $pNguyenVong->getBySchool($schoolId, $wishOrder);
        }

        $this->render('admission', [
            'title' => 'Xét Tuyển Tự Động & Điểm Chuẩn Tuyển Sinh',
            'results' => $results,
            'cutoffs' => $cutoffs,
            'admissionCounts' => $pChiTieu->getAdmissionCounts(),
            'schools' => $schools,
            'schoolId' => $schoolId,
            'wishOrder' => $wishOrder,
            'selectedSchool' => $selectedSchool,
            'schoolWishes' => $schoolWishes
        ]);
    }

    public function runAdmission() {
        $pXetTuyen = new MXetTuyen();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        $res = $pXetTuyen->runAutomatedAdmission();
        if ($res['success']) {
            $pNhatKy->log('ChayXetTuyenTuDong', $user['MaTaiKhoan'], 'XetTuyen', 'DOT-01', null, 'Tong thi sinh trung tuyen: ' . $res['totalAdmitted'], 'Thuật toán xét tuyển 3 TH');
            $this->setFlash('success', 'Thuật toán xét tuyển đã chạy thành công! Tổng số thí sinh trúng tuyển: ' . $res['totalAdmitted']);
        } else {
            $this->setFlash('danger', $res['message']);
        }
        $this->redirect('sogddt', 'admission');
    }

    public function publish() {
        $pXetTuyen = new MXetTuyen();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        if ($pXetTuyen->publishResults()) {
            $pNhatKy->log('CongBoKetQua', $user['MaTaiKhoan'], 'KetQuaXetTuyen', 'ALL', 'ChuaCongBo', 'DaCongBo', 'Công bố kết quả toàn tỉnh');
            $this->setFlash('success', 'Đã công bố điểm chuẩn và danh sách trúng tuyển đến tất cả thí sinh!');
        } else {
            $this->setFlash('danger', 'Lỗi công bố kết quả.');
        }
        $this->redirect('sogddt', 'admission');
    }

    public function statistics() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);

        $filters = [
            'school'    => trim($_GET['school'] ?? ''),
            'subject'   => trim($_GET['subject'] ?? ''),
            'region'    => trim($_GET['region'] ?? ''),
            'year'      => trim($_GET['year'] ?? ''),
            'min_score' => trim($_GET['min_score'] ?? ''),
            'max_score' => trim($_GET['max_score'] ?? '')
        ];

        $filterOptions = $pBaiThi->getScoreReportFilterOptions();
        if ($filterOptions === null) {
            $report = ['error' => true, 'message' => 'Lỗi truy xuất dữ liệu: Không thể tải danh mục tiêu chí lọc từ cơ sở dữ liệu.'];
            $filterOptions = ['schools' => [], 'subjects' => [], 'regions' => [], 'years' => []];
        } else {
            $report = $pBaiThi->getScoreReportData($filters);
        }

        $this->render('statistics', [
            'title' => 'Xem Báo Cáo Điểm Thi Tuyển Sinh Lớp 10',
            'filterOptions' => $filterOptions,
            'filters' => $filters,
            'report' => $report
        ]);
    }

    public function exportScoreReport() {
        $pBaiThi = new MBaiThi();
        $this->requireAuth(['SoGDDT', 'Admin']);

        $format = strtolower(trim($_GET['format'] ?? 'excel'));
        $filters = [
            'school'    => trim($_GET['school'] ?? ''),
            'subject'   => trim($_GET['subject'] ?? ''),
            'region'    => trim($_GET['region'] ?? ''),
            'year'      => trim($_GET['year'] ?? ''),
            'min_score' => trim($_GET['min_score'] ?? ''),
            'max_score' => trim($_GET['max_score'] ?? '')
        ];

        $report = $pBaiThi->getScoreReportData($filters);
        if (!empty($report['error']) || !empty($report['empty']) || empty($report['rows'])) {
            $this->setFlash('danger', 'Lỗi xuất báo cáo: Không có dữ liệu điểm thi phù hợp hoặc không thể tạo file báo cáo.');
            $qs = http_build_query($filters);
            header('Location: index.php?controller=sogddt&action=statistics' . ($qs ? '&' . $qs : ''));
            exit;
        }

        if ($format === 'excel') {
            $filename = 'bao_cao_diem_thi_' . date('Ymd_His') . '.xls';
            header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Pragma: no-cache');
            header('Expires: 0');

            echo "\xEF\xBB\xBF"; // UTF-8 BOM
            echo '<html><head><meta charset="UTF-8"></head><body>';
            echo '<h2>BÁO CÁO ĐIỂM THI TUYỂN SINH VÀO LỚP 10</h2>';
            echo '<p>Ngày xuất: ' . date('d/m/Y H:i:s') . '</p>';
            echo '<p>Tổng bài thi: ' . $report['summary']['total_papers']
                . ' | Điểm TB: ' . $report['summary']['avg_score']
                . ' | Cao nhất: ' . $report['summary']['max_score']
                . ' | Thấp nhất: ' . $report['summary']['min_score']
                . ' | Tỷ lệ >= 5.0: ' . $report['summary']['above_avg_rate'] . '%</p>';

            echo '<table border="1" cellspacing="0" cellpadding="5">';
            echo '<thead><tr style="background:#e2e8f0;font-weight:bold;">
                    <th>STT</th><th>SBD</th><th>Họ Tên Thí Sinh</th><th>Trường THCS</th><th>Nguyện Vọng 1</th><th>Khu Vực</th><th>Môn Thi</th><th>Điểm V1</th><th>Điểm V2</th><th>Điểm V3</th><th>Điểm Kết Luận</th>
                  </tr></thead><tbody>';
            foreach ($report['rows'] as $i => $r) {
                echo '<tr>';
                echo '<td>' . ($i + 1) . '</td>';
                echo '<td>' . htmlspecialchars($r['SoBaoDanh'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($r['HoTen'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($r['TenTruongTHCS'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($r['TenTruongNV1'] ?? '—') . '</td>';
                echo '<td>' . htmlspecialchars($r['KhuVuc'] ?? '—') . '</td>';
                echo '<td>' . htmlspecialchars($r['TenMonThi'] ?? '') . '</td>';
                echo '<td>' . ($r['DiemVong1'] ?? '') . '</td>';
                echo '<td>' . ($r['DiemVong2'] ?? '') . '</td>';
                echo '<td>' . ($r['DiemVong3'] ?? '') . '</td>';
                echo '<td><strong>' . ($r['DiemSo'] ?? '') . '</strong></td>';
                echo '</tr>';
            }
            echo '</tbody></table></body></html>';
            exit;
        } elseif ($format === 'pdf') {
            $this->render('export_score_pdf', [
                'title' => 'Xuất Báo Cáo Điểm Thi (PDF)',
                'report' => $report,
                'filters' => $filters
            ]);
            return;
        } else {
            $this->setFlash('danger', 'Lỗi xuất báo cáo: Định dạng file xuất không được hỗ trợ.');
            $this->redirect('sogddt', 'statistics');
        }
    }
}
