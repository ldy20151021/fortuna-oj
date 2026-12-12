<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

// 按通过题数划分用户等级（#149）
function oj_level($solved){
	$solved = (int)$solved;
	if ($solved >= 500) return array('lv'=>8, 'name'=>'传奇大佬', 'color'=>'#b8860b');
	if ($solved >= 200) return array('lv'=>7, 'name'=>'竞赛强手', 'color'=>'#c0392b');
	if ($solved >= 100) return array('lv'=>6, 'name'=>'算法能手', 'color'=>'#7b5ec7');
	if ($solved >= 50)  return array('lv'=>5, 'name'=>'刷题达人', 'color'=>'#f0ad4e');
	if ($solved >= 20)  return array('lv'=>4, 'name'=>'进阶选手', 'color'=>'#2f9f9f');
	if ($solved >= 5)   return array('lv'=>3, 'name'=>'刷题新人', 'color'=>'#6a9a3d');
	if ($solved >= 1)   return array('lv'=>2, 'name'=>'入门学徒', 'color'=>'#2f6f9f');
	return array('lv'=>1, 'name'=>'见习新手', 'color'=>'#8a939d');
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
	$tiers = array(
		array(0,   1,   '入门学徒'), array(1,   5,   '刷题新人'),
		array(5,   20,  '进阶选手'), array(20,  50,  '刷题达人'),
		array(50,  100, '算法能手'), array(100, 200, '竞赛强手'),
		array(200, 500, '传奇大佬')
	);
	foreach ($tiers as $t){
		if ($solved < $t[1]){
			$from = $t[0]; $to = $t[1];
			$pct = ($to > $from) ? round(($solved - $from) * 100 / ($to - $from)) : 0;
			return array('next'=>$to, 'nextName'=>$t[2], 'from'=>$from, 'pct'=>max(0,min(100,$pct)), 'max'=>false);
		}
	}
	return array('next'=>null, 'nextName'=>null, 'from'=>500, 'pct'=>100, 'max'=>true);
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
