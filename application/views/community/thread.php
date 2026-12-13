<?php
function oj_rel_time($dt){
	$ts = strtotime((string)$dt);
	if (!$ts) return html_escape($dt);
	$d = time() - $ts;
	if ($d < 60) return '刚刚';
	if ($d < 3600) return floor($d / 60) . ' 分钟前';
	if ($d < 86400) return floor($d / 3600) . ' 小时前';
	if ($d < 172800) return '昨天';
	return date('Y-m-d', $ts);
}
?>
<div class="row-fluid"><div class="span12">
	<div class="well">
		<h4 style="margin:0"><?php if (!empty($topic_tags)): $__tpPal = array('label-success','label-info','label-warning','label-important','label-inverse'); foreach ($topic_tags as $__tp): $__tpc = $__tpPal[abs(crc32($__tp->tag)) % count($__tpPal)]; ?><span class="label <?=$__tpc?>" style="margin-right:6px"><?=html_escape($__tp->tag)?></span><?php endforeach; endif; ?><?php if (!empty($topic->isPinned)): ?><span class="label label-important">置顶</span> <?php endif; ?><?=html_escape($topic->title)?>
			<?php if (!empty($is_admin)): ?><button class="btn btn-mini" id="pin_btn" onclick="oj_pin(<?=$topic->idPost?>)"><?=!empty($topic->isPinned) ? '取消置顶' : '置顶'?></button><?php endif; ?>
		</h4>
		<p class="muted" style="margin:6px 0 10px">
			<a href="#community/profile/<?=$topic->uid?>" onclick="return load_page('community/profile/<?=$topic->uid?>')"><?=html_escape(isset($topic->name) ? $topic->name : '——')?></a><span class="label label-warning oj-op-badge" style="font-size:10px;margin-left:4px">楼主</span><?php $__lv=oj_level((int)(isset($topic->solvedCount)?$topic->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:4px">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span> · <?=oj_rel_time($topic->postTime)?> · 浏览 <?=(int)(isset($topic->views)?$topic->views:0)?><?php if (!empty($topic->lastEditTime)): ?> · <span class="muted">最后编辑 <?=html_escape($topic->lastEditTime)?></span><?php endif; ?>
			<?php if (!empty($topic->pid)): ?> · <a class="label label-info" href="#main/show/<?=$topic->pid?>" onclick="return load_page('main/show/<?=$topic->pid?>')">题 <?=$topic->pid?></a><?php endif; ?>
		</p>
		<?php if (!empty($problem)): ?>
		<div style="background:#f5f9fd;border:1px solid #e0ecf7;border-radius:4px;padding:8px 12px;margin:0 0 10px">
			<i class="icon-book"></i> 关联题目：
			<a href="#main/show/<?=$problem->pid?>" onclick="return load_page('main/show/<?=$problem->pid?>')"><b><?=html_escape($problem->title)?></b></a>
			<span class="muted">（通过率 <?=$problem->rate?>% · <?=$problem->solvedCount?>/<?=$problem->submitCount?>）</span>
			<a class="btn btn-mini btn-primary" style="margin-left:6px" href="#main/submit/<?=$problem->pid?>" onclick="return load_page('main/submit/<?=$problem->pid?>')">去做这题</a>
		</div>
		<?php endif; ?>
		<div id="post_view_<?=$topic->idPost?>" style="white-space:pre-wrap"><?=isset($topic->contentHtml) ? $topic->contentHtml : html_escape($topic->content)?></div>
		<?php if (!empty($edits[$topic->idPost]) && count($edits[$topic->idPost]) > 0): ?>
			<p style="margin:6px 0 0"><a href="javascript:;" class="muted" style="font-size:12px" onclick="$('#oj_hist_$topic->idPost').toggle()">编辑历史（<?=count($edits[$topic->idPost])?>）</a></p>
			<div id="oj_hist_$topic->idPost" style="display:none;margin:6px 0 0;background:#f7f7f7;border-left:3px solid #ddd;padding:6px 10px">
				<?php foreach ($edits[$topic->idPost] as $__e): ?>
				<div style="margin-bottom:6px">
					<p class="muted" style="margin:0;font-size:12px"><?=html_escape($__e->editTime)?> · <?=html_escape(isset($__e->name) ? $__e->name : '——')?><?php if (!empty($__e->oldTitle)): ?> · 原标题：<?=html_escape($__e->oldTitle)?><?php endif; ?></p>
					<div style="white-space:pre-wrap;font-size:12px"><?=html_escape(mb_substr((string)$__e->oldContent, 0, 200))?><?=mb_strlen((string)$__e->oldContent) > 200 ? '…' : ''?></div>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
		<div id="post_edit_<?=$topic->idPost?>" style="display:none;margin:8px 0">
			<input id="post_title_<?=$topic->idPost?>" class="input-block-level" value="<?=html_escape($topic->title)?>" />
			<textarea id="post_text_<?=$topic->idPost?>" class="input-block-level" rows="5"><?=html_escape($topic->content)?></textarea>
			<button class="btn btn-mini btn-primary" onclick="oj_save_post(<?=$topic->idPost?>, 1)">保存</button>
			<button class="btn btn-mini" onclick="oj_cancel_edit(<?=$topic->idPost?>)">取消</button>
		</div>
		<p style="margin:10px 0 0">
		<?php if ($logged_in && ((int)$topic->uid === (int)$this->session->userdata('uid') || !empty($is_admin))): ?>
			<button class="btn btn-mini" onclick="oj_edit_post(<?=$topic->idPost?>, 1)">编辑</button>
			<button class="btn btn-mini btn-danger" onclick="oj_del_post(<?=$topic->idPost?>, 1)">删除</button>
		<?php endif; ?>
		<?php if ($logged_in): ?>
			<button class="btn btn-mini" onclick="oj_quote(<?=$topic->idPost?>, 1)">引用</button>
		<?php endif; ?>
			<button class="btn btn-mini <?=!empty($liked_topic) ? 'btn-success' : ''?>" id="like_btn_<?=$topic->idPost?>" onclick="oj_like(<?=$topic->idPost?>)">
				<i class="icon-thumbs-up"></i> 赞 <span id="like_cnt_<?=$topic->idPost?>"><?=(int)$topic->likes?></span>
			</button>
			<button class="btn btn-mini <?=!empty($fav_topic) ? 'btn-inverse' : ''?>" id="fav_btn_<?=$topic->idPost?>" onclick="oj_fav(<?=$topic->idPost?>)">
				<i class="icon-star"></i> <span id="fav_txt_<?=$topic->idPost?>"><?=!empty($fav_topic) ? '已收藏' : '收藏'?></span> <span id="fav_cnt_<?=$topic->idPost?>"><?=(int)$topic->favCount?></span>
			</button>
			<?php if ($logged_in && ((int)$topic->uid === (int)$this->session->userdata('uid') || !empty($is_admin))): ?>
			<button class="btn btn-mini <?=!empty($topic->isSolved) ? 'btn-success' : ''?>" id="solve_btn_<?=$topic->idPost?>" onclick="oj_solve(<?=$topic->idPost?>)">
				<i class="icon-ok"></i> <span id="solve_txt_<?=$topic->idPost?>"><?=!empty($topic->isSolved) ? '已解决' : '标记已解决'?></span>
			</button>
			<?php endif; ?>
			<?php if ($logged_in): ?>
			<?php if ($logged_in && ((int)$topic->uid === (int)$this->session->userdata('uid') || !empty($is_admin))): ?>
			<button class="btn btn-mini <?=!empty($topic->isClosed) ? 'btn-danger' : ''?>" id="close_btn_<?=$topic->idPost?>" onclick="oj_close(<?=$topic->idPost?>)">
				<span id="close_txt_<?=$topic->idPost?>"><?=!empty($topic->isClosed) ? '已关闭回复' : '关闭回复'?></span>
			</button>
			<?php endif; ?>
			<?php if (!empty($is_admin)): ?>
			<span class="input-append" style="margin-left:4px">
				<input id="move_pid" class="input-mini" placeholder="题号" value="<?=!empty($topic->pid) ? (int)$topic->pid : ''?>" />
				<button class="btn btn-mini" onclick="oj_move(<?=$topic->idPost?>)">关联题目</button>
			</span>
			<?php endif; ?>
			<?php if (!empty($is_admin)): ?>
			<button class="btn btn-mini <?=!empty($topic->isElite) ? 'btn-warning' : ''?>" id="elite_btn_<?=$topic->idPost?>" onclick="oj_elite(<?=$topic->idPost?>)">
				★ <span id="elite_txt_<?=$topic->idPost?>"><?=!empty($topic->isElite) ? '已加精' : '加精'?></span>
			</button>
			<?php endif; ?>
			<button class="btn btn-mini <?=!empty($subscribed) ? 'btn-info' : ''?>" id="sub_btn_<?=$topic->idPost?>" onclick="oj_sub(<?=$topic->idPost?>)">
				<i class="icon-envelope"></i> <span id="sub_txt_<?=$topic->idPost?>"><?=!empty($subscribed) ? '已订阅' : '订阅本帖'?></span>
			</button>
			<?php endif; ?>
		</p>
	</div>

	<h5>回复（<?=count($replies)?>）</h5>
	<button class="btn btn-mini" id="oj_oponly_btn" style="margin-bottom:8px" onclick="oj_op_only(this)">只看楼主</button>
	<?php if (empty($replies)): ?>
		<p class="muted">还没有回复。</p>
	<?php else: $__floor = 0; foreach ($replies as $r): $__floor++; ?>
		<div class="well" id="floor_<?=$r->idPost?>" data-uid="<?=$r->uid?>" style="padding:10px 14px; margin-bottom:8px">
			<p class="muted" style="margin:0 0 6px"><a href="javascript:;" class="label" title="复制本楼层链接" onclick="oj_floor(<?=$r->idPost?>)">#<?=$__floor + 1?></a><?php /* oj_badge */ ?><?php if ((int)$r->uid === (int)$topic->uid): ?> <span class="label label-success">楼主</span><?php endif; ?><?php if ((int)$r->uid === 1): ?> <span class="label label-info">管理员</span><?php endif; ?> <a href="#community/profile/<?=$r->uid?>" onclick="return load_page('community/profile/<?=$r->uid?>')"><?=html_escape(isset($r->name) ? $r->name : '——')?></a><?php $__lv=oj_level((int)(isset($r->solvedCount)?$r->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:4px">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span> · <?=oj_rel_time($r->postTime)?><?php if (!empty($r->lastEditTime)): ?> · <span class="muted">最后编辑 <?=html_escape($r->lastEditTime)?></span><?php endif; ?></p>
			<button class="btn btn-mini oj-floor-like" id="like_btn_<?=$r->idPost?>" style="margin:0 0 6px" onclick="oj_like(<?=$r->idPost?>)"><i class="icon-thumbs-up"></i> 赞 <span id="like_cnt_<?=$r->idPost?>"><?=(int)$r->likes?></span></button>
		<div id="post_view_<?=$r->idPost?>" style="white-space:pre-wrap"><?=isset($r->contentHtml) ? $r->contentHtml : html_escape($r->content)?></div>
			<?php if (!empty($edits[$r->idPost]) && count($edits[$r->idPost]) > 0): ?>
			<p style="margin:6px 0 0"><a href="javascript:;" class="muted" style="font-size:12px" onclick="$('#oj_hist_$r->idPost').toggle()">编辑历史（<?=count($edits[$r->idPost])?>）</a></p>
			<div id="oj_hist_$r->idPost" style="display:none;margin:6px 0 0;background:#f7f7f7;border-left:3px solid #ddd;padding:6px 10px">
				<?php foreach ($edits[$r->idPost] as $__e): ?>
				<div style="margin-bottom:6px">
					<p class="muted" style="margin:0;font-size:12px"><?=html_escape($__e->editTime)?> · <?=html_escape(isset($__e->name) ? $__e->name : '——')?><?php if (!empty($__e->oldTitle)): ?> · 原标题：<?=html_escape($__e->oldTitle)?><?php endif; ?></p>
					<div style="white-space:pre-wrap;font-size:12px"><?=html_escape(mb_substr((string)$__e->oldContent, 0, 200))?><?=mb_strlen((string)$__e->oldContent) > 200 ? '…' : ''?></div>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<div id="post_edit_<?=$r->idPost?>" style="display:none;margin:8px 0">
				<textarea id="post_text_<?=$r->idPost?>" class="input-block-level" rows="3"><?=html_escape($r->content)?></textarea>
				<button class="btn btn-mini btn-primary" onclick="oj_save_post(<?=$r->idPost?>, 0)">保存</button>
				<button class="btn btn-mini" onclick="oj_cancel_edit(<?=$r->idPost?>)">取消</button>
			</div>
			<?php if ($logged_in && ((int)$r->uid === (int)$this->session->userdata('uid') || !empty($is_admin))): ?>
			<p style="margin:6px 0 0">
				<button class="btn btn-mini" onclick="oj_edit_post(<?=$r->idPost?>, 0)">编辑</button>
				<button class="btn btn-mini btn-danger" onclick="oj_del_post(<?=$r->idPost?>, 0)">删除</button>
			</p>
			<?php endif; ?>
			<?php if ($logged_in): ?>
			<p style="margin:4px 0 0"><button class="btn btn-mini" onclick="oj_quote(<?=$r->idPost?>, 0)">引用回复</button></p>
			<?php endif; ?>
		</div>
	<?php endforeach; endif; ?>

	<?php if ($logged_in): ?>
	<div class="well">
		<div style="position:relative">
		<textarea id="rp_content" class="input-block-level" rows="3" placeholder="写下你的回复…（输入 @ 可提及本帖成员）"></textarea>
		<div id="oj_mention" style="display:none;background:#fff;border:1px solid #ccc;border-radius:4px;position:absolute;left:0;right:0;z-index:10;box-shadow:0 2px 6px rgba(0,0,0,.15)"></div>
		</div>
		<button class="btn btn-primary" onclick="community_reply(<?=$topic->idPost?>)">回复</button>
		<span id="rp_msg" class="muted" style="margin-left:8px"></span>
	</div>
	<?php endif; ?>

	<?php if (!empty($author_topics)): ?>
	<div class="well" style="padding:10px 14px">
		<h5 style="margin:0 0 6px">TA 的更多帖子</h5>
		<ul class="unstyled" style="margin:0;font-size:13px">
		<?php foreach ($author_topics as $at): ?>
			<li><a href="#community/thread/<?=$at->idPost?>" onclick="return load_page('community/thread/<?=$at->idPost?>')"><?=html_escape($at->title)?></a> <span class="muted" style="font-size:12px"><?=html_escape($at->postTime)?></span></li>
		<?php endforeach; ?>
		</ul>
	</div>
	<?php endif; ?>

	<p><a href="#community/forum" onclick="return load_page('community/forum')">&larr; 返回讨论区</a></p>
</div></div>

<script>
function oj_autolink(){
	$('[id^=post_view_]').each(function(){
		if ($(this).data('al')) return;
		var html = $(this).html();
		html = html.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
		$(this).html(html).data('al', 1);
	});
}
$(document).ready(oj_autolink);
oj_autolink();
</script>
<script>
var oj_people = Array.from(new Set($('a[href^="#community/profile/"]').map(function(){ return $(this).text().trim(); }).get().filter(Boolean)));
$('#rp_content').on('input', function(){
	var v = this.value; var m = v.match(/@([^\s@]*)$/); var box = $('#oj_mention');
	if (!m) { box.hide(); return; }
	var q = m[1].toLowerCase();
	var hits = oj_people.filter(function(n){ return n.toLowerCase().indexOf(q) >= 0; }).slice(0, 8);
	if (!hits.length) { box.hide(); return; }
	box.html(hits.map(function(n){ return '<div style="padding:4px 8px;cursor:pointer" onmouseover="this.style.backgroundColor=\'#f0f6ff\'" onmouseout="this.style.backgroundColor=\'#fff\'" onclick="oj_pick_mention(this)" data-name="'+n+'">@'+n+'</div>'; }).join('')).show();
});
function oj_pick_mention(el){
	var name = $(el).data('name'); var ta = $('#rp_content');
	ta.val(ta.val().replace(/@[^\s@]*$/, '@' + name + ' '));
	$('#oj_mention').hide(); ta.focus();
}
</script>
<script>
(function(){
	var ta = $('#rp_content'); if (!ta.length) return;
	var key = 'oj_draft_reply_' + <?= (int)$topic->idPost ?>;
	var saved = localStorage.getItem(key); if (saved) ta.val(saved);
	ta.on('input', function(){ localStorage.setItem(key, ta.val()); });
})();
function community_reply(id){
	var c = $('#rp_content').val().trim();
	if (!c) { $('#rp_msg').text('回复内容不能为空'); return; }
	$('#rp_msg').text('提交中…');
	$.post('index.php/community/reply/' + id, {content: c}, function(r){
		$('#rp_msg').text('');
		localStorage.removeItem('oj_draft_reply_' + id);
		load_page('community/thread/' + id);
	});
}
</script>

<script>
function oj_close(id){
	$.post('index.php/community/board_close/' + id, {}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert(r.msg || '操作失败'); return; }
		$('#close_btn_' + id).toggleClass('btn-danger', r.closed == 1);
		$('#close_txt_' + id).text(r.closed == 1 ? '已关闭回复' : '关闭回复');
		if (r.closed == 1) $('#reply_form_box').hide(); else $('#reply_form_box').show();
	});
}

