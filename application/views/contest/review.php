<div class="row-fluid"><div class="span12">
	<div class="well" style="padding:12px 16px">
		<h4 style="margin:0">赛后复盘 · <?=html_escape($data->title)?></h4>
		<a class="btn btn-mini" id="oj_review_export" style="float:right" href="index.php/contest/review/<?=$data->cid?>?export=1" target="_blank">导出我的成绩单 CSV</a>
		<p class="muted" style="margin:6px 0 0">
			<?=html_escape($data->startTime)?> ~ <?=html_escape($data->endTime)?> · 赛制 <?=html_escape($data->contestMode)?>
			· 参赛 <?=$participants?> 人 · 题目 <?=count($probs)?> 道
		</p>
	</div>

	<div class="row-fluid">
		<div class="span4">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 6px">我的成绩</h5>
				<?php if ((int)$uid <= 0): ?>
					<p class="muted">登录后可查看自己的赛后数据。</p>
				<?php else: ?>
					<p style="font-size:22px;margin:0;color:#2f6f9f"><b><?=$my_score?></b> <small style="font-size:12px">分</small></p>
					<p class="muted" style="margin:4px 0 0">排名 <?= $my_rank > 0 ? '#'.$my_rank : '未上榜' ?> / <?=$participants?> 人</p>
				<?php endif; ?>
			</div>
		</div>
		<div class="span8">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 6px">最终榜单 <span class="muted" style="font-size:12px">（前 10）</span></h5>
				<table class="table table-condensed" style="margin:0;font-size:12px">
					<thead><tr><th style="width:50px">名次</th><th>选手</th><th><?= $data->contestMode == 'ACM' ? '通过题数' : '总分' ?></th></tr></thead>
					<tbody>
					<?php if (empty($top)): ?><tr><td colspan="3" class="muted">本场还没有提交记录。</td></tr><?php endif; ?>
					<?php foreach ($top as $t): ?>
					<tr<?= (int)$t->uid === (int)$uid ? ' class="info"' : '' ?>>
						<td><?=$t->rank?></td>
						<td><a href="#community/profile/<?=$t->uid?>" onclick="return load_page('community/profile/<?=$t->uid?>')"><?=html_escape($t->name)?></a> <?php $__lv=oj_level((int)(isset($t->solvedCount)?$t->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:4px">Lv.<?=$__lv['lv']?></span></td>
						<td><b><?= $data->contestMode == 'ACM' ? (int)$t->t : (int)$t->t ?></b></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>

	<?php $__todo = array(); foreach ($probs as $p){ $__b = isset($my_best[(int)$p->pid]) ? $my_best[(int)$p->pid] : null; if (!$__b || (int)$__b->acs === 0) $__todo[] = $p; } ?>
	<?php if ((int)$uid > 0 && !empty($__todo)): ?>
	<div class="thumbnail" id="oj-todo" style="padding:12px 16px;margin-top:10px;border-left:4px solid #d9534f">
		<h5 style="margin:0 0 6px">我的补题清单 <span class="muted" style="font-size:12px">（还有 <?=count($__todo)?> 题没 AC）</span>
			<button class="btn btn-mini" style="margin-left:8px" onclick="oj_copy_todo()">复制清单</button></h5>
		<ul class="unstyled" style="margin:0;font-size:13px" id="oj-todo-list">
		<?php foreach ($__todo as $p): ?>
			<li style="padding:3px 0"><input type="checkbox" style="margin:0 6px 0 0" />
			<a href="#main/show/<?=$p->pid?>" onclick="return load_page('main/show/<?=$p->pid?>')"><?=html_escape($p->id)?>. <?=html_escape($p->ptitle ? $p->ptitle : $p->title)?></a>
			<a class="btn btn-mini btn-primary" style="margin-left:8px" href="#main/submit/<?=$p->pid?>" onclick="return load_page('main/submit/<?=$p->pid?>')">去做</a></li>
		<?php endforeach; ?>
		</ul>
	</div>
	<script>
	function oj_copy_todo(){
		var lines = [];
		$('#oj-todo-list li').each(function(){ lines.push($(this).find('a').first().text().trim()); });
		var txt = lines.join(String.fromCharCode(10));
		var done = function(){ alert('补题清单已复制，共 ' + lines.length + ' 题'); };
		if (navigator.clipboard && navigator.clipboard.writeText){ navigator.clipboard.writeText(txt).then(done, done); }
		else { var t = document.createElement('textarea'); t.value = txt; document.body.appendChild(t); t.select(); try{document.execCommand('copy');}catch(e){} document.body.removeChild(t); done(); }
	}
	</script>
	<?php endif; ?>

	<div class="thumbnail" style="padding:12px 16px;margin-top:10px">
		<h5 style="margin:0 0 8px">题目与我的表现</h5>
		<?php if (!empty($probs)): ?>
		<div id="oj-acrank" style="margin:0 0 10px">
			<h5 style="margin:0 0 6px">本场题目通过率排名 <span class="muted" style="font-size:12px">（通过人数 / 参赛人数）</span></h5>
			<?php $__rows2 = array(); $__k5 = 0; foreach ($probs as $__p5){ $__k5++; $__rows2[] = array('i' => $__k5, 'p' => $__p5, 'ac' => isset($ac_cnt[(int)$__p5->pid]) ? $ac_cnt[(int)$__p5->pid] : 0); }
			usort($__rows2, function($a, $b){ return $b['ac'] - $a['ac']; });
			$__parts = max(1, (int)$participants); ?>
			<?php if (empty($ac_cnt)): ?><p class="muted" style="font-size:12px;margin:0">本场还没有人通过任何题目。</p><?php endif; ?>
			<?php foreach ($__rows2 as $__r2): $__pr = round($__r2['ac'] / $__parts * 100); ?>
				<div style="display:flex;align-items:center;gap:8px;font-size:12px;padding:2px 0">
					<span class="label"><?=$__r2['i']?></span>
					<span style="width:170px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><?=html_escape($__r2['p']->ptitle ? $__r2['p']->ptitle : $__r2['p']->title)?></span>
					<span style="flex:1;height:10px;background:#eee;border-radius:5px;overflow:hidden"><span style="display:block;height:10px;width:<?=$__pr?>%;background:#5cb85c"></span></span>
					<span class="muted" style="width:110px;text-align:right"><?=$__r2['ac']?> 人 · <?=$__pr?>%</span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<?php if (!empty($probs)): ?>
		<div id="oj-scoresticks" style="margin:0 0 10px">
			<h5 style="margin:0 0 6px">每题得分对比 <span class="muted" style="font-size:12px">（我的得分 vs 满分）</span></h5>
			<?php $__k4 = 0; foreach ($probs as $__p4): $__k4++; $__mb4 = isset($my_best[(int)$__p4->pid]) ? $my_best[(int)$__p4->pid] : null;
				$__mys = $__mb4 ? (float)$__mb4->best : 0; $__full = isset($__p4->score) ? (float)$__p4->score : 100; $__pc = $__full > 0 ? min(100, round($__mys / $__full * 100)) : 0; ?>
				<div style="display:flex;align-items:center;gap:8px;font-size:12px;padding:3px 0">
					<span style="width:150px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><?=$__k4?>. <?=html_escape($__p4->ptitle ? $__p4->ptitle : $__p4->title)?></span>
					<span style="flex:1;height:12px;background:#eee;border-radius:6px;overflow:hidden">
						<span style="display:block;height:12px;width:<?=$__pc?>%;background:<?=$__pc >= 100 ? '#5cb85c' : ($__pc > 0 ? '#f0ad4e' : '#ddd')?>;border-radius:6px"></span>
					</span>
					<span class="muted" style="width:90px;text-align:right"><?=$__mys?> / <?=$__full?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
		<table class="table table-condensed" style="margin:0">
			<thead><tr><th style="width:50px">#</th><th>题目</th><th style="width:90px">全站通过</th><th style="width:90px">我的最好分</th><th style="width:80px">提交</th><th style="width:60px">AC</th><th style="width:110px">补题</th></tr></thead>
			<tbody>
			<?php foreach ($probs as $p): $__mb = isset($my_best[(int)$p->pid]) ? $my_best[(int)$p->pid] : null; ?>
			<tr>
				<td><?=html_escape($p->id)?></td>
				<td><a href="#main/show/<?=$p->pid?>" onclick="return load_page('main/show/<?=$p->pid?>')"><?=html_escape($p->ptitle ? $p->ptitle : $p->title)?></a></td>
				<td class="muted"><?=(int)$p->solvedCount?> / <?=(int)$p->submitCount?></td>
				<td><?= $__mb ? '<b>'.(int)$__mb->best.'</b>' : '<span class="muted">—</span>' ?></td>
				<td><?= $__mb ? (int)$__mb->cnt : 0 ?></td>
				<td><?= ($__mb && (int)$__mb->acs > 0) ? '<span class="label label-success">AC</span>' : '' ?></td>
				<td>
					<a class="btn btn-mini" href="#community/solutions/<?=$p->pid?>/likes" onclick="return load_page('community/solutions/<?=$p->pid?>/likes')">题解</a>
					<a class="btn btn-mini btn-primary" href="#main/submit/<?=$p->pid?>" onclick="return load_page('main/submit/<?=$p->pid?>')">去做</a>
				</td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if (!empty($my_timeline)): ?>
	<div class="thumbnail" style="padding:12px 16px;margin-top:10px">
		<h5 style="margin:0 0 8px">我的提交时间线 <span class="muted" style="font-size:12px">（最近 20 条）</span></h5>
		<table class="table table-condensed" style="margin:0;font-size:12px">
			<thead><tr><th>题目</th><th>结果</th><th>分数</th><th>耗时</th><th>时间</th></tr></thead>
			<tbody>
			<?php $__m2 = array(0=>array('AC','label-success'),1=>array('PE','label-warning'),2=>array('WA','label-important'),4=>array('OLE','label-warning'),5=>array('MLE','label-warning'),6=>array('TLE','label-info'),7=>array('RE','label-important'),8=>array('CE','label-inverse'),9=>array('ERR','label-inverse'),-3=>array('PAC','label-info')); ?>
			<?php foreach ($my_timeline as $s): $__k = (int)$s->status; $__l = isset($__m2[$__k]) ? $__m2[$__k] : array('S'.$__k,'label-inverse'); ?>
			<tr>
				<td><a href="#main/show/<?=$s->pid?>" onclick="return load_page('main/show/<?=$s->pid?>')"><?=html_escape($s->title)?></a></td>
				<td><span class="label <?=$__l[1]?>"><?=$__l[0]?></span></td>
				<td><?=html_escape($s->score)?></td>
				<td><?=html_escape($s->time)?> ms</td>
				<td class="muted"><?=html_escape($s->submitTime)?></td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>

	<p><a href="#contest/home/<?=$data->cid?>" onclick="return load_page('contest/home/<?=$data->cid?>')">&larr; 返回比赛</a>
	· <a href="#contest/standing/<?=$data->cid?>" onclick="return load_page('contest/standing/<?=$data->cid?>')">完整榜单</a></p>
</div></div>
