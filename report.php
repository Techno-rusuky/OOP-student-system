<?php
include 'db.php';

//Abs
abstract class BaseModel{
    protected $conn;

    public function __construct($db){
        $this->conn = $db;
    }

    abstract public function getAll();
}

//Inh + Enc
class EnrollmentReport extends BaseModel{

    public function delete($id){
        $id = intval($id);
        $this->conn->query(
            "DELETE FROM enrollments WHERE enrollment_id=$id"
        );
    }

    // Poly
    public function getAll(){
        return $this->conn->query("
            SELECT e.enrollment_id, s.name AS student, c.course_name,
                   GROUP_CONCAT(t.name ORDER BY ct.sort_order SEPARATOR ', ') AS teachers
            FROM enrollments e
            JOIN students s ON e.student_id = s.student_id
            JOIN courses c ON e.course_id = c.course_id
            LEFT JOIN courses_teachers ct ON c.course_id = ct.course_id
            LEFT JOIN teachers t ON ct.teacher_id = t.teacher_id
            GROUP BY e.enrollment_id
            ORDER BY e.enrollment_id DESC
        ");
    }
}

// Obje
$reportObj = new EnrollmentReport($conn);


if(isset($_GET['delete'])){
    $reportObj->delete($_GET['delete']);
    header("Location: report.php");
    exit;
}

$q = $reportObj->getAll();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Enrollment Report</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container mt-4">

<h2 class="mb-4">Student Course Enrollment System</h2>
<a href="students.php" class="btn btn-primary">Students</a>
<a href="teachers.php" class="btn btn-success">Teachers</a>
<a href="courses.php" class="btn btn-warning">Courses</a>
<a href="enroll.php" class="btn btn-dark">Enroll</a>
<a href="report.php" class="btn btn-info">Report</a>
<hr>

<h3>Enrollment Report</h3>

<table class="table table-striped">
    <thead class="table-dark">
        <tr>
            <th>#</th>
            <th>Student</th>
            <th>Course</th>
            <th>Teachers</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $count = 1;
        while($r = $q->fetch_assoc()): 
        ?>
        <tr>
            <td><?= $count++ ?></td>
            <td><?= htmlspecialchars($r['student']) ?></td>
            <td><?= htmlspecialchars($r['course_name']) ?></td>
            <td><?= $r['teachers'] ? htmlspecialchars($r['teachers']) : 'No teachers assigned' ?></td>
            <td>
                <a href="?delete=<?= $r['enrollment_id'] ?>" class="btn btn-danger btn-sm" 
                   onclick="return confirm('Are you sure you want to delete this enrollment?')">
                    Delete
                </a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

</body>
</html>