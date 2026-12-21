<?php
// Statistics about the university.

//The below total amount of each user
$query_courses = 'select user_type, count(*) as total
from user
left join student on student.student_id = user.user_id
where user_type != "Researcher" and (student_status is null or student_status = "Active")
group by user_type;';
$courses_statement = $db->prepare($query_courses);
$courses_statement->execute();
$courses = $courses_statement->fetchAll();
$courses_statement->closeCursor();
//For Pie Chart
$result = $db->query('select user_type, count(*) as total
from user
left join student on student.student_id = user.user_id
where user_type != "Researcher" and (student_status is null or student_status = "Active")
group by user_type;');

while ($rows = $result->fetch()){
  $user_type[] = $rows['user_type'];
  $total[] = $rows['total'];
}
//For student pie Chart
$result = $db->query('select student_type, count(*) as total_students
from student
where student_status = \'Active\'
group by student_type;');

while ($rows = $result->fetch()){
  $student_type[] = $rows['student_type'];
  $total_students[] = $rows['total_students'];
}
$query_students = 'select student_type, count(*) as total_students
from student
where student_status = \'Active\'
group by student_type;';
$student_statement = $db->prepare($query_students);
$student_statement->execute();
$students = $student_statement->fetchAll();
$student_statement->closeCursor();
//Major bar chart
$query_majors = 'select major.major_name, count(*) as total_major from major
inner join student_major on major.major_id = student_major.major_id
inner join student on student.student_id = student_major.student_id
where student_status = \'Active\'
group by major.major_name';
$major_statement = $db->prepare($query_majors);
$major_statement->execute();
$majors = $major_statement->fetchAll();
$major_statement->closeCursor();

$result = $db->query('select major.major_name, count(*) as total_major from major
inner join student_major on major.major_id = student_major.major_id
inner join student on student.student_id = student_major.student_id
where student_status = \'Active\'
group by major.major_name');

while ($rows = $result->fetch()){
  $major_name[] = $rows['major_name'];
  $total_majors[] = $rows['total_major'];
}
//Minor Bar Chart
$query_minors = 'select minor.minor_name, count(*) as total_minor from minor
inner join student_minor on minor.minor_id = student_minor.minor_id
inner join student on student.student_id = student_minor.student_id
where student_status = \'Active\'
group by minor.minor_name';
$minor_statement = $db->prepare($query_minors);
$minor_statement->execute();
$minors = $minor_statement->fetchAll();
$minor_statement->closeCursor();

$result = $db->query('select minor.minor_name, count(*) as total_minor from minor
inner join student_minor on minor.minor_id = student_minor.minor_id
inner join student on student.student_id = student_minor.student_id
where student_status = \'Active\'
group by minor.minor_name');

while ($rows = $result->fetch()){
  $minor_name[] = $rows['minor_name'];
  $total_minors[] = $rows['total_minor'];
}
//Faculty Bar Chart
$query_faculty = 'select department.department_name, count(*) as total_faculty from department
inner join department_faculty on department.department_id = department_faculty.department_id
group by department.department_name;';
$faculty_statement = $db->prepare($query_faculty);
$faculty_statement->execute();
$facultys = $faculty_statement->fetchAll();
$faculty_statement->closeCursor();

$result = $db->query('select department.department_name, count(*) as total_faculty from department
inner join department_faculty on department.department_id = department_faculty.department_id
group by department.department_name;');

while ($rows = $result->fetch()){
  $department_name[] = $rows['department_name'];
  $total_facultys[] = $rows['total_faculty'];
}

// Students and graduates per school year. A school year starts in the fall.
$history = $db->query('select concat("Fall ", semester_year) as fall, semester_year, count(distinct student_id) as students
    from student_history inner join semester using (semester_id)
    where semester_id like "SEMF%" and (term_status is null or term_status = "current")
    group by semester_year order by semester_year')->fetchAll(PDO::FETCH_ASSOC);
$graduates = $db->query('select right(status_date, 4), count(*) from student where student_status = "Graduated"
    group by 1')->fetchAll(PDO::FETCH_KEY_PAIR);
foreach ($history as &$year) {
    $year['graduates'] = $graduates[$year['semester_year'] + 1] ?? 0;
}
unset($year);

page_start('Statistics', ['charts']);
?>
    <style>
        body {
            background-color: #f2f2f2;
        }
        .nav-logo {
            color: #000000;
        }
        .menu-button .bar {
            background-color: #000000;
        }
    </style>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Growth Since 2017</span>
        <div class="mx-8 my-4" style="max-width: 900px">
            <canvas id="growth"></canvas>
        </div>
        <script>
            new Chart(document.getElementById('growth'), {
                data: {
                    labels: <?= js(array_column($history, 'fall')) ?>,
                    datasets: [
                        { type: 'line', label: 'Students in the fall', data: <?= js(array_column($history, 'students')) ?>, borderColor: 'rgb(54, 162, 235)', backgroundColor: 'rgb(54, 162, 235)' },
                        { type: 'bar', label: 'Graduates the next calendar year', data: <?= js(array_column($history, 'graduates')) ?>, backgroundColor: 'rgb(255, 159, 64)' },
                    ],
                },
                options: { scales: { y: { beginAtZero: true } } },
            });
        </script>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Total # of Each User Type</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> User Type </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Total Amount </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($courses as $course) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['user_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($course['total']); ?> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="w-1/4 m-auto">
            <canvas id="user_amount"></canvas>
        </div>
        <script>
            var pieChartUserType = {
                labels: <?php echo json_encode($user_type) ?> ,
                datasets: [{
                    label: 'My First Dataset',
                    data: <?php echo json_encode($total) ?> ,
                    backgroundColor: ['rgb(255, 99, 132)', 'rgb(54, 162, 235)', 'rgb(255, 205, 86)', ],
                    hoverOffset: 4
                }]
            };
            var config = {
                type: 'pie',
                data: pieChartUserType,
            };
            var myChart = new Chart(document.getElementById('user_amount'), config);
        </script>
        <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Current Students by Type</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Student Type </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Total Amount </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($students as $student) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($student['student_type']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($student['total_students']); ?> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
                <!-- Second Chart -->
        <div class="w-1/4 m-auto">
            <canvas id="student_amount"></canvas>
        </div>
        <script>
            var pieChartStudentType = {
                labels: <?php echo json_encode($student_type) ?> ,
                datasets: [{
                    label: 'My First Dataset',
                    data: <?php echo json_encode($total_students) ?> ,
                    backgroundColor: ['rgb(255, 99, 132)', 'rgb(54, 162, 235)', 'rgb(255, 205, 86)', ],
                    hoverOffset: 4
                }]
            };
            var config2 = {
                type: 'pie',
                data: pieChartStudentType,
            };
            var myChart2 = new Chart(document.getElementById('student_amount'), config2);          
        </script>
          <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Major Information</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Major Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Total Students In Each Major </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($majors as $major) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($major['major_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($major['total_major']); ?> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
          <div class="w-1/2 m-auto">
            <canvas id="majors"></canvas>
        </div>
        <script>
              var labels = <?php echo json_encode($major_name) ?>;
              var data = {
                labels: labels,
                datasets: [{
                  label: 'TOTAL STUDENTS IN EACH MAJOR',
                  data: <?php echo json_encode($total_majors) ?>,
                  backgroundColor: [
                    'rgba(255, 99, 132, 0.2)',
                    'rgba(255, 159, 64, 0.2)',
                    'rgba(255, 205, 86, 0.2)',
                    'rgba(75, 192, 192, 0.2)',
                    'rgba(54, 162, 235, 0.2)',
                    'rgba(153, 102, 255, 0.2)',
                    'rgba(201, 203, 207, 0.2)'
                  ],
                  borderColor: [
                    'rgb(255, 99, 132)',
                    'rgb(255, 159, 64)',
                    'rgb(255, 205, 86)',
                    'rgb(75, 192, 192)',
                    'rgb(54, 162, 235)',
                    'rgb(153, 102, 255)',
                    'rgb(201, 203, 207)'
                  ],
                  borderWidth: 1
                }]
              };
            var config3 = {
              type: 'bar',
              data: data,
              options: {
                scales: {
                  y: {
                    beginAtZero: true
                  }
                }
              },
            };
            var myChart3 = new Chart(document.getElementById('majors'), config3);          
        </script>
          <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Minor Information</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Minor Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Total Students In Each Minor </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($minors as $minor) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($minor['minor_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($minor['total_minor']); ?> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
          <div class="w-1/2 m-auto">
            <canvas id="minors"></canvas>
        </div>
        <script>
              var labels = <?php echo json_encode($minor_name) ?>;
              var data = {
                labels: labels,
                datasets: [{
                  label: 'TOTAL STUDENTS IN EACH MINOR',
                  data: <?php echo json_encode($total_minors) ?>,
                  backgroundColor: [
                    'rgba(255, 99, 132, 0.2)',
                    'rgba(255, 159, 64, 0.2)',
                    'rgba(255, 205, 86, 0.2)',
                    'rgba(75, 192, 192, 0.2)',
                    'rgba(54, 162, 235, 0.2)',
                    'rgba(153, 102, 255, 0.2)',
                    'rgba(201, 203, 207, 0.2)'
                  ],
                  borderColor: [
                    'rgb(255, 99, 132)',
                    'rgb(255, 159, 64)',
                    'rgb(255, 205, 86)',
                    'rgb(75, 192, 192)',
                    'rgb(54, 162, 235)',
                    'rgb(153, 102, 255)',
                    'rgb(201, 203, 207)'
                  ],
                  borderWidth: 1
                }]
              };
            var config4 = {
              type: 'bar',
              data: data,
              options: {
                scales: {
                  y: {
                    beginAtZero: true
                  }
                }
              },
            };
        var myChart4 = new Chart(document.getElementById('minors'), config4);          
        </script>
          <span class="ml-8 bg-blue-100 text-blue-800 text-lg font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Faculty Information</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Department Name </th>
                                    <th scope="col" class="py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase dark:text-gray-400"> Total Faculty In Each Department </th>
                                </tr>
                            </thead>
                            <tbody> <?php foreach ($facultys as $faculty) : ?> <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50">
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($faculty['department_name']); ?> </td>
                                    <td class="py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap dark:text-white"><?php echo e($faculty['total_faculty']); ?> </td>
                                </tr><?php endforeach; ?> </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
          <div class="w-1/2 m-auto">
            <canvas id="faculty"></canvas>
        </div>
        <script>
              var labels = <?php echo json_encode($department_name) ?>;
              var data = {
                labels: labels,
                datasets: [{
                  label: 'TOTAL FACULTY IN EACH DEPARTMENT',
                  data: <?php echo json_encode($total_facultys) ?>,
                  backgroundColor: [
                    'rgba(255, 99, 132, 0.2)',
                    'rgba(255, 159, 64, 0.2)',
                    'rgba(255, 205, 86, 0.2)',
                    'rgba(75, 192, 192, 0.2)',
                    'rgba(54, 162, 235, 0.2)',
                    'rgba(153, 102, 255, 0.2)',
                    'rgba(201, 203, 207, 0.2)'
                  ],
                  borderColor: [
                    'rgb(255, 99, 132)',
                    'rgb(255, 159, 64)',
                    'rgb(255, 205, 86)',
                    'rgb(75, 192, 192)',
                    'rgb(54, 162, 235)',
                    'rgb(153, 102, 255)',
                    'rgb(201, 203, 207)'
                  ],
                  borderWidth: 1
                }]
              };
            var config5 = {
              type: 'bar',
              data: data,
              options: {
                scales: {
                  y: {
                    beginAtZero: true
                  }
                }
              },
            };
        var myChart5 = new Chart(document.getElementById('faculty'), config5);          
        </script>
<?php page_end();
