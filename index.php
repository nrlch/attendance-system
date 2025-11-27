<?php
require_once 'db_connect.php';

// إضافة طالب
$add_message = '';
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action'])){
    if($_POST['action']=='add_student'){
        $student_id = $_POST['student_id'] ?? '';
        $fullname = $_POST['fullname'] ?? '';
        if($student_id && $fullname){
            $stmt = $conn->prepare("INSERT INTO students (student_id, fullname) VALUES (?, ?)");
            $stmt->execute([$student_id, $fullname]);

            // إضافة كل الحصص الموجودة للطالب الجديد
            $sessions_stmt = $conn->query("SELECT DISTINCT session_number FROM attendance_sessions");
            $sessions = $sessions_stmt->fetchAll(PDO::FETCH_COLUMN);

            foreach($sessions as $sess){
                $stmtIns = $conn->prepare("INSERT INTO attendance_sessions (student_id, session_number, status) VALUES (?, ?, 'absent')");
                $stmtIns->execute([$student_id, $sess]);
            }

            $add_message = "Student added successfully!";
        } else {
            $add_message = "Please fill all required fields.";
        }
    }

    // حذف طالب
    if($_POST['action']=='delete_student'){
        $student_id = $_POST['student_id'];
        if($student_id){
            $stmt1 = $conn->prepare("DELETE FROM attendance_sessions WHERE student_id=?");
            $stmt1->execute([$student_id]);
            $stmt2 = $conn->prepare("DELETE FROM students WHERE student_id=?");
            $stmt2->execute([$student_id]);
        }
    }

    // إضافة حصة جديدة
    if($_POST['action']=='add_session'){
        $stmtMax = $conn->query("SELECT MAX(session_number) AS max_sess FROM attendance_sessions");
        $row = $stmtMax->fetch(PDO::FETCH_ASSOC);
        $next_session = $row['max_sess'] ? $row['max_sess'] + 1 : 1;

        $stmt_students = $conn->query("SELECT * FROM students");
        foreach($stmt_students as $s){
            $check = $conn->prepare("SELECT COUNT(*) FROM attendance_sessions WHERE student_id=? AND session_number=?");
            $check->execute([$s['student_id'], $next_session]);
            if($check->fetchColumn()==0){
                $stmtIns = $conn->prepare("INSERT INTO attendance_sessions (student_id, session_number, status) VALUES (?, ?, 'absent')");
                $stmtIns->execute([$s['student_id'], $next_session]);
            }
        }
    }

    // تحديث حضور
    if($_POST['action']=='update_attendance'){
        $student_id = $_POST['student_id'];
        $session_number = $_POST['session_number'];
        $status = $_POST['status']=='1' ? 'present' : 'absent';
        $stmt = $conn->prepare("UPDATE attendance_sessions SET status=? WHERE student_id=? AND session_number=?");
        $stmt->execute([$status, $student_id, $session_number]);
    }
}

// جلب الطلاب والحصص
$students_stmt = $conn->query("SELECT * FROM students");
$students = $students_stmt->fetchAll(PDO::FETCH_ASSOC);
$sessions_stmt = $conn->query("SELECT DISTINCT session_number FROM attendance_sessions ORDER BY session_number ASC");
$sessions = $sessions_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Attendance System</title>
<link rel="stylesheet" href="styles.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<header class="nav-wrap">
<nav class="nav container">
  <a class="brand" href="#">Attendance<span class="dot">.</span></a>
  <ul class="nav-links">
    <li><a href="#attendance">Attendance</a></li>
    <li><a href="#add">Add Student</a></li>
    <li><a href="#reports">Reports</a></li>
  </ul>
  <form method="post" style="display:inline;">
    <input type="hidden" name="action" value="add_session">
    <button type="submit" class="btn-primary">Add Session</button>
  </form>
</nav>
</header>

<main class="container">

<section class="hero card">
  <h1>Attendance System</h1>
  <p class="lead">Modern Mobile-First Design with warm colors</p>
</section>

