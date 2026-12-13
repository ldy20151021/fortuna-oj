<div>
<div id="cp_filter" class="btn-group" style="margin-bottom:8px">
	<button type="button" class="btn btn-mini active" onclick="cp_filter(0, this)">全部</button>
	<button type="button" class="btn btn-mini" onclick="cp_filter(3, this)">未做</button>
	<button type="button" class="btn btn-mini" onclick="cp_filter(2, this)">已提交</button>
	<button type="button" class="btn btn-mini" onclick="cp_filter(1, this)">已通过</button>
	<span class="muted" style="margin-left:8px;font-size:12px" id="cp_count"></span>
</div>
<table id="contest_problems" class="table table-condensed table-bordered table-striped">
	<thead><tr>
		<th class="span2"><?=lang('problem_id')?></th>
		<th><?=lang('title')?></th>
		<th class="span2">我的状态</th>
<?php if ($info->contestMode != 'OI' && $info->contestMode != 'OI Traditional'): ?>
	<th class="span2"><?=lang('statistic')?></th>
<?php endif; ?>
	</tr></thead>

	<tbody>
	<?php foreach ($data as $row): ?>
		<?php $__tint = (int)$row->my_status === 1 ? 'background:#eef7ee' : ((int)$row->my_status === 2 ? 'background:#fff7e8' : ''); ?>
		<tr class="oj-cp-tint" data-my="<?=($row->my_status > 0 ? $row->my_status : 3)?>" style="<?=$__tint?>">
		<td><?=($info->contestMode == 'ACM' ? chr(65 + $row->id) : $row->id)?></td>
		<td><a href="#contest/show/<?=$cid?>/<?=$row->id?>"><?=html_escape($row->title)?></a></td>
		<td><?php if ((int)$row->my_status === 1): ?><span class="label label-success">已通过</span>
			<?php elseif ((int)$row->my_status === 2): ?><span class="label label-warning">已提交</span>
			<?php else: ?><span class="muted">未做</span><?php endif; ?>
			<?php if ((int)$row->my_status === 1): ?><span class="muted" style="font-size:11px">100</span>
			<?php elseif ((int)$row->my_status === 2): ?><span class="muted" style="font-size:11px"><?=round($row->my_score,1)?></span><?php endif; ?>
		</td>
		<?php if ($info->contestMode != 'OI' && $info->contestMode != 'OI Traditional'): ?>
				<td><?php $__cst = (int)$row->statistic->submitCount; $__csr = (int)$row->statistic->solvedCount; $__crate = $__cst > 0 ? round($__csr * 100 / $__cst) : 0; ?><?=$row->statistic->solvedCount?>/<?=$row->statistic->submitCount?> <span class="muted oj-cp-rate" style="font-size:11px"><?=$__crate?>%</span></td>
		<?php endif; ?>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table></div>

<script>
	addRequest["submitNotification"] = <?=$cid?>;
</script>

<script>
function cp_filter(st, btn){
	$('#cp_filter button').removeClass('active');
	$(btn).addClass('active');
	var total = 0, shown = 0;
	$('#contest_problems tbody tr').each(function(){
		total++;
		var my = parseInt($(this).attr('data-my'), 10) || 3;
		var show = (st === 0 || my === st);
		$(this).toggle(show);
		if (show) shown++;
	});
	$('#cp_count').text('显示 ' + shown + ' / ' + total + ' 题');
}
$(function(){ cp_filter(0, $('#cp_filter button').first()); });
</script>
