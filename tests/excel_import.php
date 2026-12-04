<?php
require_once("Library/Excel.php");
require_once("Model/mNhapHoSo.php");
function expect($value, $message) { if (!$value) throw new RuntimeException($message); }
$p = new MNhapHoSo();
$excel = new Excel();
$headers = $p->headers();
$row = ['Nguyễn Minh An','2011-06-15','Nam','099900999901','TP.HCM','an@example.test','0909999901','THCS-01','9A1','900001','0.5','8.5','THPT-01','THPT-02','THPT-03'];
$file = tempnam(sys_get_temp_dir(), 'test_excel_');
try {
    $excel->write($file, [$headers, $row]);
    $upload = ['name'=>'test.xlsx','tmp_name'=>$file,'error'=>0,'size'=>filesize($file)];
    $rows = $excel->read($upload, $headers);
    expect($rows === [$headers, $row], 'Excel phải giữ đúng tiếng Việt, CCCD và số điện thoại có số 0 đầu');
    $schools = ['THCS-01'=>'THCS','THPT-01'=>'THPT','THPT-02'=>'THPT','THPT-03'=>'THPT'];
    $data = array_combine($headers, $row);
    expect($p->validate($data, $schools) === '', 'Hồ sơ mẫu phải hợp lệ');
    $bad = $data; $bad['NV2'] = $bad['NV1'];
    expect($p->validate($bad, $schools) !== '', 'Phải từ chối NV trùng');
    $bad = $data; $bad['NgaySinh'] = '2011-02-31';
    expect($p->validate($bad, $schools) !== '', 'Phải từ chối ngày không tồn tại');
    $bad = $data; $bad['CCCD'] = '123';
    expect($p->validate($bad, $schools) !== '', 'Phải từ chối CCCD sai');
    $bad = $data; $bad['MaTruongTHCS'] = 'THPT-01';
    expect($p->validate($bad, $schools) !== '', 'Phải từ chối sai loại trường');
    $bad = $data; $bad['DiemTrungBinhLop9'] = '11';
    expect($p->validate($bad, $schools) !== '', 'Phải từ chối điểm vượt thang');
    $bad = $data; $bad['NV1'] = '';
    expect($p->validate($bad, $schools) !== '', 'Phải từ chối bỏ trống NV1 nhưng có NV2');
    $csv = fopen($file, 'w');
    fwrite($csv, "\xEF\xBB\xBF");
    fputcsv($csv, $headers);
    $csvRow = $row; $csvRow[4] = "Địa chỉ có\nxuống dòng";
    fputcsv($csv, $csvRow); fclose($csv);
    $upload['name']='test.csv';
    expect($excel->read($upload, $headers)[1] === $csvRow, 'CSV phải đọc đúng ô có xuống dòng');
    try { $excel->read($upload, ['SaiTieuDe']); throw new LogicException('Chấp nhận tiêu đề sai'); }
    catch (RuntimeException $e) {}
    echo "PASS: Excel/CSV, tiếng Việt, số 0 đầu, tiêu đề và kiểm tra dữ liệu hồ sơ.\n";
} finally { unlink($file); }
