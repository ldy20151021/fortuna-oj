<div class="row-fluid"><div class="span12">
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">聊天室 <span class="muted" style="font-size:12px">实时刷新 · 每 3 秒拉取新消息 · 近 10 分钟 <?=$online?> 人发言 · 累计 <?=$total_msgs?> 条</span></h4>
	</div>

	<div style="margin-bottom:6px">
		<button class="btn btn-mini" id="chat_earlier" onclick="chat_load_earlier()">↑ 加载更早的 50 条</button>
		<span class="muted" style="font-size:12px;margin-left:8px" id="chat_earlier_msg"></span>
	</div>
	<input id="chat_search" class="input-medium" placeholder="搜索消息（昵称 / 内容）…" oninput="chat_filter()" style="margin-bottom:6px" />
	<div style="position:relative">
	<div id="chat_box" style="height:420px; overflow-y:auto; border:1px solid #ddd; border-radius:4px; padding:10px; background:#fbfbfb">
	<div id="chat_empty" class="muted" style="text-align:center;padding:30px 0">还没有消息，来说第一句吧…</div>
	</div>
	<button class="btn btn-mini" id="oj_chat_bottom" style="position:absolute;right:10px;bottom:10px;display:none" onclick="document.getElementById('chat_box').scrollTop=document.getElementById('chat_box').scrollHeight">↓ 回到底部</button>
	</div>
	<?php if (!empty($online_users)): ?>
	<div style="margin-top:8px;font-size:12px">
		<span class="muted">最近 10 分钟发言：</span>
		<?php foreach ($online_users as $ou): ?>
			<a class="label" style="margin:2px 4px 2px 0" href="#community/profile/<?=$ou->uid?>" onclick="return load_page('community/profile/<?=$ou->uid?>')" title="最后发言 <?=html_escape($ou->lastTime)?>"><?=html_escape($ou->name)?></a><?php $__lv=oj_level((int)(isset($ou->solvedCount)?$ou->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin:0 2px 0 0">Lv.<?=$__lv['lv']?></span><span class="muted oj-online-time" style="font-size:10px"> <?=substr((string)$ou->lastTime, 11, 5)?></span>
		<?php endforeach; ?>
	</div>
	<?php endif; ?>

	<div style="margin-top:10px" class="form-inline">
		<input id="chat_input" class="input-xxlarge" maxlength="300" placeholder="说点什么…（Enter 发送）" />
		<button class="btn btn-primary" onclick="chat_send()">发送</button>
		<span style="margin-left:8px;position:relative">
			<button class="btn btn-mini" id="oj_emoji_btn" onclick="$('#oj_emoji_pan').toggle()">表情</button>
			<span id="oj_emoji_pan" style="display:none;margin-top:4px;position:absolute;z-index:20;background:#fff;border:1px solid #ccc;border-radius:6px;padding:6px;max-width:280px;box-shadow:0 2px 8px rgba(0,0,0,.15)"></span>
			<span class="muted" style="font-size:12px;margin-left:6px" id="chat_cnt">0 / 300</span>
		</span>
<script>
(function(){
	var em=['😀','😂','🥰','😉','🤔','😅','😢','😡','👍','👎','👏','🙏','🎉','🔥','✨','💪','❓','💡','⚠️','✅','❤️','🐛','🚀','🍀'];
	$('#oj_emoji_pan').html(em.map(function(e){return '<a href="javascript:;" style="display:inline-block;margin:2px;font-size:18px" onclick="chat_ins(\''+e+'\')">'+e+'</a>';}).join(''));
})();
</script>
		<span id="chat_msg" class="muted" style="margin-left:8px"></span>
	</div>
	<p class="muted" style="margin-top:8px">当前用户：<?=html_escape($me)?></p>
</div></div>

<script>
var chatLast = <?=$last?>;
var chatLastDate = '';

function oj_chat_date(d){ return (d || '').substring(0, 10); }
function oj_chat_divider(date){
	if (!date || date === chatLastDate) return '';
	chatLastDate = date;
	return '<div class="muted" style="text-align:center;margin:10px 0 6px;font-size:11px;color:#888">— ' + date + ' —</div>';
}

function oj_chat_toggle_bottom(){
	var box = $('#chat_box')[0];
	$('#oj_chat_bottom').toggle(box.scrollTop + box.clientHeight < box.scrollHeight - 80);
}
function chat_filter(){
	var q = (document.getElementById('chat_search').value || '').trim().toLowerCase();
	$('#chat_box > div').each(function(){
		var txt = $(this).text().toLowerCase();
		$(this).toggle(!q || txt.indexOf(q) >= 0);
	});
}

function chat_esc(s){
	return $('<div/>').text(s).html();
}

function lvBadge(r){
	return (r.lv) ? ' <span class="label" style="background:' + r.lvColor + ';font-size:10px;margin-left:4px">Lv.' + r.lv + ' ' + chat_esc(r.lvName) + '</span>' : '';
}

function chat_append(rows){
	if (!rows || !rows.length) return;
	$('#chat_empty').hide();
	var box = $('#chat_box')[0];
	var atBottom = box.scrollTop + box.clientHeight >= box.scrollHeight - 30;
	for (var i = 0; i < rows.length; i++){
		var r = rows[i];
		chatLast = Math.max(chatLast, r.idChat);
		var div = oj_chat_divider(oj_chat_date(r.postTime));
		var html = div + '<div data-cid="' + (r.idChat || 0) + '" style="margin-bottom:8px"><span class="label">' + chat_esc(r.name || '匿名') +
			'</span>' + lvBadge(r) + ' <span class="muted" style="font-size:11px">' + (r.postTime || '') + '</span>' +
			'<div style="white-space:pre-wrap">' + chat_esc(r.content) + '</div></div>';
		$('#chat_box').append(html);
	}
	if (atBottom) box.scrollTop = box.scrollHeight; oj_chat_toggle_bottom();
}

function chat_load_earlier(){
	var box = document.getElementById('chat_box');
	var first = box.querySelector('[data-cid]');
	var before = first ? parseInt(first.getAttribute('data-cid'), 10) : 0;
	if (!before){ $('#chat_earlier_msg').text('已经到最早了'); return; }
	$.getJSON('index.php/community/chat_history/' + before, function(rows){
		if (!rows || !rows.length){ $('#chat_earlier_msg').text('已经到最早了'); return; }
		var html = '';
		rows.forEach(function(r){
			html += '<div data-cid="' + r.idChat + '" style="margin-bottom:8px"><span class="label">' + chat_esc(r.name || '匿名') +
				'</span>' + lvBadge(r) + ' <span class="muted" style="font-size:11px">' + (r.postTime || '') + '</span>' +
				'<div style="white-space:pre-wrap">' + chat_esc(r.content) + '</div></div>';
		});
		box.insertAdjacentHTML('afterbegin', html);
		$('#chat_earlier_msg').text('已加载 ' + rows.length + ' 条');
	});
}

function chat_poll(){
	$.getJSON('index.php/community/chat_fetch/' + chatLast, function(rows){ chat_append(rows); });
}

function chat_send(){
	var c = $('#chat_input').val().trim();
	if (!c) return;
	$('#chat_input').val('');
	$.post('index.php/community/chat_send', {content: c}, function(){
		chat_poll();
	});
}

function chat_ins(e){
	var $i = $('#chat_input');
	$i.val($i.val() + e).trigger('input').focus();
}
$('#chat_input').on('input', function(){ $('#chat_cnt').text(this.value.length + ' / 300'); });
$('#chat_input').keydown(function(e){ if (e.keyCode === 13){ e.preventDefault(); chat_send(); } });
chat_poll();
setInterval(chat_poll, 3000);
</script>
