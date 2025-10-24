<?php
session_start();
ob_start();
include("../connect_db.php");

// ---- รับ EmployeeID จาก session (มาจากตอน login) ----
// โดยจะลองอ่าน $_SESSION['EmployeeID'] ก่อน ถ้าไม่มีจะลอง $_SESSION['adminid'] แล้วค่อย fallback เป็น 'E001'
$employeeID = isset($_SESSION['EmployeeID']) && $_SESSION['EmployeeID'] !== ''
    ? $_SESSION['EmployeeID']
    : (isset($_SESSION['adminid']) && $_SESSION['adminid'] !== '' ? $_SESSION['adminid'] : 'E001');

// ป้องกัน SQL injection ขั้นพื้นฐาน (escape)
$employeeIDEsc = $conn->real_escape_string($employeeID);

// ---- ถ้าต้องการดึงข้อมูล admin สำหรับแสดงชื่อผู้ใช้ (ถ้ามี) ----
$adminid = isset($_SESSION['adminid']) ? $conn->real_escape_string($_SESSION['adminid']) : $employeeIDEsc;
$sqlAdmin = "SELECT * FROM admin WHERE adminid='$adminid'";
$resultAdmin = $conn->query($sqlAdmin);
$admin = $resultAdmin && $resultAdmin->num_rows ? $resultAdmin->fetch_assoc() : ['name' => 'ไม่ทราบชื่อ'];

// ---- ดึงข้อมูล Employee ตาม EmployeeID จาก session ----
$sqlEmp = "SELECT EmployeeID, BaseSalary, Startdate, FirstName, LastName FROM employee WHERE EmployeeID='$employeeIDEsc'";
$resultEmp = $conn->query($sqlEmp);

if (!$resultEmp || $resultEmp->num_rows == 0) {
    die("ไม่พบข้อมูลพนักงาน (EmployeeID: " . htmlspecialchars($employeeID) . ")");
}

$emp = $resultEmp->fetch_assoc();
$employeeID = $emp['EmployeeID']; // ยืนยันค่า
$baseSalary = floatval($emp['BaseSalary']);
$startDate = new DateTime($emp['Startdate']);
$today = new DateTime('first day of this month');

// ----- บันทึกเงินเดือนย้อนหลังอัตโนมัติ (ถ้ายังไม่มีในตาราง salary) -----
$period = clone $startDate;
$period->modify('first day of this month');

while ($period <= $today) {
    $periodStart = clone $period;
    $periodStart->modify('first day of previous month'); // ช่วงเริ่ม = เดือนก่อนหน้า
    $periodEnd = clone $period; // วันที่จ่าย = วันที่ 1 เดือนปัจจุบัน

    // รวม OT
    $sqlOT = "SELECT IFNULL(SUM(OTAmount),0) AS totalOT 
              FROM ot 
              WHERE EmployeeID='" . $conn->real_escape_string($employeeID) . "' 
                AND Dates >= '" . $periodStart->format('Y-m-d') . "' 
                AND Dates <= '" . $periodEnd->format('Y-m-d') . "'";
    $resOT = $conn->query($sqlOT);
    $otAmount = ($resOT && $resOT->num_rows) ? floatval($resOT->fetch_assoc()['totalOT']) : 0;

    // รวม Bonus
    $sqlBonus = "SELECT IFNULL(SUM(Amount),0) AS totalBonus 
                 FROM bonus 
                 WHERE EmployeeID='" . $conn->real_escape_string($employeeID) . "' 
                   AND Dates >= '" . $periodStart->format('Y-m-d') . "' 
                   AND Dates <= '" . $periodEnd->format('Y-m-d') . "'";
    $resBonus = $conn->query($sqlBonus);
    $bonusAmount = ($resBonus && $resBonus->num_rows) ? floatval($resBonus->fetch_assoc()['totalBonus']) : 0;

    $deductionAmount = 0; // ปรับตามต้องการ
    $netSalary = $baseSalary + $otAmount + $bonusAmount - $deductionAmount;

    // บันทึกลง salary หากยังไม่มี
    $sqlCheck = "SELECT * FROM salary 
                 WHERE EmployeeID='" . $conn->real_escape_string($employeeID) . "' 
                   AND PeriodStart='" . $periodStart->format('Y-m-d') . "' 
                   AND PeriodEnd='" . $periodEnd->format('Y-m-d') . "'";
    $checkResult = $conn->query($sqlCheck);
    if (!$checkResult || $checkResult->num_rows == 0) {
        $sqlInsert = "INSERT INTO salary (EmployeeID, PeriodStart, PeriodEnd, BaseSalary, OTamount, Bonusamount, DeductionAmount, NetSalary)
                      VALUES ('" . $conn->real_escape_string($employeeID) . "','" . $periodStart->format('Y-m-d') . "','" . $periodEnd->format('Y-m-d') . "',
                              " . floatval($baseSalary) . ", " . floatval($otAmount) . ", " . floatval($bonusAmount) . ", " . floatval($deductionAmount) . ", " . floatval($netSalary) . ")";
        $conn->query($sqlInsert);
    }

    // ไปเดือนถัดไป
    $period->modify('+1 month');
}

