<?php
include("../connect_db.php");

if (isset($_GET['departmentID'])) {
    $departmentID = $_GET['departmentID'];
    $sql = "SELECT * FROM positions WHERE DepartmentID='$departmentID' ORDER BY PositionName ASC";
    $rs = $conn->query($sql);

    $options = "<option value=''>-- เลือกตำแหน่ง --</option>";
    while ($pos = $rs->fetch_object()) {
        $options .= "<option value='{$pos->PositionName}'>{$pos->PositionName}</option>";
    }
    echo $options;
}
?>