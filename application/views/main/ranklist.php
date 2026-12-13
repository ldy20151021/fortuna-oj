<div id="rank_order" class="btn-group" style="margin-bottom:8px">
	<a class="btn btn-mini <?=!isset($order)||$order=='ac'?'active':''?>" href="#main/ranklist/1/ac" onclick="return load_page('main/ranklist/1/ac')">按 AC 次数</a>
	<a class="btn btn-mini <?=isset($order)&&$order=='solved'?'active':''?>" href="#main/ranklist/1/solved" onclick="return load_page('main/ranklist/1/solved')">按通过题数</a>
	<a class="btn btn-mini <?=isset($order)&&$order=='submit'?'active':''?>" href="#main/ranklist/1/submit" onclick="return load_page('main/ranklist/1/submit')">按提交数</a>
</div>
<div id="period_bar" class="btn-group" style="margin-bottom:8px;margin-left:8px">
	<?php $__p = isset($period) ? (int)$period : 0; ?>
	<a class="btn btn-mini <?=$__p===0?'active':''?>" href="#main/ranklist/1/<?=isset($order)?$order:'ac'?>" onclick="return load_page('main/ranklist/1/<?=isset($order)?$order:'ac'?>')">总榜</a>
	<a class="btn btn-mini <?=$__p===1?'active':''?>" href="#main/ranklist/1/<?=isset($order)?$order:'ac'?>?period=1" onclick="return load_page('main/ranklist/1/<?=isset($order)?$order:'ac'?>?period=1')">今日榜</a>
	<a class="btn btn-mini <?=$__p===7?'active':''?>" href="#main/ranklist/1/<?=isset($order)?$order:'ac'?>?period=7" onclick="return load_page('main/ranklist/1/<?=isset($order)?$order:'ac'?>?period=7')">近 7 天</a>
	<a class="btn btn-mini <?=$__p===30?'active':''?>" href="#main/ranklist/1/<?=isset($order)?$order:'ac'?>?period=30" onclick="return load_page('main/ranklist/1/<?=isset($order)?$order:'ac'?>?period=30')">近 30 天</a>
</div>
<div style="margin-bottom:8px">
	<form class="form-inline" style="margin:0" onsubmit="return false">
		<select id="rk_school" class="input-medium" onchange="load_page('main/ranklist/1/<?=isset($order)?$order:'ac'?>'+(this.value?'?school='+encodeURIComponent(this.value):'')+(document.getElementById('rk_name').value?'&name='+encodeURIComponent(document.getElementById('rk_name').value):''))">
			<option value="">全部学校 / 班级</option>
			<?php foreach (isset($schools)?$schools:array() as $__sc): ?>
			<option value="<?=html_escape($__sc->s)?>" <?=(isset($school)&&$school==$__sc->s)?'selected':''?>><?=html_escape($__sc->s)?>（<?=$__sc->c?> 人）</option>
			<?php endforeach; ?>
		</select>
		<input id="rk_name" class="input-medium" placeholder="搜索昵称…" value="<?=isset($name)?html_escape($name):''?>" onchange="load_page('main/ranklist/1/<?=isset($order)?$order:'ac'?>'+(this.value?'?name='+encodeURIComponent(this.value):'')+(document.getElementById('rk_school').value?'&school='+encodeURIComponent(document.getElementById('rk_school').value):''))" />
		<?php if (!empty($school)): ?><span class="label label-info">当前：<?=html_escape($school)?></span><?php endif; ?>
	</form>
</div>

<?php if (!empty($checkin)): ?>
<div class="well" style="padding:10px 14px">
	<h5 style="margin:0 0 8px">近 30 天打卡榜 <span class="muted" style="font-size:12px">（按有提交的天数排序）</span></h5>
	<table class="table table-condensed table-striped" style="margin:0">
		<thead><tr><th style="width:60px">#</th><th>用户</th><th style="width:110px">近 30 天</th><th style="width:110px">当前连续</th></tr></thead>
		<tbody>
		<?php $__i = 0; foreach ($checkin as $c): $__i++; ?>
			<tr<?=(isset($my_uid)&&(int)$my_uid===(int)$c->uid)?' class="oj-mine-row"':''?>>
				<td><?=$__i?></td>
				<td><a href="#community/profile/<?=$c->uid?>" onclick="return load_page('community/profile/<?=$c->uid?>')"><?=html_escape($c->name)?></a></td>
				<td><?=$c->days?> 天</td>
				<td><?=$c->streak > 0 ? '<span class="label label-success">'.$c->streak.' 天</span>' : '<span class="muted">—</span>'?></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
</div>
<?php endif; ?>

<style>.oj-mine-row{background:#fff7e6!important}.oj-mine-row td{background:#fff7e6!important}</style>
<table class="ranklist table table-striped table-bordered table-condensed">
	<thead>
		<tr><th>Rank</th><th>Name</th><th>等级</th><th>Description</th><th>Solved</th><th>Submit(Solved)</th><th>Submit(Total)</th><th>Rate</th></tr>
	</thead>
	<tbody>
	<?php
		foreach ($data as $row)
		{
			$row->description = htmlentities(mb_substr($row->description, 0, 50));
			$__mine = (isset($my_uid) && (int)$my_uid === (int)$row->uid) ? ' class="oj-mine-row"' : '';
			$__rate = min(100, (int)$row->rate);
			$__lv=oj_level($row->solvedCount); $__lvbadge='<span class="label" style="background:'.$__lv['color'].'">Lv.'.$__lv['lv'].' '.$__lv['name'].'</span>';
			$__rateBar = '<div style="display:flex;align-items:center;gap:6px;justify-content:center"><div class="progress oj-rate-bar" style="width:60px;height:6px;margin:0"><div class="bar" style="width:' . $__rate . '%;background:#6b8fbf"></div></div>' . $row->rate . '%</div>';
			echo "<tr$__mine data-uid=\"" . (int)$row->uid . "\"><td>$row->rank</td><td><a href=\"#users/$row->name\"><span class=\"label label-info\">$row->name</span></a>" . 
				"</td><td>$__lvbadge</td><td>$row->description</td><td>$row->acCount</td><td>$row->solvedCount</td><td>$row->submitCount</td><td>$__rateBar</td></tr>";
		}
	?>
	</tbody>
</table>

<?=$this->pagination->create_links();?>

<!-- End of file ranklist.php -->
