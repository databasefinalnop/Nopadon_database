<?php
// insurance.php
// ดึงพนักงาน -> หักค่าประกัน 500 -> แสดง -> บันทึกลงตาราง bonus
session_start();
ob_start();
include("connect_db.php"); // ปรับ path ให้ถูกต้องถ้าจำเป็น

// การตั้งค่า
$insurance_fixed = 500; // บาท/เดือน (ตามที่ขอ)
$insurance_type = 'fixed'; // ถ้าต้องการเปลี่ยนเป็น percent ให้ปรับโค้ดเพิ่ม

// -----------------------------
// ดึงพนักงานจากตาราง employee
// -----------------------------
$sqlEmp = "SELECT EmployeeID, FirstName, BaseSalary, Startdate FROM employee";
$resEmp = $conn->query($sqlEmp);
if(!$resEmp){
    die("Query error (employee): " . $conn->error);
}

$employees = [];
while($r = $resEmp->fetch_assoc()){
    // ข้ามถ้าไม่มี Startdate
    if(empty($r['Startdate'])) continue;
    $employees[] = $r;
}
$resEmp->free();

// -----------------------------
// ฟังก์ชันช่วย: คืนวันที่ 1 ของทุกเดือน ระหว่าง start -> end
// -----------------------------
function monthRangeFirstDays(DateTime $start, DateTime $end) {
    $start = (clone $start)->modify('first day of this month');
    $end   = (clone $end)->modify('first day of this month');
    $dates = [];
    while($start <= $end){
        $dates[] = $start->format('Y-m-d');
        $start->modify('+1 month');
    }
    return $dates;
}

// -----------------------------
// เตรียม prepared statements สำหรับตรวจสอบและ insert
// -----------------------------
$checkSql = "SELECT COUNT(*) AS cnt FROM bonus WHERE EmployeeID = ? AND Type = 'ประกัน' AND Dates = ?";
$insSql   = "INSERT INTO bonus (EmployeeID, Type, Amount, Dates) VALUES (?, 'ประกัน', ?, ?)";

$checkStmt  = $conn->prepare($checkSql);
$insertStmt = $conn->prepare($insSql);

if(!$checkStmt || !$insertStmt){
    die("Prepare failed: " . $conn->error);
}

// -----------------------------
// เริ่ม transaction และทำการ insert รายการ (ถ้ายังไม่มี)
// -----------------------------
$conn->begin_transaction();

$inserted_total = 0;
$errors = [];

try {
    $today = new DateTime('first day of this month');

    foreach($employees as $emp){
        $empID = $emp['EmployeeID'];
        $baseSalary = floatval($emp['BaseSalary']);
        $startDate = new DateTime($emp['Startdate']);

        // กรณีต้องการใช้ percent ให้แก้โค้ดตรงนี้ (ตอนนี้ใช้ fixed 500)
        if($insurance_type === 'fixed'){
            $deduct = $insurance_fixed;
        } else {
            $deduct = round($baseSalary * $insurance_percent / 100, 2);
        }

        // สร้างรายการวันที่ 1 ของแต่ละเดือนตั้งแต่เริ่มงานจนถึงปัจจุบัน
        $dates = monthRangeFirstDays($startDate, $today);

        foreach($dates as $d){
            // ตรวจสอบว่ามีรายการอยู่แล้วหรือไม่
            if(!$checkStmt->bind_param('ss', $empID, $d)){
                throw new Exception("bind_param (check) failed: " . $checkStmt->error);
            }
            if(!$checkStmt->execute()){
                throw new Exception("checkStmt execute error for $empID $d: " . $checkStmt->error);
            }

            // buffer result -> bind_result -> fetch -> free_result (ป้องกัน commands out of sync)
            $checkStmt->store_result();
            $checkStmt->bind_result($cnt);
            $checkStmt->fetch();
            $checkStmt->free_result();

            if(intval($cnt) === 0){
                $amountToInsert = -1 * abs($deduct); // -500
                if(!$insertStmt->bind_param('sds', $empID, $amountToInsert, $d)){
                    throw new Exception("bind_param (insert) failed: " . $insertStmt->error);
                }
                if(!$insertStmt->execute()){
                    throw new Exception("Insert failed for $empID $d : " . $insertStmt->error);
                } else {
                    $affected = $insertStmt->affected_rows;
                    if($affected > 0) $inserted_total += $affected;
                }
            }
        }
    }

    // commit เมื่อทุกอย่างเรียบร้อย
    $conn->commit();
} catch(Exception $e){
    // ปลอดภัย: free result ถ้ามีค้าง
    @$checkStmt->free_result();
    @$insertStmt->free_result();

    try { $conn->rollback(); } catch(Exception $ex) { /* ignore */ }

    // ปิด statements
    $checkStmt->close();
    $insertStmt->close();

    die("Transaction failed: " . $e->getMessage());
}

