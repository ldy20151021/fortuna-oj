<div class="row-fluid"><div class="span12">
<script>
function sol_search(){
	var q = $('#sol_q').val();
	load_page('community/solutions/<?=isset($pid)?$pid:0?>/<?=isset($order)?$order:"likes"?>' + (q ? '?q=' + encodeURIComponent(q) : ''));
}
</script>
	<div class="well" style="padding:10px 14px">
		<h4 style="margin:0">
			<?php if ($pid > 0): ?>「<?=html_escape($ptitle ? $ptitle : '题 '.$pid)?>」的题解
			<?php else: ?>题解区<?php endif; ?>
		</h4>
		<p class="muted" style="margin:6px 0 0">分享你的做法、复杂度与坑点。</p>
		<div id="sol_order" class="btn-group" style="margin-top:8px">
			<a class="btn btn-mini <?=(!isset($order)||$order=='likes')?'active':''?>" href="#community/solutions/<?=$pid?>/likes" onclick="return load_page('community/solutions/<?=$pid?>/likes')">最多赞</a>
			<a class="btn btn-mini <?=isset($order)&&$order=='new'?'active':''?>" href="#community/solutions/<?=$pid?>/new" onclick="return load_page('community/solutions/<?=$pid?>/new')">最新</a>
			<a class="btn btn-mini <?=isset($order)&&$order=='replies'?'active':''?>" href="#community/solutions/<?=$pid?>/replies" onclick="return load_page('community/solutions/<?=$pid?>/replies')">回复最多</a>
		</div>
	</div>

	<div class="well" style="padding:10px 14px">
			<div class="form-inline">
				<strong>看某题题解：</strong>
				<input id="sol_jump" class="input-small" placeholder="题号" />
				<button class="btn" onclick="sol_jump_go()">跳转</button>
				<span class="muted" style="margin-left:8px">例如 1001</span>
				<span style="margin-left:16px"></span>
				<input id="sol_q" class="input-medium" placeholder="搜索题解标题/内容" value="<?=isset($q)?html_escape($q):''?>" onkeydown="if(event.keyCode===13){sol_search();}" />
				<button class="btn" onclick="sol_search()">搜索</button>
				<?php if (!empty($q)): ?><button class="btn" onclick="load_page('community/solutions/<?=$pid?>/<?=$order?>')">清除</button><?php endif; ?>
			</div>
		</div>

	<?php if ($logged_in): ?>
	<div class="well">
		<h5>发布题解</h5>
		<input id="sol_pid" class="input-small" placeholder="题号" value="<?=$pid > 0 ? $pid : ''?>" />
		<input id="sol_title" class="input-block-level" placeholder="标题，例如「P1001 A+B Problem 题解」" style="margin-top:6px" />
		<textarea id="sol_content" class="input-block-level" rows="6" placeholder="思路 / 关键代码 / 复杂度"></textarea>
		<button class="btn btn-primary" onclick="solution_post()">发布</button>
		<span id="sol_msg" class="muted" style="margin-left:8px"></span>
	</div>
	<?php endif; ?>

	<?php if (empty($rows)): ?>
		<p class="muted">还没有题解。</p>
	<?php else: foreach ($rows as $r): ?>
		<div class="well" style="padding:12px 16px">
			<h5 style="margin:0 0 6px">
				<?=html_escape($r->title)?>
				<?php if (!empty($r->pid)): ?>
					<a class="label label-info" href="#main/show/<?=$r->pid?>" onclick="return load_page('main/show/<?=$r->pid?>')">题 <?=$r->pid?></a>
				<?php endif; ?>
			</h5>
			<p class="muted" style="margin:0 0 8px"><?=html_escape(isset($r->name) ? $r->name : '——')?><?php $__lv=oj_level((int)(isset($r->solvedCount)?$r->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:4px">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span> · <?=html_escape($r->postTime)?><?=!empty($ac_uids[(int)$r->uid]) ? ' <span class="label label-success">本题已通过</span>' : ''?></p>
			<p style="margin:0 0 6px">
				<button class="btn btn-mini <?=in_array((int)$r->idPost, $liked) ? 'btn-success' : ''?>" id="like_btn_<?=$r->idPost?>" onclick="oj_like(<?=$r->idPost?>)">
					<i class="icon-thumbs-up"></i> 赞 <span id="like_cnt_<?=$r->idPost?>"><?=(int)$r->likes?></span>
				</button>
				<a class="btn btn-mini" href="#community/thread/<?=$r->idPost?>" onclick="return load_page('community/thread/<?=$r->idPost?>')">查看/回复<span class="badge" style="margin-left:4px"><?=isset($replyCounts[(int)$r->idPost]) ? $replyCounts[(int)$r->idPost] : 0?></span></a>
			</p>
			<div style="white-space:pre-wrap; max-height:220px; overflow:auto"><?=html_escape($r->content)?></div>
		</div>
	<?php endforeach; endif; ?>
</div></div>

<script>
function sol_jump_go(){
	var pid = parseInt($('#sol_jump').val(), 10);
	if (!pid || pid <= 0){ alert('请输入正确的题号'); return; }
	load_page('community/solutions/' + pid);
}

function solution_post(){
	var pid = $('#sol_pid').val() || 0, t = $('#sol_title').val().trim(), c = $('#sol_content').val().trim();
	if (!t || !c) { $('#sol_msg').text('标题和内容不能为空'); return; }
	$('#sol_msg').text('发布中…');
	$.post('index.php/community/new_topic', {title: t, content: c, pid: pid}, function(r){
		$('#sol_msg').text('');
		load_page('community/solutions/' + pid);
	});
}
</script>

<script>
function oj_like(id){
	$.post('index.php/community/like_post/' + id, {}, function(c){
		$('#like_cnt_' + id).text(c);
		$('#like_btn_' + id).toggleClass('btn-success');
	});
}
</script>
