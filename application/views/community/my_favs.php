<div class="row-fluid"><div class="span12">
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">我收藏的帖子 <span class="muted" style="font-size:12px">共 <?=count($rows)?> 个</span></h4>
		<p class="muted" style="margin:6px 0 0">在帖子页点「收藏」即可加入这里，方便回看。</p>
	</div>

	<div class="well" style="padding:10px 14px">
	<?php if (empty($rows)): ?>
		<span class="muted">还没有收藏任何帖子。去<a href="#community/forum" onclick="return load_page('community/forum')">讨论区</a>逛逛。</span>
	<?php else: ?>
		<table class="table table-condensed table-striped" style="margin:0">
			<thead><tr><th style="width:60px">楼层</th><th>标题</th><th>作者</th><th>所属题目</th><th>回复</th></tr></thead>
			<tbody>
			<?php foreach ($rows as $r): ?>
			<tr>
				<td><a href="#community/thread/<?=$r->idPost?>" onclick="return load_page('community/thread/<?=$r->idPost?>')">#<?=$r->idPost?></a></td>
				<td><a href="#community/thread/<?=$r->idPost?>" onclick="return load_page('community/thread/<?=$r->idPost?>')"><?=html_escape($r->title)?></a></td>
				<td><?=html_escape($r->name)?></td>
				<td><?=!empty($r->pid) ? '<a href="#main/show/'.$r->pid.'" onclick="return load_page(\'main/show/'.$r->pid.'\')">'.html_escape($r->ptitle ? $r->ptitle : ('题 '.$r->pid)).'</a>' : '<span class="muted">—</span>'?></td>
				<td><?=(int)$r->replies?></td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	</div>
</div></div>
