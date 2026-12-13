<button class="btn btn-small" onclick="javascript:history.back()">返回</button>
<?php if (!empty($pid)): ?>
<a class="btn btn-small" href="#main/show/<?=$pid?>" onclick="return load_page('main/show/<?=$pid?>')">题目 <?=$pid?></a>
<?php endif; ?>
<a class="btn btn-small" href="#main/code/<?=$ra->sid?>" onclick="return load_page('main/code/<?=$ra->sid?>')">提交 #<?=$ra->sid?></a>
<a class="btn btn-small" href="#main/code/<?=$rb->sid?>" onclick="return load_page('main/code/<?=$rb->sid?>')">提交 #<?=$rb->sid?></a>

<?php
$__sm = array(0=>'AC',1=>'PE',2=>'WA',4=>'OLE',5=>'MLE',6=>'TLE',7=>'RE',8=>'CE',9=>'ERR',-3=>'PAC');
$__sl = array(0=>'label-success',1=>'label-warning',2=>'label-important',4=>'label-warning',5=>'label-warning',6=>'label-info',7=>'label-important',8=>'label-inverse',9=>'label-inverse',-3=>'label-info');
$__ba = function($st) use (&$__sm, &$__sl) { $k=(int)$st; return '<span class="label '.($__sl[$k]??'label-inverse').'">'.($__sm[$k]??('S'.$k)).'</span>'; };
?>
<div class="well" style="padding:8px 12px;margin-top:6px">
	<div class="row-fluid">
		<div class="span6"><strong>提交 #<?=$ra->sid?></strong> <?= $__ba($ra->status) ?> <span class="muted" style="font-size:11px"><?=html_escape($nameA)?> · <?=html_escape($ra->submitTime)?></span></div>
		<div class="span6"><strong>提交 #<?=$rb->sid?></strong> <?= $__ba($rb->status) ?> <span class="muted" style="font-size:11px"><?=html_escape($nameB)?> · <?=html_escape($rb->submitTime)?></span></div>
	</div>
</div>

<table class="table table-bordered table-condensed" style="font-family:Consolas,Menlo,monospace;font-size:12px">
	<thead><tr><th style="width:50%">提交 #<?=$ra->sid?></th><th style="width:50%">提交 #<?=$rb->sid?></th></tr></thead>
	<tbody>
	<?php foreach ($rows as $__r): ?>
		<?php if ($__r['t'] === 'eq'): ?>
		<tr style="background:#f7f7f7">
			<td style="white-space:pre-wrap;word-break:break-all"><?=html_escape($__r['a'])?></td>
			<td style="white-space:pre-wrap;word-break:break-all"><?=html_escape($__r['b'])?></td>
		</tr>
		<?php elseif ($__r['t'] === 'del'): ?>
		<tr style="background:#fbe6e6">
			<td style="white-space:pre-wrap;word-break:break-all;color:#a02020">- <?=html_escape($__r['a'])?></td>
			<td></td>
		</tr>
		<?php else: ?>
		<tr style="background:#e6f4e6">
			<td></td>
			<td style="white-space:pre-wrap;word-break:break-all;color:#1f6b1f">+ <?=html_escape($__r['b'])?></td>
		</tr>
		<?php endif; ?>
	<?php endforeach; ?>
	</tbody>
</table>
