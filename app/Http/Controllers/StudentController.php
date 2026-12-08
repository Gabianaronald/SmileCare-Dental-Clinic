<?php
namespace App\Http\Controllers;
class StudentController extends Controller
{
public function index()
{
$students = [
['name' => 'Ana', 'course' => 'BSIS'],
['name' => 'Jemma', 'course' => 'BSIS'],
];
return view('students.index', [
'students' => $students,
]);
}
}