<div class="row-fluid"><div class="span12">
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">我的好友 <span class="muted" style="font-size:12px">共 <?= (int)$total ?> 位</span> <a class="btn btn-mini" style="margin-left:8px" href="#community/feed" onclick="return load_page('community/feed')">关注动态</a></h4>
		<p class="muted" style="margin:6px 0 0">双向互相关注的用户会出现在这里；单向关注不会列入。</p>
	</div>

	<div class="well" style="padding:10px 14px">
		<div style="margin-bottom:6px">
			<input id="oj_gname" class="input-medium" placeholder="新分组名称" />
			<button class="btn btn-mini btn-primary" onclick="friend_group_create()">建组</button>
			<?php if (!empty($groups)): ?>
			<span class="muted" style="font-size:12px;margin-left:8px">分组标签后的 × 可删除该分组</span>
			<?php endif; ?>
		</div>
		<?php if (!empty($groups)): ?>
		<div id="oj_group_chips" style="margin:6px 0">
			<span class="muted" style="font-size:12px">筛选：</span>
		<?php $__ag = isset($active_gid) ? (int)$active_gid : 0; ?>
		<a class="btn btn-mini group-chip <?= $__ag === 0 ? 'active' : '' ?>" data-gid="0" href="#community/friends/0" onclick="return load_page('community/friends/0')">全部</a>
			<?php foreach ($groups as $g): $__gm = isset($group_members[(int)$g->fid]) ? $group_members[(int)$g->fid] : array(); ?>
			<a class="btn btn-mini group-chip <?= $__ag === (int)$g->fid ? 'active' : '' ?>" data-gid="<?= (int)$g->fid ?>" href="#community/friends/<?=(int)$g->fid?>" onclick="return load_page('community/friends/<?=(int)$g->fid?>')"><?=html_escape($g->name)?> <span class="muted">(<?=count($__gm)?>)</span></a>
			<?php endforeach; ?>
		</div>
		<div style="margin-top:4px">
			<?php foreach ($groups as $g): ?>
			<span class="label" style="margin:2px 4px 2px 0" data-name="<?=html_escape($g->name)?>"><?=html_escape($g->name)?> <a href="javascript:;" style="color:#fff;text-decoration:none" onclick="friend_group_rename(<?=(int)$g->fid?>,this)">✎</a> <a href="javascript:;" style="color:#fff;text-decoration:none" onclick="friend_group_del(<?=(int)$g->fid?>)">×</a></span>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>
	</div>

	<div class="well" style="padding:10px 14px">
	<?php if (empty($rows)): ?>
		<span class="muted">还没有互相关注的好友。去<a href="#main/ranklist" onclick="return load_page('main/ranklist')">排行榜</a>或<a href="#community/forum" onclick="return load_page('community/forum')">讨论区</a>认识其他同学。</span>
	<?php else: ?>
		<div style="margin-bottom:8px">
			<input id="oj_friend_q" class="input-medium" placeholder="搜索姓名或签名" oninput="friend_search(this)" />
			<span class="muted" style="font-size:12px;margin-left:6px" id="oj_friend_qhint"></span>
		</div>
		<table class="table table-condensed table-striped" style="margin:0">
			<thead><tr><th>用户</th><th>等级</th><th>通过题数</th><th>签名</th><th>分组</th><th style="width:70px">私信</th></tr></thead>
			<tbody>
			<?php foreach ($rows as $r): $__lv = oj_level((int)$r->solvedCount); $__gids = implode(',', array_map('intval', (array)$r->group_ids)); ?>
			<tr class="friend-row" data-groups="<?= $__gids ?>" data-name="<?=html_escape($r->name)?>" data-desc="<?=html_escape((string)$r->description)?>">
				<td><span class="oj-online-dot" style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?=!empty($r->online)?'#2f9f6f':'#bbb'?>;margin-right:5px" title="<?=!empty($r->online)?'近 10 分钟内活跃':'离线'?>"></span><a href="#community/profile/<?=(int)$r->uid?>" onclick="return load_page('community/profile/<?=(int)$r->uid?>')"><?=html_escape($r->name)?></a></td>
				<td><span class="label" style="background:<?=$__lv['color']?>">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span></td>
				<td><?=(int)$r->solvedCount?></td>
				<td class="muted"><?=!empty($r->description) ? html_escape(mb_substr((string)$r->description, 0, 40)) : '<span class="muted">—</span>'?></td>
				<td>
				<?php if (!empty($groups)): foreach ($groups as $g): $__in = in_array((int)$g->fid, (array)$r->group_ids); ?>
					<button class="btn btn-mini <?= $__in ? 'btn-primary' : '' ?>" data-gid="<?= (int)$g->fid ?>" onclick="friend_group_toggle(<?=(int)$g->fid?>,<?=(int)$r->uid?>,this)"><?=html_escape($g->name)?></button>
				<?php endforeach; else: ?><span class="muted">—</span><?php endif; ?>
				</td>
				<td><a class="btn btn-mini" href="#community/messages?with=<?=(int)$r->uid?>" onclick="return load_page('community/messages?with=<?=(int)$r->uid?>')">私信</a></td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	<?php endif; ?>
	</div>
