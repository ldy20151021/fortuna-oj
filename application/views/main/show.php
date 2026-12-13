<div class="row-fluid">
	<div id="header"><?php

		$average = 0;
		$allowed_download = '';
		if ($data->submitCount > 0) $average = number_format($data->scoreSum / $data->submitCount, 2);

		$IO = '';
		$src = (array)$data->filemode[2];
		$outputOnly = true; $spj = false;
		if (isset($data->filemode[4]))
			foreach ($data->filemode[4] as $executable => $property)
				if (isset($property->source))
					foreach ((array)($property->source) as $source)
						if (isset($source) && isset($src[$source]))
							$outputOnly = false;
						else
							$spj = true;
				else
					$spj = true;
		if ($outputOnly)
			$IO = '(Output Only)';
		else
		{
			$inputFile = $outputFile = '';
			if (isset($data->filemode[0]))
				foreach ($data->filemode[0] as $file => $property)
				{
					if ($inputFile) $inputFile .= '/';
					$inputFile .= $file;
				}
			if (isset($data->filemode[1]))
				foreach ($data->filemode[1] as $file => $property)
				{
					if ($outputFile) $outputFile .= '/';
					$outputFile .= $file;
				}
			if (!$inputFile && !$outputFile)
				$IO = '(Standard IO)';
			else
			{
				if (!$inputFile) $inputFile = 'None';
				if (!$outputFile) $outputFile = 'None';
				$IO = "<br />(File IO): <span style='color:red'>input:<strong>$inputFile</strong> output:<strong>$outputFile</strong></span>";
			}
		}

		$this->load->model('misc');
		$is_accepted = $this->misc->is_accepted($this->session->userdata('uid'), $data->pid);
		$__loggedIn = $this->user->is_logged_in();
		
		echo '<div style="text-align:center">';
		$__diff = '';
		if (!empty($data->oj_stats)){
			$__s = (int)$data->oj_stats->subs; $__a = (int)$data->oj_stats->acs;
			$__r = $__s > 0 ? $__a * 100 / $__s : -1;
			if ($__s == 0) $__diff = '<span class="label">未评级</span>';
			else if ($__r >= 50) $__diff = '<span class="label label-success">简单</span>';
			else if ($__r >= 20) $__diff = '<span class="label label-warning">中等</span>';
			else $__diff = '<span class="label label-important">困难</span>';
		}
		echo "<h2>$data->pid. $data->title $__diff <sub>$IO</sub></h2>";
		echo '<div>';
		if (isset($data->timeLimit))
			echo lang('time_limit') . ": <span class=\"badge badge-info\">$data->timeLimit ms</span> &nbsp;";
		if (isset($data->memoryLimit))
			echo lang('memory_limit') . ": <span class=\"badge badge-info\">$data->memoryLimit KB</span> &nbsp;";
			if (!empty($data->authorName)) echo ' · <span class="muted oj-problem-author">出题人</span> <a href="#community/profile/'.$data->uid.'" onclick="return load_page(\'community/profile/'.$data->uid.'\')">'.html_escape($data->authorName).'</a>';
			if (!empty($data->oj_stats)){
				$__s70 = (int)$data->oj_stats->subs; $__a70 = (int)$data->oj_stats->acs;
				$__r70 = $__s70 > 0 ? $__a70 * 100 / $__s70 : -1;
				$__h70 = $__s70 == 0 ? '' : ($__r70 >= 50 ? '建议 10-20 分钟' : ($__r70 >= 20 ? '建议 20-40 分钟' : '建议 40 分钟以上'));
				if ($__h70) echo '<span class="muted oj-suggest-time" style="font-size:11px"> · ' . $__h70 . '</span>';
			}
		echo lang('detailed_limit');
		$needDownload = false;
		if (isset($data->filemode[3]))
			foreach ($data->filemode[3] as $property)
				if (isset($property->download) && $property->download)
				{
					$needDownload = true;
					break;
				}
		echo "&nbsp; <a href=\"#main/limits/$data->pid\" style=\"text-align:left\">";
		echo '<span id="trigger"><i class="icon-chevron-down"></i></span></a>';
		if ($spj) echo "&nbsp;&nbsp;<span class=\"label label-important\">Special Judge</span>";
		if ($needDownload)
			echo "&nbsp;&nbsp;&nbsp; <a href='#main/showdownload/$data->pid'><strong style='color:red'>Downloads</strong></a>";
		echo '</div>';
		echo '</div>';

		echo '<div style="text-align:center;margin-top:6px">';
		echo "<a class=\"btn btn-mini\" href=\"#community/solutions/$data->pid\" onclick=\"return load_page('community/solutions/$data->pid')\">本题题解 <span class='muted oj-sol-count'>".(isset($data->solutionCount) ? (int)$data->solutionCount : 0)."</span></a> ";
			if ($__loggedIn){
			$__bm = !empty($data->bookmarked);
			echo "<a class=\"btn btn-mini\" id=\"btn_star\" data-star=\"".($__bm?1:0)."\" href=\"javascript:void(0)\" onclick=\"oj_toggle_star($data->pid, this)\"><i class=\"icon-star".($__bm?'':' icon-white')."\"></i> <span>".($__bm?'已收藏':'收藏')."</span></a> ";
			echo "<a class=\"btn btn-mini\" href=\"javascript:void(0)\" onclick=\"oj_toggle_note()\">笔记</a> ";
			}
		echo "<a class=\"btn btn-mini\" href=\"#community/forum\" onclick=\"return load_page('community/forum')\">讨论区</a>";
		echo " <a class=\"btn btn-mini\" id=\"oj_discuss_btn\" href=\"#community/forum/1/new?pid=$data->pid\" onclick=\"return load_page('community/forum/1/new?pid=$data->pid')\">本题讨论</a>";
		echo " <a class=\"btn btn-mini\" href=\"#community/solutions/$data->pid/likes\" onclick=\"return load_page('community/solutions/$data->pid/likes')\">题解 ".(isset($data->solutionCount) ? (int)$data->solutionCount : 0)."</a>";
		if (!empty($data->oj_stats)){
			$__subs = (int)$data->oj_stats->subs; $__acs = (int)$data->oj_stats->acs; $__users = (int)$data->oj_stats->users;
			$__rate = $__subs > 0 ? round($__acs * 100 / $__subs, 1) : 0;
			$__rec = '';
			if (!empty($data->records)){
				if (!empty($data->records->fastest)) $__rec .= ' · 最快 '.$data->records->fastest.' ms';
				if (!empty($data->records->shortest)) $__rec .= ' · 最短代码 '.$data->records->shortest.' B';
			}
			echo '<div class="muted" style="text-align:center;margin-top:6px;font-size:12px">'
				.'提交 '.$__subs.' · 通过 '.$__acs.' · 通过率 '.$__rate.'% · 通过人数 '.$__users.$__rec.'</div>';
			echo '<div style="max-width:320px;margin:4px auto 0" class="progress progress-striped" id="oj-passbar"><div class="bar" style="width:'.min(100, $__rate).'%;background:#2f9f6f"></div></div>';
			$__fc84 = (int)(isset($data->favCount) ? $data->favCount : 0); $__sc84 = (int)$data->solvedCount;
			echo '<div class="oj-solved-fav" style="max-width:320px;margin:2px auto 0;font-size:11px" class="muted">通过 '.$__sc84.' · 收藏 '.$__fc84.'</div>';
			if (!empty($data->oj_stats->avg_time) || !empty($data->oj_stats->avg_len)){
				echo '<div class="muted" style="text-align:center;margin-top:2px;font-size:12px" id="oj-avg">'
					. '平均耗时 ' . round((float)$data->oj_stats->avg_time) . ' ms'
					. ' · 平均代码 ' . round((float)$data->oj_stats->avg_len) . ' B'
					. '</div>';
			}
			if (!empty($data->my_stat) && (int)$data->my_stat->subs > 0){
				$__mss = (int)$data->my_stat->subs; $__maa = (int)$data->my_stat->acs;
				echo '<div style="text-align:center;margin-top:2px;font-size:12px">'
					.'<span class="label '.(($__maa>0)?'label-success':'label-info').'">我的提交 '.$__mss.' 次 · 通过 '.$__maa.' 次 · 通过率 '.round($__maa*100/$__mss,1).'%</span></div>';
			}
		}
		echo '</div>';	

	?></div>