function oj_move(id){
	var pid = parseInt($('#move_pid').val(), 10) || 0;
	$.post('index.php/community/board_move/' + id, {pid: pid}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert(r.msg || '操作失败'); return; }
		alert(r.pid > 0 ? ('已关联到题 ' + r.pid + '：' + r.title) : '已取消关联');
		load_page('community/thread/' + id);
	});
}

function oj_elite(id){
	$.post('index.php/community/board_elite/' + id, {}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert(r.msg || '操作失败'); return; }
		$('#elite_btn_' + id).toggleClass('btn-warning', r.elite == 1);
		$('#elite_txt_' + id).text(r.elite == 1 ? '已加精' : '加精');
	});
}

function oj_sub(id){
	$.post('index.php/community/board_sub/' + id, {}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert('请先登录'); return; }
		$('#sub_btn_' + id).toggleClass('btn-info', r.sub == 1);
		$('#sub_txt_' + id).text(r.sub == 1 ? '已订阅' : '订阅本帖');
	});
}

function oj_floor(id){
	var url = location.protocol + '//' + location.host + '/#community/thread/<?=$topic->idPost?>/floor' + id;
	var done = function(){
		$('#floor_' + id).css('background-color', '#fff8d6');
		setTimeout(function(){ $('#floor_' + id).css('background-color', ''); }, 1400);
	};
	try { $('#floor_' + id)[0].scrollIntoView({block: 'center'}); } catch(e) {}
	if (navigator.clipboard && navigator.clipboard.writeText){
		navigator.clipboard.writeText(url).then(done, done);
	} else {
		var t = document.createElement('textarea');
		t.value = url; document.body.appendChild(t); t.select();
		try { document.execCommand('copy'); } catch(e) {}
		document.body.removeChild(t); done();
	}
}

