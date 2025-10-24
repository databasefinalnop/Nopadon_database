<?php
session_start();
ob_start();

if (empty($_SESSION['adminid'])) {
    header("Location:index.php");
    exit();
}

include("../connect_db.php"); // เชื่อมต่อฐานข้อมูล

$adminid = $_SESSION['adminid'];

// ดึงข้อมูลแอดมิน
$sql = "SELECT * FROM admin WHERE adminid = '$adminid'";
$result = $conn->query($sql);
$admin = $result->fetch_assoc();

// เมื่อมีการกดปุ่มบันทึก
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $tel = $_POST['tel'];

    // ถ้ามีการอัปโหลดรูปใหม่
    if (!empty($_FILES['image']['name'])) {
        $targetDir = "uploads/";
        $targetFile = $targetDir . basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $targetFile);
        $imagePath = $targetFile;
    } else {
        $imagePath = $admin['image']; // ถ้าไม่ได้อัปโหลดใหม่ ใช้ของเดิม
    }

    // อัปเดตข้อมูลในฐานข้อมูล
    $update = "UPDATE admin SET 
                name='$name',
                tel='$tel',
                image='$imagePath'
               WHERE adminid='$adminid'";
    if ($conn->query($update)) {
        header("Location: profile.php");
        exit();
    } else {
        echo "<script>alert('เกิดข้อผิดพลาดในการบันทึกข้อมูล');</script>";
    }
}
?>

<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>แก้ไขข้อมูลโปรไฟล์ - Payroll System</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #f4f7fb;
            --card: #fff;
            --accent: #0b63d4;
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

        .container {
            max-width: 800px;
            margin: 40px auto;
            padding: 20px;
        }

        .card {
            background: var(--card);
            padding: 24px;
            border-radius: 12px;
            box-shadow: 0 6px 18px rgba(10, 30, 60, .06);
        }

        h2 {
            margin-bottom: 24px;
            color: var(--accent);
            justify-content: center;
            display: flex;
        }

        .form-group {
            margin-bottom: 16px;
        }
        

        label {
            font-weight: 600;
            color: #334;
            display: block;
            margin-bottom: 6px;
        }

        input[type="text"], input[type="file"] {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
        }

        .img-profile {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 10px auto 20px;
            border: #4b5256ff 2px solid;
        }

        .img-profile img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .actions {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        .btn {
            background: var(--accent);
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
    </style>
</head>

<body>
<div class="container">
    <div class="card">
        <h2>แก้ไขข้อมูลโปรไฟล์ผู้ดูแลระบบ</h2>
        <form method="POST" enctype="multipart/form-data">
            <div class="img-profile">
                <img src="<?= htmlspecialchars($admin['image'] ?? 'default.png') ?>" alt="Profile Picture">
            </div>

            <div class="form-group">
                <label>ชื่อ-นามสกุล:</label>
                <input type="text" name="name" value="<?= htmlspecialchars($admin['name'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label>เบอร์โทรศัพท์:</label>
                <input type="text" name="tel" value="<?= htmlspecialchars($admin['tel'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label>อัปโหลดรูปภาพใหม่:</label>
                <input type="file" name="image" accept="image/*">
            </div>

            <div class="actions">
                <button type="submit" class="btn">บันทึก</button>
                <button type="reset" class="btn secondary">รีเซ็ต</button>
                <a href="profile.php" class="btn secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>
