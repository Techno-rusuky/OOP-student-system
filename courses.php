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

// Inh + Enc
class Course extends BaseModel{

    public function add($name,$teacher){
        $course_name = $this->conn->real_escape_string($name);
        $this->conn->query(
            "INSERT INTO courses(course_name) VALUES('$course_name')"
        );

        if($teacher != ''){
            $course_id = $this->conn->insert_id;
            $teacher_id = intval($teacher);
            $this->conn->query(
                "INSERT INTO courses_teachers(teacher_id, course_id)
                 VALUES($teacher_id,$course_id)"
            );
        }
    }

    public function delete($id){
        $id = intval($id);
        $this->conn->query("DELETE FROM courses WHERE course_id=$id");
    }

    public function getById($id){
        $id = intval($id);
        $data = $this->conn
            ->query("SELECT * FROM courses WHERE course_id=$id")
            ->fetch_assoc();

        if($data){
            $res = $this->conn->query(
                "SELECT teacher_id FROM courses_teachers WHERE course_id=$id"
            );
            $data['teachers'] = [];
            while($r = $res->fetch_assoc()){
                $data['teachers'][] = $r['teacher_id'];
            }
        }
        return $data;
    }

    public function update($id,$name,$teachers){
        $id = intval($id);
        $course_name = $this->conn->real_escape_string($name);

        $this->conn->query(
            "UPDATE courses SET course_name='$course_name' WHERE course_id=$id"
        );

        $this->conn->query(
            "DELETE FROM courses_teachers WHERE course_id=$id"
        );

        if(is_array($teachers)){
            foreach($teachers as $teacher_id){
                $teacher_id = intval($teacher_id);
                $this->conn->query(
                    "INSERT INTO courses_teachers(teacher_id, course_id)
                     VALUES($teacher_id,$id)"
                );
            }
        }
    }

    // Poly 
    public function getAll(){
        return $this->conn->query("
            SELECT c.*,
                   GROUP_CONCAT(t.name ORDER BY ct.sort_order SEPARATOR ', ') AS teacher_names
            FROM courses c
            LEFT JOIN courses_teachers ct ON c.course_id = ct.course_id
            LEFT JOIN teachers t ON ct.teacher_id = t.teacher_id
            GROUP BY c.course_id
            ORDER BY c.course_id
        ");
    }

    public function getTeachers(){
        return $this->conn->query(
            "SELECT * FROM teachers ORDER BY name"
        );
    }
}

// Obj
$courseObj = new Course($conn);


$editData = null;

if(isset($_POST['add'])){
    $courseObj->add($_POST['name'], $_POST['teacher'] ?? '');
}

if(isset($_GET['delete'])){
    $courseObj->delete($_GET['delete']);
    header("Location: courses.php");
    exit;
}

if(isset($_GET['edit'])){
    $editData = $courseObj->getById($_GET['edit']);
}

if(isset($_POST['update'])){
    $courseObj->update(
        $_POST['id'],
        $_POST['name'],
        $_POST['teachers'] ?? []
    );
}

$teachers = $courseObj->getTeachers();
$courses  = $courseObj->getAll();
?>
  
  <!DOCTYPE html>
<html>
<head>
    <title>Courses Management</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            padding: 5px;
        }
        .sortable-item {
            cursor: move;
            padding: 5px;
            margin: 2px 0;
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 4px;
        }
        .sortable-ghost {
            opacity: 0.4;
        }
        .sortable-chosen {
            background: #e9ecef;
        }
    </style>
</head>
<body class="container mt-4">

<h2 class="mb-4">Student Course Enrollment System</h2>
<a href="students.php" class="btn btn-primary">Students</a>
<a href="teachers.php" class="btn btn-success">Teachers</a>
<a href="courses.php" class="btn btn-warning">Courses</a>
<a href="enroll.php" class="btn btn-dark">Enroll</a>
<a href="report.php" class="btn btn-info">Report</a>
<hr>

<h3>Courses Management</h3>

<form method="post" id="courseForm" class="mb-4 p-3 border rounded">
    <input type="hidden" name="id" value="<?= $editData['course_id'] ?? '' ?>">
    
    <div class="row">
        <div class="col-md-6">
            <div class="mb-3">
                <label class="form-label">Course Name</label>
                <input type="text" name="name" class="form-control" placeholder="Enter course name" 
                       value="<?= htmlspecialchars($editData['course_name'] ?? '') ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label">Assign Teachers</label>
                <select name="teachers[]" id="teacherSelect" class="form-control" multiple="multiple">
                    <?php while($teacher = $teachers->fetch_assoc()): ?>
                        <option value="<?= $teacher['teacher_id'] ?>"
                            <?= (isset($editData['teachers']) && in_array($teacher['teacher_id'], $editData['teachers'])) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($teacher['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <div class="form-text">Select one or more teachers for this course</div>
            </div>
            
            <button type="submit" name="<?= $editData ? 'update' : 'add' ?>" 
                    class="btn btn-warning">
                <?= $editData ? 'Update Course' : 'Add Course' ?>
            </button>
            
            <?php if($editData): ?>
                <a href="courses.php" class="btn btn-secondary">Cancel</a>
            <?php endif; ?>
        </div>
        
        <div class="col-md-6">
            <label class="form-label">Teacher Sorting (Drag to reorder)</label>
            <div id="sortableList" class="border p-3" style="min-height: 100px;">
                
            </div>
            <input type="hidden" id="teacherOrder" name="teacher_order">
        </div>
    </div>
</form>

<table class="table table-striped">
    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Course Name</th>
            <th>Assigned Teachers</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php while($course = $courses->fetch_assoc()): ?>
        <tr>
            <td><?= $course['course_id'] ?></td>
            <td><?= htmlspecialchars($course['course_name']) ?></td>
            <td><?= $course['teacher_names'] ? htmlspecialchars($course['teacher_names']) : 'No teachers assigned' ?></td>
            <td>
                <a href="?edit=<?= $course['course_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                <a href="?delete=<?= $course['course_id'] ?>" class="btn btn-danger btn-sm" 
                   onclick="return confirm('Are you sure you want to delete this course?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.14.0/Sortable.min.js"></script>

<script>
$(document).ready(function() {
  
    $('#teacherSelect').select2({
        placeholder: "Select teachers",
        allowClear: true
    });
   
    const sortableList = document.getElementById('sortableList');
    const sortable = new Sortable(sortableList, {
        animation: 150,
        ghostClass: 'sortable-ghost',
        chosenClass: 'sortable-chosen',
        onEnd: function() {
            updateTeacherOrder();
        }
    });
    
    
    $('#teacherSelect').on('change', function() {
        updateSortableList();
    });
    
   
    updateSortableList();
    
    function updateSortableList() {
        const selectedTeachers = $('#teacherSelect').select2('data');
        let html = '';
        
        selectedTeachers.forEach(function(teacher) {
            html += `<div class="sortable-item" data-id="${teacher.id}">
                        ${teacher.text}
                        <input type="hidden" name="teachers[]" value="${teacher.id}">
                     </div>`;
        });
        
        $('#sortableList').html(html);
        updateTeacherOrder();
    }
    
    function updateTeacherOrder() {
        const order = [];
        $('#sortableList .sortable-item').each(function(index) {
            const teacherId = $(this).data('id');
            order.push(teacherId);
        });
        $('#teacherOrder').val(order.join(','));
    }
    
  
    $('#courseForm').on('submit', function() {
        updateTeacherOrder();
    });
});
</script>
</body>
</html>