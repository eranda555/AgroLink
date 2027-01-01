<?php
require __DIR__.'/includes/workspace.php';
require __DIR__.'/includes/work_ui.php';
workStart('harvest','Future Harvests');
?>
<h1>Future Harvests</h1>
<p class="info">Upcoming harvest estimates are for planning only. These crops are unavailable for immediate purchase or reservation.</p>
<?php workList('future_harvests'); workEnd(); ?>
