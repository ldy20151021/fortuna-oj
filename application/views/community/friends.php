<div class="row-fluid"><div class="span12">
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">我的好友 <span class="muted" style="font-size:12px">共 <?= (int)$total ?> 位</span></h4>
		<p class="muted" style="margin:6px 0 0">双向互相关注的用户会出现在这里；单向关注不会列入。</p>
	</div>

	<div class="well" style="padding:10px 14px">
	<?php if (empty($rows)): ?>
		<span class="muted">还没有互相关注的好友。去<a href="#main/ranklist" onclick="return load_page('main/ranklist')">排行榜</a>或<a href="#community/forum" onclick="return load_page('community/forum')">讨论区</a>认识其他同学。</span>
	<?php else: ?>
		<table class="table table-condensed table-striped" style="margin:0">
			<thead><tr><th>用户</th><th>等级</th><th>通过题数</th><th>签名</th><th style="width:70px">私信</th></tr></thead>
			<tbody>
			<?php foreach ($rows as $r): $__lv = oj_level((int)$r->solvedCount); ?>
			<tr>
				<td><span class="oj-online-dot" style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?=!empty($r->online)?'#2f9f6f':'#bbb'?>;margin-right:5px" title="<?=!empty($r->online)?'近 10 分钟内活跃':'离线'?>"></span><a href="#community/profile/<?=(int)$r->uid?>" onclick="return load_page('community/profile/<?=(int)$r->uid?>')"><?=html_escape($r->name)?></a></td>
				<td><span class="label" style="background:<?=$__lv['color']?>">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span></td>
				<td><?=(int)$r->solvedCount?></td>
				<td class="muted"><?=!empty($r->description) ? html_escape(mb_substr((string)$r->description, 0, 40)) : '<span class="muted">—</span>'?></td>
				<td><a class="btn btn-mini" href="#community/messages?with=<?=(int)$r->uid?>" onclick="return load_page('community/messages?with=<?=(int)$r->uid?>')">私信</a></td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	</div>
</div></div>
