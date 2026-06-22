<?php
session_start();

$conn = mysqli_connect("localhost", "root", "851379", "cctv");
mysqli_set_charset($conn, "utf8mb4");

function thai_date($date_format) {
    if (!$date_format || $date_format == '0000-00-00') return "-";
    $thai_months = [
        "01" => "มกราคม", "02" => "กุมภาพันธ์", "03" => "มีนาคม", "04" => "เมษายน",
        "05" => "พฤษภาคม", "06" => "มิถุนายน", "07" => "กรกฎาคม", "08" => "สิงหาคม",
        "09" => "กันยายน", "10" => "ตุลาคม", "11" => "พฤศจิกายน", "12" => "ธันวาคม"
    ];
    $timestamp = strtotime($date_format);
    $d = date('d', $timestamp);
    $m = date('m', $timestamp);
    $y = date('Y', $timestamp) + 543;
    return (int)$d . " " . $thai_months[$m] . " " . $y;
}

function thai_time($time_format) {
    if (!$time_format) return "-";
    return date('H:i', strtotime($time_format)) . " น.";
}

function status_badge($s) {
    // ปรับสีตัวอักษรข้างใน badge (text-white / text-dark) ให้ตัดกับพื้นหลังเพื่อความคมชัด
    $map = [
        'รอดำเนินการ'     => 'warning text-dark',
        'กำลังดำเนินการ' => 'primary text-white',
        'เสร็จแล้ว'      => 'success text-white',
        'ปฏิเสธ'         => 'danger text-white',
    ];
    $color = $map[$s] ?? 'secondary text-white';
    return "<span class='badge bg-{$color}'>{$s}</span>";
}

// นับสถานะ
$counts = [];
$cnt_q  = mysqli_query($conn, "SELECT status, COUNT(*) as c FROM requests GROUP BY status");
while ($r = mysqli_fetch_assoc($cnt_q)) $counts[$r['status']] = $r['c'];
$total = array_sum($counts);