</div></div>

<script>
var OJ_GID = <?=$__ag?>;

function friend_group_create(){
	var name = $('#oj_gname').val().trim();
	if (!name){ alert('请输入分组名称'); return; }
	$.post('index.php/community/friend_group_create', {name: name}, function(){ load_page('community/friends/' + OJ_GID); });
}

function friend_group_del(fid){
	if (!confirm('确定删除该分组？好友不会被删除，只是移出该分组。')) return;
	$.post('index.php/community/friend_group_delete/' + fid, {}, function(){ load_page('community/friends/' + OJ_GID); });
}

function friend_group_rename(fid, el){
	var cur = $(el).closest('span.label').attr('data-name') || '';
	var name = prompt('新分组名称', cur);
	if (name === null) return;
	name = name.trim();
	if (!name){ alert('名称不能为空'); return; }
	$.post('index.php/community/friend_group_rename/' + fid, {name: name}, function(r){
		try { var o = JSON.parse(r); if (o && o.ok === 0){ alert(o.msg || '操作失败'); return; } } catch(e) {}
		load_page('community/friends/' + OJ_GID);
	});
}

function friend_group_toggle(fid, member, el){
	var inGroup = $(el).hasClass('btn-primary');
	var ep = inGroup ? 'friend_group_member_remove' : 'friend_group_member_add';
	$.post('index.php/community/' + ep + '/' + fid, {member: member}, function(r){
		try { var o = JSON.parse(r); if (o && o.ok === 0){ alert(o.msg || '操作失败'); return; } } catch(e) {}
		load_page('community/friends/' + OJ_GID);
	});
}

function friend_filter(el){
	$('#oj_group_chips .group-chip').removeClass('active');
	$(el).addClass('active');
	var gid = parseInt($(el).data('gid')) || 0;
	$('tr.friend-row').each(function(){
		if (gid === 0){ $(this).show(); return; }
		var has = ($(this).attr('data-groups') || '').split(',').indexOf(String(gid)) >= 0;
		$(this).toggle(has);
	});
}

function friend_search(el){
	var q = ($(el).val() || '').trim().toLowerCase();
	var shown = 0;
	$('tr.friend-row').each(function(){
		var hay = (($(this).attr('data-name') || '') + ' ' + ($(this).attr('data-desc') || '')).toLowerCase();
		var ok = q === '' || hay.indexOf(q) >= 0;
		$(this).toggle(ok);
		if (ok) shown++;
	});
	$('#oj_friend_qhint').text(q === '' ? '' : ('匹配 ' + shown + ' 位'));
}
</script>
