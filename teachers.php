<?php
include 'db.php';

// Abs
abstract class BaseModel{
    protected $conn;

    public function __construct($db){
        $this->conn = $db;
    }

    abstract public function getAll();
}

// Inh + Enca
class Teacher extends BaseModel{

    public function add($name,$email,$courses){
        $name = $this->conn->real_escape_string($name);
        $email = $this->conn->real_escape_string($email);

        $this->conn->query("INSERT INTO teachers(name,email) VALUES('$name','$email')");
        $teacher_id = $this->conn->insert_id;

        if(is_array($courses)){
            foreach($courses as $course_id){
                $course_id = intval($course_id);
                $this->conn->query(
                    "INSERT INTO courses_teachers(teacher_id, course_id)
                     VALUES($teacher_id,$course_id)"
                );
            }
        }
    }

    public function delete($id){
        $id = intval($id);
        $this->conn->query("DELETE FROM teachers WHERE teacher_id=$id");
    }

    public function getById($id){
        $id = intval($id);
        $data = $this->conn
            ->query("SELECT * FROM teachers WHERE teacher_id=$id")
            ->fetch_assoc();

        if($data){
            $res = $this->conn->query(
                "SELECT course_id FROM courses_teachers WHERE teacher_id=$id"
            );
            $data['courses'] = [];
            while($r = $res->fetch_assoc()){
                $data['courses'][] = $r['course_id'];
            }
        }
        return $data;
    }

    public function update($id,$name,$email,$courses){
        $id = intval($id);
        $name = $this->conn->real_escape_string($name);
        $email = $this->conn->real_escape_string($email);

        $this->conn->query(
            "UPDATE teachers SET name='$name', email='$email' WHERE teacher_id=$id"
        );

        $this->conn->query("DELETE FROM courses_teachers WHERE teacher_id=$id");

        if(is_array($courses)){
            foreach($courses as $course_id){
                $course_id = intval($course_id);
                $this->conn->query(
                    "INSERT INTO courses_teachers(teacher_id, course_id)
                     VALUES($id,$course_id)"
                );
            }
        }
    }

    // Poly
    public function getAll(){
        return $this->conn->query("SELECT * FROM teachers ORDER BY name");
    }

    public function getCourses(){
        return $this->conn->query("SELECT * FROM courses ORDER BY course_name");
    }

    public function getTeacherCourses($id){
        return $this->conn->query("
            SELECT c.course_name
            FROM courses c
            JOIN courses_teachers ct ON c.course_id = ct.course_id
            WHERE ct.teacher_id = ".intval($id)
        );
    }
}

//Object
$teacherObj = new Teacher($conn);


$editData = null;

if(isset($_POST['add'])){
    $teacherObj->add($_POST['name'],$_POST['email'],$_POST['courses'] ?? []);
}

if(isset($_GET['delete'])){
    $teacherObj->delete($_GET['delete']);
    header("Location: teachers.php");
    exit;
}

if(isset($_GET['edit'])){
    $editData = $teacherObj->getById($_GET['edit']);
}

if(isset($_POST['update'])){
    $teacherObj->update(
        $_POST['id'],
        $_POST['name'],
        $_POST['email'],
        $_POST['courses'] ?? []
    );
}

$teachers_result = $teacherObj->getAll();
$courses = $teacherObj->getCourses();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Teachers Management</title>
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

<h3>Teachers Management</h3>

<form method="post" class="mb-4 p-3 border rounded">
    <input type="hidden" name="id" value="<?= $editData['teacher_id'] ?? '' ?>">
    
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control" placeholder="Teacher name" 
                       value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" placeholder="teacher@example.com" 
                       value="<?= htmlspecialchars($editData['email'] ?? '') ?>" required>
            </div>
        </div>
        
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Assign Courses</label>
                <select name="courses[]" class="form-control" multiple="multiple" id="courseSelect">
                    <?php while($course = $courses->fetch_assoc()): ?>
                        <option value="<?= $course['course_id'] ?>"
                            <?= (isset($editData['courses']) && in_array($course['course_id'], $editData['courses'])) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($course['course_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <div class="form-text">Select courses taught by this teacher</div>
            </div>
        </div>
    </div>
    
    <button type="submit" name="<?= $editData ? 'update' : 'add' ?>" 
            class="btn btn-success">
        <?= $editData ? 'Update Teacher' : 'Add Teacher' ?>
    </button>
    
    <?php if($editData): ?>
        <a href="teachers.php" class="btn btn-secondary">Cancel</a>
    <?php endif; ?>
</form>

<table class="table table-striped">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while($teacher = $teachers_result->fetch_assoc()): 
        
            $teacher_courses = $conn->query("
                SELECT c.course_name 
                FROM courses c 
                JOIN courses_teachers ct ON c.course_id = ct.course_id 
                WHERE ct.teacher_id = " . $teacher['teacher_id']
            );
            
            $courses_list = [];
            while($course = $teacher_courses->fetch_assoc()){
                $courses_list[] = $course['course_name'];
            }
        ?>
        <tr>
            <td><?= $teacher['teacher_id'] ?></td>
            <td><?= htmlspecialchars($teacher['name']) ?></td>
            <td><?= htmlspecialchars($teacher['email']) ?></td>
            <td>
                <button class="btn btn-info btn-sm" type="button" data-bs-toggle="collapse" 
                        data-bs-target="#courses<?= $teacher['teacher_id'] ?>" 
                        aria-expanded="false">
                    Courses (<?= count($courses_list) ?>)
                </button>
                <a href="?edit=<?= $teacher['teacher_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="?delete=<?= $teacher['teacher_id'] ?>" class="btn btn-danger btn-sm" 
                   onclick="return confirm('Are you sure you want to delete this teacher?')">Delete</a>
            </td>
        </tr>
        <tr class="collapse" id="courses<?= $teacher['teacher_id'] ?>">
            <td colspan="4">
                <strong>Teaching Courses:</strong>
                <?php if(count($courses_list) > 0): ?>
                    <ul>
                        <?php foreach($courses_list as $course_name): ?>
                            <li><?= htmlspecialchars($course_name) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <span class="text-muted">No courses assigned</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
$(document).ready(function() {
    $('#courseSelect').select2({
        placeholder: "Select courses",
        allowClear: true
    });
});
</script>
</body>
</html>