<?php
require __DIR__ . '/../auth.php';
require_role('Admin');

$query_holds = 'select * from hold';
$hold_statement = $db->prepare($query_holds);
$hold_statement->execute();
$holds = $hold_statement->fetchAll();
$hold_statement->closeCursor();

page_start('Admin Homepage');
?>
    <style>
        .btn_add_hold {
            padding: 10px;
            text-decoration: none;
            color: #fff;
            background-color: #757575;
            text-align: center;
            letter-spacing: .5px;
            transition: background-color .2s ease-out;
            cursor: pointer;
            font-size: 1em;
            width:200px;
        }
    </style>
        <span class="mx-8 bg-blue-100 text-blue-800 text-sm font-medium mr-2 px-2.5 py-0.5 rounded dark:bg-blue-200 dark:text-blue-800">Select Hold Type</span>
        <div class="mx-8 flex flex-col">
            <div class="overflow-x-auto sm:-mx-6 lg:-mx-8">
                <div class="inline-block py-2 min-w-full sm:px-6 lg:px-8">
                    <div class="overflow-hidden shadow-md sm:rounded-lg">
                    	<form action="saveHold.php" method="post"><?= csrf_field() ?>
                    		<input type="hidden" name="user_id" value="<?= e($_GET['id']) ?>"/>
	                        <select name="hold_id" style="width:50%;height:44px;color:#000;" required>
                                <option value="">Select Hold</option>
	                        	<?php foreach ($holds as $hold) : ?>
	                        		<option value="<?= e($hold['hold_id']);?>"><?= e($hold['hold_type']);?></option>
                        		<?php endforeach; ?>
	                        </select>
	                        <input type="submit" class="btn_add_hold" value="Add Hold +"/>
                    	</form>
                    </div>
                </div>
            </div>
        </div>
        </table>
<?php page_end(['Go Back To Student Hold' => './student_hold.php']);
