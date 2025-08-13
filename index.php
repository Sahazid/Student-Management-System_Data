<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "student_db";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// DELETE
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: index.php");
    exit();
}

// ADD / UPDATE
if (isset($_POST['save'])) {
    // incoming values
    $id = intval($_POST['id']);
    $name = trim($_POST['name']);
    $batch = trim($_POST['batch']);
    $dept = trim($_POST['department']);
    $course = trim($_POST['course_name']);
    $cgpa = floatval($_POST['cgpa']);

    try {
        if (!empty($_POST['original_id'])) {
            // UPDATE flow
            $orig = intval($_POST['original_id']);

            // Update students info
            $stmt = $conn->prepare("UPDATE students SET id = ?, name = ?, batch = ?, phone = ? WHERE id = ?");
            $stmt->bind_param("isssi", $id, $name, $batch, $dept, $orig);
            $stmt->execute();
            $stmt->close();

          
            $stmt = $conn->prepare("SELECT COUNT(*) FROM courses WHERE student_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->bind_result($countNew);
            $stmt->fetch();
            $stmt->close();

            if ($countNew > 0) {
                $stmt = $conn->prepare("UPDATE courses SET course_name = ?, cgpa = ? WHERE student_id = ?");
                $stmt->bind_param("sdi", $course, $cgpa, $id);
                $stmt->execute();
                $stmt->close();
            } else {
               
                $stmt = $conn->prepare("SELECT COUNT(*) FROM courses WHERE student_id = ?");
                $stmt->bind_param("i", $orig);
                $stmt->execute();
                $stmt->bind_result($countOrig);
                $stmt->fetch();
                $stmt->close();

                if ($countOrig > 0) {
                    
                    $stmt = $conn->prepare("UPDATE courses SET student_id = ?, course_name = ?, cgpa = ? WHERE student_id = ?");
                    $stmt->bind_param("isdi", $id, $course, $cgpa, $orig);
                    
                    $stmt->close();

                    
                    $stmt = $conn->prepare("UPDATE courses SET course_name = ?, cgpa = ? WHERE student_id = ?");
                    $stmt->bind_param("sdi", $course, $cgpa, $orig);
                    $stmt->execute();
                    $stmt->close();

                    if ($orig !== $id) {
                        $stmt = $conn->prepare("UPDATE courses SET student_id = ? WHERE student_id = ?");
                        $stmt->bind_param("ii", $id, $orig);
                        $stmt->execute();
                        $stmt->close();
                    }
                } else {
                   
                    $stmt = $conn->prepare("INSERT INTO courses (student_id, course_name, cgpa) VALUES (?, ?, ?)");
                    $stmt->bind_param("isd", $id, $course, $cgpa);
                    $stmt->execute();
                    $stmt->close();
                }
            }

        } else {
            // ADD flow
            $stmt = $conn->prepare("INSERT INTO students (id, name, batch, phone) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("isss", $id, $name, $batch, $dept);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("INSERT INTO courses (student_id, course_name, cgpa) VALUES (?, ?, ?)");
            $stmt->bind_param("isd", $id, $course, $cgpa);
            $stmt->execute();
            $stmt->close();
        }

        header("Location: index.php");
        exit();
    } catch (Exception $e) {
       
        echo "<pre style='color: red;'>Error: " . htmlspecialchars($e->getMessage()) . "</pre>";
    }
}

// Sorting + filtering
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$orderBy = '';
if (isset($_GET['sort'])) {
    switch ($_GET['sort']) {
        case 'student_name': $orderBy = " ORDER BY students.name ASC"; break;
        case 'student_id': $orderBy = " ORDER BY students.id ASC"; break;
        case 'batch': $orderBy = " ORDER BY students.batch ASC"; break;
        case 'department': $orderBy = " ORDER BY students.phone ASC"; break;
        case 'course_name': $orderBy = " ORDER BY courses.course_name ASC"; break;
        case 'cgpa': $orderBy = " ORDER BY courses.cgpa DESC"; break;
    }
}

$sql = "SELECT students.id, students.name, students.batch, students.phone AS department, 
               courses.course_name, courses.cgpa
        FROM students
        LEFT JOIN courses ON students.id = courses.student_id";

if ($filter !== '') {
    $f = $conn->real_escape_string($filter);
    $sql .= " WHERE students.name LIKE '%$f%' 
              OR students.id LIKE '%$f%' 
              OR students.batch LIKE '%$f%' 
              OR students.phone LIKE '%$f%' 
              OR courses.course_name LIKE '%$f%' 
              OR courses.cgpa LIKE '%$f%'";
}
$sql .= $orderBy;
$result = $conn->query($sql);

// Edit mode 
$editData = null;
if (isset($_GET['edit'])) {
    $eid = intval($_GET['edit']);
    $stmt = $conn->prepare("
        SELECT students.id, students.name, students.batch, students.phone AS department, 
               courses.course_name, courses.cgpa
        FROM students
        LEFT JOIN courses ON students.id = courses.student_id
        WHERE students.id = ?
        LIMIT 1
    ");
    $stmt->bind_param("i", $eid);
    $stmt->execute();
    $editData = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Student Management System</title>
<style>
    body {
        font-family: Arial, sans-serif;
        background-color: #f9faf9;
        margin: 0;
        padding: 20px;
        color: #111;
    }

    h1 {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 20px;
    }

    /* Sorting category buttons */
    .sort-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }

    .sort-buttons a {
        background-color: #e9f3ea;
        padding: 8px 14px;
        border-radius: 8px;
        text-decoration: none;
        color: #111;
        font-size: 14px;
        font-weight: 500;
    }

    .sort-buttons a:hover {
        background-color: #d2e8d5;
    }

    /* Search bar */
    .search-bar {
        display: flex;
        align-items: center;
        background-color: #e9f3ea;
        padding: 8px 12px;
        border-radius: 8px;
        margin-bottom: 15px;
        max-width: 300px;
    }

    .search-bar input {
        border: none;
        background: none;
        outline: none;
        margin-left: 8px;
        flex: 1;
        font-size: 14px;
    }

    /* Filter/Clear buttons */
    .filter-buttons {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }

    .filter-buttons .btn {
        background-color: #e9f3ea;
        padding: 6px 14px;
        border-radius: 6px;
        border: none;
        cursor: pointer;
        font-size: 14px;
    }

    .filter-buttons .btn:hover {
        background-color: #d2e8d5;
    }

    /* Form layout */
    .form-grid {
        display: flex;
        gap: 15px 20px;
        margin-bottom: 15px;
    }

    .form-grid input {
        width: 40%;
        padding: 10px;
        border: 1px solid #d1d5db;
        border-radius: 8px;
        font-size: 14px;
    }

    /* Add button */
    .add-btn {
        background-color: #22c55e;
        color: white;
        border: none;
        padding: 8px 20px;
        border-radius: 6px;
        font-size: 14px;
        cursor: pointer;
    }

    .add-btn:hover {
        background-color: #16a34a;
    }

    /* Table */
    table {
        width: 100%;
        border-collapse: collapse;
        background-color: white;
        margin-top: 20px;
        border-radius: 6px;
        overflow: hidden;
    }

    th, td {
        padding: 10px;
        border-bottom: 1px solid #e5e7eb;
        font-size: 14px;
        text-align: left;
    }

    th {
        background-color: #f3f4f6;
        font-weight: bold;
    }

    tr:hover {
        background-color: #f9fafb;
    }

    .actions a {
        color: #22c55e;
        text-decoration: none;
        margin-right: 8px;
    }

    .actions a:hover {
        text-decoration: underline;
    }

     /* Top Bar Styling */
.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #f9fefb;
    padding: 10px 20px;
    border-radius: 10px;
    font-family: Arial, sans-serif;

    border-bottom: 2px solid #ddd; /* horizontal line */
}



/* Left side */
.left {
    display: flex;
    align-items: center;
    gap: 10px;
    font-weight: bold;
    font-size: 16px;
}

/* Search box */
.search-box {
    display: flex;
    align-items: center;
    background: #e6f3eb;
    padding: 5px 10px;
    border-radius: 8px;
}

.search-box input {
    border: none;
    outline: none;
    background: transparent;
    padding: 5px;
    font-size: 14px;
}

/* Right side */
.right {
    display: flex;
    align-items: center;
    gap: 15px;
}

.bell {
    font-size: 18px;
    cursor: pointer;
}

.avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    cursor: pointer;
}


a {
  text-decoration: none; /* removes underline */
  color: inherit;        /* match surrounding text color */
}

a.clear-btn {
  background-color: #e6f3e6;
  border: 1px solid #e6f3e6;
  padding: 8px 12px;
  border-radius: 5px;
  display: inline-block; 
  cursor: pointer;
}

a.clear-btn:hover {
  background-color: #d4e8d4;
}





</style>
</head>
<body>


<!-- Top Bar -->
<div class="top-bar">
    <div class="left">
        <span class="logo"> 👑 </span>
        <span class="title">Student Management System</span>
    </div>

    <div class="right">
        <div class="search-box">
            <i class="search-icon">🔍</i>
            <input type="text" placeholder="Search">
        </div>
        <i class="bell">🔔</i>
        <img class="avatar" src="wallpaperflare.com_wallpaper (3).jpg" alt="User">
    </div>
</div>



<h1>Student Management System</h1>

<!-- Sorting buttons -->
<div class="sort-buttons">
    <a href="?sort=student_name">Student Name</a>
    <a href="?sort=student_id">Student ID</a>
    <a href="?sort=batch">Batch</a>
    <a href="?sort=department">Department</a>
    <a href="?sort=course_name">Course Name</a>
    <a href="?sort=cgpa">CGPA</a>
</div>

<!-- Search -->
<form method="get" class="search-bar">
    🔍
    <input type="text" name="filter" placeholder="Search..." value="<?= htmlspecialchars($filter) ?>">
</form>

<!-- Filter buttons -->
<div class="filter-buttons">
    <button type="submit" class="btn">Filter</button>
    <a href="index.php" class="clear-btn">Clear</a>
</div>

<!-- Add/Edit Form -->
<form method="post">
    <div class="form-grid">
        <?php if ($editData): ?>
            <input type="number" name="id" value="<?= htmlspecialchars($editData['id']) ?>" readonly placeholder="Enter ID">
            <input type="hidden" name="original_id" value="<?= htmlspecialchars($editData['id']) ?>">
        <?php else: ?>
            <input type="number" name="id" placeholder="Enter ID" required>
        <?php endif; ?>

        <input type="text" name="name" placeholder="Enter Name" value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
        <input type="text" name="batch" placeholder="Enter Batch" value="<?= htmlspecialchars($editData['batch'] ?? '') ?>">
        <br>
        <input type="text" name="department" placeholder="Enter Department" value="<?= htmlspecialchars($editData['department'] ?? '') ?>">
        <input type="text" name="course_name" placeholder="Enter Course Name" value="<?= htmlspecialchars($editData['course_name'] ?? '') ?>">
        <input type="text" name="cgpa" step="0.01" placeholder="Enter CGPA" value="<?= htmlspecialchars($editData['cgpa'] ?? '') ?>" required>
    </div>
    <button type="submit" name="save" class="add-btn"><?= $editData ? 'Update' : 'Add' ?></button>
</form>

<!-- Table -->
<table>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Batch</th>
        <th>Department</th>
        <th>Course</th>
        <th>CGPA</th>
        <th>Actions</th>
    </tr>
    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['id']) ?></td>
                <td><?= htmlspecialchars($row['name']) ?></td>
                <td><?= htmlspecialchars($row['batch']) ?></td>
                <td><?= htmlspecialchars($row['department']) ?></td>
                <td><?= htmlspecialchars($row['course_name']) ?></td>
                <td><?= htmlspecialchars($row['cgpa']) ?></td>
                <td class="actions">
                    <a href="?edit=<?= $row['id'] ?>">Edit</a>
                    <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Delete this record?')">Delete</a>
                </td>
            </tr>
        <?php endwhile; ?>
    <?php else: ?>
        <tr><td colspan="7">No records found</td></tr>
    <?php endif; ?>
</table>

</body>
</html>

<?php $conn->close(); ?>