// ปิด statement
$checkStmt->close();
$insertStmt->close();
?>

<!doctype html>
<html lang="th">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>หักค่าประกัน</title>
<link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
<style>
:root{--primary:#007bff;--bg:#f7f9fc;--white:#ffffff;--text-dark:#222;--text-muted:#666;--shadow:0 4px 12px rgba(0,0,0,0.05);}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Kanit',sans-serif;}
body{background:var(--bg);color:var(--text-dark);}
.sidebar{width:240px;background:var(--white);position:fixed;top:0;left:0;bottom:0;padding:24px 16px;box-shadow:var(--shadow);display:flex;flex-direction:column;gap:16px;}
.sidebar h2{color:var(--primary);font-size:20px;margin-bottom:10px;}
.sidebar a{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--text-dark);padding:10px 12px;border-radius:8px;transition:0.2s;}
.sidebar a:hover{background:var(--primary);color:#fff;}
.main{margin-left:260px;padding:24px;}
.table{width:100%;border-collapse:collapse;}
.table th{background:#0b63d4;color:#fff;padding:10px;}
.table td{padding:10px;border-bottom:1px solid #eee;}
.note{margin-top:12px;color:var(--text-muted);}
.summary{margin-top:12px;padding:12px;background:#fff;border-radius:8px;box-shadow:var(--shadow);max-width:900px;}
</style>
</head>
<body>
<div class="sidebar">
    <h2>เมนูหลัก</h2>
    <?php if(file_exists("nav.php")) include("nav.php"); ?>
</div>

<div class="main">
    <h1>หักค่าประกันอุบัติเหตุ</h1>
    <p>ระบบได้ทำการบันทึกค่าประกัน (-<?= number_format($insurance_fixed) ?>) ลงตาราง <code>bonus</code> สำหรับวันที่ 1 ของแต่ละเดือนตั้งแต่วันเริ่มงานถึงเดือนปัจจุบัน</p>

  

    <table class="table" style="margin-top:12px">
        <thead>
            <tr>
                <th>รหัส</th>
                <th>ชื่อ</th>
                <th>เงินเดือน</th>
                <th>ค่าประกัน (฿)</th>
                <th>เงินที่ได้รับสุทธิ (฿)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($employees as $e):
                $deduct = ($insurance_type == 'fixed') ? $insurance_fixed : ($e['BaseSalary'] * $insurance_percent / 100);
                $net = $e['BaseSalary'] - $deduct;
            ?>
            <tr>
                <td><?= htmlspecialchars($e['EmployeeID']) ?></td>
                <td><?= htmlspecialchars($e['FirstName']) ?></td>
                <td style="text-align:right;"><?= number_format($e['BaseSalary'],2) ?></td>
                <td style="text-align:right;"><?= number_format($deduct,2) ?></td>
                <td style="text-align:right;"><?= number_format($net,2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="note">หมายเหตุ: ระบบจะไม่เพิ่มรายการซ้ำ หากมีบันทึก (EmployeeID, Type='ประกัน', Dates) อยู่แล้ว</p>
</div>
</body>
</html>
