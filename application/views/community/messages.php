<div class="row-fluid"><div class="span12">
<script>
function msg_time_go(){
	var a = $('#msg_since').val(), b = $('#msg_until').val(), q = [];
	if (a) q.push('since=' + a);
	if (b) q.push('until=' + b);
	load_page('community/messages' + (q.length ? ('?' + q.join('&')) : ''));
}

function msg_search(){
	var q = $('#msg_q').val();
	load_page(q ? 'community/messages?q=' + encodeURIComponent(q) : 'community/messages');
}
</script>
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">站内信 <span class="muted" style="font-size:12px">当前用户：<?=html_escape($me)?></span>
			<?php if (!empty($unread)): ?><span class="label label-important">新消息 <?=$unread?></span><?php endif; ?></h4>
	</div>

	<div class="well" style="padding:10px 14px">
		<div class="input-append" style="margin:0">
			<input id="msg_q" class="input-xlarge" placeholder="搜索站内信标题或内容" value="<?=isset($q)?html_escape($q):''?>" onkeydown="if(event.keyCode===13){msg_search();}" />
			<button class="btn" onclick="msg_search()">搜索</button>
			<?php if (!empty($q)): ?><button class="btn" onclick="load_page('community/messages')">清除</button><?php endif; ?>
		</div>
		<?php if (!empty($q)): ?><span class="muted" style="margin-left:8px">关键词：<?=html_escape($q)?></span><?php endif; ?>
		<span style="margin-left:10px">
		<input id="msg_since" class="input-small" type="date" value="<?=html_escape(isset($since)?$since:'')?>" />
		<input id="msg_until" class="input-small" type="date" value="<?=html_escape(isset($until)?$until:'')?>" />
		<button class="btn btn-mini" onclick="msg_time_go()">按时间筛选</button>
		<a class="btn btn-mini" id="msg_unread_btn" href="#community/messages?unread=1" onclick="return load_page('community/messages?unread=1')">只看未读 <span class="badge badge-important"><?=isset($unread_cnt)?(int)$unread_cnt:0?></span></a>
		<a class="btn btn-mini" id="msg_star_btn" href="#community/messages?star=1" onclick="return load_page('community/messages?star=1')">只看星标 <span class="badge"><?=isset($star_cnt)?(int)$star_cnt:0?></span></a>
		<a class="btn btn-mini" href="javascript:;" onclick="$('#oj_trash_box').toggle()">回收站（<?=isset($trash)?count($trash):0?>）</a>
		</span>
		<span style="margin-left:10px">
		<a class="btn btn-mini <?=empty($mention)?'active':''?>" href="#community/messages" onclick="return load_page('community/messages')">全部</a>
		<a class="btn btn-mini <?=!empty($mention)?'active':''?>" href="#community/messages?mention=1" onclick="return load_page('community/messages?mention=1')">只看 @提醒</a>
		</span>
	</div>

	<div class="well">
		<h5>写站内信</h5>
		<div class="form-inline" style="margin-bottom:6px">
			<input id="msg_to" class="input-medium" placeholder="收件人用户名" />
			<input id="msg_title" class="input-xlarge" placeholder="标题" />
		</div>
		<textarea id="msg_content" class="input-block-level" rows="4" placeholder="内容"></textarea>
		<div id="oj_quick" style="margin:6px 0">
			<span class="muted" style="font-size:12px">快捷回复：</span>
			<?php foreach (array('收到，我看一下～', '谢谢！已解决。', '方便详细说说吗？', '好的，稍后回复你。') as $__tpl): ?>
			<a class="btn btn-mini" href="javascript:;" onclick="oj_tpl(this)"><?=html_escape($__tpl)?></a>
			<?php endforeach; ?>
		</div>
		<button class="btn btn-primary" onclick="message_send()">发送</button>
		<span id="msg_msg" class="muted" style="margin-left:8px"></span>
		<?php if (!empty($with)): ?><script>$(function(){ var __wt=<?=json_encode((string)$with_name, JSON_HEX_TAG|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_APOS)?>; if(__wt) $('#msg_to').val(__wt); });</script><?php endif; ?>
	</div>

	<?php if (!empty($with)): ?>
	<div class="alert alert-info" style="margin-bottom:8px">正在查看与 <strong><?=html_escape($with_name)?></strong> 的往来站内信
		<a class="btn btn-mini" style="margin-left:8px" href="#community/messages" onclick="return load_page('community/messages')">返回全部</a></div>
	<?php endif; ?>

	<?php if (empty($with) && !empty($convos)): ?>
	<div class="well" style="padding:10px 14px">
		<h5 style="margin:0 0 8px">按联系人 <span class="muted" style="font-size:12px">（最近 20 个往来对象）</span></h5>
		<table class="table table-condensed" style="margin:0">
			<thead><tr><th>联系人</th><th>最近一封</th><th>时间</th><th style="width:70px">未读</th><th style="width:90px">操作</th></tr></thead>
			<tbody>
			<?php foreach ($convos as $c): ?>
			<tr>
				<td><span class="oj-online-dot" style="display:inline-block;width:8px;height:8px;border-radius:50%;background:<?=!empty($c->online)?'#2f9f6f':'#bbb'?>;margin-right:5px" title="<?=!empty($c->online)?'近 10 分钟内活跃':'离线'?>"></span><a href="#community/profile/<?=$c->other?>" onclick="return load_page('community/profile/<?=$c->other?>')"><?=html_escape($c->name)?></a><?php if(!empty($c->lv)): ?><span class="label" style="background:<?=$c->lvColor?>;font-size:10px;margin-left:3px">Lv.<?=$c->lv?></span><?php endif; ?></td>
				<td class="muted"><?=$c->outgoing ? '<span class="label">我发出</span> ' : ''?><?=html_escape($c->lastTitle)?></td>
				<td class="muted"><?=html_escape($c->lastTime)?></td>
				<td><?=(int)$c->unread > 0 ? '<span class="badge badge-important">'.(int)$c->unread.'</span>' : '<span class="muted">—</span>'?></td>
				<td>
				<a class="btn btn-mini" href="#community/messages?with=<?=$c->other?>" onclick="return load_page('community/messages?with=<?=$c->other?>')">查看</a>
				<a class="btn btn-mini" id="msg_compose" href="javascript:;" onclick="$('#msg_to').val('<?=html_escape(addslashes($c->name))?>'); $('#msg_to')[0].scrollIntoView({block:'center'});">写信</a>
			</td>
			</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php endif; ?>

	<?php $__un2 = 0; foreach ($inbox as $__m2) if (!(int)$__m2->isRead) $__un2++; /* oj_msg_title */ ?>
	<script>document.title = <?=json_encode(($__un2 > 0 ? '(' . $__un2 . ') ' : '') . '站内信 · 土豆思维在线评测平台')?>;</script>
	<div id="oj_trash_box" style="display:none" class="well" style="padding:10px 14px"><?php /* oj_trash_box */ ?>
		<h5 style="margin:0 0 8px">回收站 <span class="muted" style="font-size:12px">（删除的信在这里，可恢复）</span></h5>
		<button class="btn btn-mini btn-danger" style="margin-left:8px" onclick="msg_trash_empty()">清空回收站</button>
		<?php if (empty($trash)): ?><p class="muted" style="margin:0">回收站是空的。</p><?php else: ?>
		<table class="table table-condensed" style="margin:0;font-size:12px">
			<thead><tr><th>来自</th><th>标题</th><th>时间</th><th style="width:70px">操作</th></tr></thead>
			<tbody>
			<?php foreach ($trash as $__tm): ?>
			<tr><td><?=html_escape($__tm->from_user)?></td><td><?=html_escape($__tm->title)?></td><td class="muted"><?=html_escape($__tm->sendTime)?></td>
				<td><a class="btn btn-mini" href="javascript:;" onclick="msg_restore(<?=$__tm->idMail?>)">恢复</a></td></tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</div>
	<h5>收件箱（<?=count($inbox)?>）
		<button class="btn btn-mini btn-danger" onclick="msg_del_many()">删除选中</button>
		<button class="btn btn-mini" onclick="msg_read_many()">选中标为已读</button>
		<button class="btn btn-mini" onclick="msg_read_all()">全部标为已读</button>
		<span id="msg_many_msg" class="muted" style="font-size:12px;margin-left:6px"></span>
	</h5>
	<table class="table table-condensed table-striped">
		<thead><tr><th style="width:26px"><input type="checkbox" id="msg_all" onchange="msg_check_all(this)" /></th><th>来自</th><th>标题</th><th>时间</th><th style="width:110px">操作</th></tr></thead>
		<tbody>
		<?php if (empty($inbox)): ?><tr><td colspan="5" class="muted">暂无站内信</td></tr><?php endif; ?>
		<?php foreach ($inbox as $m): ?>
		<tr>
			<td><input type="checkbox" class="msg_chk" value="<?=$m->idMail?>" /></td>
			<td><?=html_escape($m->from_user)?></td>
			<td><a href="javascript:void(0)" onclick="msg_open(<?=$m->idMail?>, this)"><?=html_escape($m->title)?><?=((int)$m->isRead ? '' : ' <span class="label label-important">未读</span>')?></a></td>
			<td class="muted"><?=html_escape($m->sendTime)?></td>
			<td>
				<a class="btn btn-mini" href="javascript:void(0)" onclick="msg_reply('<?=html_escape(addslashes($m->from_user))?>','<?=html_escape(addslashes($m->title))?>')">回复</a>
				<a class="btn btn-mini" href="javascript:void(0)" onclick="msg_mark_unread(<?=$m->idMail?>)">标为未读</a>
				<a class="btn btn-mini" id="msg_star_<?=$m->idMail?>" href="javascript:;" onclick="msg_star(<?=$m->idMail?>)"><?=!empty($m->starred)?'★ 已星标':'☆ 星标'?></a>
				<a class="btn btn-mini" id="msg_from_btn" href="#community/messages?from=<?=$m->from_uid?>" onclick="return load_page('community/messages?from=<?=$m->from_uid?>')">只看此人</a>
				<a class="btn btn-mini btn-danger" href="javascript:void(0)" onclick="msg_del(<?=$m->idMail?>)">删除</a>
			</td>
		</tr>
		<tr style="display:none"><td colspan="5" style="white-space:pre-wrap; background:#fff"><?=html_escape($m->content)?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>

	<h5>已发送（<?=count($sent)?>）</h5>
	<table class="table table-condensed">
		<thead><tr><th>收件人</th><th>标题</th><th>时间</th></tr></thead>
		<tbody>
		<?php if (empty($sent)): ?><tr><td colspan="3" class="muted">暂无记录</td></tr><?php endif; ?>
		<?php foreach ($sent as $m): ?>
		<tr><td><?=html_escape($m->to_user)?></td><td><?=html_escape($m->title)?></td><td class="muted"><?=html_escape($m->sendTime)?></td></tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div></div>

