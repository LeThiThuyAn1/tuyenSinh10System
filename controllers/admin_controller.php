<?php
/**
 * CONTROLLER: PHÂN HỆ QUẢN TRỊ VIÊN (AdminController)
 */
require_once('models/tai_khoan.php');
require_once('models/don_vi.php');
require_once('models/chi_tieu.php');
require_once('models/can_bo.php');
require_once('models/thi_sinh.php');
require_once('models/nhat_ky.php');

class AdminController extends BaseController {
    public function __construct() {
        $this->folder = 'admin';
    }

    public function index() {
        $user = $this->requireAuth(['Admin']);
        $users = TaiKhoan::all();
        $schools = DonVi::all();
        $candidates = ThiSinh::all();
        $logs = NhatKy::all();

        $this->render('index', [
            'title' => 'Quản Trị Hệ Thống - Tổng Quan',
            'userCount' => count($users),
            'schoolCount' => count($schools),
            'candidateCount' => count($candidates),
            'recentLogs' => array_slice($logs, 0, 5)
        ]);
    }

    public function users() {
        $this->requireAuth(['Admin']);
        $staffList = CanBo::getAllStaff();
        $units = DonVi::all();
        $roleOptions = CanBo::getRoleOptions();

        $importResult = $_SESSION['import_staff_result'] ?? null;
        if (isset($_SESSION['import_staff_result'])) {
            unset($_SESSION['import_staff_result']);
        }

        $relatedDeletePrompt = $_SESSION['related_delete_staff'] ?? null;
        if (isset($_SESSION['related_delete_staff'])) {
            unset($_SESSION['related_delete_staff']);
        }

        $this->render('users', [
            'title' => 'Quản Lý Nhân Sự & Phân Quyền',
            'staffList' => $staffList,
            'units' => $units,
            'roleOptions' => $roleOptions,
            'importResult' => $importResult,
            'relatedDeletePrompt' => $relatedDeletePrompt
        ]);
    }

