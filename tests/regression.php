<?php
/** Chạy: php tests/regression.php — không cần MySQL, không ghi dữ liệu. */
require_once("Model/mTaiKhoan.php");

class LoginStatement extends PDOStatement {
    public static array $user;
    public function execute(?array $params = null): bool {
        if (isset($params['newHash'])) {
            self::$user['MatKhauBam'] = $params['newHash'];
        }
        return true;
    }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed {
        return self::$user;
    }
}
class LoginDatabase extends PDO {
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false {
        return new LoginStatement();
    }
}
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
$connection = new ReflectionProperty(Connect::class, 'con');
$connection->setValue(null, new LoginDatabase());
LoginStatement::$user = ['MaTaiKhoan' => 'TEST', 'MatKhauBam' => password_hash('changed-password', PASSWORD_BCRYPT)];
$model = new MTaiKhoan();
check($model->authenticate('test', '123') === null, '123 phải bị từ chối khi tài khoản đã đổi mật khẩu');
check($model->authenticate('test', 'wrong') === null, 'Mật khẩu sai phải bị từ chối');
check($model->authenticate('test', 'changed-password') !== null, 'Mật khẩu đúng phải đăng nhập được');
LoginStatement::$user['MatKhauBam'] = password_hash('123', PASSWORD_BCRYPT);
check($model->authenticate('demo', '123') !== null, 'Tài khoản mẫu vẫn dùng được 123');
$oldDemoHash = '$2y$10$w8T9H6V2T5p/7Pq8Qz9jOeh5E6MvYq3wZt0mK5l8y4G1b3a2s5d6e';
$demoAccounts = [
    'TK-ADMIN' => 'admin_system', 'TK-SOGDDT' => 'canbo_sogddt',
    'TK-THCS01' => 'thcs_votruongtoan', 'TK-THPT01' => 'thpt_lehongphong',
    'TK-COITHI' => 'thuky_coithi', 'TK-CHAMTHI' => 'thuky_chamthi',
    'TK-PHUCKHAO' => 'thuky_phuckhao', 'TK-STUDENT01' => '100101'
];
foreach ($demoAccounts as $id => $username) {
    LoginStatement::$user = ['MaTaiKhoan' => $id, 'MatKhauBam' => $oldDemoHash];
    check($model->authenticate($username, 'wrong') === null, 'Không sửa hash khi nhập sai mật khẩu');
    check(LoginStatement::$user['MatKhauBam'] === $oldDemoHash, 'Hash phải giữ nguyên khi nhập sai');
    check($model->authenticate($username, '123') !== null, "Đăng nhập nhanh dữ liệu cũ: $username");
    check(password_verify('123', LoginStatement::$user['MatKhauBam']), 'Hash mẫu cũ phải được sửa');
    LoginStatement::$user['MatKhauBam'] = password_hash('changed-password', PASSWORD_BCRYPT);
    check($model->authenticate($username, '123') === null, 'Không ghi đè mật khẩu mẫu đã đổi');
}
LoginStatement::$user = ['MaTaiKhoan' => 'CUSTOM', 'MatKhauBam' => $oldDemoHash];
check($model->authenticate('custom', '123') === null, 'Không áp dụng sửa hash cho tài khoản ngoài danh sách mẫu');
(new Connect())->disconnect();

require_once("Controller/cBase.php");
foreach (glob('Controller/*.php') as $file) require_once($file);
foreach (glob('Model/m*.php') as $file) {
    require_once($file);
    check(class_exists('M' . substr(basename($file, '.php'), 1)), 'Tên lớp Model phải khớp tên file');
}
// Nạp bảng route trong hàm riêng để tránh dispatch và exit của controller.
function readRoutes() {
    $source = file_get_contents('index.php');
    $start = strpos($source, '$controllers =');
    $end = strpos($source, '// Kiểm tra');
    eval(substr($source, $start, $end - $start));
    return $controllers;
}
$classes = ['excel'=>'CExcel', 'candidateimport'=>'CCandidateImport', 'pages'=>'CPages', 'auth'=>'CAuth', 'admin'=>'CAdmin', 'sogddt'=>'CSoGddt', 'thcs'=>'CThcs', 'thpt'=>'CThpt', 'coithi'=>'CCoiThi', 'chamthi'=>'CChamThi', 'phuckhao'=>'CPhucKhao', 'thisinh'=>'CThiSinh'];
foreach (readRoutes() as $route => $actions) {
    foreach ($actions as $action) {
        check(method_exists($classes[$route], $action), "Thiếu action $route/$action");
        check((new ReflectionMethod($classes[$route], $action))->isPublic(), "Action $route/$action phải public");
    }
}
echo "PASS: xác thực mật khẩu, tên lớp Model và các action đã đăng ký.\n";