// ----- ฟิลเตอร์เดือน/ปี สำหรับแสดงตาราง -----
$filterMonth = isset($_GET['month']) && $_GET['month'] !== '' ? intval($_GET['month']) : null;
$filterYear = isset($_GET['year']) && $_GET['year'] !== '' ? intval($_GET['year']) : null;

$sqlSalary = "SELECT * FROM salary WHERE EmployeeID='" . $conn->real_escape_string($employeeID) . "'";
if ($filterMonth)
    $sqlSalary .= " AND MONTH(PeriodStart) = $filterMonth";
if ($filterYear)
    $sqlSalary .= " AND YEAR(PeriodStart) = $filterYear";
$sqlSalary .= " ORDER BY PeriodStart DESC";

$salaryResult = $conn->query($sqlSalary);
?>

<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>โปรไฟล์ & เงินเดือน - Payroll System</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #007bff;
            --bg: #f7f9fc;
            --white: #ffffff;
            --text-dark: #222;
            --text-muted: #666;
            --shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Kanit', sans-serif;
        }

        body {
            background: var(--bg);
            color: var(--text-dark);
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
            padding: 30px 40px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .header h1 {
            font-size: 22px;
        }

        .user-info a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .card {
            background: var(--white);
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            max-width: 900px;
            margin: 0 auto;
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }

        .card img {
            width: 180px;
            height: 180px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid var(--primary);
        }

        .card-content {
            flex: 1;
            min-width: 250px;
        }

        h2.card-title {
            margin-bottom: 16px;
            color: var(--primary);
        }

        .info {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 10px 16px;
        }

        .info label {
            font-weight: 600;
            color: #334;
        }

        .info div {
            padding: 6px 0;
            border-bottom: 1px solid #e0e4e8;
        }

        .actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
        }

        .btn {
            background: var(--primary);
            color: #fff;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }

        .btn.secondary {
            background: #6c757d;
        }

        .salary-table {
            margin-top: 24px;
            border-collapse: collapse;
            width: 100%;
        }

        .salary-table th,
        .salary-table td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: left;
        }

        .salary-table th {
            background: #f0f0f0;
        }

        @media(max-width:768px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
                flex-direction: row;
                flex-wrap: wrap;
                justify-content: center;
            }

            .main {
                margin-left: 0;
                padding: 16px;
            }

            .card {
                flex-direction: column;
                align-items: center;
            }
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>

    <div class="main">
        <div class="header">
            <div class="user-info">
                ผู้ใช้งาน:
                <a href="profile.php"><?= htmlspecialchars($admin['name']) ?></a>
            </div>
        </div>

        <div class="actions">
            <a href="home.php" class="btn secondary">กลับหน้าแรก</a>
        </div>

        <h2 class="card-title" style="margin-top:20px;">เงินเดือนย้อนหลัง</h2>
        <form method="get" style="margin-bottom:16px;">
            เดือน: <select name="month">
                <option value="">ทั้งหมด</option>
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= ($m == $filterMonth) ? 'selected' : '' ?>><?= $m ?></option>
                <?php endfor; ?>
            </select>
            ปี: <select name="year">
                <option value="">ทั้งหมด</option>
                <?php for ($y = date('Y', strtotime($startDate->format('Y-m-d'))); $y <= date('Y'); $y++): ?>
                    <option value="<?= $y ?>" <?= ($y == $filterYear) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>
            <button type="submit">ดูเงินเดือน</button>
        </form>

        <?php if ($salaryResult && $salaryResult->num_rows > 0): ?>
            <table class="salary-table">
                <tr>
                    <th>ช่วงเงินเดือน</th>
                    <th>BaseSalary</th>
                    <th>OT</th>
                    <th>Bonus</th>
                    <th>Deduction</th>
                    <th>NetSalary</th>
                </tr>
                <?php while ($row = $salaryResult->fetch_assoc()): ?>
                    <tr>
                        <td><?= (new DateTime($row['PeriodStart']))->format('d-m-Y') ?> ถึง
                            <?= (new DateTime($row['PeriodEnd']))->format('d-m-Y') ?>
                        </td>
                        <td><?= number_format($row['BaseSalary'], 2) ?> ฿</td>
                        <td><?= number_format($row['OTamount'], 2) ?> ฿</td>
                        <td><?= number_format($row['Bonusamount'], 2) ?> ฿</td>
                        <td><?= number_format($row['DeductionAmount'], 2) ?> ฿</td>
                        <td><?= number_format($row['NetSalary'], 2) ?> ฿</td>
                    </tr>
                <?php endwhile; ?>
            </table>
        <?php else: ?>
            <p>ไม่พบข้อมูลเงินเดือนสำหรับช่วงนี้</p>
        <?php endif; ?>

    </div>
</body>

</html>