<script>
function msg_reply(to, title){
	$('#msg_to').val(to);
	$('#msg_title').val(title.indexOf('Re:') === 0 ? title : ('Re: ' + title));
	$('#msg_content').focus();
}

function msg_trash_empty(){
	if (!confirm('确定永久删除回收站里的全部站内信？此操作不可恢复。')) return;
	$.post('index.php/community/mail_trash_empty', {}, function(){ load_page('community/messages'); });
}

function msg_restore(id){
	$.post('index.php/community/mail_restore/' + id, {}, function(){ load_page('community/messages'); });
}

function msg_star(id){
	$.post('index.php/community/mail_star/' + id, {}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (r.ok) $('#msg_star_' + id).text(r.starred == 1 ? '★ 已星标' : '☆ 星标');
	});
}

function msg_open(id, el){
	var tr = $(el).closest('tr').next();
	tr.toggle();
	if (tr.is(':visible') && $(el).find('.label-important').length){
		$.post('index.php/community/mail_read/' + id, {}, function(){
			$(el).find('.label-important').remove();
			$('#oj_nav_unread').text('');
		});
	}
}

function msg_read_many(){
	var ids = [];
	$('.msg_chk:checked').each(function(){ ids.push($(this).val()); });
	if (!ids.length){ alert('先勾选要标记的站内信'); return; }
	var n = 0;
	var step = function(){
		if (n >= ids.length){ $('#msg_many_msg').text('已标记 ' + ids.length + ' 封'); load_page('community/messages'); return; }
		$.post('index.php/community/mail_read/' + ids[n], {}, function(){ n++; step(); });
	};
	step();
}

