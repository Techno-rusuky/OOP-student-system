<?php
include 'db.php';

//  Abs 
abstract class BaseModel{
    protected $conn;

    public function __construct($db){
        $this->conn = $db;
    }

    abstract public function getAll();
}

// Inh + Encap 
class Student extends BaseModel{

    public function add($name,$email){
        return $this->conn->query(
            "INSERT INTO students(name,email) VALUES('$name','$email')"
        );
    }

    public function delete($id){
        return $this->conn->query(
            "DELETE FROM students WHERE student_id=$id"
        );
    }

    public function getById($id){
        return $this->conn->query( "SELECT * FROM students WHERE student_id=$id" )->fetch_assoc();
    }

    public function update($id,$name,$email){
        return $this->conn->query(  "UPDATE students SET name='$name', email='$email' WHERE student_id=$id"
        );
    }

    //  Poly  
    public function getAll(){
        return $this->conn->query("SELECT * FROM students");
    }
}

// Object 
$student = new Student($conn);


$editData = null;

if(isset($_POST['add'])){
    $student->add($_POST['name'],$_POST['email']);
}

if(isset($_GET['delete'])){
    $student->delete($_GET['delete']);
}

if(isset($_GET['edit'])){
    $editData = $student->getById($_GET['edit']);
}

if(isset($_POST['update'])){
    $student->update($_POST['id'],$_POST['name'],$_POST['email']);
}

$students = $student->getAll();
?>

<!DOCTYPE html>
<html>
<head>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="container">

<h2 class="mb-4">Student Course Enrollment System</h2>
<a href="students.php" class="btn btn-primary">Students</a>
<a href="teachers.php" class="btn btn-success">Teachers</a>
<a href="courses.php" class="btn btn-warning">Courses</a>
<a href="enroll.php" class="btn btn-dark">Enroll</a>
<a href="report.php" class="btn btn-info">Report</a>

<h3>Students</h3>

<form method="post">
<input type="hidden" name="id" value="<?= $editData['student_id'] ?? '' ?>">
<input name="name" class="form-control mb-2" placeholder="Name"
value="<?= $editData['name'] ?? '' ?>">
<input name="email" class="form-control mb-2" placeholder="Email"
value="<?= $editData['email'] ?? '' ?>">
<button name="<?= $editData ? 'update' : 'add' ?>" class="btn btn-primary">
<?= $editData ? 'Update' : 'Add' ?>
</button>
</form>

<table class="table mt-3">
<tr>
<th>ID</th><th>Name</th><th>Email</th><th>Action</th>
</tr>
<?php while($r = $students->fetch_assoc()){ ?>
<tr>
<td><?= $r['student_id'] ?></td>
<td><?= $r['name'] ?></td>
<td><?= $r['email'] ?></td>
<td>
<a href="?edit=<?= $r['student_id'] ?>" class="btn btn-warning btn-sm">Edit</a>
<a href="?delete=<?= $r['student_id'] ?>" class="btn btn-danger btn-sm"
onclick="return confirm('Delete?')">Delete</a>
</td>
</tr>
<?php } ?>
</table>

</body>
</html>
