<?php
// Chạy từ thư mục tuyenSinh10System: php tests/school_wishes.php
require_once("Model/mNguyenVong.php");
class WishStatement extends PDOStatement {
    public static array $params = [];
    public function execute(?array $params = null): bool {
        self::$params = $params;
        return true;
    }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array {
        return [];
    }
}
class WishDatabase extends PDO {
    public string $sql = '';
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false {
        $this->sql = $query;
        return new WishStatement();
    }
}
$db = new WishDatabase();
$connection = new ReflectionProperty(Connect::class, 'con');
$connection->setValue(null, $db);
$p = new MNguyenVong();
$p->getBySchool('THPT-01');
if (WishStatement::$params !== ['school' => 'THPT-01'] || str_contains($db->sql, 'KetQuaXetTuyen')) {
    throw new RuntimeException('Danh sách đăng ký phải xem được khi chưa có kết quả xét tuyển');
}
$p->getBySchool('THPT-02', '2');
if (WishStatement::$params !== ['school' => 'THPT-02', 'nv' => '2'] || !str_contains($db->sql, 'nv.ThuTuNguyenVong = :nv')) {
    throw new RuntimeException('Bộ lọc trường và thứ tự nguyện vọng không chính xác');
}
$schools = [];
$schoolId = '';
$wishOrder = '';
$selectedSchool = null;
$schoolWishes = [];
$admissionCounts = [];
$cutoffs = [];
$results = [];
ob_start();
require("View/sogddt/admission.php");
$html = ob_get_clean();
if (!str_contains($html, 'name="school_id"') || !str_contains($html, 'name="wish_order"') || !str_contains($html, 'colspan="9"')) {
    throw new RuntimeException('Thiếu bộ lọc hoặc thông báo danh sách rỗng');
}
echo "PASS: bộ lọc trường/NV, xem đăng ký trước xét tuyển, giao diện danh sách rỗng.\n";
$admissionCounts = [
    ['MaTruong'=>'THPT-01','TenDonVi'=>'Trường đủ','DaTrungTuyen'=>24,'ChiTieu'=>24],
    ['MaTruong'=>'THPT-06','TenDonVi'=>'Trường thiếu','DaTrungTuyen'=>39,'ChiTieu'=>80],
    ['MaTruong'=>'THPT-07','TenDonVi'=>'Trường chưa có chỉ tiêu','DaTrungTuyen'=>0,'ChiTieu'=>null]
];
ob_start();
require("View/sogddt/admission.php");
$html = ob_get_clean();
foreach (['24 / 24', '39 / 80', 'Còn thiếu 41', 'Đủ chỉ tiêu', 'Chưa có chỉ tiêu'] as $label) {
    if (!str_contains($html, $label)) throw new RuntimeException('Thiếu hiển thị: ' . $label);
}
echo "PASS: số trúng tuyển/chỉ tiêu và trạng thái đủ, thiếu, chưa có chỉ tiêu.\n";
