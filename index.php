<?php
require_once("functions.php");

require_once("Model/connect.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Xác định controller và action từ URL query parameters (?controller=...&action=...)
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

// Danh sách chức năng được phép gọi từ URL.
$controllers = [
    'excel' => ['upload', 'downloadTemplate'],
    'candidateimport' => ['index', 'upload', 'downloadTemplate'],
    'pages' => ['home', 'error'],
    'auth' => ['login', 'processLogin', 'logout', 'quickLogin'],
    'admin' => ['index', 'users', 'createUser', 'editUser', 'deleteUser', 'disableUser', 'enableUser', 'assignRole', 'importUsers', 'downloadUserTemplate', 'schools', 'createSchool', 'deleteSchool', 'importSchools', 'downloadSchoolTemplate', 'quotas', 'createQuota', 'updateQuota', 'logs'],
    'sogddt' => ['index', 'councils', 'phach', 'assignPhach', 'printPhach', 'admission', 'runAdmission', 'publish', 'statistics', 'exportScoreReport'],
    'thcs' => ['index', 'importCandidates', 'downloadCandidateTemplate', 'createCandidate', 'editCandidate', 'deleteCandidate'],
    'thpt' => ['index', 'importCandidates', 'downloadCandidateTemplate', 'results', 'supplementary', 'runSupplementary'],
    'coithi' => ['index', 'assign', 'deleteAssign'],
    'chamthi' => ['index', 'scores', 'saveScore', 'lockSubject'],
    'phuckhao' => ['index', 'updateAppeal'],
    'thisinh' => ['index', 'profile', 'preferences', 'savePreferences', 'scores', 'admission', 'appeal', 'sendAppeal', 'confirmEnrollment']
];

// Kiểm tra xem controller và action có hợp lệ trong danh sách không
if (!is_string($controller) || !is_string($action) || !array_key_exists($controller, $controllers) || !in_array($action, $controllers[$controller])) {
    $controller = 'pages';
    $action = 'error';
}

require_once("Controller/cBase.php");
$controllerClasses = [
    'excel' => 'CExcel',
    'candidateimport' => 'CCandidateImport',
    'pages' => 'CPages', 'auth' => 'CAuth', 'admin' => 'CAdmin',
    'sogddt' => 'CSoGddt', 'thcs' => 'CThcs', 'thpt' => 'CThpt',
    'coithi' => 'CCoiThi', 'chamthi' => 'CChamThi',
    'phuckhao' => 'CPhucKhao', 'thisinh' => 'CThiSinh'
];
$klass = $controllerClasses[$controller];
require_once("Controller/c" . substr($klass, 1) . ".php");
$controllerInstance = new $klass();
$controllerInstance->$action();