function oj_solve(id){
	$.post('index.php/community/board_solve/' + id, {}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert(r.msg || '操作失败'); return; }
		$('#solve_btn_' + id).toggleClass('btn-success', r.solved == 1);
		$('#solve_txt_' + id).text(r.solved == 1 ? '已解决' : '标记已解决');
	});
}

</script>
<script>
(function(){
	var __rid = <?=(int)$topic->idPost?>, __rtitle = <?php echo json_encode((string)$topic->title, JSON_UNESCAPED_UNICODE); ?>;
	try{
		var arr = JSON.parse(localStorage.getItem('oj_recent_threads') || '[]');
		arr = arr.filter(function(x){ return x.id !== __rid; });
		arr.unshift({id: __rid, title: __rtitle});
		if (arr.length > 8) arr = arr.slice(0, 8);
		localStorage.setItem('oj_recent_threads', JSON.stringify(arr));
	}catch(e){}
})();
</script>
<script>
function oj_fav(id){
	$.post('index.php/community/board_fav/' + id, {}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert(r.msg || '操作失败'); return; }
		$('#fav_btn_' + id).toggleClass('btn-inverse', r.fav == 1);
		$('#fav_txt_' + id).text(r.fav == 1 ? '已收藏' : '收藏');
		if (typeof r.count !== 'undefined') $('#fav_cnt_' + id).text(r.count);
	});
}

