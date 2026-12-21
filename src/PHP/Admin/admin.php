<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

page_start('Welcome ' . $_SESSION['sess_first_name']);
?>
        <!-- Welcome Card -->
        <div class=" mx-auto w-2/4 max-w-3xl bg-slate-500 rounded-lg">
            <img class="rounded-t-lg" src="../../resources/images/logininHome.png" alt="">
            <div class="p-5">
                <h5 class="mb-2 text-2xl font-bold tracking-tight text-white">Welcome <?php echo e($_SESSION['sess_first_name']. " " .$_SESSION['sess_last_name']);?></h5>
                <p class="mb-3 font-normal text-white-400">User Account:<?php echo e(" ". $_SESSION['sess_user_type']) ?></p>
                <p class="mb-3 font-normal text-white-400">Email:<?php echo e(" ". $_SESSION['sess_email']) ?></p>
                <a href="../logout.php">
                    <button type="button" class="text-white bg-blue-700 hover:bg-blue-800 focus:ring-4 focus:outline-none focus:ring-blue-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center inline-flex items-center dark:bg-blue-600 dark:hover:bg-blue-700 dark:focus:ring-blue-800"> Log Out <svg class="h-5 w-5 text-white ml-2 -mr-1" width="24" height="24" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                            <path stroke="none" d="M0 0h24v24H0z" />
                            <path d="M14 8v-2a2 2 0 0 0 -2 -2h-7a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h7a2 2 0 0 0 2 -2v-2" />
                            <path d="M7 12h14l-3 -3m0 6l3 -3" />
                        </svg>
                    </button>
                </a>
            </div>
        </div>
        <!-- /Welcome Card -->
<?php page_end(['Winterhold Statistics' => 'stats.php', 'PW: Reset' => 'password.php']);