// ดึงข้อมูล
$result = mysqli_query($conn, "SELECT id, event_detail, location, event_date, event_time, cctv_image, status, created_at FROM requests ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - ระบบ CCTV</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; background: #f4f6f9; }

        /* การตั้งค่า Sidebar */
        .sidebar {
            width: 70px;
            height: 100vh;
            background: #78A3D4;
            color: #fff;
            position: fixed;
            left: 0;
            top: 0;
            transition: all .3s ease;
            overflow: hidden;
            z-index: 100;
        }

        /* ขยายเมื่อเอาเมาส์ไปชี้ */
        .sidebar:hover {
            width: 250px;
        }

        /* ซ่อนข้อความตอนย่อ */
        .sidebar .text,
        .sidebar .title,
        .sidebar .subtitle {
            opacity: 0;
            white-space: nowrap;
            transition: opacity .2s;
        }

        /* แสดงข้อความเมื่อขยาย */
        .sidebar:hover .text,
        .sidebar:hover .title,
        .sidebar:hover .subtitle {
            opacity: 1;
        }

        /* เมนู */
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #fff;
            text-decoration: none;
            padding: 12px 20px;
            white-space: nowrap;
        }

        .nav-link:hover {
            background: rgba(255,255,255,.15);
        }

        .icon {
            min-width: 30px;
            text-align: center;
            font-size: 20px;
        }

        .brand {
            padding: 20px;
        }
        
        .sidebar .logo-img {
            width: 35px;
            transition: 0.3s ease;
        }

        .sidebar:hover .logo-img {
            width: 70px;
        }

        .logo-img {
            width: 45px;
            height: auto;
            display: block;
            margin: 0 auto 10px auto;
        }

        /* ------------------------------------------------------------- */
        /* แก้ไขปัญหาการ Hover: ดันเนื้อหาหลักหลบเมื่อ Sidebar ขยาย */
        /* ------------------------------------------------------------- */
        .main-content { 
            margin-left: 70px; 
            padding: 30px; 
            transition: all .3s ease; /* เพิ่มความนุ่มนวลเวลาเนื้อหาขยับ */
        }

        /* ใช้ General Sibling Selector (~) ควบคุมเมื่อเกิดการ hover ที่ sidebar */
        .sidebar:hover ~ .main-content { 
            margin-left: 250px; 
        }
        /* ------------------------------------------------------------- */

        .topbar {
            background: white; padding: 15px 20px; border-radius: 10px;
            margin-bottom: 25px; display: flex;
            justify-content: space-between; align-items: center;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }

        .stat-card {
            background: white; border-radius: 10px; padding: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08); border-left: 4px solid;
        }

        .table-card {
            background: white; border-radius: 10px; padding: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
        }
        .table th {
            font-weight: 600; background: #f8f9fa;
            font-size: 0.85rem;
        }
        .table td { font-size: 0.88rem; vertical-align: middle; }

        .btn-add {
            background: #1a1a2e; color: white; border: none;
            padding: 8px 18px; border-radius: 8px; font-size: 0.9rem;
            text-decoration: none;
        }
        .btn-add:hover { background: #16213e; color: white; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">
        <div class="icon" >
            <img src="http://192.168.10.148/images/logo.png" alt="Logo" class="logo-img">
        </div>
        <h5 class="title mt-1">CCTV System</h5>
        <small class="subtitle text-white-50">ระบบคำร้องขอดูภาพ</small>
    </div>

    <nav class="mt-3">
        <a href="dashboard.php" class="nav-link">
            <span class="icon">📊</span>
            <span class="text">Dashboard</span>
        </a>

        <a href="form.php" class="nav-link">
            <span class="icon">➕</span>
            <span class="text">ยื่นคำร้องใหม่</span>
        </a>
    </nav>
</div>

<div class="main-content">

    <div class="topbar">
        <h5 class="mb-0 fw-bold">รายการคำร้องขอดูภาพ CCTV</h5>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small">วันนี้: <?= date('d/m/') . (date('Y')+543) ?></span>
            <a href="form.php" class="btn btn-add">+ เพิ่มคำร้องขอ</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md">
            <div class="stat-card border-0 h-100" style="background: linear-gradient(135deg, #eef5fc81, #DCDCDC); border-left: 6px solid #4a4c50 !important;">
                <div class="text-muted small fw-semibold">ทั้งหมด</div>
                <div class="fs-2 fw-bold my-1" style="color: #000000;"><?= $total ?></div>
                <div class="mt-2">
                    <span class="badge bg-light text-dark border border-secondary-subtle rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                        คำร้องรวมในระบบ
                    </span>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-md">
            <div class="stat-card border-0 h-100" style="background: linear-gradient(135deg, #fff9db, #fff3bf); border-left: 6px solid #ffc107 !important;">
                <div class="text-muted small fw-semibold">รอดำเนินการ</div>
                <div class="fs-2 fw-bold my-1" style="color: #946c00;"><?= $counts['รอดำเนินการ'] ?? 0 ?></div>
                <div class="mt-2">
                    <span class="badge bg-light text-warning border border-warning-subtle rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                        รอเจ้าหน้าที่ตรวจสอบ
                    </span>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-md">
            <div class="stat-card border-0 h-100" style="background: linear-gradient(135deg, #e7f5ff, #d0ebff); border-left: 6px solid #228be6 !important;">
                <div class="text-muted small fw-semibold">กำลังดำเนินการ</div>
                <div class="fs-2 fw-bold my-1" style="color: #1c7ed6;"><?= $counts['กำลังดำเนินการ'] ?? 0 ?></div>
                <div class="mt-2">
                    <span class="badge bg-light text-info border border-info-subtle rounded-pill px-2 py-1" style="font-size: 0.75rem; color: #1c7ed6 !important;">
                        กำลังตรวจสอบภาพ
                    </span>
                </div>
            </div>
        </div>
        
        <div class="col-6 col-md">
            <div class="stat-card border-0 h-100" style="background: linear-gradient(135deg, #ebfbee, #d3f9d8); border-left: 6px solid #40c057 !important;">
                <div class="text-muted small fw-semibold">เสร็จแล้ว</div>
                <div class="fs-2 fw-bold my-1" style="color: #2b8a3e;"><?= $counts['เสร็จแล้ว'] ?? 0 ?></div>
                <div class="mt-2">
                    <span class="badge bg-light text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                        ดำเนินการเรียบร้อย
                    </span>
                </div>
            </div>
        </div>

        <div class="col-6 col-md">
            <div class="stat-card border-0 h-100" style="background: linear-gradient(135deg, #fff5f5, #ffe3e3); border-left: 6px solid #fa5252 !important;">
                <div class="text-muted small fw-semibold">ยกเลิก / ปฏิเสธ</div>
                <div class="fs-2 fw-bold my-1" style="color: #c92a2a;"><?= ($counts['ยกเลิก'] ?? 0) + ($counts['ปฏิเสธ'] ?? 0) ?></div>
                <div class="mt-2">
                    <span class="badge bg-light text-danger border border-danger-subtle rounded-pill px-2 py-1" style="font-size: 0.75rem;">
                        ยกเลิกหรือถูกปฏิเสธ
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-responsive">
            <table class="table table-hover table-bordered mb-0">
                <thead>
                    <tr class="text-center">
                        <th>#</th>
                        <th>เรื่อง / เหตุการณ์</th>
                        <th>สถานที่เกิดเหตุ</th>
                        <th style="width:180px;">วันที่เกิดเหตุ</th>
                        <th style="width:110px;">เวลา</th>
                        <th style="width:130px;">สถานะ</th>
                        <th style="width:110px;">ไฟล์แนบ</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (mysqli_num_rows($result) === 0): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            ยังไม่มีคำร้อง — <a href="form.php">ยื่นคำร้องแรกของคุณ</a>
                        </td>
                    </tr>
                <?php else: ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr class="text-center">
                        <td><?= $row['id'] ?></td>
                        <td class="text-truncate" style="max-width:200px;"
                            title="<?= htmlspecialchars($row['event_detail']) ?>">
                            <?= htmlspecialchars($row['event_detail']) ?>
                        </td>
                        <td><?= htmlspecialchars($row['location']) ?></td>
                        <td><?= thai_date($row['event_date']) ?></td>
                        <td><?= thai_time($row['event_time']) ?></td>
                        <td><?= status_badge($row['status']) ?></td>
                        <td>
                            <?php if (!empty($row['cctv_image'])): ?>
                                <a href="uploads/<?= htmlspecialchars($row['cctv_image']) ?>"
                                   target="_blank"
                                   class="btn btn-sm btn-outline-secondary">ดูไฟล์</a>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>