<?php
/**
 * CONTROLLER: PHÂN HỆ SỞ GIÁO DỤC VÀ ĐÀO TẠO (SoGddtController)
 */
require_once("Model/mDonVi.php");
require_once("Model/mNguyenVong.php");
require_once("Model/mCoiThi.php");
require_once("Model/mChamThi.php");
require_once("Model/mCanBo.php");
require_once("Model/mBaiThi.php");
require_once("Model/mXetTuyen.php");
require_once("Model/mChiTieu.php");
require_once("Model/mThiSinh.php");
require_once("Model/mNhatKy.php");
require_once("Model/mNhapExcel.php");
require_once("Model/mThoiHan.php");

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

        $pChamThi=new MChamThi(); $pBaiThi=new MBaiThi(); $pCanBo=new MCanBo();
        $this->render('councils', [
            'gradingAssignments'=>$pChamThi->all(), 'gradingBags'=>$pBaiThi->getAllBags(),
            'gradingOfficers'=>$pCanBo->all(), 'councilMembers'=>$pCoiThi->councilMembers(),
            'title' => 'Thành Lập Điểm Thi & Hội Đồng Thi',
            'sites' => $sites,
            'councils' => $councils,
            'rooms' => $rooms
        ]);
    }

    private function createExamData($kind) {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MNhapExcel();$format=$p->formats()[$kind];$data=[];
        foreach($format['headers']as$field) {$data[$field]=trim($_POST[$field]??'');if(str_starts_with($field,'ThoiGian') && str_contains($data[$field],'T')) {$data[$field]=str_replace('T',' ',$data[$field]);if(strlen($data[$field])===16)$data[$field].=':00';}}
        try {$p->save($kind,$data,$user['MaTaiKhoan']);$this->setFlash('success','Đã thêm '.$format['title'].'.');}
        catch(Exception $e){$this->setFlash('danger',$e instanceof PDOException?'Mã bị trùng hoặc dữ liệu không lưu được.':$e->getMessage());}
        $this->redirect('sogddt','councils');
    }
    // Giao diện riêng để xem và cập nhật thời hạn tuyển sinh.
    public function periods() {
        $this->requireAuth(['SoGDDT', 'Admin']);
        $pThoiHan = new MThoiHan();
        $this->render('periods', [
            'title' => 'Thiết lập thời hạn tuyển sinh',
            'cycles' => $pThoiHan->getCycles(),
            'periods' => $pThoiHan->all()
        ]);
    }

    public function updatePeriod() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MThoiHan();$ok=$p->update($_POST['period_id']??'',$_POST['start']??'',$_POST['end']??'',$_POST['status']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã lưu thời hạn.':'Ngày bắt đầu/kết thúc hoặc trạng thái không hợp lệ.');$this->redirect('sogddt','periods');
    }

    public function createSite() {$this->createExamData('sites');}
    public function createCouncil() {$this->createExamData('councils');}
    public function createRoom() {$this->createExamData('rooms');}

    public function finalizeCouncil() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MCoiThi();$ok=$p->finalizeCouncil($_POST['council_id']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã xác nhận thành lập hội đồng.':'Hội đồng phải có đủ Chủ tịch, Phó chủ tịch, Thư ký và thời gian hợp lệ.');$this->redirect('sogddt','councils');
    }

    public function assignGrading() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MChamThi();
        $ok=$p->assign($_POST['bag_id']??'',$_POST['officer_id']??'',$_POST['round']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã phân công chấm thi.':'Kiểm tra cán bộ, bì bài, vòng chấm và phân công trùng.');$this->redirect('sogddt','councils');
    }
    public function cancelGrading() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MChamThi();$ok=$p->cancel($_POST['id']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã hủy phân công.':'Không hủy được phân công.');$this->redirect('sogddt','councils');
    }
    public function addCouncilMember() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MCoiThi();
        $ok=$p->addCouncilMember($_POST['council_id']??'',$_POST['officer_id']??'',$_POST['member_role']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã thêm thành viên.':'Không thêm được: kiểm tra thành viên trùng hoặc lịch hội đồng trùng.');$this->redirect('sogddt','councils');
    }
    public function removeCouncilMember() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MCoiThi();$ok=$p->removeCouncilMember($_POST['id']??'',$user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã thu hồi thành viên.':'Không thu hồi được thành viên.');$this->redirect('sogddt','councils');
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
        $resultTotal=$pXetTuyen->countResults();$resultPages=max(1,(int)ceil($resultTotal/20));
        $resultPage=max(1,min((int)($_GET['result_page']??1),$resultPages));
        $results = $pXetTuyen->getAllResults(['Page'=>$resultPage]);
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
            'resultTotal'=>$resultTotal,'resultPage'=>$resultPage,'resultPages'=>$resultPages,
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
        $res = $pXetTuyen->runAutomatedAdmission($user['MaTaiKhoan']);
        if ($res['success']) {
            $this->setFlash('success', 'Thuật toán xét tuyển đã chạy thành công! Tổng số thí sinh trúng tuyển: ' . $res['totalAdmitted']);
        } else {
            $this->setFlash('danger', $res['message']);
        }
        $this->redirect('sogddt', 'admission');
    }

    public function approveAdmission() {
        $user=$this->requireAuth(['SoGDDT','Admin']);$p=new MXetTuyen();$ok=$p->approveResults($user['MaTaiKhoan']);
        $this->setFlash($ok?'success':'danger',$ok?'Đã duyệt kết quả. Có thể công bố.':'Chưa có kết quả để duyệt.');$this->redirect('sogddt','admission');
    }

    public function publish() {
        $pXetTuyen = new MXetTuyen();
        $pNhatKy = new MNhatKy();
        $user = $this->requireAuth(['SoGDDT', 'Admin']);
        if ($pXetTuyen->publishResults($user['MaTaiKhoan'])) {
            $this->setFlash('success', 'Đã công bố điểm chuẩn và danh sách trúng tuyển đến tất cả thí sinh!');
        } else {
            $this->setFlash('danger', 'Không công bố được: cần duyệt toàn bộ kết quả trước.');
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
