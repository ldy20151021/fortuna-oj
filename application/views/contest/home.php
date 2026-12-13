<div class="hero-unit" style="text-align: center">
	<h2><?=html_escape($data->title)?></h2>
	<?php if (empty($status_dist)): ?>
	<p class="muted" style="margin:10px 0 0;font-size:12px">本场暂无提交，还没有结果分布。</p>
	<?php endif; ?>
	<?php if (!empty($status_dist)):
		$__names = array(0=>'AC', 1=>'PE', 2=>'WA', 3=>'Err', 4=>'OLE', 5=>'MLE', 6=>'TLE', 7=>'RE', 8=>'CE', 9=>'Err', -1=>'评测中', -2=>'等待中', -3=>'PAC');
		$__cls = array(0=>'bar-success', 1=>'bar-warning', 2=>'bar-danger', 3=>'bar-info', 4=>'bar-warning', 5=>'bar-warning', 6=>'bar-warning', 7=>'bar-danger', 8=>'bar-info', 9=>'bar-info', -1=>'bar-info', -2=>'bar-info', -3=>'bar-success');
		$__tot = array_sum($status_dist); $__max = max($status_dist);
	?>
	<div style="max-width:520px;margin:14px auto 0;text-align:left">
		<p class="muted" style="font-size:12px;margin-bottom:6px">本场提交结果分布（共 <?=$__tot?> 次）</p>
		<?php foreach ($status_dist as $__st => $__cnt):
			$__w = $__max > 0 ? round($__cnt * 100 / $__max) : 0; ?>
		<div style="margin-bottom:4px;font-size:12px">
			<span style="display:inline-block;width:52px"><?=isset($__names[$__st])?$__names[$__st]:$__st?></span>
			<div class="progress" style="display:inline-block;width:300px;height:8px;margin:0 6px;vertical-align:middle"><div class="bar <?=isset($__cls[$__st])?$__cls[$__st]:''?>" style="width:<?=$__w?>%"></div></div>
			<span class="muted"><?=$__cnt?></span>
		</div>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<?php if (!empty($data->cpList)): ?>
	<p style="margin:8px 0 0">
		<?php $__ended = (strtotime($data->endTime) < time()); foreach ($data->cpList as $__cp): ?>
			<a class="btn btn-mini" href="#contest/show/<?=$data->cid?>/<?=$__cp->id?>" onclick="return load_page('contest/show/<?=$data->cid?>/<?=$__cp->id?>')"><?=html_escape($__cp->title ? $__cp->title : $__cp->ptitle)?></a>
			<?php if ($__ended): ?><a class="btn btn-mini btn-link" style="font-size:11px" href="#community/solutions/<?=$__cp->pid?>/likes" onclick="return load_page('community/solutions/<?=$__cp->pid?>/likes')">题解</a><?php endif; ?>
		<?php endforeach; ?>
		<?php if ($__ended): ?><span class="label label-info" style="margin-left:6px">比赛已结束 · 可看赛后题解</span>
			<a class="btn btn-mini btn-warning" style="margin-left:6px" href="#contest/review/<?=$data->cid?>" onclick="return load_page('contest/review/<?=$data->cid?>')">赛后复盘</a><?php endif; ?>
	</p>
	<?php endif; ?>
	<?php if (!empty($data->cpList)): $__pmax = 1; foreach ($data->cpList as $__cp0){ $__c0 = isset($pid_dist[(int)$__cp0->pid]) ? $pid_dist[(int)$__cp0->pid]['c'] : 0; if ($__c0 > $__pmax) $__pmax = $__c0; } ?>
	<div id="oj-piddist" style="margin:6px 0 0;font-size:12px">
		<span class="muted">本场各题提交分布：</span>
		<?php $__k3 = 0; foreach ($data->cpList as $__cp2): $__k3++; $__pd2 = isset($pid_dist[(int)$__cp2->pid]) ? $pid_dist[(int)$__cp2->pid] : array('c' => 0, 'ac' => 0); ?>
			<span style="display:inline-block;margin:0 10px 6px 0;min-width:110px">
				<span class="label"><?=$__k3?></span> <?=html_escape(isset($__cp2->ptitle) && $__cp2->ptitle ? $__cp2->ptitle : $__cp2->title)?>
				<span class="muted">提交 <?=$__pd2['c']?> · AC <?=$__pd2['ac']?></span>
				<span style="display:block;height:6px;background:#eee;border-radius:3px;margin-top:2px">
					<span style="display:block;height:6px;border-radius:3px;width:<?=$__pmax > 0 ? round($__pd2['c'] / $__pmax * 100) : 0?>%;background:#6b8fbf"></span>
				</span>
			</span>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<p class="muted" style="margin:6px 0 0">已参赛 <strong><?=isset($participants)?$participants:0?></strong> 人<?php if (!empty($my_rank)): ?> · 我的排名 <span class="label label-success">第 <?=$my_rank?> 名</span> · 总分 <span class="label label-info oj-my-total"><?=isset($my_score)?$my_score:0?></span><?php endif; ?></p>
	<?php if ($data->isTemplate): ?>
	<p class="time">
		Min Start Time: <span class="badge badge-info"><?=$data->startTime?></span>
		Max Start Time: <span class="badge badge-info"><?=$data->maxStartTime?></span>
		Status: <?=$data->status?><br />
	</p>
	<?php if (isset($custom->startTime)): ?>
	<p class="act-time">
		Your Start Time: <span class="badge badge-info"><?=$custom->startTime?></span>
		Your Submit Time: <span class="badge badge-info"><?=$custom->submitTime?></span>
		Your End Time: <span class="badge badge-info"><?=$custom->endTime?></span>
		Your Status: <?=$custom->status?><br />
	</p>
	<?php else: $temp = $this->contests->load_relative_time($data->cid); ?>
	<p class="relative-time">
		Submit After: <span class="badge badge-info"><?=gmdate("H:i:s", $temp->submitAfter)?></span>
		End After: <span class="badge badge-info"><?=gmdate("H:i:s", $temp->endAfter)?></span>
		<?=$this->contests->can_start_contest($data->cid, $uid) ? '<button class="btn btn-primary" onclick="start_contest_onclick()">Start</button>' : ''?>
	</p>
	<?php endif;
	else: ?>
	<p class="time">
		Start Time: <span class="badge badge-info"><?=$data->startTime?></span>
		Submit Time: <span class="badge badge-info"><?=$data->submitTime?></span>
		End Time: <span class="badge badge-info"><?=$data->endTime?></span>
		Status: <?=$data->status?><br />
	</p>
	<?php endif; ?>
	<div id="contest_cd" class="alert alert-info" style="display:inline-block;margin:8px 0 0">
		<span id="contest_cd_text">计算中…</span>
	</div>
	<script>
	(function(){
		var start = <?=(int)strtotime($data->startTime)?> * 1000;
		var end = <?=(int)strtotime($data->endTime)?> * 1000;
		function fmt(ms){
			var s = Math.max(0, Math.floor(ms / 1000)), d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
			return (d > 0 ? d + ' 天 ' : '') + h + ' 时 ' + m + ' 分 ' + sec + ' 秒';
		}
		function tick(){
			var el = document.getElementById('contest_cd_text');
			if (!el) return;
			var now = Date.now();
			if (!start || !end) { el.innerHTML = '时间待定'; return; }
			if (now < start) el.innerHTML = '距离开赛还有 <strong>' + fmt(start - now) + '</strong>';
			else if (now < end) el.innerHTML = '<span class="label label-important">进行中</span> 剩余 ' + fmt(end - now);
			else el.innerHTML = '比赛已结束';
		}
		tick();
		setInterval(tick, 1000);
	})();
	</script>
	<?php $__schMax = 0; if (!empty($sch_dist)) foreach ($sch_dist as $__s1) if ((int)$__s1->c > $__schMax) $__schMax = (int)$__s1->c; ?>
	<?php if (!empty($sch_dist)): ?>
	<div id="oj-schdist" style="margin:6px 0 4px">
		<span class="muted" style="font-size:12px">本场参赛者学校分布：</span>
		<?php foreach ($sch_dist as $__s2): ?>
			<span class="label" style="margin-right:6px;background:#6b8fbf" title="占总人数比例 <?=$__schMax > 0 ? round((int)$__s2->c / $__schMax * 100) : 0?>%"><?=html_escape($__s2->sch)?> <?=(int)$__s2->c?> 人</span>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<?php if (!empty($diff_dist)): $__lbl = array('easy'=>array('简单','label-success'),'mid'=>array('中等','label-warning'),'hard'=>array('困难','label-important'),'none'=>array('未评级','')); ?>
	<div id="oj-diffdist" style="margin:8px 0 4px">
		<span class="muted" style="font-size:12px">本场题目难度分布（按全站通过率）：</span>
		<?php foreach (array('easy','mid','hard','none') as $__dk): ?>
			<span class="label <?=$__lbl[$__dk][1]?>" style="margin-right:6px" title="<?=html_escape(implode('、', array_map(function($x){return $x->title;}, $diff_dist[$__dk])))?>"><?=$__lbl[$__dk][0]?> <?=count($diff_dist[$__dk])?></span>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>
	<p class="allowed_languages">Allowed Languages: <font color='#006652'><?=$data->language?></font></p>
	<p><?=nl2br(html_escape($data->description))?></p>
