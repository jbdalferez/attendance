<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch courses for the student's course_program (optional: or all courses)
$stmt = $pdo->prepare("SELECT * FROM courses ORDER BY course_name");
$stmt->execute();
$courses = $stmt->fetchAll();

$message = '';
$error = '';

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $course_id = $_POST['course_id'] ?? '';
    $status = $_POST['status'] ?? '';
    $is_late = isset($_POST['is_late']) ? 1 : 0;
    $date = date('Y-m-d');

    // Validate inputs
    if ($course_id === '' || !in_array($status, ['present', 'absent'])) {
        $error = "Please select course and status.";
    } else {
        // Check if attendance already exists for this user, course, and date
        $stmt = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND course_id = ? AND attendance_date = ?");
        $stmt->execute([$user_id, $course_id, $date]);
        if ($stmt->fetch()) {
            $error = "You have already marked attendance for this course today.";
        } else {
            // Insert attendance
            $stmt = $pdo->prepare("INSERT INTO attendance (user_id, course_id, attendance_date, status, is_late) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $course_id, $date, $status, $is_late]);
            $message = "Attendance recorded successfully.";
        }
    }
}

// Fetch student's attendance history
$stmt = $pdo->prepare("
    SELECT a.*, c.course_name 
    FROM attendance a
    JOIN courses c ON a.course_id = c.id
    WHERE a.user_id = ?
    ORDER BY a.attendance_date DESC
");
$stmt->execute([$user_id]);
$attendances = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Attendance</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <h2>Mark Your Attendance</h2>
    <p class="logout-link"><a href="logout.php">Logout</a></p>

    <?php if ($message): ?>
        <p class="success-message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <?php if ($error): ?>
        <p class="error-list"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="post" action="">
        <label for="course_id">Select Course:</label>
        <select name="course_id" id="course_id" required>
            <option value="">--Select Course--</option>
            <?php foreach ($courses as $course): ?>
                <option value="<?= $course['id'] ?>"><?= htmlspecialchars($course['course_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Status:</label>
        <label><input type="radio" name="status" value="present" required> Present</label>
        <label><input type="radio" name="status" value="absent" required> Absent</label>

        <label><input type="checkbox" name="is_late" value="1"> Late</label>

        <button type="submit">Submit Attendance</button>
    </form>

    <h3>Your Attendance History</h3>
    <table>
        <thead>
            <tr>
                <th>Course</th>
                <th>Date</th>
                <th>Status</th>
                <th>Late</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($attendances): ?>
            <?php foreach ($attendances as $att): ?>
                <tr>
                    <td><?= htmlspecialchars($att['course_name']) ?></td>
                    <td><?= htmlspecialchars($att['attendance_date']) ?></td>
                    <td><?= htmlspecialchars($att['status']) ?></td>
                    <td><?= $att['is_late'] ? 'Yes' : 'No' ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="4">No attendance records found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
