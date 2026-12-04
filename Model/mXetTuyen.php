<?php
require_once("Model/connect.php");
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
            $params['KetQua'] = '%' . $filter['KetQua'] . '%';
        }
        $sql .= " ORDER BY kq.DiemXetTuyen DESC, ts.HoTen ASC";
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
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

    public function runAutomatedAdmission() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return ['success' => false, 'message' => 'Lỗi kết nối CSDL'];
        }

        try {
            $con->beginTransaction();

            // 1. Lấy danh sách điểm tổng hợp của tất cả thí sinh
            $sqlScores = "SELECT ts.MaThiSinh, hs.SoBaoDanh, hs.DiemUuTien,
                          SUM(CASE WHEN b.MaMonThi = 'TOAN' THEN bt.DiemSo ELSE 0 END) AS DiemToan,
                          SUM(CASE WHEN b.MaMonThi = 'VAN' THEN bt.DiemSo ELSE 0 END) AS DiemVan,
                          SUM(CASE WHEN b.MaMonThi = 'ANH' THEN bt.DiemSo ELSE 0 END) AS DiemAnh
                          FROM ThiSinh ts
                          JOIN HoSoThiSinh hs ON ts.MaThiSinh = hs.MaThiSinh
                          LEFT JOIN BaiThi bt ON hs.SoBaoDanh = bt.SoBaoDanh
                          LEFT JOIN BiBaiThi b ON bt.MaBi = b.MaBi
                          GROUP BY ts.MaThiSinh, hs.SoBaoDanh, hs.DiemUuTien";
            $candidateScores = $con->query($sqlScores)->fetchAll();

            $scoresMap = [];
            foreach ($candidateScores as $cs) {
                $total = floatval($cs['DiemToan']) + floatval($cs['DiemVan']) + floatval($cs['DiemAnh']) + floatval($cs['DiemUuTien']);
                $scoresMap[$cs['MaThiSinh']] = round($total, 2);
            }

            // 2. Lấy danh sách trường THPT và chỉ tiêu thường
            $sqlSchools = "SELECT t.MaTruong, d.TenDonVi, c.SoLuong AS ChiTieu
                           FROM TruongTHPT t
                           JOIN DonVi d ON t.MaTruong = d.MaDonVi
                           LEFT JOIN ChiTieuTuyenSinh c ON t.MaTruong = c.MaTruong AND c.LoaiDien = 'Thuong'
                           WHERE t.TrangThaiHoatDong = 'HoatDong'";
            $schools = $con->query($sqlSchools)->fetchAll();

            // 3. Lấy toàn bộ nguyện vọng hợp lệ
            $wishes = $con->query("SELECT * FROM NguyenVong WHERE TrangThai = 'HopLe' ORDER BY ThuTuNguyenVong ASC")->fetchAll();

            // Nhóm nguyện vọng theo trường
            $admittedCandidates = []; // [MaThiSinh => ['MaTruong' => ..., 'NV' => ..., 'Diem' => ...]]
            $schoolCutoffs = []; // [MaTruong => ['NV1' => ..., 'NV2' => ..., 'NV3' => ...]]

            foreach ($schools as $school) {
                $schoolId = $school['MaTruong'];
                $quota = intval($school['ChiTieu'] ?: 700);

                // Thí sinh chưa đỗ có NV vào trường này
                $nv1List = [];
                $nv2List = [];
                $nv3List = [];

                foreach ($wishes as $w) {
                    $tsId = $w['MaThiSinh'];
                    if (isset($admittedCandidates[$tsId])) continue; // Đã trúng tuyển trường khác
                    if ($w['MaTruong'] !== $schoolId) continue;

                    $cData = [
                        'MaThiSinh' => $tsId,
                        'MaNguyenVong' => $w['MaNguyenVong'],
                        'ThuTu' => intval($w['ThuTuNguyenVong']),
                        'Diem' => $scoresMap[$tsId] ?? 0.0
                    ];

                    if ($cData['ThuTu'] === 1) $nv1List[] = $cData;
                    elseif ($cData['ThuTu'] === 2) $nv2List[] = $cData;
                    elseif ($cData['ThuTu'] === 3) $nv3List[] = $cData;
                }

                // Sắp xếp điểm giảm dần
                usort($nv1List, fn($a, $b) => $b['Diem'] <=> $a['Diem']);
                usort($nv2List, fn($a, $b) => $b['Diem'] <=> $a['Diem']);
                usort($nv3List, fn($a, $b) => $b['Diem'] <=> $a['Diem']);

                $n1 = count($nv1List);
                $cutNV1 = 0; $cutNV2 = 0; $cutNV3 = 0;

                // TH1: N1 >= 50% chỉ tiêu
                if ($n1 >= 0.5 * $quota) {
                    $takeNV1 = min($n1, intval(ceil(0.5 * $quota)));
                    $adm1 = array_slice($nv1List, 0, $takeNV1);
                    foreach ($adm1 as $item) {
                        $admittedCandidates[$item['MaThiSinh']] = [
                            'MaTruong' => $schoolId,
                            'MaNguyenVong' => $item['MaNguyenVong'],
                            'NV' => 1,
                            'Diem' => $item['Diem']
                        ];
                        $cutNV1 = $item['Diem'];
                    }

                    // NV2: 30%
                    $takeNV2 = min(count($nv2List), intval(ceil(0.3 * $quota)), max(0, $quota - count($adm1)));
                    $adm2 = array_slice($nv2List, 0, $takeNV2);
                    foreach ($adm2 as $item) {
                        $admittedCandidates[$item['MaThiSinh']] = [
                            'MaTruong' => $schoolId,
                            'MaNguyenVong' => $item['MaNguyenVong'],
                            'NV' => 2,
                            'Diem' => $item['Diem']
                        ];
                        $cutNV2 = $item['Diem'];
                    }

                    // NV3: 20%
                    $takeNV3 = min(count($nv3List), intval(ceil(0.2 * $quota)), max(0, $quota - count($adm1) - count($adm2)));
                    $adm3 = array_slice($nv3List, 0, $takeNV3);
                    foreach ($adm3 as $item) {
                        $admittedCandidates[$item['MaThiSinh']] = [
                            'MaTruong' => $schoolId,
                            'MaNguyenVong' => $item['MaNguyenVong'],
                            'NV' => 3,
                            'Diem' => $item['Diem']
                        ];
                        $cutNV3 = $item['Diem'];
                    }
                } else {
                    // TH2: N1 < 50% chỉ tiêu => Lấy hết N1
                    foreach ($nv1List as $item) {
                        $admittedCandidates[$item['MaThiSinh']] = [
                            'MaTruong' => $schoolId,
                            'MaNguyenVong' => $item['MaNguyenVong'],
                            'NV' => 1,
                            'Diem' => $item['Diem']
                        ];
                        $cutNV1 = $item['Diem'];
                    }

                    // Bù delta NV1 vào NV2 (60%) và NV3 (40%)
                    $delta = intval(ceil(0.5 * $quota)) - $n1;
                    $targetNV2 = intval(ceil(0.3 * $quota + $delta * 0.6));
                    $targetNV2 = min($targetNV2, max(0, $quota - $n1));
                    $adm2 = array_slice($nv2List, 0, $targetNV2);
                    foreach ($adm2 as $item) {
                        $admittedCandidates[$item['MaThiSinh']] = [
                            'MaTruong' => $schoolId,
                            'MaNguyenVong' => $item['MaNguyenVong'],
                            'NV' => 2,
                            'Diem' => $item['Diem']
                        ];
                        $cutNV2 = $item['Diem'];
                    }

                    $targetNV3 = intval(ceil(0.2 * $quota + $delta * 0.4));
                    $targetNV3 = min($targetNV3, max(0, $quota - $n1 - count($adm2)));
                    $adm3 = array_slice($nv3List, 0, $targetNV3);
                    foreach ($adm3 as $item) {
                        $admittedCandidates[$item['MaThiSinh']] = [
                            'MaTruong' => $schoolId,
                            'MaNguyenVong' => $item['MaNguyenVong'],
                            'NV' => 3,
                            'Diem' => $item['Diem']
                        ];
                        $cutNV3 = $item['Diem'];
                    }
                }

                $schoolCutoffs[$schoolId] = [
                    1 => $cutNV1 ?: 20.0,
                    2 => $cutNV2 ?: 21.0,
                    3 => $cutNV3 ?: 22.0
                ];
            }

            // 4. Lưu lại Kết quả xét tuyển vào KetQuaXetTuyen
            $con->exec("DELETE FROM KetQuaXetTuyen");
            $stmtKQ = $con->prepare("INSERT INTO KetQuaXetTuyen (MaKetQuaXetTuyen, MaThiSinh, MaTruong, MaNguyenVong, DiemXetTuyen, KetQua, TrangThaiDuyet, TrangThaiCongBo, NgayCongBo, DotXetTuyen)
                                    VALUES (:MaKQ, :MaTS, :MaTruong, :MaNV, :Diem, :KetQua, 'DaDuyet', 'DaCongBo', NOW(), 'ChinhThuc')");

            $idx = 1;
            // Lưu thí sinh trúng tuyển
            foreach ($admittedCandidates as $tsId => $info) {
                $kqCode = 'TrungTuyenNV' . $info['NV'];
                $stmtKQ->execute([
                    'MaKQ' => 'KQ-' . str_pad($idx++, 3, '0', STR_PAD_LEFT),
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
                        'MaKQ' => 'KQ-' . str_pad($idx++, 3, '0', STR_PAD_LEFT),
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
                                    VALUES (:MaDC, :MaTruong, 'Thuong', :ThuTu, :MucDiem, 'ChinhThuc')");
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

            $con->commit();
            return ['success' => true, 'totalAdmitted' => count($admittedCandidates)];
        } catch (Exception $e) {
            $con->rollBack();
            return ['success' => false, 'message' => 'Lỗi xét tuyển: ' . $e->getMessage()];
        }
    }

    public function publishResults() {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        return $con->exec("UPDATE KetQuaXetTuyen SET TrangThaiCongBo = 'DaCongBo', NgayCongBo = NOW()") !== false;
    }

    public function confirmEnrollment($maThiSinh, $maKQ, $status = 'DaNhapHoc') {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "INSERT INTO XacNhanNhapHoc (MaXacNhan, MaThiSinh, MaKetQuaXetTuyen, TrangThaiXacNhan, ThoiGianXacNhan)
                VALUES (:MaXacNhan, :MaThiSinh, :MaKQ, :TrangThai, NOW())
                ON DUPLICATE KEY UPDATE TrangThaiXacNhan = :TrangThai, ThoiGianXacNhan = NOW()";
        $stmt = $con->prepare($sql);
        return $stmt->execute([
            'MaXacNhan' => 'NNH-' . $maThiSinh,
            'MaThiSinh' => $maThiSinh,
            'MaKQ' => $maKQ,
            'TrangThai' => $status
        ]);
    }
    public function admitSupplementary($candidateId, $schoolId) {
        $p = new Connect();
        $con = $p->connect();
        if (!$con) {
            return false;
        }
        $sql = "UPDATE KetQuaXetTuyen
                SET MaTruong = :school, KetQua = 'TrungTuyenBoSung', DotXetTuyen = 'BoSung'
                WHERE MaThiSinh = :id";
        $stmt = $con->prepare($sql);
        $kq = $stmt->execute(['school' => $schoolId, 'id' => $candidateId]);
        return $kq;
    }
}
