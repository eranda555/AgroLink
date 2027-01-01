<?php
require __DIR__.'/includes/workspace.php';
require __DIR__.'/includes/work_ui.php';
$edit = isset($_GET['id']);
$r = $edit ? ownedRequest($id) : [];
if ($edit && !$r) unavailable();
$title = $edit ? 'Edit request' : 'New request';
$back = $edit ? 'request_detail.php?id='.$id : 'procurement_requests.php';
workStart('request',$title,[$requestPath]);
if ($edit && ($r['request_status']!=='open' || $r['decided'])): ?>
  <p class="estimate">Only open requests without an accepted offer can be edited.</p>
  <a href="<?= h($back) ?>">← Back to request</a>
<?php else:
$units = array_unique([...UNITS,$r['quantity_unit'] ?? 'kg']);
$districts = array_unique([...DISTRICTS,$r['district'] ?? 'Colombo']);
?>
<form class="box" id="request-editor" method="post" action="api/save_request.php">
  <h1><?= h($title) ?></h1>
  <?php if ($edit): ?>
    <input type="hidden" name="id" value="<?= $id ?>">
  <?php else:
    $token = bin2hex(random_bytes(16));
    $_SESSION['request_tokens'][$token] = $buyerId;
    $_SESSION['request_tokens'] = array_slice($_SESSION['request_tokens'],-20,null,true); ?>
    <input type="hidden" name="token" value="<?= h($token) ?>">
  <?php endif; ?>
  <label>Crop<input name="crop_name" required maxlength="150" pattern=".*\S.*" value="<?= h($r['crop_name'] ?? '') ?>"><small></small></label>
  <div class="pair">
    <label>Quantity<input name="required_quantity" type="number" min="1" max="999999999.999" step=".001" required value="<?= h($r['required_quantity'] ?? '') ?>"><small></small></label>
    <?php picker('quantity_unit','Unit',array_combine($units,$units),$r['quantity_unit'] ?? 'kg',true); ?>
    <?php foreach (['min'=>'Minimum','max'=>'Maximum'] as $key=>$text): $name='preferred_'.$key.'_price'; ?>
      <label><?= $text ?> preferred price (LKR/unit)<input name="<?= $name ?>" type="number" step=".01" min="0" max="9999999999.99" value="<?= h($r[$name] ?? '') ?>"><small></small></label>
    <?php endforeach; ?>
    <?php picker('district','Required district',[''=>'Select district']+array_combine($districts,$districts),$r['district'] ?? '',true); ?>
    <label>Required date<input type="date" name="required_date" required <?= $edit?'':'min="'.workToday().'"' ?> value="<?= h($r['required_date'] ?? '') ?>"><small></small></label>
  </div>
  <p id="feedback" role="alert" hidden></p>
  <div class="actions"><button class="button"><?= $edit?'Save changes':'Publish request' ?></button>
    <a class="button outline" href="<?= h($back) ?>">Cancel</a></div>
</form>
<?php endif; workEnd(); ?>
