<div class="row-fluid"><div class="span12">
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">关注动态 <span class="muted" style="font-size:12px">共 <?= (int)$total ?> 条 · 关注 <?= (int)$followed ?> 人</span></h4>
		<p class="muted" style="margin:6px 0 0">这里汇总你关注的同学最近的通过提交、题解、讨论帖和比赛动态。</p>
	</div>

	<?php $__type = isset($type) ? $type : ''; ?>
	<?php $__range = isset($range) ? $range : ''; ?>
	<?php $__uid = isset($author_uid) ? (int)$author_uid : 0; ?>
	<?php $__uname = isset($author_name) ? (string)$author_name : ''; ?>
	<?php $__q = $__uid > 0 ? '?uid=' . $__uid : ''; ?>
	<div style="margin:0 0 6px">
	<?php foreach (array(''=>'全部','ac'=>'AC','solution'=>'题解','topic'=>'讨论','contest'=>'比赛') as $__tk => $__tl): ?>
		<a class="btn btn-mini <?= $__type === $__tk ? 'btn-primary' : '' ?>" href="#community/feed/1/<?=$__tk?>/<?=$__range?><?=$__q?>" onclick="return load_page('community/feed/1/<?=$__tk?>/<?=$__range?><?=$__q?>')"><?=$__tl?></a>
	<?php endforeach; ?>
	</div>
	<div style="margin:0 0 6px">
	<?php foreach (array(''=>'不限时间','7'=>'近 7 天','30'=>'近 30 天') as $__rk => $__rl): ?>
		<a class="btn btn-mini <?= $__range === $__rk ? 'btn-primary' : '' ?>" href="#community/feed/1/<?=$__type?>/<?=$__rk?><?=$__q?>" onclick="return load_page('community/feed/1/<?=$__type?>/<?=$__rk?><?=$__q?>')"><?=$__rl?></a>
	<?php endforeach; ?>
	<?php if ($__uid > 0): ?>
		<a class="btn btn-mini btn-primary" style="margin-left:6px" href="#community/feed/1/<?=$__type?>/<?=$__range?>" onclick="return load_page('community/feed/1/<?=$__type?>/<?=$__range?>')">作者：<?=html_escape($__uname)?> ✕</a>
	<?php endif; ?>
	</div>

	<div class="well" style="padding:10px 14px">
	<?php if (empty($rows)): ?>
		<span class="muted"><?= (int)$followed === 0 ? '你还没有关注任何人。去<a href="#main/ranklist" onclick="return load_page(\'main/ranklist\')">排行榜</a>或<a href="#community/forum" onclick="return load_page(\'community/forum\')">讨论区</a>关注同学。' : '你关注的同学最近还没有新的动态。' ?></span>
	<?php else: ?>
		<ul class="unstyled" style="margin:0;font-size:13px">
		<?php foreach ($rows as $f): $__lv = oj_level((int)(isset($f->solved) ? $f->solved : 0)); ?>
			<li style="padding:6px 0;border-bottom:1px dashed #eee">
				<?php if ($f->kind == 'ac'): ?>
					<span class="label label-success">AC</span>
					<?php if ((int)$f->uid > 0): ?>
					<a href="#community/profile/<?=(int)$f->uid?>" onclick="return load_page('community/profile/<?=(int)$f->uid?>')"><?=html_escape($f->uname ? $f->uname : ('uid'.$f->uid))?></a>
					<span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
					<?php else: ?>某同学<?php endif; ?>
					通过了 <a href="#main/show/<?=(int)$f->pid?>" onclick="return load_page('main/show/<?=(int)$f->pid?>')"><?=(int)$f->pid?>. <?=html_escape($f->title)?></a>
				<?php elseif ($f->kind == 'solution'): ?>
					<span class="label label-info">题解</span>
					<?php if ((int)$f->uid > 0): ?>
					<a href="#community/profile/<?=(int)$f->uid?>" onclick="return load_page('community/profile/<?=(int)$f->uid?>')"><?=html_escape($f->uname ? $f->uname : ('uid'.$f->uid))?></a>
					<span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
					<?php endif; ?>
					为 <a href="#main/show/<?=(int)$f->pid?>" onclick="return load_page('main/show/<?=(int)$f->pid?>')"><?=html_escape($f->title)?></a> 写了题解
					<a class="muted" href="#community/thread/<?=(int)$f->idPost?>" onclick="return load_page('community/thread/<?=(int)$f->idPost?>')">查看</a>
				<?php elseif ($f->kind == 'topic'): ?>
					<span class="label">讨论</span>
					<?php if ((int)$f->uid > 0): ?>
					<a href="#community/profile/<?=(int)$f->uid?>" onclick="return load_page('community/profile/<?=(int)$f->uid?>')"><?=html_escape($f->uname ? $f->uname : ('uid'.$f->uid))?></a>
					<span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
					<?php endif; ?>
					发表了 <a href="#community/thread/<?=(int)$f->idPost?>" onclick="return load_page('community/thread/<?=(int)$f->idPost?>')"><?=html_escape($f->title)?></a>
				<?php elseif ($f->kind == 'contest'): ?>
					<span class="label label-warning">比赛</span>
					<?php if ((int)$f->uid > 0): ?>
					<a href="#community/profile/<?=(int)$f->uid?>" onclick="return load_page('community/profile/<?=(int)$f->uid?>')"><?=html_escape($f->uname ? $f->uname : ('uid'.$f->uid))?></a>
					<span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
					<?php endif; ?>
					参加了 <a href="#contest/home/<?=(int)$f->idPost?>" onclick="return load_page('contest/home/<?=(int)$f->idPost?>')"><?=html_escape($f->title)?></a>
					<?php if ((int)(isset($f->extra) ? $f->extra : 0) > 0): ?>
						<span class="muted">（通过 <?= (int)$f->extra ?> 题）</span>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ((int)$f->uid > 0 && $__uid !== (int)$f->uid): ?>
				<a class="muted" style="margin-left:6px;font-size:12px" href="#community/feed/1/<?=$__type?>/<?=$__range?>?uid=<?=(int)$f->uid?>" onclick="return load_page('community/feed/1/<?=$__type?>/<?=$__range?>?uid=<?=(int)$f->uid?>')">只看TA</a>
				<?php endif; ?>
				<span class="muted" style="float:right;font-size:12px"><?=html_escape($f->time)?></span>
			</li>
		<?php endforeach; ?>
		</ul>
		<?php if ($pages > 1): ?>
		<div style="margin-top:10px;text-align:center">
			<?php if ($page > 1): ?><a class="btn btn-mini" href="#community/feed/<?=(int)$page-1?>/<?=$__type?>/<?=$__range?><?=$__q?>" onclick="return load_page('community/feed/<?=(int)$page-1?>/<?=$__type?>/<?=$__range?><?=$__q?>')">上一页</a><?php endif; ?>
			<span class="muted" style="margin:0 8px">第 <?=(int)$page?> / <?=(int)$pages?> 页</span>
			<?php if ($page < $pages): ?><a class="btn btn-mini" href="#community/feed/<?=(int)$page+1?>/<?=$__type?>/<?=$__range?><?=$__q?>" onclick="return load_page('community/feed/<?=(int)$page+1?>/<?=$__type?>/<?=$__range?><?=$__q?>')">下一页</a><?php endif; ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
	</div>
</div></div>
