<?php
// Home page of every role. Needs $links, the buttons in the footer.
page_start('Welcome ' . signed_in('first_name'));
?>
        <div class="mx-auto w-2/4 max-w-3xl bg-slate-500 rounded-lg">
            <img class="rounded-t-lg" src="/resources/images/logininHome.png?v=2" alt="">
            <div class="p-5 text-white">
                <h5 class="mb-2 text-2xl font-bold tracking-tight">Welcome <?= e(signed_in('first_name') . ' ' . signed_in('last_name')) ?></h5>
                <p class="mb-3">User Account: <?= e(signed_in('user_type')) ?></p>
                <p class="mb-3">Email: <?= e(signed_in('email')) ?></p>
                <?= link_to('Log Out', '../logout.php', [], 'inline-block bg-blue-700 hover:bg-blue-800 font-medium rounded-lg text-sm px-5 py-2.5', 'logout') ?>

            </div>
        </div>
<?php page_end($links);
