<?php
// settings.php
?>
<!doctype html>
<html lang="th">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>ตั้งค่าระบบ - Payroll System</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #ffffff;
            --accent: #0b63d4;
            --muted: #65738a;
            --primary: #007bff;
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
            padding: 20px
        }

        .card {
            background: var(--card);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            max-width: 700px
        }

        label {
            display: block;
            margin-top: 10px;
            font-weight: 600
        }

        input {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
            border: 1px solid #ccc;
            border-radius: 6px
        }

        button {
            margin-top: 16px;
            background: var(--accent);
            color: #fff;
            border: none;
            padding: 10px 14px;
            border-radius: 6px;
            cursor: pointer
        }

        button:hover {
            background: #094b9f
        }
    </style>
</head>

<body>
    <div class="sidebar">
        <h2>เมนูหลัก</h2>
        <?php include("nav.php"); ?>
    </div>php">⚙️ ตั้งค่า</a><br>

    <div class="main">
        <h1>ตั้งค่าระบบ</h1>
        <div class="card">
            <form action="#" method="post">
                <label>เวลาเริ่มงานปกติ</label>
                <input type="time" name="work_start" value="08:00">

                <label>เกณฑ์มาสาย (นาที)</label>
                <input type="number" name="late_limit" value="15">

                <label>อัตราหักมาสาย (฿/นาที)</label>
                <input type="number" name="late_deduct" value="5">

                <label>อัตราโอที (฿/ชั่วโมง)</label>
                <input type="number" name="ot_rate" value="150">

                <label>เป้าหมายบริษัท (รายปี)</label>
                <input type="number" name="target" value="1000000">

                <button type="submit">บันทึกการตั้งค่า</button>
            </form>
        </div>
    </div>
</body>

</html>