<section id="attendance" class="card">
<h2>Attendance Table</h2>
<div class="table-wrap">
<table id="attendance-table">
<thead>
<tr>
<th>Student ID</th>
<th>Full Name</th>
<?php foreach($sessions as $sess): ?>
<th>Session <?= $sess ?></th>
<?php endforeach; ?>
<th>Notes</th>
<th>Delete</th>
</tr>
</thead>
<tbody>
<?php
foreach($students as $s):
    $stmt_att = $conn->prepare("SELECT * FROM attendance_sessions WHERE student_id=? ORDER BY session_number ASC");
    $stmt_att->execute([$s['student_id']]);
    $att = $stmt_att->fetchAll(PDO::FETCH_ASSOC);
    $absent_count = count(array_filter($att, fn($a)=>$a['status']=='absent'));
?>
<tr <?php 
if($absent_count<3) echo 'style="background-color:#d4edda;"';
elseif($absent_count<=4) echo 'style="background-color:#fff3cd;"';
else echo 'style="background-color:#f8d7da;"';
?>>
<td><?= $s['student_id'] ?></td>
<td><?= $s['fullname'] ?></td>
<?php foreach($att as $a): ?>
<td><input type="checkbox" class="attendance-checkbox" data-student="<?= $s['student_id'] ?>" data-session="<?= $a['session_number'] ?>" <?= $a['status']=='present'?'checked':'' ?>></td>
<?php endforeach; ?>
<td>
<?php
if($absent_count<3) echo "Good attendance – Excellent participation";
elseif($absent_count<=4) echo "Warning – attendance low";
else echo "Excluded – too many absences";
?>
</td>
<td>
<form method="post" style="display:inline;">
  <input type="hidden" name="action" value="delete_student">
  <input type="hidden" name="student_id" value="<?= $s['student_id'] ?>">
  <button type="submit" class="btn-danger">Delete</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</section>

<section id="add" class="card">
<h2>Add Student</h2>
<?php if($add_message) echo "<p>$add_message</p>"; ?>
<form id="add-student-form" method="post">
<input type="hidden" name="action" value="add_student">
<label>Student ID: <input type="text" name="student_id"></label><br>
<label>Full Name: <input type="text" name="fullname"></label><br>
<button type="submit" class="btn-primary">Add Student</button>
</form>
</section>

<section id="reports" class="card">
  <h2>Attendance Reports</h2>
  <canvas id="attendanceChart" width="400" height="200"></canvas>
</section>

<footer class="muted small center card">
<p>&copy;256 2025 — All rights reserved.</p>
</footer>

<script src="main.js"></script>
<script>
// Chart.js setup
const ctx = document.getElementById('attendanceChart').getContext('2d');
const labels = [<?php foreach($students as $s) { echo "'".$s['fullname']."',"; } ?>];
const data = {
    labels: labels,
    datasets: [{
        label: 'Absences',
        data: [
            <?php foreach($students as $s){
                $stmt_att = $conn->prepare("SELECT * FROM attendance_sessions WHERE student_id=?");
                $stmt_att->execute([$s['student_id']]);
                $att = $stmt_att->fetchAll(PDO::FETCH_ASSOC);
                $absent_count = count(array_filter($att, fn($a)=>$a['status']=='absent'));
                echo $absent_count.",";
            } ?>
        ],
        backgroundColor: '#f28c8c'
    },
    {
        label: 'Present',
        data: [
            <?php foreach($students as $s){
                $stmt_att = $conn->prepare("SELECT * FROM attendance_sessions WHERE student_id=?");
                $stmt_att->execute([$s['student_id']]);
                $att = $stmt_att->fetchAll(PDO::FETCH_ASSOC);
                $present_count = count($att) - count(array_filter($att, fn($a)=>$a['status']=='absent'));
                echo $present_count.",";
            } ?>
        ],
        backgroundColor: '#d4edda'
    }]
};
const config = { type: 'bar', data: data, options: { responsive: true, plugins: { legend: { position: 'top' }, title: { display: true, text: 'Attendance Summary' } } } };
new Chart(ctx, config);
</script>

</body>
</html>
