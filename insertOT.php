<?php
session_start();
ob_start();

if (empty($_SESSION['adminid'])) {
    header("Location:index.php");
    exit();
}

include("connect_db.php");

$adminid = $_SESSION['adminid'];
$errors = [];

// ฟังก์ชันตรวจสอบวันหยุดนักขัตฤกษ์
function isHoliday($date) {
    $holidays = [
        '2025-01-01', '2025-04-13', '2025-04-14', // ตัวอย่างวันหยุด
        '2025-12-05', '2025-12-10'
    ];
    return in_array($date, $holidays);
}

// POST: บันทึก OT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $OTID = trim($_POST['OTID'] ?? '');
    $EmployeeID = trim($_POST['EmployeeID'] ?? '');
    $Dates = trim($_POST['Dates'] ?? '');
    $OTMin = trim($_POST['OTMin'] ?? '');

    // ตรวจสอบค่า input
    if ($OTID === '') $errors[] = 'กรุณากรอก OTID';
    if ($EmployeeID === '') $errors[] = 'กรุณาเลือกพนักงาน';
    if ($Dates === '') $errors[] = 'กรุณากรอกวันที่ OT';
    if (!is_numeric($OTMin)) $errors[] = 'OT นาทีต้องเป็นตัวเลข';

    if (empty($errors)) {
        // แปลง OTMin เป็นชั่วโมง (รองรับเศษชั่วโมง)
        $OTHours = $OTMin / 60;

        // ตรวจสอบประเภทวัน
        $weekday = date('N', strtotime($Dates)); // 1=Mon ... 7=Sun
        if (isHoliday($Dates)) {
            $rate = 250; // วันหยุดนักขัตฤกษ์
        } elseif ($weekday >= 6) {
            $rate = 200; // เสาร์–อาทิตย์
        } else {
            $rate = 150; // จันทร์–ศุกร์
        }

        // คำนวณจำนวนเงิน OT
        $OTAmount = round($OTHours * $rate, 2);

        // บันทึกลง DB
        $sql = "INSERT INTO ot (OTID, EmployeeID, Dates, OTMin, OTAmount) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param("issdd", $OTID, $EmployeeID, $Dates, $OTMin, $OTAmount);
            if ($stmt->execute()) {
                $stmt->close();
                header("Location: overtime.php?msg=inserted");
                exit();
            } else {
                $errors[] = "ไม่สามารถบันทึก OT: " . htmlspecialchars($stmt->error);
            }
        } else {
            $errors[] = "Prepare failed: " . htmlspecialchars($conn->error);
        }
    }
}

// ดึงรายชื่อพนักงานสำหรับ dropdown
$employees = [];
$res = $conn->query("SELECT EmployeeID, FirstName FROM employee ORDER BY FirstName");
if ($res) {
    $employees = $res->fetch_all(MYSQLI_ASSOC);
}
?>


<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เพิ่มข้อมูล OT</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #fff;
            --accent: #0b63d4;
            --muted: #65738a;
        }

        * {
            box-sizing: border-box;
            font-family: 'Kanit', sans-serif;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: #12222b;
        }

         .sidebar {
            width: 240px;
            background: var(--white);
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            padding: 24px 16px;
            box-shadow: var(--shadow);
            display: flex;
            flex-direction: column;
            gap: 16px;
            background: #FFFFFF;
        }

        .sidebar h2 {
            color: var(--primary);
            font-size: 20px;
            margin-bottom: 10px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-dark);
            padding: 10px 12px;
            border-radius: 8px;
            transition: 0.2s;
        }

        .sidebar a:hover {
            background: var(--primary);
            color: #fff;
        }

        .main {
            margin-left: 260px;
            padding: 20px;
            max-width: 1000px;
        }

        h1 {
            font-size: 20px;
            margin-top: 0;
        }

        .card-form {
            background: #fff;
            padding: 18px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
        }

        label {
            font-weight: 600;
            margin-bottom: 6px;
            display: block;
        }

        input[type="text"],
        input[type="number"],
        input[type="date"],
        select {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #e6e9ee;
            border-radius: 6px;
            margin-bottom: 12px;
        }

        .btn {
            display: inline-block;
            padding: 8px 12px;
            background: var(--accent);
            color: #fff;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #084a9a;
        }

        .btn-cancel {
            background: #6c757d;
            margin-left: 8px;
            text-decoration: none;
            color: #fff;
            padding: 8px 12px;
            display: inline-block;
            border-radius: 6px;
        }

        .errors {
            background: #ffe6e6;
            color: #a33;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 12px;
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>php">⚙️ ตั้งค่า</a><br>

    <div class="main">
        <h1>เพิ่มข้อมูล OT</h1>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <ul style="margin:0; padding-left:18px;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="card-form">
            <form method="post" action="">
                <label>OTID</label>
                <input type="text" name="OTID" value="<?= htmlspecialchars($_POST['OTID'] ?? '', ENT_QUOTES) ?>">

                <label>พนักงาน</label>
                <select name="EmployeeID">
                    <option value="">-- เลือกพนักงาน --</option>
                    <?php foreach ($employees as $emp): ?>
                        <option value="<?= htmlspecialchars($emp['EmployeeID']) ?>" <?= (isset($_POST['EmployeeID']) && $_POST['EmployeeID'] == $emp['EmployeeID']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($emp['FirstName']) ?> (<?= htmlspecialchars($emp['EmployeeID']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>วันที่ OT</label>
                <input type="date" name="Dates" value="<?= htmlspecialchars($_POST['Dates'] ?? '', ENT_QUOTES) ?>">

               <label>จำนวน OT (นาที)</label>
<input type="number" name="OTMin" value="<?= htmlspecialchars($_POST['OTMin'] ?? '', ENT_QUOTES) ?>">

<!-- <label>จำนวนเงิน OT (บาท)</label>
<input type="text" value="<?php
    if (!empty($_POST['OTMin']) && !empty($_POST['Dates']) && is_numeric($_POST['OTMin'])) {
        $OTHours = $_POST['OTMin']/60;
        $weekday = date('N', strtotime($_POST['Dates']));
        if (isHoliday($_POST['Dates'])) $rate=250;
        elseif ($weekday>=6) $rate=200;
        else $rate=150;
        echo round($OTHours*$rate,2);
    }
?>" readonly> -->


                <div style="margin-top:14px;">
                    <button type="submit" class="btn">บันทึก OT</button>
                    <a href="overtime.php" class="btn-cancel">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</body>

</html>