function oj_op_only(btn){
	var op = <?= (int)$topic->uid ?>;
	var on = $(btn).toggleClass('btn-success').hasClass('btn-success');
	$('[id^=floor_]').each(function(){
		var u = parseInt($(this).attr('data-uid'), 10);
		$(this).toggle(!on || u === op);
	});
}
function oj_like(id){
	$.post('index.php/community/like_post/' + id, {}, function(c){
		$('#like_cnt_' + id).text(c);
		$('#like_btn_' + id).toggleClass('btn-success');
	});
}
</script>

<script>
function oj_pin(id){
	$.post('index.php/community/pin_post/' + id, {}, function(r){
		r = (r || '').trim();
		if (r === 'no'){ alert('只有管理员可以置顶'); return; }
		load_page('community/thread/' + id);
	});
}
</script>

<script>
function oj_edit_post(id, isTopic){
	$('#post_view_' + id).hide();
	$('#post_edit_' + id).show();
}
function oj_cancel_edit(id){
	$('#post_edit_' + id).hide();
	$('#post_view_' + id).show();
}
function oj_save_post(id, isTopic){
	var data = {content: $('#post_text_' + id).val()};
	if (isTopic) data.title = $('#post_title_' + id).val();
	$.post('index.php/community/update_post/' + id, data, function(r){
		r = typeof r === 'string' ? JSON.parse(r) : r;
		if (r && r.ok){ load_page('community/thread/<?=$topic->idPost?>'); }
		else alert((r && r.msg) || '保存失败');
	}, 'json');
}
function oj_del_post(id, isTopic){
	if (!confirm('确定删除？' + (isTopic ? '该主题下的所有回复也会被删除。' : ''))) return;
	$.post('index.php/community/delete_post/' + id, {}, function(r){
		r = typeof r === 'string' ? JSON.parse(r) : r;
		if (r && r.ok){
			if (isTopic) load_page('community/forum');
			else load_page('community/thread/<?=$topic->idPost?>');
		} else alert((r && r.msg) || '删除失败');
	}, 'json');
}
</script>

<script>
function oj_quote(id, isTopic){
	var txt = $('#post_view_' + id).text().trim();
	var who = '';
	var box = $('#post_view_' + id).closest('.well').find('p.muted a').first().text().trim();
	if (box) who = box;
	if (txt.length > 300) txt = txt.substring(0, 300) + '…';
	var quoted = txt.split('\n').map(function(l){ return '> ' + l; }).join('\n');
	var prefix = (who ? '@' + who + ' ' : '');
	var cur = $('#rp_content').val();
	$('#rp_content').val(quoted + '\n\n' + prefix + (cur ? cur : ''));
	$('#rp_content').focus();
	document.getElementById('rp_content').scrollIntoView({behavior: 'smooth', block: 'center'});
}
</script>
