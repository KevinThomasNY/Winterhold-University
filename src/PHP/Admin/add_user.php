<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

page_start('Add User', ['alerts', 'form']);
?>
        <span class="m-8 bg-blue-100 text-blue-800 text-xl font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Add User</span>
        <form action="user_validation.php" method="post" class="m-8"><?= csrf_field() ?>
            <h2 class="text-white">Select User Type:</h2>
                <div class="relative inline-block w-100 text-gray-700">
                <select required id="select" name="user_type" class=" my-5 w-full h-10 pl-3 pr-6 text-base placeholder-gray-600 border rounded-lg appearance-none focus:shadow-outline">
                    <option value="" selected="selected" hidden="hidden">Select Here</option>
                    <option value="Student">Student</option>
                    <option value="Faculty">Faculty</option>
                    <option value="Admin">Admin</option>
                    <option value="Researcher">Researcher</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                    <svg class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                        <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" fill-rule="evenodd"></path>
                    </svg>
                </div>
            </div>
            <!-- Fields that depend on the user type -->
            <div class="text-gray-700" data-for="Student">
                <h2 class="text-white">Major:</h2>
                <select required name="major_id" class="mb-5 w-full h-10 px-3 text-base border rounded-lg">
                    <option value="" selected hidden>Select Here</option>
                    <?php foreach ($db->query('select * from major order by number_of_credits desc, major_name') as $major) : ?>
                    <option value="<?= e($major['major_id']) ?>"><?= e($major['major_name'] . ' (' . major_level($major) . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="text-gray-700" data-for="Faculty">
                <h2 class="text-white">Department:</h2>
                <select required name="department_id" class="mb-5 w-full h-10 px-3 text-base border rounded-lg">
                    <option value="" selected hidden>Select Here</option>
                    <?php foreach ($db->query('select department_id, department_name from department order by department_name') as $department) : ?>
                    <option value="<?= e($department['department_id']) ?>"><?= e($department['department_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="text-gray-700" data-for="Student Faculty">
                <h2 class="text-white">Status:</h2>
                <select required name="status" class="mb-5 w-full h-10 px-3 text-base border rounded-lg">
                    <option value="Full-Time">Full-Time</option>
                    <option value="Part-Time">Part-Time</option>
                </select>
            </div>
            <script>
                const userType = document.getElementById('select');
                const showFields = () => document.querySelectorAll('[data-for]').forEach((group) => {
                    const used = group.dataset.for.split(' ').includes(userType.value);
                    group.hidden = !used;
                    group.querySelector('select').disabled = !used;
                });
                userType.addEventListener('change', showFields);
                showFields();
            </script>
            <div class="relative z-0 mb-6 w-full group">
                <input type="email" name="email" class="block py-2.5 px-0 w-full text-sm text-grey-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " required="">
                <label for="floating_email" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Email address</label>
            </div>
            <div class="relative z-0 mb-6 w-full group">
                <input type="text" name="password" id="floating_password" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="{7,15}" title="Password must be between 7-15 characters"  required="" >
                <label for="floating_password" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Password</label>
            </div>


            <div class="grid xl:grid-cols-2 xl:gap-6">
                <div class="relative z-0 mb-6 w-full group">
                    <input type="text" name="first_name" id="floating_first_name" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[a-zA-Z]{1,30}" title="First name must be max 30 characters and contain letters only" required="">
                    <label for="floating_first_name" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">First name</label>
                </div>
                <div class="relative z-0 mb-6 w-full group">
                    <input type="text" name="last_name" id="floating_last_name" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[a-zA-Z]{1,30}" title="Last name must be max 30 characters and contain letters only" required="" >
                    <label for="floating_last_name" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Last name</label>
                </div>
            </div>
                        <div class="relative z-0 mb-6 w-full group">
                <input type="text" name="date_of_birth" id="floating_password" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[0-9/]{8,10}" title="MM/DD/YYYY" required="" >
                <label for="floating_password" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Date of Birth (MM/DD/YYYY)</label>
            </div>
            <div class="grid xl:grid-cols-2 xl:gap-6">
                <div class="relative z-0 mb-6 w-full group">
                    <input type="text" name="address" id="floating_phone" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[A-Za-z0-9 ,#'\/.]{3,50}" title="Address must can be max 50 characters" required="" >
                    <label for="floating_phone" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Address</label>
                </div>
                <div class="relative z-0 mb-6 w-full group">
                    <input type="text" name="city" id="floating_company" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[a-zA-Z\- ]{2,30}" title="Address must can be max 30 characters" required="" >
                    <label for="floating_company" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">City</label>
                </div>
                <div class="relative z-0 mb-6 w-full group">
                    <input type="text" name="state" id="floating_company" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[A-Z]{2}" title="Must be two characters only" >
                    <label for="floating_company" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">State</label>
                </div>
                <div class="relative z-0 mb-6 w-full group">
                    <input type="text" name="zip" id="floating_company" class="block py-2.5 px-0 w-full text-sm text-white-900 bg-transparent border-0 border-b-2 border-white-300 appearance-none dark:text-white dark:border-white-600 dark:focus:border-red-500 focus:outline-none focus:ring-0 focus:border-red-600 peer" placeholder=" " pattern="[0-9]{5}" title="Must be 5 characters and numbers only allowed" required="">
                    <label for="floating_company" class="absolute text-sm text-green-400 dark:text-white-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:left-0 peer-focus:text-red-600 peer-focus:dark:text-red-500 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">Zip</label>
                </div>

            </div>
            <button type="submit" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm w-full sm:w-auto px-5 py-2.5 text-center dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800">Submit</button>
        </form>
<?php page_end();
