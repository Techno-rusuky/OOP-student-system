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

// Inhe + Enca
class Enrollment extends BaseModel{

    public function enrollStudent($student,$course){
        $student_id = intval($student);
        $course_id  = intval($course);

        $this->conn->query(
            "INSERT INTO enrollments(student_id, course_id)
             VALUES($student_id,$course_id)"
        );
    }

    // Poly
    public function getAll(){
        return null;
    }

    public function getStudents(){
        return $this->conn->query(
            "SELECT * FROM students ORDER BY name"
        );
    }

    public function getCourses(){
        return $this->conn->query(
            "SELECT * FROM courses ORDER BY course_name"
        );
    }

    public function getCourseTeachers($course_id){
        return $this->conn->query("
            SELECT t.name
            FROM teachers t
            JOIN courses_teachers ct ON t.teacher_id = ct.teacher_id
            WHERE ct.course_id = ".intval($course_id)
        );
    }
}

// Obj
$enrollObj = new Enrollment($conn);


if(isset($_POST['enroll'])){
    $enrollObj->enrollStudent($_POST['student'],$_POST['course']);
    echo '<div class="alert alert-success">Student enrolled successfully!</div>';
}

$students = $enrollObj->getStudents();
$courses  = $enrollObj->getCourses();
?>



<!DOCTYPE html>
<html>
<head>
    <title>Enroll Student</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
</head>
<body class="container mt-4">

<h2 class="mb-4">Student Course Enrollment System</h2>
<a href="students.php" class="btn btn-primary">Students</a>
<a href="teachers.php" class="btn btn-success">Teachers</a>
<a href="courses.php" class="btn btn-warning">Courses</a>
<a href="enroll.php" class="btn btn-dark">Enroll</a>
<a href="report.php" class="btn btn-info">Report</a>
<hr>

<h3>Enroll Student to Course</h3>

<form method="post" class="mb-4 p-3 border rounded">
    <div class="row">
        <div class="col-md-6 mb-3">
            <label class="form-label">Select Student</label>
            <select name="student" class="form-control" required>
                <option value="">Choose student...</option>
                <?php while($s = $students->fetch_assoc()): ?>
                    <option value="<?= $s['student_id'] ?>">
                        <?= htmlspecialchars($s['name']) ?> (<?= htmlspecialchars($s['email']) ?>)
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        
        <div class="col-md-6 mb-3">
            <label class="form-label">Select Course</label>
            <select name="course" class="form-control" required>
                <option value="">Choose course...</option>
                <?php 
              
                $courses->data_seek(0);
                while($c = $courses->fetch_assoc()): 
                   
                    $teachers_q = $conn->query("
                        SELECT t.name 
                        FROM teachers t 
                        JOIN courses_teachers ct ON t.teacher_id = ct.teacher_id 
                        WHERE ct.course_id = " . $c['course_id']
                    );
                    
                    $teachers = [];
                    while($t = $teachers_q->fetch_assoc()){
                        $teachers[] = $t['name'];
                    }
                ?>
                    <option value="<?= $c['course_id'] ?>">
                        <?= htmlspecialchars($c['course_name']) ?> 
                        <?php if(count($teachers) > 0): ?>
                            (Teachers: <?= htmlspecialchars(implode(', ', $teachers)) ?>)
                        <?php endif; ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
    </div>
    
    <button type="submit" name="enroll" class="btn btn-dark">Enroll Student</button>
</form>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('select').select2();
});
</script>
</body>
</html>