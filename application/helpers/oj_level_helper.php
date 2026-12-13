<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

// 用户等级档位（#149 / #150 / #155）：唯一阈值定义，等级与进度函数共用，避免两处表漂移
// thr: 通过题数达到该阈值进入该档；lv/name/color 对应等级
function oj_level_tiers(){
	return array(
		array('thr'=>0,   'lv'=>1, 'name'=>'见习新手', 'color'=>'#8a939d'),
		array('thr'=>1,   'lv'=>2, 'name'=>'入门学徒', 'color'=>'#2f6f9f'),
		array('thr'=>5,   'lv'=>3, 'name'=>'刷题新人', 'color'=>'#6a9a3d'),
		array('thr'=>20,  'lv'=>4, 'name'=>'进阶选手', 'color'=>'#2f9f9f'),
		array('thr'=>50,  'lv'=>5, 'name'=>'刷题达人', 'color'=>'#f0ad4e'),
		array('thr'=>100, 'lv'=>6, 'name'=>'算法能手', 'color'=>'#7b5ec7'),
		array('thr'=>200, 'lv'=>7, 'name'=>'竞赛强手', 'color'=>'#c0392b'),
		array('thr'=>500, 'lv'=>8, 'name'=>'传奇大佬', 'color'=>'#b8860b'),
	);
}

// 按通过题数划分用户等级（#149）
function oj_level($solved){
	$solved = (int)$solved;
	$tiers = oj_level_tiers();
	$current = $tiers[0];
	foreach ($tiers as $t){
		if ($solved >= $t['thr']) $current = $t; else break;
	}
	return array('lv'=>$current['lv'], 'name'=>$current['name'], 'color'=>$current['color']);
}

// 题目难度标签（按通过率，#150）：>=50% 简单，20%-50% 中等，<20% 困难，无提交未评级
function oj_diff($solved, $submit){
	$submit = (int)$submit; $solved = (int)$solved;
	if ($submit <= 0) return '<span class="label">未评级</span>';
	$r = $solved * 100 / $submit;
	if ($r >= 50) return '<span class="label label-success">简单</span>';
	if ($r >= 20) return '<span class="label label-warning">中等</span>';
	return '<span class="label label-important">困难</span>';
}

// 距下一等级的进度（#155）：返回下一阈值/名称/百分比，已达最高等级 max=true
function oj_level_progress($solved){
	$solved = (int)$solved;
	$tiers = oj_level_tiers();
	$n = count($tiers);
	for ($i = 1; $i < $n; $i++){
		if ($solved < $tiers[$i]['thr']){
			$from = $tiers[$i-1]['thr'];
			$to = $tiers[$i]['thr'];
			$pct = ($to > $from) ? round(($solved - $from) * 100 / ($to - $from)) : 0;
			return array('next'=>$to, 'nextName'=>$tiers[$i]['name'], 'from'=>$from, 'pct'=>max(0,min(100,$pct)), 'max'=>false);
		}
	}
	return array('next'=>null, 'nextName'=>null, 'from'=>$tiers[$n-1]['thr'], 'pct'=>100, 'max'=>true);
}


// 热力图颜色分级（#185）：按当天提交次数分档
function oj_heat_color($n){
	$n = (int)$n;
	if ($n <= 0) return '#ebedf0';
	if ($n <= 2) return '#9be9a2';
	if ($n <= 5) return '#7bc96f';
	if ($n <= 9) return '#55a34e';
	return '#2d7a35';
}