</div>

<div class="btn-group" id="oj_fontsize" style="margin:6px 0">
		<button class="btn btn-mini" onclick="oj_font_set(this,'12px')">小字</button>
		<button class="btn btn-mini active" onclick="oj_font_set(this,'13px')">中字</button>
		<button class="btn btn-mini" onclick="oj_font_set(this,'15px')">大字</button>
	</div>
<script>
function oj_font_set(btn,sz){
	$('.problem .content').each(function(){ this.style.fontSize=sz; });
	localStorage.setItem('oj_font_size',sz);
	$('#oj_fontsize button').removeClass('active'); $(btn).addClass('active');
}
(function(){
	var sz=localStorage.getItem('oj_font_size'); if(!sz) return;
	$('.problem .content').each(function(){ this.style.fontSize=sz; });
	var map={'12px':0,'13px':1,'15px':2}; var idx=map[sz];
	if(idx!=null){ var bs=$('#oj_fontsize button'); if(bs.length){bs.removeClass('active');$(bs[idx]).addClass('active');} }
})();
</script>
	<div class="btn-group" style="margin:6px 0">
<?php if (!empty($data->prevProb)): ?>
	<button class="btn btn-mini" title="<?=html_escape($data->prevProb->title)?>" onclick="load_page('main/show/<?=$data->prevProb->pid?>')">&laquo; <?=$data->prevProb->pid?></button>
<?php else: ?>
	<button class="btn btn-mini disabled">&laquo; 上一题</button>
<?php endif; ?>
	<span class="btn btn-mini disabled" style="opacity:.6">第 <?=$data->pid?> 题</span>
<?php if (!empty($data->nextProb)): ?>
	<button class="btn btn-mini" title="<?=html_escape($data->nextProb->title)?>" onclick="load_page('main/show/<?=$data->nextProb->pid?>')"><?=$data->nextProb->pid?> &raquo;</button>
<?php else: ?>
	<button class="btn btn-mini disabled">下一题 &raquo;</button>
<?php endif; ?>
</div>
<?php if (!empty($data->solverAvatars)): ?>
<div class="well" style="padding:10px 14px;margin-top:8px" id="oj-avatarwall">
	<h5 style="margin:0 0 8px">最近通过的同学 <span class="muted" style="font-size:12px">（<?=count($data->solverAvatars)?> 位，头像墙按通过时间倒序）</span></h5>
	<?php foreach ($data->solverAvatars as $__av): $__raw = (string) $__av->avatar; $__img = !empty($__raw) ? ((strpos($__raw,'data:')===0 || strpos($__raw,'http')===0 || strpos($__raw,'//')===0) ? $__raw : base_url() . ltrim($__raw,'/')) : base_url() . 'images/potato.svg'; ?>
		<a href="#community/profile/<?=$__av->uid?>" onclick="return load_page('community/profile/<?=$__av->uid?>')" title="<?=html_escape($__av->name)?> · 首次通过 <?=html_escape($__av->acTime)?>"
			style="display:inline-block;margin:0 8px 6px 0;text-align:center;width:56px;text-decoration:none">
			<img src="<?=html_escape($__img)?>" style="width:44px;height:44px;border-radius:50%;border:2px solid #5cb85c;object-fit:cover" />
			<div style="font-size:11px;color:#555;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><?=html_escape($__av->name)?> <?php $__lv=oj_level((int)(isset($__av->solvedCount)?$__av->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:1px">Lv.<?=$__lv['lv']?></span></div>
		</a>
	<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!empty($data->solverCount)): ?>
