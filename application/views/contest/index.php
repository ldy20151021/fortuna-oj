<link href="css/tablewithpin.css" rel="stylesheet">
<?php $__li = $this->user->is_logged_in(); ?>

<div class="contest_list">
<div id="ci_filter" class="btn-group" style="margin-bottom:8px">
	<button type="button" class="btn btn-mini active" onclick="ci_filter(0, this)">全部比赛</button>
	<?php if ($__li): ?><button type="button" class="btn btn-mini" onclick="ci_filter(1, this)">我参加的</button><?php endif; ?>
	<span class="muted" style="margin-left:8px;font-size:12px" id="ci_count"></span>
</div>
	<table id="contest_table" class="table table-condensed table-bordered">
		<thead><tr>
			<th align="center"><?=lang('contest_id')?></th>
			<th><?=lang('title')?></th>
			<th><?=lang('mode')?></th>
			<th><?=lang('start_time')?></th>
			<th><?=lang('submit_time')?></th>
			<th><?=lang('end_time')?></th>
			<th><?=lang('status')?></th>
			<th><?=lang('register')?></th>
		</tr></thead>
		<tbody><?php
			foreach ($data as $row):
				$cid = $row->cid; ?>
				<tr data-joined="<?=(int)(isset($row->joined) ? $row->joined : 0)?>" <?=$row->isPinned ? 'class="pinned"' : ''?>><td><?=$cid?></td>
				<td class="title">
				<?=(isset($row->running) && !$row->isTemplate ?
						"<a href=\"#contest/problems/$cid\">$row->title</a>" :
						"<a href=\"#contest/home/$cid\">$row->title</a>")?>
				<?php if (!empty($row->joined)): ?><span class="label label-success" style="margin-left:6px">已参加</span><?php endif; ?>
				<span class="muted oj-contest-count" style="font-size:11px;margin-left:6px"><?=(int)$row->count?> 人参加</span>
				</td>
				<td><span class="label label-info"><?=$row->contestMode?></span></td>
				<td><?=$row->startTime?><?php $__left = strtotime($row->startTime) - time(); if ($__left > 0): ?> <span class="oj-cd muted" data-kind="start" data-time="<?=date('c', strtotime($row->startTime))?>" style="font-size:11px"></span><?php elseif (strtotime($row->endTime) > time()): ?> <span class="label label-success" style="font-size:10px">进行中</span><?php endif; ?></td>
				<td><?=$row->isTemplate ? 'N/A' : $row->submitTime?></td>
				<td><?=$row->endTime?></td>
				<td><?php if (!$row->isTemplate): $__now68=time(); $__st68=strtotime($row->startTime); $__et68=strtotime($row->endTime);
			 if ($__now68 < $__st68): ?><span class="label label-info oj-contest-state">未开始</span>
				<?php elseif ($__now68 <= $__et68): ?><span class="label label-success oj-contest-state">进行中</span> <span class="oj-cd muted" data-kind="end" data-time="<?=date('c', $__et68)?>" style="font-size:11px"></span>
				<?php else: ?><span class="label oj-contest-state">已结束</span><?php endif; endif; ?> <?=$row->status?></td>
				<td><?php if ($__li && $row->private)
					echo anchor("#contest/start/$cid", "<span class=\"btn btn-success btn-mini\" style=\"font-weight:bold\">" . 
													lang('register') . "</span><span class=\"badge badge-info\">x$row->count</span>");
				?></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?=$this->pagination->create_links()?>
</div>

<!-- End of file index.php  -->

<script>
function ci_filter(st, btn){
	$('#ci_filter button').removeClass('active');
	$(btn).addClass('active');
	var total = 0, shown = 0;
	$('#contest_table tbody tr').each(function(){
		total++;
		var j = parseInt($(this).attr('data-joined'), 10) || 0;
		var show = (st === 0 || j === 1);
		$(this).toggle(show);
		if (show) shown++;
	});
	$('#ci_count').text('显示 ' + shown + ' / ' + total + ' 场');
}
$(function(){ ci_filter(0, $('#ci_filter button').first()); });
function oj_cd_fmt(ms){
	var d = Math.floor(ms/86400000), h = Math.floor(ms%86400000/3600000), m = Math.floor(ms%3600000/60000), sec = Math.floor(ms%60000/1000);
	return (d>0? d+'天 ':'') + ('0'+h).slice(-2) + ':' + ('0'+m).slice(-2) + ':' + ('0'+sec).slice(-2);
}
function oj_cd_tick(){
	$('.oj-cd').each(function(){
		var t = new Date($(this).data('time')).getTime(); var diff = t - Date.now();
		if (diff <= 0){ $(this).text(''); return; }
		$(this).text(($(this).data('kind') === 'start' ? '距开赛 ' : '剩余 ') + oj_cd_fmt(diff));
	});
}
setInterval(oj_cd_tick, 1000); oj_cd_tick();
</script>
