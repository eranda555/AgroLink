<?php
require __DIR__.'/includes/workspace.php';
require __DIR__.'/includes/work_ui.php';
workStart('request','My Procurement Requests');
?>
<div class="actions split"><h1>My Procurement Requests</h1><a class="button" href="request_form.php">+ Create request</a></div>
<?php workList('requests'); workEnd(); ?>