</div>

<?php if (!empty($my_subs)): $__sm = array(0=>array('AC','label-success'),1=>array('PE','label-warning'),2=>array('WA','label-important'),4=>array('OLE','label-warning'),5=>array('MLE','label-warning'),6=>array('TLE','label-info'),7=>array('RE','label-important'),8=>array('CE','label-inverse'),9=>array('ERR','label-inverse'),-3=>array('PAC','label-info')); ?>
<div class="well" style="padding:10px 14px">
	<h5 style="margin:0 0 8px">我的提交记录（本场）
		<span class="label label-success">已通过 <?=$my_ac?> 题</span>
		<span class="muted" style="font-size:12px">最近 <?=count($my_subs)?> 次</span>
	</h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th>#</th><th>题目</th><th>结果</th><th>得分</th><th>耗时</th><th>语言</th><th>提交时间</th><th></th></tr></thead>
		<tbody>
		<?php foreach ($my_subs as $__s): $__k = (int)$__s->status; $__l = isset($__sm[$__k]) ? $__sm[$__k] : array('S'.$__k, 'label-inverse'); ?>
			<tr>
				<td><?=$__s->sid?></td>
				<td><a href="#main/show/<?=$__s->pid?>" onclick="return load_page('main/show/<?=$__s->pid?>')"><?=$__s->pid?>. <?=html_escape($__s->title)?></a></td>
				<td><span class="label <?=$__l[1]?>"><?=$__l[0]?></span></td>
				<td><?=html_escape($__s->score)?></td>
				<td><?=html_escape($__s->time)?> ms</td>
				<td><?=html_escape($__s->language)?></td>
				<td class="muted"><?=html_escape($__s->submitTime)?></td>
				<td><a class="btn btn-mini" href="#main/result/<?=$__s->sid?>" onclick="return load_page('main/result/<?=$__s->sid?>')">结果</a></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<script type="text/javascript">
	addRequest["submitNotification"] = <?=$cid?>;

	function start_contest_onclick() {
		if (confirm("Are you sure to start the contest? This CANNOT be reverted!")) {
			$.ajax({
				url: 'index.php/contest/start/<?=$data->cid?>',
				success: function (responseText, statusText) {
					if (responseText == 'success') load_page('contest/problems/<?=$data->cid?>');
					else alert('Contest start failed!');
				}
			});
		} else {
			location.reload();
		}
	}
</script>