function msg_read_all(){
	$.post('index.php/community/mail_readall', {}, function(){
		load_page('community/messages');
	});
}

function msg_del(id){
	if (!confirm('确定删除这条站内信？')) return;
	$.post('index.php/community/message_delete/' + id, {}, function(r){
		if (r.indexOf('alert-error') >= 0) { alert($(r).text()); return; }
		load_page('community/messages');
	});
}

function oj_tpl(el){
	var t = $(el).text();
	var $c = $('#msg_content');
	$c.val($c.val() ? ($c.val() + '\n' + t) : t).focus();
}

function message_send(){
	var to = $('#msg_to').val().trim(), t = $('#msg_title').val().trim(), c = $('#msg_content').val().trim();
	if (!to || !t || !c) { $('#msg_msg').text('收件人、标题、内容都要填'); return; }
	$('#msg_msg').text('发送中…');
	$.post('index.php/community/send_message', {to: to, title: t, content: c}, function(r){
		if (r.indexOf('alert-error') >= 0) { $('#msg_msg').text('发送失败：' + $(r).text()); return; }
		load_page('community/messages');
	});
}

function msg_apply_filter(){
	var kw = ($('#msg_filter').val() || '').toLowerCase();
	var onlyUnread = $('#msg_unread').is(':checked');
	var shown = 0;
	$('.msg-row').each(function(){
		var $r = $(this);
		var text = ($r.attr('data-text') || '').toLowerCase();
		var okText = kw === '' || text.indexOf(kw) >= 0;
		var okRead = !onlyUnread || $r.attr('data-read') === '0';
		var show = okText && okRead;
		$r.toggle(show);
		$r.next('.msg-detail').toggle(false);
		if (show) shown++;
	});
	$('#msg_filter_count').text('显示 ' + shown + ' / ' + $('.msg-row').length + ' 条');
	$('#msg_filter_count').show();
}
$().ready(function(){ msg_apply_filter(); });
</script>