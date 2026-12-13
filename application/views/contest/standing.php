<div class="well" style="padding:8px 12px;margin-bottom:8px">
	<label class="checkbox" style="margin:0;display:inline-block">
		<input type="checkbox" id="auto_refresh" checked onchange="toggle_auto_refresh()" /> 每 10 秒自动刷新
	</label>
	<span class="muted" style="font-size:12px;margin-left:10px" id="auto_refresh_tip">已开启</span>
	<label class="checkbox" style="margin:0 0 0 16px;display:inline-block">
		<input type="checkbox" id="only_me" onchange="__mark_me()" /> 只看我
	</label>
</div>
<script>
var __auto_timer = null;
function toggle_auto_refresh(){
	var on = document.getElementById('auto_refresh').checked;
	document.getElementById('auto_refresh_tip').textContent = on ? '已开启' : '已暂停';
	if (__auto_timer){ clearInterval(__auto_timer); __auto_timer = null; }
	if (on) __auto_timer = setInterval(function(){ load_page('contest/standing/<?=$info->cid?>'); }, 10000);
}
toggle_auto_refresh();
</script>

<p id="my_rank_tip" class="muted" style="margin:0 0 6px"></p>
<script>
var __me = <?=json_encode(isset($me) ? $me : '')?>;
function __mark_me(){
	if (!__me) return;
	var rows = document.querySelectorAll('#standing-app table tbody tr');
	var rank = 0;
	for (var i = 0; i < rows.length; i++){
		var tds = rows[i].getElementsByTagName('td');
		for (var j = 0; j < tds.length; j++){
			if (tds[j].textContent.trim().indexOf(__me) >= 0){
				rows[i].className = 'success';
				rank = tds[0].textContent.trim();
				window.__myScore = tds.length > 2 ? tds[2].textContent.replace(/[^0-9.]/g, '').trim() : '';
			}
		}
	}
	var tip = document.getElementById('my_rank_tip');
	if (tip) tip.textContent = rank ? ('我的排名：第 ' + rank + ' 名' + (window.__myScore ? ' · 得分 ' + window.__myScore : '') + '（绿色高亮）') : '我的排名：暂未上榜';
	var only = document.getElementById('only_me');
	for (var k = 0; k < rows.length; k++){
		var mine = false;
		var tds2 = rows[k].getElementsByTagName('td');
		for (var m = 0; m < tds2.length; m++) if (tds2[m].textContent.trim().indexOf(__me) >= 0) { mine = true; break; }
		if (only && only.checked && !mine) rows[k].style.display = 'none';
		else if (only && only.checked && mine) rows[k].style.display = '';
	}
}
setInterval(__mark_me, 2000);
setTimeout(__mark_me, 500);
</script>


<?php
	if (!isset($data) || !$data) {
		echo '<div class="alert"><strong>THERE IS NO SUBMISSION</strong></div>';
		return;
	}
?>

<script type="text/javascript" src="js/contest_statistic.js"></script>
<script>
	angular.module('appStanding') // already created
		.constant('data', <?=json_encode(isset($data)?$data:null)?>)
		.constant('info', <?=json_encode(isset($info)?$info:null)?>)
		.constant('startTime', <?=json_encode(isset($startTime)?$startTime:null)?>)
		.constant('est', <?=json_encode(isset($est)?$est:null)?>);
</script>


