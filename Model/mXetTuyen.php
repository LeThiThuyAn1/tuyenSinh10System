<?php
require_once("Model/mThoiHan.php");
require_once("Model/connect.php");
require_once("Model/mThuatToanXetTuyen.php");
require_once("Model/mNhatKy.php");
/**
 * MODEL: XÉT TUYỂN & NHẬP HỌC (KetQuaXetTuyen, DiemChuan, XacNhanNhapHoc)
 * Triển khai thuật toán xét tuyển tự động theo đúng đặc tả tuyển sinh lớp 10:
 * - TH1: N1 >= 0.5 * C (50% NV1, 30% NV2, 20% NV3)
 * - TH2: N1 < 0.5 * C (Lấy toàn bộ N1, delta bù sang NV2 & NV3 theo tỷ lệ 60/40)
 * - TH3: Vét cạn NV3 và xét bổ sung
 */
class MXetTuyen {
    public function getAllResults($filter = []) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return [];
        }
        $sql = "SELECT kq.*, ts.HoTen, ts.CCCD, hs.SoBaoDanh, hs.LopHoc, dvTHCS.TenDonVi AS TruongTHCS,
                       dvTHPT.TenDonVi AS TruongTrungTuyen, xn.TrangThaiXacNhan
                FROM KetQuaXetTuyen kq
                JOIN ThiSinh ts ON kq.MaThiSinh = ts.MaThiSinh
                JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                LEFT JOIN DonVi dvTHCS ON hs.MaTruongTHCS = dvTHCS.MaDonVi
                LEFT JOIN DonVi dvTHPT ON kq.MaTruong = dvTHPT.MaDonVi
                LEFT JOIN XacNhanNhapHoc xn ON kq.MaKetQuaXetTuyen = xn.MaKetQuaXetTuyen
                WHERE 1=1";
        $params = [];
        if (!empty($filter['MaTruong'])) {
            $sql .= " AND kq.MaTruong = :MaTruong";
            $params['MaTruong'] = $filter['MaTruong'];
        }
        if (!empty($filter['KetQua'])) {
            $sql .= " AND kq.KetQua LIKE :KetQua";
            $params['KetQua'] = $filter['KetQua']==='TrungTuyen' ? 'TrungTuyen%' : $filter['KetQua'];
        }
        if (!empty($filter['BoSung'])) $sql .= " AND (kq.KetQua='KhongTrungTuyen' OR xn.TrangThaiXacNhan='KhongNhapHoc')";
        if (!empty($filter['PublishedOnly'])) $sql .= " AND kq.TrangThaiCongBo='DaCongBo'";
        $sql .= " ORDER BY kq.DiemXetTuyen DESC, ts.HoTen ASC";
        if (isset($filter['Page'])) $sql .= ' LIMIT 20 OFFSET '.((max(1,(int)$filter['Page'])-1)*20);
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function countResults() {
        $p=new Connect();$con=$p->connect();return $con?(int)$con->query('SELECT COUNT(*) FROM KetQuaXetTuyen')->fetchColumn():0;
    }

    public function getResultByCandidateId($maThiSinh) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return null;
        }
        $sql = "SELECT kq.*, dv.TenDonVi AS TenTruongTHPT, xn.TrangThaiXacNhan, xn.ThoiGianXacNhan
                FROM KetQuaXetTuyen kq
                LEFT JOIN DonVi dv ON kq.MaTruong = dv.MaDonVi
                LEFT JOIN XacNhanNhapHoc xn ON kq.MaKetQuaXetTuyen = xn.MaKetQuaXetTuyen
                WHERE kq.MaThiSinh = :id AND kq.TrangThaiCongBo = 'DaCongBo'
                LIMIT 1";
        $stmt = $con->prepare($sql);
        $stmt->execute(['id' => $maThiSinh]);
        return $stmt->fetch() ?: null;
    }

    public function runAutomatedAdmission($actor = null) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Lỗi kết nối CSDL'];
        }

        try {
            $con->beginTransaction();

            $con->query('SELECT MaKy FROM KyTuyenSinh FOR UPDATE')->fetchAll();
            if ($con->query("SELECT COUNT(*) FROM XacNhanNhapHoc WHERE TrangThaiXacNhan='DaNhapHoc'")->fetchColumn()>0) throw new RuntimeException('Đã có thí sinh nhập học; không thể ghi lại kết quả chính thức.');
            $sqlScores="SELECT ts.MaThiSinh,hs.SoBaoDanh,hs.DiemUuTien,hs.DiemTrungBinhLop9,
                SUM(bt.DiemSo*m.HeSo) AS TongDiemMon,
                MAX(CASE WHEN b.MaMonThi='TOAN' THEN bt.DiemSo END) AS DiemToan,
                MAX(CASE WHEN b.MaMonThi='VAN' THEN bt.DiemSo END) AS DiemVan
                FROM ThiSinh ts JOIN HoSoThiSinh hs ON ts.MaThiSinh=hs.MaThiSinh
                JOIN BaiThi bt ON hs.SoBaoDanh=bt.SoBaoDanh JOIN BiBaiThi b ON bt.MaBi=b.MaBi
                JOIN MonThi m ON b.MaMonThi=m.MaMonThi
                WHERE hs.DangKyDuThi=1 AND hs.TrangThaiHoSo='DaDuyet' AND b.MaMonThi IN ('TOAN','VAN','ANH')
                GROUP BY ts.MaThiSinh,hs.SoBaoDanh,hs.DiemUuTien,hs.DiemTrungBinhLop9
                HAVING COUNT(*)=3 AND COUNT(DISTINCT b.MaMonThi)=3 AND MIN(bt.DiemSo)>0
                    AND MAX(bt.DiemSo)<=10 AND SUM(bt.TrangThaiNhapDiem='KhopDiem')=3";
            $candidateScores=$con->query($sqlScores)->fetchAll();$scoresMap=[];$candidateMap=[];
            foreach ($candidateScores as $candidate) {
                $candidate['Diem']=round((float)$candidate['TongDiemMon']+(float)$candidate['DiemUuTien'],2);
                $scoresMap[$candidate['MaThiSinh']]=$candidate['Diem'];$candidateMap[$candidate['MaThiSinh']]=$candidate;
            }
            $schools=$con->query("SELECT t.MaTruong,c.SoLuong AS ChiTieu FROM TruongTHPT t
                JOIN ChiTieuTuyenSinh c ON t.MaTruong=c.MaTruong AND c.LoaiDien='Thuong' AND c.TrangThai='HieuLuc'
                WHERE t.TrangThaiHoatDong='HoatDong' AND c.NamHoc=(SELECT MAX(c2.NamHoc) FROM ChiTieuTuyenSinh c2 WHERE c2.MaTruong=t.MaTruong AND c2.LoaiDien='Thuong' AND c2.TrangThai='HieuLuc')
                ORDER BY t.MaTruong")->fetchAll();
            if (!$schools || !$candidateScores) throw new RuntimeException('Chưa có trường/chỉ tiêu hoặc thí sinh đủ điều kiện xét tuyển.');
            $wishes=$con->query("SELECT * FROM NguyenVong WHERE TrangThai='HopLe' ORDER BY ThuTuNguyenVong")->fetchAll();
            $algorithm=new MThuatToanXetTuyen();$selection=$algorithm->run($schools,$candidateMap,$wishes);
            $admittedCandidates=$selection['admitted'];$schoolCutoffs=$selection['cutoffs'];

            // 4. Lưu lại Kết quả xét tuyển vào KetQuaXetTuyen
            $con->exec("DELETE FROM KetQuaXetTuyen");
            $stmtKQ = $con->prepare("INSERT INTO KetQuaXetTuyen (MaKetQuaXetTuyen, MaThiSinh, MaTruong, MaNguyenVong, DiemXetTuyen, KetQua, TrangThaiDuyet, TrangThaiCongBo, NgayCongBo, DotXetTuyen)
                                    VALUES (:MaKQ, :MaTS, :MaTruong, :MaNV, :Diem, :KetQua, 'ChoDuyet', 'ChuaCongBo', NULL, 'ChinhThuc')");

            $idx = 1;
            // Lưu thí sinh trúng tuyển
            foreach ($admittedCandidates as $tsId => $info) {
                $kqCode = 'TrungTuyenNV' . $info['NV'];
                $stmtKQ->execute([
                    'MaKQ' => 'KQ-' . $tsId,
                    'MaTS' => $tsId,
                    'MaTruong' => $info['MaTruong'],
                    'MaNV' => $info['MaNguyenVong'],
                    'Diem' => $info['Diem'],
                    'KetQua' => $kqCode
                ]);
            }

            // Lưu thí sinh không trúng tuyển
            foreach ($candidateScores as $cs) {
                $tsId = $cs['MaThiSinh'];
                if (!isset($admittedCandidates[$tsId])) {
                    // Lấy NV1 của em đó làm trường tham chiếu
                    $refSchool = 'THPT-01';
                    $refNV = null;
                    foreach ($wishes as $w) {
                        if ($w['MaThiSinh'] === $tsId && intval($w['ThuTuNguyenVong']) === 1) {
                            $refSchool = $w['MaTruong'];
                            $refNV = $w['MaNguyenVong'];
                            break;
                        }
                    }
                    $stmtKQ->execute([
                        'MaKQ' => 'KQ-' . $tsId,
                        'MaTS' => $tsId,
                        'MaTruong' => $refSchool,
                        'MaNV' => $refNV,
                        'Diem' => $scoresMap[$tsId] ?? 0.0,
                        'KetQua' => 'KhongTrungTuyen'
                    ]);
                }
            }

            // 5. Cập nhật Điểm chuẩn từng trường
            $con->exec("DELETE FROM DiemChuan");
            $stmtDC = $con->prepare("INSERT INTO DiemChuan (MaDiemChuan, MaTruong, LoaiDien, ThuTuNguyenVong, MucDiem, TrangThai)
                                    VALUES (:MaDC, :MaTruong, 'Thuong', :ThuTu, :MucDiem, 'TamThoi')");
            $dcIdx = 1;
            foreach ($schoolCutoffs as $schoolId => $cutoffs) {
                foreach ($cutoffs as $order => $score) {
                    $stmtDC->execute([
                        'MaDC' => 'DC-' . str_pad($dcIdx++, 3, '0', STR_PAD_LEFT),
                        'MaTruong' => $schoolId,
                        'ThuTu' => $order,
                        'MucDiem' => $score
                    ]);
                }
            }

            $log=new MNhatKy();$log->log('ChayXetTuyen', $actor, 'XetTuyen', 'ChinhThuc', null, ['TrungTuyen'=>count($admittedCandidates),'ConTrong'=>$selection['remaining']], 'Tạo kết quả tạm');
            $con->commit();
            return ['success' => true, 'totalAdmitted' => count($admittedCandidates)];
        } catch (Exception $e) {
            $con->rollBack();
            return ['success' => false, 'message' => 'Lỗi xét tuyển: ' . $e->getMessage()];
        }
    }

    public function approveResults($actor) {
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$con->query('SELECT MaKy FROM KyTuyenSinh FOR UPDATE')->fetchAll();
            if (!$con->query('SELECT COUNT(*) FROM KetQuaXetTuyen')->fetchColumn()) throw new RuntimeException('Chưa có kết quả.');
            $con->exec("UPDATE KetQuaXetTuyen SET TrangThaiDuyet='DaDuyet' WHERE TrangThaiCongBo='ChuaCongBo'");
            $log=new MNhatKy();$log->log('DuyetKetQua',$actor,'XetTuyen','ChinhThuc','ChoDuyet','DaDuyet','Phê duyệt kết quả tạm');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }
    public function publishResults($actor = null) {
        $p=new Connect();$con=$p->connect();if (!$con) return false;
        try {
            $con->beginTransaction();$con->query('SELECT MaKy FROM KyTuyenSinh FOR UPDATE')->fetchAll();
            if (!$con->query('SELECT COUNT(*) FROM KetQuaXetTuyen')->fetchColumn() || $con->query("SELECT COUNT(*) FROM KetQuaXetTuyen WHERE TrangThaiDuyet!='DaDuyet'")->fetchColumn()>0) throw new RuntimeException('Cần duyệt toàn bộ kết quả trước khi công bố.');
            $con->exec("UPDATE KetQuaXetTuyen SET TrangThaiCongBo='DaCongBo',NgayCongBo=NOW() WHERE TrangThaiCongBo='ChuaCongBo'");
            $con->exec("UPDATE DiemChuan SET TrangThai='ChinhThuc'");
            $log=new MNhatKy();$log->log('CongBoKetQua',$actor,'XetTuyen','ChinhThuc','ChuaCongBo','DaCongBo','Công bố kết quả đã duyệt');
            $con->commit();return true;
        } catch (Exception $e) {if ($con->inTransaction()) $con->rollBack();return false;}
    }

    public function confirmEnrollment($maThiSinh, $maKQ, $status = 'DaNhapHoc') {
        $period=new MThoiHan();if(!$period->isOpen('HAN-NHAPHOC'))return false;
        $p = new Connect(); $con = $p->connect();
        if (!$con || !in_array($status,['DaNhapHoc','KhongNhapHoc'],true)) return false;
        try {
            $con->beginTransaction();
            $stmt=$con->prepare("SELECT * FROM KetQuaXetTuyen WHERE MaKetQuaXetTuyen=:id AND MaThiSinh=:candidate
                AND KetQua LIKE 'TrungTuyen%' AND TrangThaiCongBo='DaCongBo' FOR UPDATE");
            $stmt->execute(['id'=>$maKQ,'candidate'=>$maThiSinh]);
            if (!$stmt->fetch()) throw new RuntimeException('Không có kết quả trúng tuyển đã công bố.');
            $stmt=$con->prepare("SELECT * FROM XacNhanNhapHoc WHERE MaThiSinh=:candidate FOR UPDATE");
            $stmt->execute(['candidate'=>$maThiSinh]); $old=$stmt->fetch();
            if ($old) {
                $stmt=$con->prepare("UPDATE XacNhanNhapHoc SET MaKetQuaXetTuyen=:result,TrangThaiXacNhan=:status,ThoiGianXacNhan=NOW() WHERE MaThiSinh=:candidate");
                $stmt->execute(['result'=>$maKQ,'candidate'=>$maThiSinh,'status'=>$status]);
            } else {
                $stmt=$con->prepare("INSERT INTO XacNhanNhapHoc (MaXacNhan,MaThiSinh,MaKetQuaXetTuyen,TrangThaiXacNhan,ThoiGianXacNhan) VALUES (:id,:candidate,:result,:status,NOW())");
                $stmt->execute(['id'=>'NNH-'.$maThiSinh,'candidate'=>$maThiSinh,'result'=>$maKQ,'status'=>$status]);
            }
            $log = new MNhatKy();
            $log->log('XacNhanNhapHoc',$_SESSION['user']['MaTaiKhoan'] ?? null,'ThiSinh',$maThiSinh,$old ?: null,$status,'Thí sinh cập nhật xác nhận nhập học');
            $con->commit(); return true;
        } catch (Exception $e) {
            if ($con->inTransaction()) $con->rollBack();
            return false;
        }
    }

    public function admitSupplementary($candidateId, $schoolId, $actor = null) {
        $period=new MThoiHan();if(!$period->supplementaryOpen())return false;
        $p = new Connect(); $con = $p->connect();
        if (!$con) return false;
        try {
            $ownTransaction=!$con->inTransaction();
            if ($ownTransaction) $con->beginTransaction();
            $stmt=$con->prepare("SELECT MaTruong FROM TruongTHPT WHERE MaTruong=:id AND TrangThaiHoatDong='HoatDong' FOR UPDATE");
            $stmt->execute(['id'=>$schoolId]);
            if (!$stmt->fetch()) throw new RuntimeException('Trường không hợp lệ.');
            $stmt=$con->prepare("SELECT SoLuong FROM ChiTieuTuyenSinh WHERE MaTruong=:id AND LoaiDien='Thuong' AND TrangThai='HieuLuc' ORDER BY NamHoc DESC LIMIT 1");
            $stmt->execute(['id'=>$schoolId]); $quota=$stmt->fetchColumn();
            if ($quota === false) throw new RuntimeException('Chưa có chỉ tiêu.');
            $stmt=$con->prepare("SELECT COUNT(DISTINCT kq.MaThiSinh) FROM KetQuaXetTuyen kq LEFT JOIN XacNhanNhapHoc xn ON kq.MaKetQuaXetTuyen=xn.MaKetQuaXetTuyen WHERE kq.MaTruong=:id AND kq.KetQua LIKE 'TrungTuyen%' AND (xn.TrangThaiXacNhan IS NULL OR xn.TrangThaiXacNhan!='KhongNhapHoc')");
            $stmt->execute(['id'=>$schoolId]);
            if ($stmt->fetchColumn() >= $quota) throw new RuntimeException('Trường đã đủ chỉ tiêu.');
            $stmt=$con->prepare("SELECT * FROM KetQuaXetTuyen WHERE MaThiSinh=:id FOR UPDATE");
            $stmt->execute(['id'=>$candidateId]); $old=$stmt->fetch();
            $stmt=$con->prepare("SELECT COUNT(*) FROM XacNhanNhapHoc WHERE MaThiSinh=:id AND TrangThaiXacNhan='KhongNhapHoc'");$stmt->execute(['id'=>$candidateId]);$cancelled=$stmt->fetchColumn()>0;
            if (!$old || ($old['KetQua'] !== 'KhongTrungTuyen' && !$cancelled)) throw new RuntimeException('Chỉ nhận thí sinh chưa trúng tuyển hoặc đã hủy nhập học.');
            $stmt=$con->prepare("UPDATE KetQuaXetTuyen SET MaTruong=:school,MaNguyenVong=NULL,KetQua='TrungTuyenBoSung',DotXetTuyen='BoSung',TrangThaiDuyet='ChoDuyet',TrangThaiCongBo='ChuaCongBo',NgayCongBo=NULL WHERE MaKetQuaXetTuyen=:id");
            $stmt->execute(['school'=>$schoolId,'id'=>$old['MaKetQuaXetTuyen']]);
            $stmt=$con->prepare("UPDATE XacNhanNhapHoc SET TrangThaiXacNhan='ChuaXacNhan' WHERE MaThiSinh=:id");$stmt->execute(['id'=>$candidateId]);
            $log = new MNhatKy();
            $log->log('XetTuyenBoSung',$actor,'KetQuaXetTuyen',$old['MaKetQuaXetTuyen'],$old,['MaTruong'=>$schoolId,'KetQua'=>'TrungTuyenBoSung'],'Tiếp nhận trong chỉ tiêu còn trống');
            if ($ownTransaction) $con->commit(); return true;
        } catch (Exception $e) {
            if (!empty($ownTransaction) && $con->inTransaction()) $con->rollBack();
            return false;
        }
    }
}
