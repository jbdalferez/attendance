<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

$message = '';

// Handle adding new course
if (isset($_POST['add_course'])) {
    $course_name = trim($_POST['course_name']);
    $course_code = trim($_POST['course_code']);
    if ($course_name !== '') {
        $stmt = $pdo->prepare("INSERT INTO courses (course_name, course_code) VALUES (?, ?)");
        $stmt->execute([$course_name, $course_code]);
        $message = "Course added successfully.";
    }
}

// Handle adding new year level
if (isset($_POST['add_year_level'])) {
    $year_level = intval($_POST['year_level']);
    if ($year_level > 0) {
        // Check if year level exists
        $stmt = $pdo->prepare("SELECT id FROM year_levels WHERE year_level = ?");
        $stmt->execute([$year_level]);
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO year_levels (year_level) VALUES (?)");
            $stmt->execute([$year_level]);
            $message = "Year level added successfully.";
        } else {
            $message = "Year level already exists.";
        }
    }
}

// Fetch courses and year levels
$courses = $pdo->query("SELECT * FROM courses ORDER BY course_name")->fetchAll();
$year_levels = $pdo->query("SELECT * FROM year_levels ORDER BY year_level")->fetchAll();

// Filter attendance
$filter_course = $_GET['course_id'] ?? '';
$filter_year = $_GET['year_level'] ?? '';

$query = "SELECT a.*, u.username, u.course_program, u.year_level, c.course_name
          FROM attendance a
          JOIN users u ON a.user_id = u.id
          JOIN courses c ON a.course_id = c.id
          WHERE 1=1";
$params = [];

if ($filter_course !== '') {
    $query .= " AND c.id = ?";
    $params[] = $filter_course;
}
if ($filter_year !== '') {
    $query .= " AND u.year_level = ?";
    $params[] = $filter_year;
}

$query .= " ORDER BY a.attendance_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$attendances = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Manage</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <h2>Admin Management</h2>
    <p class="logout-link"><a href="logout.php">Logout</a></p>

    <?php if ($message): ?>
        <p class="success-message"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <h3>Add New Course</h3>
    <form method="post" action="">
        <label>Course Name:</label>
        <input type="text" name="course_name" required>
        <label>Course Code (optional):</label>
        <input type="text" name="course_code">
        <button type="submit" name="add_course">Add Course</button>
    </form>

    <h3>Add New Year Level</h3>
    <form method="post" action="">
        <label>Year Level (number):</label>
        <input type="number" name="year_level" min="1" required>
        <button type="submit" name="add_year_level">Add Year Level</button>
    </form>

    <h3>Attendance Records</h3>
    <form method="get" class="filter-form" action="">
        <label for="course_id">Filter by Course:</label>
        <select name="course_id" id="course_id">
            <option value="">--All--</option>
            <?php foreach ($courses as $course): ?>
                <option value="<?= $course['id'] ?>" <?= ($filter_course == $course['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($course['course_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="year_level">Filter by Year Level:</label>
        <select name="year_level" id="year_level">
            <option value="">--All--</option>
            <?php foreach ($year_levels as $yl): ?>
                <option value="<?= $yl['year_level'] ?>" <?= ($filter_year == $yl['year_level']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($yl['year_level']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Filter</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>Student Username</th>
                <th>Course/Program</th>
                <th>Year Level</th>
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
                    <td><?= htmlspecialchars($att['username']) ?></td>
                    <td><?= htmlspecialchars($att['course_program']) ?></td>
                    <td><?= htmlspecialchars($att['year_level']) ?></td>
                    <td><?= htmlspecialchars($att['course_name']) ?></td>
                    <td><?= htmlspecialchars($att['attendance_date']) ?></td>
                    <td><?= htmlspecialchars($att['status']) ?></td>
                    <td><?= $att['is_late'] ? 'Yes' : 'No' ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="7">No attendance records found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