<div id='standing-app' ng-controller='StandingCtrl'>
	<button ng-if-start='startTime' ng-click="download_statistic(info.cid)" class="btn btn-small pull-right">
		<strong>export</strong>
	</button>
	<button ng-if-end ng-click="$parent.show_previous=!show_previous" class="btn btn-small pull-right" id="sps_button">
		<strong>{{show_previous ? 'hide' : 'show'}} previous submissions</strong>
	</button>
	<button ng-if='!startTime' ng-click="download_result(info.cid)" class="btn btn-small pull-right">
		<strong>export</strong>
	</button>

	<table class="table table-striped table-bordered">
		<thead>
			<tr>
				<th style='whitespace: nowrap'>
					<?=lang('rank')?>
					<i class="{{sortUser.getClass('rank')}}" ng-click="sortUser.toggle('rank')"></i>
				</th>
				<th style='whitespace: nowrap'>
					<?=lang('user')?>
					<i class="{{sortUser.getClass('name')}}" ng-click="sortUser.toggle('name')"></i>
				</th>
				<th ng-if-start='oi' style='whitespace: nowrap'>
					<?=lang('score')?>
					<i class="{{sortUser.getClass('score')}}" ng-click="sortUser.toggle('score')"></i>
				</th>
				<th ng-if-end ng-repeat='row in info.problemset' style='text-align:center'>
					<a href='#contest/show/{{info.cid}}/{{row.id}}'>{{row.title}}</a>
					<i class="{{sortUser.getClass(row.pid)}}" ng-click="sortUser.toggle(row.pid)"></i>
				</th>
				<th ng-if-start='acm' style='whitespace: nowrap'>
					Solved
					<i class="{{sortUser.getClass('score')}}" ng-click="sortUser.toggle('score')"></i>
				</th>
				<th style='whitespace: nowrap'>
					Penalty
					<i class="{{sortUser.getClass('penalty')}}" ng-click="sortUser.toggle('penalty')"></i>
				</th>
				<th ng-if-end ng-repeat='row in info.problemset' style='text-align:center'>
					{{ indexChar(row.id) }}
					<i class="{{sortUser.getClass(row.pid)}}" ng-click="sortUser.toggle(row.pid)"></i>
				</th>
			</tr>
		</thead>
		<tbody>
			<tr ng-repeat='row in data' ng-if='!(startTime && row.submitTime < startTime) || show_previous'>
				<td><span class='label oj-medal' ng-class="row.rank==1?'label-warning':(row.rank<=3?'label-info':'')">{{row.rank}}</span></td>
				<td><a href='#users/{{row.name}}'><span class='label label-info'>{{row.name}}</span></a></td>
				<td>
					<span class='badge badge-info'>{{row.score}}</span><!-- to remove spaces
				 --><sup ng-if='est[row.uid]'><span class='badge'>{{est[row.uid]['sum']}}</span></sup>
				</td>
				<td ng-if='oi' ng-repeat='prob in info.problemset' style='text-align:center'>
					<a ng-if='isset(row.acList[prob.pid])' href='#main/code/{{row.attempt[prob.pid]}}'>
						<span ng-class='{badge:true, "badge-important":!row.acList[prob.pid], "badge-success":row.acList[prob.pid]}'>
							{{row.acList[prob.pid]}}
						</span><!-- to remove spaces
				 --></a><!-- to remove spaces
				 --><sup ng-if='est[row.uid] && isset(est[row.uid][prob.pid])'><!-- to remove spaces
					 --><span class='badge'>{{est[row.uid][prob.pid]}}</span>
					<sup>
				</td>
				<td ng-if-start='acm'><span class='badge badge-info'>{{row.penalty}}</span></td>
				<td ng-if-end ng-repeat='prob in info.problemset' style='text-align:center'>
					<span ng-if='row.attempt[prob.pid]'>
						<span ng-if='isset(row.acList[prob.pid])' class='badge badge-success'>
							{{row.attempt[prob.pid]}}/{{row.acList[prob.pid]}}
						</span>
						<span ng-if='!isset(row.acList[prob.pid])' class='badge badge-important'>
							-{{row.attempt[prob.pid]}}
						</span>
					</span>
				</td>
			</tr>
		</tbody>
	</table>
</div>

<iframe id="downloader" style="display:none"></iframe>

<script>
	// place this after all js code
	// have to do this because the page is loaded via AJAX
	$(document).ready(function() {
		angular.bootstrap($('#standing-app'), ['appStanding']);
	});
</script>

