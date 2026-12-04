<?php
require_once("Model/mExcel.php");
require_once("Model/mNhapExcel.php");
$excel=new MExcel();$p=new MNhapExcel();
$path=tempnam(sys_get_temp_dir(),'batch_test_');
try {
    foreach ($p->formats() as $kind=>$format) {
        $excel->write($path,[$format['headers'],$format['sample']]);
        clearstatcache(true,$path);
        $rows=$excel->read(['name'=>$kind.'.xlsx','tmp_name'=>$path,'error'=>0,'size'=>filesize($path)],$format['headers']);
        if ($rows!==[$format['headers'],$format['sample']]) throw new RuntimeException('Mẫu Excel không đọc lại được: '.$kind);
    }
    echo "PASS: 10 mẫu Excel đọc lại đúng tiêu đề, tiếng Việt và dữ liệu minh họa.\n";
} finally {unlink($path);}
