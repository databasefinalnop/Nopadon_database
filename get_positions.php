<?php
include("connect_db.php");

$deptID = $_GET['DepartmentID'] ?? '';

if ($deptID === '') {
    echo json_encode([]);
    exit();
}

$sql = "SELECT PositionName FROM positions WHERE DepartmentID = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $deptID);
$stmt->execute();
$result = $stmt->get_result();

$positions = [];
while ($row = $result->fetch_assoc()) {
    $positions[] = $row;
}

echo json_encode($positions);
?>
