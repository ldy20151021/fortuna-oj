<?php
function oj_mark($text, $q){
	if ($q === '') return $text;
	$qe = preg_quote($q, '/');
	return preg_replace('/(' . $qe . ')/i', '<mark>$1</mark>', $text);
}
?>
<div class="row-fluid">
	<div class="span12">
		<div class="well" style="padding:12px 16px">
			<form class="form-inline" onsubmit="return oj_search(this)">
				<input type="text" name="q" class="input-xlarge" placeholder="搜题目、讨论、题解关键词" value="<?=html_escape($q)?>" />
				<button type="submit" class="btn btn-primary">搜索</button>
				<span class="muted" style="margin-left:8px;font-size:12px">题目按标题匹配；讨论与题解按标题和正文匹配</span>
			</form>
			<?php if ($q !== ''): ?>
			<div class="muted" style="margin-top:8px;font-size:12px">
				「<?=html_escape($q)?>」：题目 <?=count($problems)?> 条 · 讨论 <?=count($threads)?> 条 · 题解 <?=count($sols)?> 条
			</div>
			<?php endif; ?>
		</div>

		<?php if ($q === ''): ?>
			<div class="well muted">输入关键词开始搜索。</div>
		<?php else: ?>
			<div class="well">
				<h5 style="margin:0 0 8px">题目 <span class="muted" style="font-size:12px">（<?=count($problems)?>）</span></h5>
				<?php if (empty($problems)): ?><span class="muted">没有匹配的题目。</span><?php else: ?>
				<table class="table table-condensed table-striped" style="margin:0">
					<thead><tr><th style="width:70px">题号</th><th>题目</th><th style="width:90px">通过</th><th style="width:90px">提交</th></tr></thead>
					<tbody>
					<?php foreach ($problems as $p): ?>
						<tr>
							<td><?=$p->pid?></td>
							<td><a href="#main/show/<?=$p->pid?>" onclick="return load_page('main/show/<?=$p->pid?>')"><?=oj_mark(html_escape($p->title), html_escape($q))?></a></td>
							<td><?=(int)$p->solvedCount?></td>
							<td><?=(int)$p->submitCount?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php endif; ?>
			</div>

			<div class="row-fluid">
				<div class="span6">
					<div class="well">
						<h5 style="margin:0 0 8px">讨论 <span class="muted" style="font-size:12px">（<?=count($threads)?>）</span></h5>
						<ul class="unstyled">
						<?php if (empty($threads)): ?><li class="muted">没有匹配的讨论。</li><?php endif; ?>
						<?php foreach ($threads as $t): ?>
							<li><a href="#community/thread/<?=$t->idPost?>" onclick="return load_page('community/thread/<?=$t->idPost?>')"><?=oj_mark(html_escape($t->title), html_escape($q))?></a>
							<span class="muted" style="font-size:12px"> · <?=html_escape($t->postTime)?> · <?=(int)$t->replies?> 回复</span></li>
						<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="span6">
					<div class="well">
						<h5 style="margin:0 0 8px">比赛 <span class="muted" style="font-size:12px">（<?=count($contest_hits)?>）</span></h5>
						<ul class="unstyled" style="font-size:13px">
						<?php if (empty($contest_hits)): ?><li class="muted">没有匹配的比赛。</li><?php endif; ?>
						<?php foreach ($contest_hits as $__ch): ?>
							<li style="padding:3px 0">
								<a href="#contest/home/<?=$__ch->cid?>" onclick="return load_page('contest/home/<?=$__ch->cid?>')"><?=oj_mark(html_escape($__ch->title), html_escape($q))?></a>
								<span class="muted" style="font-size:12px"> · <?=html_escape($__ch->startTime)?> · <?=html_escape($__ch->contestMode)?></span>
							</li>
						<?php endforeach; ?>
						</ul>

						<h5 style="margin:0 0 8px">用户 <span class="muted" style="font-size:12px">（<?=count($users)?>）</span></h5>
						<ul class="unstyled">
						<?php if (empty($users)): ?><li class="muted">没有匹配的用户。</li><?php endif; ?>
						<?php foreach ($users as $u): ?>
							<li><i class="icon-user"></i> <a href="#community/profile/<?=$u->uid?>" onclick="return load_page('community/profile/<?=$u->uid?>')"><?=html_escape($u->name)?></a><?php $__lv=oj_level((int)$u->solvedCount); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:4px">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span>
							<span class="muted" style="font-size:12px"> · <?=html_escape($u->School ? $u->School : '未填学校')?> · 过 <?=(int)$u->solvedCount?> 题</span></li>
						<?php endforeach; ?>
						</ul>
					</div>
					<div class="well">
						<h5 style="margin:0 0 8px">题解 <span class="muted" style="font-size:12px">（<?=count($sols)?>）</span></h5>
						<ul class="unstyled">
						<?php if (empty($sols)): ?><li class="muted">没有匹配的题解。</li><?php endif; ?>
						<?php foreach ($sols as $t): ?>
							<li><span class="label label-info">题 <?=$t->pid?></span>
							<a href="#community/thread/<?=$t->idPost?>" onclick="return load_page('community/thread/<?=$t->idPost?>')"><?=oj_mark(html_escape($t->title), html_escape($q))?></a>
							<span class="muted" style="font-size:12px"> · <?=html_escape($t->postTime)?></span></li>
						<?php endforeach; ?>
						</ul>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>
</div>
<script>
function oj_search(f){
	var q = f.q.value.trim();
	if (!q) return false;
	load_page('community/searchall/' + encodeURIComponent(q));
	return false;
}
</script>
