<?php
// insurance.php - การหักค่าประกัน (ตัวอย่าง)
$employees = [
    ['id' => 'E001', 'name' => 'สมชาย', 'salary' => 15000],
    ['id' => 'E002', 'name' => 'สมหญิง', 'salary' => 18000],
    ['id' => 'E003', 'name' => 'อนุชา', 'salary' => 35000],
];
$insurance_type = 'fixed'; // 'fixed' or 'percent'
$insurance_fixed = 500; // บาท/เดือน
$insurance_percent = 1.5; // % ของเงินเดือน
?>
<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>หักค่าประกัน</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit&display=swap" rel="stylesheet">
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
            padding: 24px
        }

        .table {
            width: 100%;
            border-collapse: collapse
        }

        .table th {
            background: #0b63d4;
            color: #fff;
            padding: 10px
        }

        .table td {
            padding: 10px;
            border-bottom: 1px solid #eee
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>
    <div class="main">
        <h1>หักค่าประกันอุบัติเหตุ</h1>
        <p>ประเภทการหัก:
            <?php echo ($insurance_type == 'fixed') ? 'หักเป็นจำนวนเงิน (' . $insurance_fixed . ' ฿/เดือน)' : 'หักเป็นเปอร์เซ็นต์ (' . $insurance_percent . '%)'; ?>
        </p>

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
                <?php foreach ($employees as $e):
                    $deduct = ($insurance_type == 'fixed') ? $insurance_fixed : ($e['salary'] * $insurance_percent / 100);
                    $net = $e['salary'] - $deduct;
                    ?>
                    <tr>
                        <td><?php echo $e['id']; ?></td>
                        <td><?php echo $e['name']; ?></td>
                        <td><?php echo number_format($e['salary']); ?></td>
                        <td><?php echo number_format($deduct, 0); ?></td>
                        <td><?php echo number_format($net, 0); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>

</html>