    public function createUser() {
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'MaDonVi' => trim($_POST['unit_id'] ?? ''),
                'ChucVuCongTac' => trim($_POST['position'] ?? ''),
                'MonGiangDay' => trim($_POST['subject'] ?? ''),
                'VaiTro' => trim($_POST['role'] ?? ''),
                'QuyenTruyCap' => trim($_POST['permissions'] ?? 'ALL'),
                'TenDangNhap' => trim($_POST['username'] ?? ''),
                'MatKhau' => trim($_POST['password'] ?? '123'),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? '')
            ];

            $res = CanBo::createStaffWithAccount($data);
            if ($res['success']) {
                NhatKy::log('ThemNhanSu', $user['MaTaiKhoan'], 'CanBo', $res['MaCanBo'], null, $data['HoTen'] . ' (' . $data['VaiTro'] . ')', 'Thêm mới nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function editUser() {
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maCanBo = trim($_POST['staff_id'] ?? '');
            $data = [
                'HoTen' => trim($_POST['fullname'] ?? ''),
                'MaDonVi' => trim($_POST['unit_id'] ?? ''),
                'ChucVuCongTac' => trim($_POST['position'] ?? ''),
                'MonGiangDay' => trim($_POST['subject'] ?? ''),
                'VaiTro' => trim($_POST['role'] ?? ''),
                'QuyenTruyCap' => trim($_POST['permissions'] ?? 'ALL'),
                'Email' => trim($_POST['email'] ?? ''),
                'Sdt' => trim($_POST['phone'] ?? ''),
                'TrangThai' => trim($_POST['status'] ?? 'SanSang')
            ];

            $res = CanBo::updateStaffWithAccount($maCanBo, $data);
            if ($res['success']) {
                NhatKy::log('CapNhatNhanSu', $user['MaTaiKhoan'], 'CanBo', $maCanBo, null, $data['HoTen'] . ' (' . $data['VaiTro'] . ')', 'Cập nhật thông tin nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function deleteUser() {
        $user = $this->requireAuth(['Admin']);
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id !== '') {
            $res = CanBo::deleteStaff($id);
            if ($res['success']) {
                NhatKy::log('XoaNhanSu', $user['MaTaiKhoan'], 'CanBo', $id, null, 'DaXoa', 'Xóa nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                if (!empty($res['hasRelated'])) {
                    $_SESSION['related_delete_staff'] = [
                        'id' => $id,
                        'message' => $res['message']
                    ];
                }
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function disableUser() {
        $user = $this->requireAuth(['Admin']);
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id !== '') {
            $res = CanBo::setStaffStatus($id, false);
            if ($res['success']) {
                NhatKy::log('VoHieuHoaNhanSu', $user['MaTaiKhoan'], 'CanBo', $id, 'SanSang', 'KhongHoatDong', 'Vô hiệu hóa nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function enableUser() {
        $user = $this->requireAuth(['Admin']);
        $id = trim($_GET['id'] ?? $_POST['id'] ?? '');
        if ($id !== '') {
            $res = CanBo::setStaffStatus($id, true);
            if ($res['success']) {
                NhatKy::log('KichHoatNhanSu', $user['MaTaiKhoan'], 'CanBo', $id, 'KhongHoatDong', 'SanSang', 'Kích hoạt lại nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function assignRole() {
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $maCanBo = trim($_POST['staff_id'] ?? '');
            $vaiTro = trim($_POST['role'] ?? '');
            $quyen = trim($_POST['permissions'] ?? 'ALL');

            $res = CanBo::assignRole($maCanBo, $vaiTro, $quyen);
            if ($res['success']) {
                NhatKy::log('PhanQuyenNhanSu', $user['MaTaiKhoan'], 'CanBo', $maCanBo, null, $vaiTro . ' / ' . $quyen, 'Phân quyền nhân sự');
                $this->setFlash('success', $res['message']);
            } else {
                $this->setFlash('danger', $res['message']);
            }
        }
        $this->redirect('admin', 'users');
    }

    public function downloadUserTemplate() {
        $this->requireAuth(['Admin']);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mau_nhap_nhan_su.csv"');
        echo "\xEF\xBB\xBF";
        echo "HoTen,MaDonVi,ChucVuCongTac,MonGiangDay,VaiTro,TenDangNhap,Email,Sdt\n";
        echo "Nguyễn Thị Lan,THPT-01,Thư ký hội đồng,Toán,ThuKyCoiThi,lan_nguyen_ct,lan.nt@hcm.edu.vn,0912345001\n";
        echo "Trần Văn Bình,SO-TPHCM,Chuyên viên khảo thí,Ngữ Văn,ThuKyPhucKhao,binh_tran_pk,binh.tv@hcm.edu.vn,0912345002\n";
        exit;
    }

    public function importUsers() {
        $user = $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['staff_file']['tmp_name'])) {
            $this->setFlash('danger', 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) theo mẫu quy định.');
            $this->redirect('admin', 'users');
        }

        $fileName = $_FILES['staff_file']['name'] ?? '';
        $tmpPath = $_FILES['staff_file']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            $this->setFlash('danger', 'Định dạng file không hợp lệ. Hệ thống chỉ hỗ trợ file .xlsx hoặc .csv theo mẫu quy định.');
            $this->redirect('admin', 'users');
        }

        $rows = [];
        if ($ext === 'csv') {
            $rows = $this->parseCsvFile($tmpPath);
        } else {
            $rows = $this->parseXlsxFile($tmpPath);
            if ($rows === null) {
                $this->setFlash('danger', 'Không thể đọc file .xlsx (vui lòng kiểm tra cấu trúc file hoặc lưu dưới dạng CSV UTF-8).');
                $this->redirect('admin', 'users');
            }
        }

        if (count($rows) <= 1) {
            $this->setFlash('danger', 'File không có dữ liệu nhân sự để nhập.');
            $this->redirect('admin', 'users');
        }

        $successCount = 0;
        $errorRows = [];

        // Bỏ qua dòng tiêu đề (index 0)
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            if (empty(array_filter($r, fn($v) => trim((string)$v) !== ''))) {
                continue;
            }

            $data = [
                'HoTen' => trim((string)($r[0] ?? '')),
                'MaDonVi' => trim((string)($r[1] ?? '')),
                'ChucVuCongTac' => trim((string)($r[2] ?? '')),
                'MonGiangDay' => trim((string)($r[3] ?? '')),
                'VaiTro' => trim((string)($r[4] ?? '')),
                'TenDangNhap' => trim((string)($r[5] ?? '')),
                'Email' => trim((string)($r[6] ?? '')),
                'Sdt' => trim((string)($r[7] ?? '')),
                'MatKhau' => '123',
                'QuyenTruyCap' => 'ALL'
            ];

            $res = CanBo::createStaffWithAccount($data);
            if ($res['success']) {
                $successCount++;
            } else {
                $errorRows[] = [
                    'line' => $i + 1,
                    'fullname' => $data['HoTen'],
                    'username' => $data['TenDangNhap'],
                    'reason' => $res['message']
                ];
            }
        }

        if ($successCount > 0) {
            NhatKy::log('NhapDanhSachNhanSu', $user['MaTaiKhoan'], 'CanBo', 'BATCH', null, "Them thanh cong $successCount nhan su", 'Nhập danh sách nhân sự hàng loạt');
        }

        $_SESSION['import_staff_result'] = [
            'successCount' => $successCount,
            'errorRows' => $errorRows
        ];

        if ($successCount > 0 && empty($errorRows)) {
            $this->setFlash('success', "Đã nhập thành công $successCount nhân sự vào hệ thống.");
        } elseif ($successCount > 0) {
            $this->setFlash('warning', "Đã thêm thành công $successCount nhân sự. Có " . count($errorRows) . " dòng dữ liệu lỗi cần chỉnh sửa.");
        } else {
            $this->setFlash('danger', "Không có nhân sự nào được thêm. Tất cả " . count($errorRows) . " dòng đều có lỗi dữ liệu.");
        }

        $this->redirect('admin', 'users');
    }

    private function parseCsvFile($path) {
        $content = file_get_contents($path);
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split("/\r\n|\n|\r/", $content);
        $firstLine = $lines[0] ?? '';
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') continue;
            $rows[] = str_getcsv($line, $delimiter);
        }
        return $rows;
    }

    private function parseXlsxFile($path) {
        if (!class_exists('ZipArchive')) return null;
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) return null;

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string)$r->t;
                        }
                        $sharedStrings[] = $txt;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) return null;

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) return null;

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $colLetters = preg_replace('/[0-9]/', '', $ref);
                $colIndex = 0;
                for ($k = 0; $k < strlen($colLetters); $k++) {
                    $colIndex = $colIndex * 26 + (ord($colLetters[$k]) - ord('A') + 1);
                }
                $colIndex = max(0, $colIndex - 1);

                $type = (string)$c['t'];
                $val = isset($c->v) ? (string)$c->v : '';
                if ($type === 's' && isset($sharedStrings[intval($val)])) {
                    $val = $sharedStrings[intval($val)];
                } elseif ($type === 'inlineStr' && isset($c->is->t)) {
                    $val = (string)$c->is->t;
                }
                while (count($rowData) < $colIndex) {
                    $rowData[] = '';
                }
                $rowData[$colIndex] = $val;
            }
            $rows[] = $rowData;
        }
        return $rows;
    }

    public function schools() {
        $this->requireAuth(['Admin']);
        $schools = DonVi::all();
        $this->render('schools', [
            'title' => 'Quản Lý Trường Học & Đơn Vị',
            'schools' => $schools
        ]);
    }

    public function createSchool() {
        $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaDonVi' => trim($_POST['school_id'] ?? ''),
                'TenDonVi' => trim($_POST['school_name'] ?? ''),
                'LoaiDonVi' => trim($_POST['school_type'] ?? 'THPT'),
                'DiaChi' => trim($_POST['address'] ?? ''),
                'KhuVuc' => trim($_POST['region'] ?? 'KhuVuc_1'),
                'SDT' => trim($_POST['phone'] ?? ''),
                'Email' => trim($_POST['email'] ?? ''),
                'TongChiTieu' => intval($_POST['quota'] ?? 0)
            ];

            if (DonVi::create($data)) {
                $this->setFlash('success', 'Thêm trường học thành công.');
            } else {
                $this->setFlash('danger', 'Mã trường đã tồn tại hoặc lỗi tạo trường.');
            }
        }
        $this->redirect('admin', 'schools');
    }

    public function deleteSchool() {
        $this->requireAuth(['Admin']);
        $id = $_GET['id'] ?? '';
        if ($id) {
            DonVi::delete($id);
            $this->setFlash('success', 'Đã xóa trường học.');
        }
        $this->redirect('admin', 'schools');
    }

    public function quotas() {
        $this->requireAuth(['Admin']);
        $quotas = ChiTieu::all();
        $thptSchools = DonVi::getByLoai('THPT');
        $this->render('quotas', [
            'title' => 'Quản Lý Chỉ Tiêu Tuyển Sinh',
            'quotas' => $quotas,
            'thptSchools' => $thptSchools
        ]);
    }

    public function createQuota() {
        $this->requireAuth(['Admin']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $data = [
                'MaChiTieu' => 'CT-' . strtoupper(substr(uniqid(), -5)),
                'MaTruong' => trim($_POST['school_id'] ?? ''),
                'NamHoc' => intval($_POST['year'] ?? 2026),
                'TongChiTieu' => intval($_POST['total_quota'] ?? 0),
                'LoaiDien' => trim($_POST['quota_type'] ?? 'Thuong'),
                'SoLuong' => intval($_POST['quantity'] ?? 0)
            ];

            if (ChiTieu::create($data)) {
                $this->setFlash('success', 'Thêm chỉ tiêu tuyển sinh thành công.');
            } else {
                $this->setFlash('danger', 'Lỗi lưu chỉ tiêu.');
            }
        }
        $this->redirect('admin', 'quotas');
    }

    public function logs() {
        $this->requireAuth(['Admin']);
        $logs = NhatKy::all();
        $this->render('logs', [
            'title' => 'Nhật Ký Hệ Thống (Audit Logs)',
            'logs' => $logs
        ]);
    }
}
