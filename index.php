
<?php
ini_set('display_errors', getenv('APP_DEBUG')==='1' ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(function ($error) {
    error_log($error->getMessage());
    http_response_code(500);
    echo 'Không xử lý được yêu cầu. Vui lòng thử lại hoặc liên hệ quản trị viên.';
});

require_once("functions.php");
require_once("Model/connect.php");

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'
    ]);
    session_start();
}

foreach ([$_GET, $_POST] as $input) {
    foreach ($input as $value) {
        if (!is_scalar($value) && $value !== null) {
            http_response_code(400);
            echo 'Dữ liệu yêu cầu không hợp lệ.';
            exit;
        }
    }
}

// Xác định controller và action từ URL
if (isset($_GET['controller'])) {
    $controller = $_GET['controller'];

    if (isset($_GET['action'])) {
        $action = $_GET['action'];
    } else {
        $action = 'index';
    }
} else {
    // Mặc định điều hướng theo trạng thái đăng nhập
    if (isset($_SESSION['user'])) {
        $role = $_SESSION['user']['VaiTro'] ?? '';
        $controller = getControllerByRole($role);
        $action = 'index';
    } else {
        $controller = 'auth';
        $action = 'login';
    }
}

// Danh sách chức năng được phép gọi từ URL
$controllers = [
    'excel' => [
        'upload',
        'downloadTemplate'
    ],

    'candidateimport' => [
        'index',
        'upload',
        'downloadTemplate'
    ],

    'pages' => [
        'home',
        'error'
    ],

    'auth' => [
        'login',
        'processLogin',
        'logout',
        'quickLogin',
        'changePassword',
        'updatePassword'
    ],

    'admin' => [
        'index',
        'users',
        'createUser',
        'editUser',
        'deleteUser',
        'disableUser',
        'enableUser',
        'assignRole',
        'resetPassword',
        'setAccountStatus',
        'importUsers',
        'downloadUserTemplate',
        'schools',
        'createSchool',
        'editSchool',
        'deleteSchool',
        'importSchools',
        'downloadSchoolTemplate',
        'quotas',
        'createQuota',
        'updateQuota',
        'logs'
    ],

    'sogddt' => [
        'index',
        'councils',
        'updatePeriod',
        'createSite',
        'createCouncil',
        'createRoom',
        'assignGrading',
        'cancelGrading',
        'addCouncilMember',
        'removeCouncilMember',
        'finalizeCouncil',
        'phach',
        'assignPhach',
        'printPhach',
        'admission',
        'runAdmission',
        'approveAdmission',
        'publish',
        'statistics',
        'exportScoreReport'
    ],

    'thcs' => [
        'index',
        'importCandidates',
        'downloadCandidateTemplate',
        'decideProfileRequest',
        'createCandidate',
        'editCandidate',
        'deleteCandidate'
    ],

    'thpt' => [
        'index',
        'importCandidates',
        'downloadCandidateTemplate',
        'results',
        'supplementary',
        'runSupplementary'
    ],

    'coithi' => [
        'index',
        'createSchedule',
        'assign',
        'deleteAssign'
    ],

    // Quản lý điểm bài thi và công tác chấm thi
    'chamthi' => [
        'index',
        'scores',
        'saveScore',
        'lockSubject',
        'publishSubject',
        'saveBatch',
        'assignments',
        'saveAssignment',
        'cancelAssignment',
        'exportScores',
        'exportAssignments'
    ],

    'phuckhao' => [
        'index',
        'updateAppeal'
    ],

    // Quản lý các chức năng của thí sinh
    'thisinh' => [
        'index',
        'profile',
        'soSearch',
        'soView',
        'profileRequests',
        'requestProfileChange',
        'preferences',
        'savePreferences',
        'scores',
        'admission',
        'enrollmentConfirm',
        'appeal',
        'sendAppeal',
        'confirmEnrollment'
    ]
];

// Kiểm tra controller và action có hợp lệ không
if (
    !is_string($controller) ||
    !is_string($action) ||
    !array_key_exists($controller, $controllers) ||
    !in_array($action, $controllers[$controller])
) {
    $controller = 'pages';
    $action = 'error';
}

// Request chỉ đọc dùng GET.
// Thay đổi dữ liệu phải gửi POST với token biểu mẫu.
$readActions = [
    'index',
    'home',
    'error',
    'login',
    'users',
    'schools',
    'quotas',
    'logs',
    'councils',
    'phach',
    'printPhach',
    'admission',
    'statistics',
    'exportScoreReport',
    'results',
    'supplementary',
    'scores',
    'assignments',
    'exportScores',
    'exportAssignments',
    'profile',
    'soSearch',
    'soView',
    'profileRequests',
    'preferences',
    'enrollmentConfirm',
    'appeal',
    'downloadUserTemplate',
    'downloadSchoolTemplate',
    'downloadCandidateTemplate',
    'downloadTemplate',
    'changePassword'
];

// Kiểm tra phương thức POST và CSRF token
if (!in_array($action, $readActions, true)) {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        echo 'Vui lòng gửi biểu mẫu để thực hiện thao tác.';
        exit;
    }

    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        echo 'Phiên biểu mẫu không hợp lệ. Vui lòng tải lại trang.';
        exit;
    }
}

// Nạp controller tương ứng
require_once("Controller/cBase.php");

$controllerClasses = [
    'excel' => 'CExcel',
    'candidateimport' => 'CCandidateImport',
    'pages' => 'CPages',
    'auth' => 'CAuth',
    'admin' => 'CAdmin',
    'sogddt' => 'CSoGddt',
    'thcs' => 'CThcs',
    'thpt' => 'CThpt',
    'coithi' => 'CCoiThi',
    'chamthi' => 'CChamThi',
    'phuckhao' => 'CPhucKhao',
    'thisinh' => 'CThiSinh'
];

$klass = $controllerClasses[$controller];

require_once("Controller/c" . substr($klass, 1) . ".php");

$controllerInstance = new $klass();
$controllerInstance->$action();