<div class="well" style="padding:10px 14px;margin-top:8px">
	<h5 style="margin:0 0 8px">通过本题的用户 <span class="muted" style="font-size:12px">共 <?=$data->solverCount?> 人 · 显示最近 <?=count($data->solvers)?> 位</span></h5>
	<div>
	<?php foreach ($data->solvers as $__sv): ?>
		<a class="label label-success" style="margin:0 6px 6px 0;display:inline-block" href="#community/profile/<?=$__sv->uid?>" onclick="return load_page('community/profile/<?=$__sv->uid?>')" title="首次通过：<?=html_escape($__sv->firstAC)?>"><?=html_escape($__sv->name)?></a> <?php $__lv=oj_level((int)(isset($__sv->solvedCount)?$__sv->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
	<?php endforeach; ?>
	</div>
</div>
<?php endif; ?>

<div id="note_panel" class="well" style="display:none;padding:10px 14px;margin-top:8px;text-align:left">
	<h5 style="margin:0 0 6px">我的笔记 <span class="muted" style="font-size:12px">（仅自己可见）</span></h5>
	<input id="note_list" class="input-block-level" style="margin-bottom:6px" maxlength="64" placeholder="题单名，例如：错题本、进阶练习" value="<?=html_escape(isset($data->bookmarkList) ? $data->bookmarkList : '')?>">
	<textarea id="note_text" class="input-block-level" rows="4" placeholder="记录这题的思路、坑点、易错数据…"><?=html_escape(isset($data->bookmarkNote) ? $data->bookmarkNote : '')?></textarea>
	<button class="btn btn-mini btn-primary" onclick="oj_save_note(<?=$data->pid?>)">保存笔记</button>
	<button class="btn btn-mini" onclick="$('#note_panel').hide()">收起</button>
	<span id="note_msg" class="muted" style="margin-left:8px"></span>
</div>

<?php if (!empty($data->status_dist)): $__tot = array_sum($data->status_dist); $__map = array(0=>array('AC','#5cb85c'),1=>array('PE','#f0ad4e'),2=>array('WA','#d9534f'),4=>array('OLE','#8e6e9e'),5=>array('MLE','#6f42c1'),6=>array('TLE','#337ab7'),7=>array('RE','#e67e22'),8=>array('CE','#777'),9=>array('Other','#999'),-3=>array('Partial','#20b2aa')); ?>
<div class="well" style="padding:10px 14px;margin-top:8px">
	<h5 style="margin:0 0 8px">本题判题结果分布 <span class="muted" style="font-size:12px">共 <?=$__tot?> 次提交</span></h5>
	<?php foreach ($__map as $__k => $__v): if (empty($data->status_dist[$__k])) continue; $__c = (int)$data->status_dist[$__k]; $__p = $__tot > 0 ? round($__c * 100 / $__tot, 1) : 0; ?>
	<div style="display:flex;align-items:center;margin:4px 0;font-size:12px">
		<span style="width:64px;color:<?=$__v[1]?>;font-weight:bold"><?=$__v[0]?></span>
		<div style="flex:1;background:#eee;height:14px;border-radius:3px;overflow:hidden;margin:0 8px">
			<div style="width:<?=$__p?>%;background:<?=$__v[1]?>;height:14px"></div>
		</div>
		<span style="width:86px;text-align:right"><?=$__c?> 次 · <?=$__p?>%</span>
	</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>
<?php if (!empty($data->recent_subs)): $__sm = array(0=>array('AC','label-success'),1=>array('PE','label-warning'),2=>array('WA','label-important'),4=>array('OLE','label-warning'),5=>array('MLE','label-warning'),6=>array('TLE','label-info'),7=>array('RE','label-important'),8=>array('CE','label-inverse'),9=>array('ERR','label-inverse'),-3=>array('PAC','label-info')); ?>
<div class="well" style="padding:8px 14px;margin-top:8px">
	<h5 style="margin:0 0 6px">最近提交 <span class="muted" style="font-size:12px">（本题最新 6 条）</span></h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th>用户</th><th>结果</th><th>得分</th><th>耗时</th><th>时间</th></tr></thead>
		<tbody>
		<?php foreach ($data->recent_subs as $__s): $__k = (int)$__s->status; $__l = isset($__sm[$__k]) ? $__sm[$__k] : array('S'.$__k,'label-inverse'); ?>
		<tr>
			<td><a href="#community/profile/<?=$__s->uid?>" onclick="return load_page('community/profile/<?=$__s->uid?>')"><?=html_escape($__s->name ? $__s->name : '——')?></a> <?php $__lv=oj_level((int)(isset($__s->solvedCount)?$__s->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span></td>
			<td><span class="label <?=$__l[1]?>"><?=$__l[0]?></span></td>
			<td><?=html_escape($__s->score)?></td>
			<td><?=html_escape($__s->time)?> ms</td>
			<td><?=html_escape($__s->submitTime)?></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<?php $__l7 = array(); if (!empty($data->last7)) foreach ($data->last7 as $__x) $__l7[$__x->d] = $__x; ?>
<?php
$__days = array();
for ($__i = 6; $__i >= 0; $__i--){ $__d = date('Y-m-d', strtotime("-$__i day")); $__days[$__d] = isset($__l7[$__d]) ? $__l7[$__d] : null; }
$__mx = 1; foreach ($__days as $__o) if ($__o && (int)$__o->c > $__mx) $__mx = (int)$__o->c;
?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-trend7">
	<h5 style="margin:0 0 6px">近 7 天本题提交 <span class="muted" style="font-size:12px">（柱高=提交数，绿=当天有 AC）</span></h5>
	<?php foreach ($__days as $__d => $__o): $__c = $__o ? (int)$__o->c : 0; $__h = $__o ? max(3, round($__c / $__mx * 34)) : 2; ?>
		<div style="display:inline-block;width:12%;text-align:center;vertical-align:bottom">
			<div style="font-size:11px;color:#888"><?=$__c?></div>
			<div title="<?=$__d?> · 提交 <?=$__c?> 次<?=$__o ? ' · AC '.(int)$__o->ac : ''?>"
				 style="height:<?=$__h?>px;margin:0 6px;border-radius:2px;background:<?=($__o && (int)$__o->ac > 0) ? '#5cb85c' : '#c9d6e3'?>"></div>
			<div style="font-size:10px;color:#999"><?=date('m/d', strtotime($__d))?></div>
		</div>
	<?php endforeach; ?>
</div>
<?php if (!empty($data->favCount)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-favcount">
	<span class="muted">本题被 <strong><?=(int)$data->favCount?></strong> 人收藏<?php if ((int)$data->noteCount > 0): ?> · 共 <strong><?=(int)$data->noteCount?></strong> 条笔记<?php endif; ?></span>
	<?php foreach ($data->favUsers as $__fu): $__rawf = (string) $__fu->avatar; $__fimg = !empty($__rawf) ? ((strpos($__rawf,'data:')===0 || strpos($__rawf,'http')===0 || strpos($__rawf,'//')===0) ? $__rawf : base_url() . ltrim($__rawf,'/')) : base_url() . 'images/potato.svg'; ?>
		<a class="label oj-fav-avatar" style="margin-left:6px" href="#community/profile/<?=$__fu->uid?>" onclick="return load_page('community/profile/<?=$__fu->uid?>')" title="<?=html_escape($__fu->name)?>"><img src="<?=html_escape($__fimg)?>" style="width:18px;height:18px;border-radius:50%;vertical-align:middle" /> <?=html_escape($__fu->name)?></a> <?php $__lv=oj_level((int)(isset($__fu->solvedCount)?$__fu->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
	<?php endforeach; ?>
	<?php if ((int)$data->favCount > 10): ?><span class="muted" style="font-size:12px"> 等</span><?php endif; ?>
</div>
<?php endif; ?>
<?php if (!empty($data->topSubs)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-topsubs">
	<h5 style="margin:0 0 6px">本题提交次数 Top10 <span class="muted" style="font-size:12px">（提交 / AC）</span>
		<a class="btn btn-mini" style="float:right" href="javascript:;" onclick="oj_copylink()">复制本题链接</a>
	</h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th style="width:36px">#</th><th>用户</th><th>提交</th><th>AC</th></tr></thead>
		<tbody>
		<?php $__i2 = 0; foreach ($data->topSubs as $__ts): $__i2++; ?>
			<tr>
				<td><?=$__i2 == 1 ? '<span class="label label-important">1</span>' : $__i2?></td>
				<td><a href="#community/profile/<?=$__ts->uid?>" onclick="return load_page('community/profile/<?=$__ts->uid?>')"><?=html_escape(isset($__ts->name) ? $__ts->name : '——')?></a> <?php $__lv=oj_level((int)(isset($__ts->solvedCount)?$__ts->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span></td>
				<td><?=(int)$__ts->c?></td>
				<td><?=(int)$__ts->ac ? '<span class="label label-success">'.(int)$__ts->ac.'</span>' : '0'?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php if (!empty($data->acUsers)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-acusers">
	<h5 style="margin:0 0 6px">最近通过 <span class="muted" style="font-size:12px">（<?=count($data->acUsers)?> 人）</span></h5>
	<?php foreach ($data->acUsers as $__au): ?>
		<a class="label label-success" style="margin:2px 4px 2px 0" href="#community/profile/<?=$__au->uid?>" onclick="return load_page('community/profile/<?=$__au->uid?>')"><?=html_escape($__au->name)?></a> <?php $__lv=oj_level((int)(isset($__au->solvedCount)?$__au->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
	<?php endforeach; ?>
</div>
<?php endif; ?>
<script>
function oj_copylink(){
	var u = '/#main/show/<?=$data->pid?>';
	if (navigator.clipboard && navigator.clipboard.writeText){
		navigator.clipboard.writeText(u); alert('已复制：' + u);
	} else {
		var t = document.createElement('textarea'); t.value = u; document.body.appendChild(t);
		t.select(); document.execCommand('copy'); document.body.removeChild(t); alert('已复制：' + u);
	}
}
</script>
<?php endif; ?>
<?php $__calMap = array(); if (!empty($data->submitCalendar)) foreach ($data->submitCalendar as $__c) $__calMap[$__c->d] = $__c; ?>
<?php if (!empty($data->submitCalendar)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-cal">
	<h5 style="margin:0 0 6px">近 30 天本题提交 <span class="muted" style="font-size:12px">（深色=提交多，绿框=当天有 AC）</span></h5>
	<div style="display:flex;flex-wrap:wrap;gap:4px;max-width:520px">
	<?php for ($__i = 29; $__i >= 0; $__i--): $__d = date('Y-m-d', strtotime("-$__i day"));
		$__c = isset($__calMap[$__d]) ? $__calMap[$__d] : null;
		$__n = $__c ? (int)$__c->c : 0; $__a = $__c ? (int)$__c->ac : 0;
		$__bg = $__n == 0 ? '#f2f2f2' : ($__n >= 5 ? '#3a6ea5' : ($__n >= 3 ? '#6d9dc9' : ($__n >= 2 ? '#a8c6e0' : '#d7e6f2')));
		$__bd = $__a > 0 ? '2px solid #4caf50' : '1px solid #e2e2e2'; ?>
		<span title="<?=$__d?> · 提交 <?=$__n?> 次<?=$__a > 0 ? ' · AC '.$__a.' 次' : ''?>" style="width:14px;height:14px;border-radius:3px;background:<?=$__bg?>;border:<?=$__bd?>"></span>
	<?php endfor; ?>
	</div>
</div>
<?php endif; ?>

<?php if (!empty($data->langDist)): $__lt = 0; foreach ($data->langDist as $__l) $__lt += (int)$__l->c; ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-lang">
	<h5 style="margin:0 0 6px">提交语言分布 <span class="muted" style="font-size:12px">（共 <?=$__lt?> 次提交）</span></h5>
	<?php foreach ($data->langDist as $__l): $__pc = $__lt > 0 ? round((int)$__l->c * 100 / $__lt, 1) : 0; ?>
	<div style="margin:4px 0;font-size:12px">
		<span style="display:inline-block;width:90px"><?=html_escape($__l->language)?></span>
		<span style="display:inline-block;width:60px;color:#2f6f9f"><?=(int)$__l->c?></span>
		<span style="display:inline-block;width:300px;background:#f0f0f0;height:8px;vertical-align:middle"><span style="display:inline-block;width:<?=$__pc?>%;background:#5b8cc0;height:8px"></span></span>
		<span class="muted" style="margin-left:6px"><?=$__pc?>%</span>
	</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($data->myRecentSeq)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-myseq">
	<h5 style="margin:0 0 6px">我的最近提交 <span class="muted" style="font-size:12px">（最多 10 条，点击看代码）</span></h5>
	<div style="font-size:12px;line-height:24px">
	<?php foreach ($data->myRecentSeq as $__ms): $__mok = ((int)$__ms->status === 0); ?>
		<a href="#main/code/<?=$__ms->sid?>" onclick="return load_page('main/code/<?=$__ms->sid?>')"
			class="label <?=$__mok ? 'label-success' : 'label-important'?>" style="margin-right:4px"
			title="<?=html_escape($__ms->submitTime)?> · <?=html_escape($__ms->language)?>"><?=$__mok ? 'AC' : 'WA'?> <?=(int)$__ms->time?>ms</a>
	<?php endforeach; ?>
	</div>
</div>
<?php endif; ?>

<?php if (!empty($data->schoolDist)): $__st = 0; foreach ($data->schoolDist as $__sd) $__st += (int)$__sd->c; ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-schdist">
	<h5 style="margin:0 0 6px">通过者学校 <span class="muted" style="font-size:12px">（共 <?=count($data->schoolDist)?> 所，按人数排序）</span></h5>
	<?php foreach ($data->schoolDist as $__sd): $__sp = $__st > 0 ? round((int)$__sd->c * 100 / $__st, 1) : 0; ?>
	<div style="margin:4px 0;font-size:12px">
		<span style="display:inline-block;width:110px"><?=html_escape($__sd->school)?></span>
		<span style="display:inline-block;width:60px;color:#2f6f9f"><?=(int)$__sd->c?> 人</span>
		<span style="display:inline-block;width:240px;background:#f0f0f0;height:8px;vertical-align:middle"><span style="display:inline-block;width:<?=min(240, round($__sp * 2.4))?>px;background:#2f6f9f;height:8px"></span></span>
		<span class="muted" style="margin-left:6px"><?=$__sp?>%</span>
	</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($data->langPass)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-langpass">
	<h5 style="margin:0 0 6px">各语言通过率 <span class="muted" style="font-size:12px">（提交数 ≥ 1 的语言）</span></h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th>语言</th><th>提交</th><th>通过</th><th style="width:180px">通过率</th></tr></thead>
		<tbody>
		<?php foreach ($data->langPass as $__lp): $__lr = (int)$__lp->c > 0 ? round((int)$__lp->ac * 100 / (int)$__lp->c, 1) : 0; ?>
		<tr>
			<td><?=html_escape($__lp->language)?></td>
			<td><?=(int)$__lp->c?></td>
			<td><?=(int)$__lp->ac?></td>
			<td><span style="display:inline-block;width:120px;background:#f0f0f0;height:8px;vertical-align:middle"><span style="display:inline-block;width:<?=min(120, round($__lr * 1.2))?>px;background:<?=$__lr>=50?'#6a9a3d':'#e08b3a'?>;height:8px"></span></span>
				<span class="muted" style="margin-left:6px"><?=$__lr?>%</span></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<?php if (!empty($data->recentACs)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-recentac">
	<h5 style="margin:0 0 6px">最近通过 <span class="muted" style="font-size:12px">（最新 5 条 AC 提交）</span></h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th>用户</th><th>耗时</th><th>代码</th><th>语言</th><th>时间</th></tr></thead>
		<tbody>
		<?php foreach ($data->recentACs as $__rc): ?>
		<tr>
			<td><a href="#community/profile/<?=$__rc->uid?>" onclick="return load_page('community/profile/<?=$__rc->uid?>')"><?=html_escape($__rc->name ? $__rc->name : ('uid'.$__rc->uid))?></a> <?php $__lv=oj_level((int)(isset($__rc->solvedCount)?$__rc->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span></td>
			<td><?=(int)$__rc->time?> ms</td>
			<td><?=(int)$__rc->codeLength?> B</td>
			<td><?=html_escape($__rc->language)?></td>
			<td class="muted"><?=html_escape($__rc->submitTime)?></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<?php if (!empty($data->acLangRank)): $__alt = 0; foreach ($data->acLangRank as $__al) $__alt += (int)$__al->c; ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-aclang">
	<h5 style="margin:0 0 6px">通过者常用语言 <span class="muted" style="font-size:12px">（仅统计通过的提交）</span></h5>
	<?php foreach ($data->acLangRank as $__al): $__apc = $__alt > 0 ? round((int)$__al->c * 100 / $__alt, 1) : 0; ?>
	<div style="margin:4px 0;font-size:12px">
		<span style="display:inline-block;width:90px"><?=html_escape($__al->language)?></span>
		<span style="display:inline-block;width:60px;color:#6a9a3d"><?=(int)$__al->c?></span>
		<span style="display:inline-block;width:300px;background:#f0f0f0;height:8px;vertical-align:middle"><span style="display:inline-block;width:<?=$__apc * 3?>px;background:#6a9a3d;height:8px"></span></span>
		<span class="muted" style="margin-left:6px"><?=$__apc?>%</span>
	</div>
	<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!empty($data->shortestACs)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-shortest">
	<h5 style="margin:0 0 6px">本题最短代码 <span class="muted" style="font-size:12px">（按代码长度排序，前 5 名）</span></h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th style="width:50px">名次</th><th>用户</th><th>代码长度</th><th>提交时间</th></tr></thead>
		<tbody>
		<?php $__si = 0; foreach ($data->shortestACs as $__s): $__si++; ?>
		<tr<?=$__si == 1 ? ' style="font-weight:bold"' : ''?>>
			<td><?=$__si == 1 ? '✂️ 1' : $__si?></td>
			<td><a href="#community/profile/<?=$__s->uid?>" onclick="return load_page('community/profile/<?=$__s->uid?>')"><?=html_escape($__s->name ? $__s->name : '——')?></a> <?php $__lv=oj_level((int)(isset($__s->solvedCount)?$__s->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span></td>
			<td><?=(int)$__s->codeLength?> B</td>
			<td class="muted"><?=html_escape($__s->submitTime)?></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>
<?php if (!empty($data->fastestACs)): ?>
<div class="well" style="padding:8px 14px;margin-top:8px" id="oj-fastest">
	<h5 style="margin:0 0 6px">本题最快通过 <span class="muted" style="font-size:12px">（按耗时排序，前 5 名）</span></h5>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th style="width:50px">名次</th><th>用户</th><th>耗时</th><th>内存</th><th>代码长度</th><th>时间</th></tr></thead>
		<tbody>
		<?php $__fi = 0; foreach ($data->fastestACs as $__f): $__fi++; ?>
		<tr<?=$__fi == 1 ? ' style="font-weight:bold"' : ''?>>
			<td><?=$__fi == 1 ? '🏆 1' : $__fi?></td>
			<td><a href="#community/profile/<?=$__f->uid?>" onclick="return load_page('community/profile/<?=$__f->uid?>')"><?=html_escape($__f->name ? $__f->name : '——')?></a> <?php $__lv=oj_level((int)(isset($__f->solvedCount)?$__f->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span></td>
			<td><?=(int)$__f->time?> ms</td>
			<td><?=(int)$__f->memory?> KB</td>
			<td><?=(int)$__f->codeLength?> B</td>
			<td class="muted"><?=html_escape($__f->submitTime)?></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<?php if (isset($data->my_subs)): $__ac = false; foreach ($data->my_subs as $__x) if ((int)$__x->status === 0) $__ac = true; ?>
<div class="well" style="padding:8px 14px;margin-top:8px">
	<h5 style="margin:0 0 6px">我的提交
		<?php if ($__ac): ?><span class="label label-success">已通过</span>
		<?php elseif (empty($data->my_subs)): ?><span class="label">还没提交过</span>
		<?php else: ?><span class="label label-warning">未通过</span><?php endif; ?>
		<span class="muted" style="font-size:12px">（最近 10 条）</span>
	</h5>
	<?php if (!empty($data->my_subs)): $__sm = array(0=>array('AC','label-success'),1=>array('PE','label-warning'),2=>array('WA','label-important'),4=>array('OLE','label-warning'),5=>array('MLE','label-warning'),6=>array('TLE','label-info'),7=>array('RE','label-important'),8=>array('CE','label-inverse'),9=>array('ERR','label-inverse'),-3=>array('PAC','label-info')); ?>
	<table class="table table-condensed" style="margin:0;font-size:12px">
		<thead><tr><th>#</th><th>结果</th><th>得分</th><th>耗时</th><th>语言</th><th>时间</th><th>代码</th></tr></thead>
		<tbody>
		<?php $__i=0; foreach ($data->my_subs as $__s): $__i++; $__k=(int)$__s->status; $__l=isset($__sm[$__k])?$__sm[$__k]:array('S'.$__k,'label-inverse'); ?>
		<tr>
			<td><?=$__i?></td>
			<td><span class="label <?=$__l[1]?>"><?=$__l[0]?></span></td>
			<td><?=html_escape($__s->score)?></td>
			<td><?=html_escape($__s->time)?> ms</td>
			<td><?=html_escape($__s->langDetail)?></td>
			<td class="muted"><?=html_escape($__s->submitTime)?></td>
			<td><a class="btn btn-mini" href="#main/code/<?=$__s->sid?>" onclick="return load_page('main/code/<?=$__s->sid?>')">查看</a></td>
		</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<?php endif; ?>
</div>
<?php endif; ?>

<div class="well" style="padding:8px 14px;margin-top:8px">
	<h5 style="margin:0 0 6px">本题讨论 <span class="muted" style="font-size:12px">（<?=isset($data->disc_count) ? (int)$data->disc_count : count($data->discussions)?> 条）</span></h5>
	<?php if (!empty($data->discussions)): ?>
	<ul style="margin:0;padding-left:18px">
	<?php foreach ($data->discussions as $__d): ?>
		<li><a href="#community/thread/<?=$__d->idPost?>" onclick="return load_page('community/thread/<?=$__d->idPost?>')"><?=html_escape($__d->title)?></a> <span class="muted" style="font-size:11px">[<?=(int)$__d->disc_replies?> 回复] <?=html_escape($__d->postTime)?></span></li>
	<?php endforeach; ?>
	</ul>
	<?php else: ?>
	<p class="muted" style="margin:0 0 6px">暂无讨论，欢迎提出疑问或分享思路。</p>
	<?php endif; ?>
	<?php if ($__loggedIn): ?>
	<div style="margin-top:6px;border-top:1px solid #eee;padding-top:6px">
		<input id="disc_title" type="text" placeholder="标题（可留空，自动生成）" maxlength="60" style="width:55%;margin-bottom:4px" />
		<textarea id="disc_content" rows="2" placeholder="写下你的问题或思路…（不贴代码答案）" style="width:100%"></textarea>
		<button class="btn btn-mini btn-primary" onclick="oj_new_discuss(<?=(int)$data->pid?>)">发布讨论</button>
		<span id="disc_msg" class="muted" style="font-size:12px"></span>
	</div>
	<?php else: ?>
	<div style="margin-top:4px"><a href="#main/login" onclick="return load_page('main/login')" style="font-size:12px">登录后参与讨论 →</a></div>
	<?php endif; ?>
	<div style="margin-top:4px"><a href="#community/forum/1/new?pid=<?=$data->pid?>" onclick="return load_page('community/forum/1/new?pid=<?=$data->pid?>')" style="font-size:12px">查看全部本题讨论 →</a></div>
</div>

<div class="row-fluid" style="margin-top:7px"><div class="row-fluid" style="margin-top:7px"><div class="row-fluid" style="margin-top:7px">
	<div id="mainbar" class="span10">
		<div class="problem">
			<div class="span12 well"><fieldset>
				<legend><h4><?=lang('description')?></h4></legend>
				<div class="content"><?=nl2br($data->problemDescription)?></div>
			</fieldset></div>
			<div class="clearfix"></div>
			
			<div>
				<div class="span6 well"><fieldset>
					<legend><h4><?=lang('input')?></h4></legend>
					<div class="content"><?=nl2br($data->inputDescription)?></div>
				</fieldset></div>
			
				<div class="span6 well"><fieldset>
					<legend><h4><?=lang('output')?></h4></legend>
					<div class="content"><?=nl2br($data->outputDescription)?></div>
				</fieldset></div>
			</div>
			<div class="clearfix"></div>
			
			<div>
				<?php if (!empty(trim((string)$data->inputSample))): ?>
				<div class="span6 well"><fieldset>
					<legend><h4 style="margin:0"><?=lang('sample_input')?>
						<button type="button" class="btn btn-mini" style="float:right;margin-top:-4px" onclick="oj_copy_sample('sample_in', this)">复制</button>
					</h4></legend>
					<div class="content"><pre id="sample_in" style='border:none;font-size:110%'><?=htmlspecialchars(preg_replace('#<br\s*/?>#i', "\n", (string)$data->inputSample), ENT_QUOTES) ?></pre></div> <!-- no br needed in pre -->
				</fieldset></div>
				<?php endif; ?>
			
				<div class="span6 well"><fieldset>
					<legend><h4 style="margin:0"><?=lang('sample_output')?>
						<button type="button" class="btn btn-mini" style="float:right;margin-top:-4px" onclick="oj_copy_sample('sample_out', this)">复制</button>
					</h4></legend>
					<div class="content"><pre id="sample_out" style='border:none;font-size:110%'><?=htmlspecialchars(preg_replace('#<br\s*/?>#i', "\n", (string)$data->outputSample), ENT_QUOTES) ?></pre></div>
				</fieldset></div>
			</div>
			<div class="clearfix"></div>
		
			<div class="well"><fieldset>
				<legend><h4><?=lang('data_constraint')?></h4></legend>
				<div class="content"><?=nl2br($data->dataConstraint)?></div>
			</fieldset></div>
			<div class="clearfix"></div>
			<?php if ($data->hint != ''){ ?>
				<div class="well" id="oj_hint_box">
					<button type="button" class="btn btn-mini" id="oj_hint_btn" onclick="oj_toggle_hint(this)">😵 不会做，给点轻微提示</button>
					<div class="content" id="oj_hint_body" style="display:none;margin-top:8px"><?=nl2br($data->hint)?></div>
				</div>
				<script>
				function oj_toggle_hint(btn){
					var b=document.getElementById('oj_hint_body'); if(!b) return;
					var open=b.style.display!=='none';
					b.style.display=open?'none':'block';
					btn.innerHTML=open?'😵 不会做，给点轻微提示':'🙈 收起提示';
				}
				</script>
			<?php } else { ?>
				<div class="well"><span class="muted">本题暂无提示</span></div>
			<?php } ?>

			<div style="text-align:center">
				<?php if ($data->source): ?>
					<p><?=lang('Problemset_source')?>: <?=$data->source?></p>
				<?php endif; ?>
				<?php if ($copyright): ?>
					<p id="problem-copyright"></p>
					<script> $("#problem-copyright").load("static/copyright/<?=$copyright?>/footnote.html"); </script>
					<p>
						<a href="#main/problemset?<?=$copyright == 'admin' ? 'admin_only' : 'user_only'?>=1" style="text-decoration:underline">
							所有<?=$copyright == 'admin' ? '管理员' : '普通用户'?>添加的题目
						</a>使用此版权/授权形式
					</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
	
	<div id="sidebar" class="span2">
		<div class="well" id="div_statistics"><?php
			echo '<fieldset><legend>';
			echo '<h5><em>' . lang('statistic') . '</em>';
			echo '</h5></legend>';
			echo lang('solved') . ": <a class=\"pull-right\" href=\"#main/statistic/$data->pid\"><span class=\"badge badge-info\">$data->solvedCount</span></a><br />";
			echo lang('submit') . ": <a class=\"pull-right\" href=\"#main/statistic/$data->pid\"><span class=\"badge badge-info\">$data->submitCount</span></a><br />";
			echo lang('average') . ": <a class=\"pull-right\" href=\"#main/statistic/$data->pid\"><span class=\"badge badge-info\">$average</span></a><br />";
			echo '<div style="text-align:center">';
			$disabled = ($noSubmit || !$__loggedIn) ? 'disabled' : '';
			$__subLabel = $__loggedIn ? lang('submit') : '登录后提交';
			echo "<button class=\"$disabled btn btn-primary\"" . ($__loggedIn ? " onclick=\"window.location.href='#main/submit/$data->pid'\"" : "") . ">$__subLabel</button>";
			echo '</div></section></fieldset>';
		?></div>
		
		<?php if ($this->session->userdata('show_category') == 1 || $is_accepted): ?>
			<div class="well" id="div_tags"><fieldset id="tags">
				<legend><h5>
					<em><?=lang('tags')?></em>
					<?php if ($is_accepted || $this->user->is_admin()):?>
						<button id="add_tag_btn" class="btn btn-mini pull-right"><?=lang('add')?></button>
						<button id="cancel_add" class="btn btn-mini pull-right"><?=lang('foldup')?></button>
					<?php endif; ?>
				</h5></legend>
				<div id="tags_ajax"></div>
			</fieldset></div>
		<?php endif; ?>
		<?php if (!empty($data->relGroups)): ?>
		<div class="well" style="padding:10px 14px">
			<h5 style="margin:0 0 8px">所属题单 <span class="muted" style="font-size:12px">（本题被收录在这些题单里）</span></h5>
			<?php foreach ($data->relGroups as $__rg): ?>
				<a class="label label-info" style="margin:0 6px 6px 0;display:inline-block" href="#task/task_list" onclick="return load_page('task/task_list')"><?=html_escape(isset($__rg->gname) ? $__rg->gname : (isset($__rg->name) ? $__rg->name : ''))?> · <?=html_escape($__rg->gtitle ? $__rg->gtitle : $__rg->ttitle)?></a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<?php if (!empty($data->sameDiff)): ?>
		<div class="well" style="padding:10px 14px">
			<h5 style="margin:0 0 8px">同难度题目 <span class="muted" style="font-size:12px">（<?=$data->sameDiffName[$data->sameDiffBand]?>）</span></h5>
			<?php foreach ($data->sameDiff as $__sd): ?>
				<a class="label" style="margin:0 6px 6px 0;display:inline-block" href="#main/show/<?=$__sd->pid?>" onclick="return load_page('main/show/<?=$__sd->pid?>')"><?=$__sd->pid?> <?=html_escape($__sd->title)?></a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<?php if (!empty($data->related)): ?>
		<div class="well" id="div_related">
			<fieldset>
				<legend><h5 style="margin:0">相近题目 <span class="muted" style="font-size:12px">（题号相邻）</span></h5></legend>
				<?php foreach ($data->related as $r): ?>
					<a class="btn btn-mini" style="margin:0 6px 6px 0" href="#main/show/<?=$r->pid?>" onclick="return load_page('main/show/<?=$r->pid?>')">
						<?=$r->pid?>. <?=html_escape($r->title)?> <span class="muted" style="font-size:10px">(<?=(int)$r->solvedCount?>/<?=(int)$r->submitCount?>)</span>
					</a>
				<?php endforeach; ?>
			</fieldset>
			<?php if (!empty($data->similar)): ?>
			<fieldset id="oj-similar">
				<legend><h5 style="margin:0">难度相近 <span class="muted" style="font-size:12px">（通过率接近）</span></h5></legend>
				<?php foreach ($data->similar as $r): ?>
					<a class="btn btn-mini" style="margin:0 6px 6px 0" href="#main/show/<?=$r->pid?>" onclick="return load_page('main/show/<?=$r->pid?>')">
						<?=$r->pid?>. <?=html_escape($r->title)?> <span class="muted" style="font-size:10px">(<?=(int)$r->solvedCount?>/<?=(int)$r->submitCount?>)</span>
					</a>
				<?php endforeach; ?>
			</fieldset>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<div class="well" id="div_solutions">
			<fieldset id="solutions">
				<legend><h5><em><?=lang('solutions')?></em>
					<button id="add_solution_btn" class="btn btn-mini pull-right" onclick="add_solution()"><?=lang('add')?></button>
				</h5></legend>
				
				<div><?php
					if ($data->solutions) {
						foreach ($data->solutions as $solution) {
							$encoded_filename = urlencode(rawurlencode($solution->filename));
							$allowed_download .= "|$solution->filename";
							echo "<a class='solution' href='index.php/main/download/$data->pid/$encoded_filename/0/solution_path' data-toggle='tooltip' title='By $solution->username'>$solution->filename</a>";
							if ($this->user->uid() == $solution->uid || $this->user->is_admin())
								echo "<a class='pull-right' onclick='delete_solution($solution->idSolution)'>&times;</a>";
							echo '<br />';
						}
					}
				?></div>
			</fieldset>
		</div>
		
		<?php if ($data->source != ''){ ?>
			<div class="well"><fieldset>
				<legend><h5><em><?=lang('Problemset_source')?></em></h5></legend>
				<div class="content"><?=nl2br($data->source)?></div>
			</fieldset></div>
		<?php } ?>

		<?php $this->load->model('user'); ?>
		<?php if ($this->user->permission('testdata') || $this->user->is_admin()): ?>
			<div class="well"><fieldset>
				<legend><h5><em><?=lang('advanced')?></em></h5></legend>
				<span><a href='index.php/misc/testdata/<?=$data->pid?>' target="_blank">Download Data</a></span>
			</fieldset></div>
		<?php endif; ?>
	<div class="oj-neighbor" style="display:flex;justify-content:space-between;margin:10px 0">
		<?php if (!empty($data->prevProblem)): ?>
		<a class="btn btn-mini" href="#main/show/<?=$data->prevProblem->pid?>" onclick="return load_page('main/show/<?=$data->prevProblem->pid?>')">← 上一题：<?=html_escape(mb_substr($data->prevProblem->title, 0, 18))?></a>
		<?php else: ?><span></span><?php endif; ?>
		<?php if (!empty($data->nextProblem)): ?>
		<a class="btn btn-mini" href="#main/show/<?=$data->nextProblem->pid?>" onclick="return load_page('main/show/<?=$data->nextProblem->pid?>')">下一题：<?=html_escape(mb_substr($data->nextProblem->title, 0, 18))?> →</a>
		<?php else: ?><span></span><?php endif; ?>
	</div>
	</div>
</div>

<form action="index.php/main/addsolution/<?=$data->pid?>" class="form-horizontal" enctype="multipart/form-data" id="form_solution_upload">
	<div class="modal hide fade" id="modal_upload">
		<div class="modal-header">
			<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
			<h3>Upload Solution</h3>
		</div>
		
		<div class="modal-body">
			<span></span>
			<input type="file" name="solution" />
		</div>
		
		<div class="modal-footer">
			<a class="btn" data-dismiss="modal">Close</a>
			<a class="btn btn-success" id="btn_upload">Upload</a>
		</div>
	</div>
</form>

<?php $this->session->set_userdata('download', $allowed_download) ?>

<script type="text/javascript">
	function add_solution(){
		$('#modal_upload').modal({backdrop: 'static'});
	}
	
	function delete_solution(idSolution) {
		access_page('main/deletesolution/' + idSolution);
	}

	function load_tags(readonly) {
		$.get('index.php/main/tags/<?=$data->pid?>' + (readonly ? '?readonly=true' : ''), function(data) {
			$("#tags_ajax").html(data);
		});
	}
	var editing_tags; // global variables. because 'tags' will refresh the entire page
	load_tags(! editing_tags);
	if (editing_tags) $("#add_tag_btn").hide(); else $("#cancel_add").hide();

	$.get('index.php/main/limits/<?=$data->pid?>?simple', function(data) {
		data = '<pre>'+data+'</pre>';
		$('#trigger').popover({html: true, content: data, trigger: 'hover', placement: 'bottom'});
	});
	
	$(document).ready(function(){
		$('.solution').tooltip();
		$('#modal_upload #btn_upload').click(function(){
			$('#modal_upload').modal('hide');
			$('#form_solution_upload').ajaxSubmit({
				type: 'post',
				success: function(responseText, stautsText){
					if (responseText == 'success') refresh_page();
					else
					if (responseText != '') $('#page_content').html(responseText);
					else alert("Failed to upload!");
				}
			});
		});
		$('#trigger').click(function(){
			$('#trigger').popover('hide')
		});
		$('#add_tag_btn').click(function(){
			load_tags(false);
			$("#add_tag_btn").hide();
			$("#cancel_add").show();
			editing_tags = true;
		});
		$('#cancel_add').click(function(){
			load_tags(true);
			$("#cancel_add").hide();
			$("#add_tag_btn").show();
			editing_tags = false;
		});
	});

	document.title = <?=json_encode($data->pid . '. ' . rtrim($data->title) . ' ' . $IO)?>;
</script>

<!-- End of file show.php -->
<script>
function oj_copy_sample(id, btn){
	var el = document.getElementById(id);
	if (!el) return;
	var txt = el.innerText || el.textContent || '';
	function ok(){
		var old = btn.innerHTML;
		btn.innerHTML = '已复制';
		btn.disabled = true;
		setTimeout(function(){ btn.innerHTML = old; btn.disabled = false; }, 1200);
	}
	function fallback(){
		var ta = document.createElement('textarea');
		ta.value = txt;
		ta.style.position = 'fixed';
		ta.style.left = '-9999px';
		document.body.appendChild(ta);
		ta.select();
		var done = false;
		try { done = document.execCommand('copy'); } catch (e) { done = false; }
		document.body.removeChild(ta);
		if (done) ok(); else alert('复制失败，请手动选中复制');
	}
	if (navigator.clipboard && window.isSecureContext){
		navigator.clipboard.writeText(txt).then(ok).catch(fallback);
	} else fallback();
}
</script>

<script>
function oj_toggle_star(pid, btn){
	var on = btn.getAttribute('data-star') === '1';
	var to = on ? 'false' : 'true';
	$.post('index.php/main/upd_bookmark/' + pid, {star: to}, function(){
		btn.setAttribute('data-star', on ? '0' : '1');
		btn.innerHTML = '<i class="icon-star' + (on ? ' icon-white' : '') + '"></i> <span>' + (on ? '收藏' : '已收藏') + '</span>';
	}).fail(function(){ alert('操作失败，请重新登录后再试'); });
}
</script>
<script>
(function(){
	try{
		var arr = JSON.parse(localStorage.getItem('oj_recent_problems')||'[]');
		var rec = {pid: <?=(int)$data->pid?>, title: <?=json_encode((string)$data->title, JSON_UNESCAPED_UNICODE)?>};
		arr = arr.filter(function(x){ return x.pid !== rec.pid; });
		arr.unshift(rec); if (arr.length > 10) arr = arr.slice(0,10);
		localStorage.setItem('oj_recent_problems', JSON.stringify(arr));
	}catch(e){}
})();
</script>
<!-- bookmark button -->

<script>
function oj_toggle_note(){ $('#note_panel').toggle(); }
function oj_save_note(pid){
	var note = $('#note_text').val();
	var listName = $('#note_list').val();
	var starBtn = document.getElementById('btn_star');
	var star = (starBtn && starBtn.getAttribute('data-star') === '1') ? 'true' : 'false';
	$('#note_msg').text('保存中…');
	$.post('index.php/main/upd_bookmark/' + pid, {star: star, note: note, list_name: listName}, function(){
		$('#note_msg').text('已保存');
		setTimeout(function(){ $('#note_msg').text(''); }, 1500);
	}).fail(function(){ $('#note_msg').text('保存失败'); });
}
</script>

<script>
function oj_new_discuss(pid){
	var title = $.trim($('#disc_title').val());
	var content = $.trim($('#disc_content').val());
	if (!content){ $('#disc_msg').text('请填写内容'); return; }
	if (!title){ title = '关于题 #' + pid + ' 的讨论'; }
	$('#disc_msg').text('发布中…');
	$.post('index.php/community/new_topic', {title: title, content: content, pid: pid, from: 'show'}, function(){
		load_page('main/show/' + pid);
	}).fail(function(){ $('#disc_msg').text('发布失败，请重试'); });
}
</script>
