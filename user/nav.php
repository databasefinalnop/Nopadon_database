<?php
// nav.php
$menu_items = [
    ['title' => 'หน้าหลัก', 'link' => 'profile.php', 'icon' => '👥'],
    ['title' => 'ดูเงินเดือนย้อนหลัง', 'link' => 'payslip.php', 'icon' => '💵'],
    ['title' => 'บันทึกเข้างาน', 'link' => 'attendance.php', 'icon' => '💼'],
    ['title' => 'ออกจากระบบ', 'link' => '../logout.php', 'icon' => '🚪']
];
?>

<div class="sidebar">
    <h2>เมนูหลัก</h2>
    <?php foreach ($menu_items as $item): ?>
        <a href="<?= htmlspecialchars($item['link']) ?>">
            <span><?= $item['icon'] ?></span> <?= htmlspecialchars($item['title']) ?>
        </a>
    <?php endforeach; ?>
</div>