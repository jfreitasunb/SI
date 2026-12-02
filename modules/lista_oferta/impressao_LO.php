<?php
require_once 'conf/default.php';

require_once $ROOT_PATH.'utils/moduleUT.php';

require_once $ROOT_PATH.'modelController/semesterMC.php';
require_once $ROOT_PATH.'modelController/offerListTemporaryMC.php';
require_once $ROOT_PATH.'modelController/grantedCreditsMC.php';
require_once $ROOT_PATH.'modelController/userMC.php';

require_once $ROOT_PATH.'utils/magisterialUT.php';
require_once $ROOT_PATH.'utils/utilUT.php';

require_once $ROOT_PATH.'viewController/activityList/LOMainVC.php';


ModuleUT::validateUserModule($ID_MODULE);

$semesterMC = new SemesterMC();
$semesters = $semesterMC->allSemesters();

if ($_GET && isset($_GET["semester"])) {
	$semesterData = explode("-", (string)$_GET["semester"]);
	$semester = new SemesterTO();
	$semester->year = (int)(isset($semesterData[0]) ? $semesterData[0] : 0);
	$semester->semester = (int)(isset($semesterData[1]) ? $semesterData[1] : 0);
} else {
	$semester = $semesters[0];
}


$order = false;
if ($_GET && isset($_GET["order"])) {
	$order = true;
}

$oltMC = new OfferListTemporaryMC();
$offerList = $oltMC->getListWithDisciplineOfSemesterAndDiscipline($semester);
$offerList = MagisterialUT::adjustClassList($offerList);

$userMC = new userMC();
$professorList = $userMC->activeTeachersList();
$professorList = UtilUT::changeKey($professorList);

foreach ($professorList as $professor) {
	$professor->credits_total = 0;
}


foreach ($offerList as $offer) {
	$obj = new stdClass();
	$obj->activity = "Graduação";
	$obj->description = $offer->discipline_name;
	$obj->code = $offer->discipline_id;
	$obj->class = $offer->class;
	$obj->period = $offer->period;
	$obj->schedule = $offer->schedule;
	$obj->credits = $offer->discipline_credits;

	// PHP 8: professor fora da lista de ativos (ou turma sem professor) e ignorado,
	// em vez de criar um registro "fantasma" sem nome como no PHP 7.
	if (!isset($professorList[$offer->professor])) {
		continue;
	}
	$professorList[$offer->professor]->credits_total += $offer->discipline_credits;
	$professorList[$offer->professor]->activity[] = $obj;
	unset($obj);
}



$gcMC = new GrantedCreditsMC();
$grantedCreditsList = $gcMC->listBySemester($semester);

$gcMC->completeActivityDescription($grantedCreditsList);

$vc = new LOMainVC();
$vc->setOrder($order);
$vc->setSemester($semester);
$vc->fillSemestersList($semesters, $semester);

if (count($grantedCreditsList)) {
	foreach ($grantedCreditsList as $grantedCredit) {
		$obj = new stdClass();
		if (strcmp($grantedCredit->activity, GrantedCreditsDAO::ACTIVITY_POST_CLASS) == 0) {
			$obj->activity = "Pós-Graduação";
			$obj->description = $grantedCredit->discipline_name;
			$obj->code = $grantedCredit->extra;
		} else {
			$obj->activity = $grantedCredit->group_description;
			$obj->description = $grantedCredit->activity_description;
		}
		$obj->credits = round($grantedCredit->credits, 2);

		if ($grantedCredit->group_id == 10) {
			if (!isset($professorList[$grantedCredit->teacher])) {
			continue;
		}
		$professorList[$grantedCredit->teacher]->credits_total += $obj->credits;
			$professorList[$grantedCredit->teacher]->activity[] = $obj;
		}
		
		unset($obj);
	}

	if ($order) {
		usort($professorList, function($a, $b)
		{
			if ($a->credits_total == $b->credits_total) {
				return strcmp("$a->name $a->last_name", "$b->name $b->last_name");
			}
		    return $a->credits_total <=> $b->credits_total;
		});
	}

	if ($_GET && isset($_GET["csv"])) {
		$file = "lista_de_atividade_".(int)$semester->year."_".(int)$semester->semester.".csv";
		while (ob_get_level() > 0) { ob_end_clean(); }
		header('Content-Type: text/csv; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . $file . '"');
		header('X-Content-Type-Options: nosniff');

		// Exporta so os professores marcados na tela (?professors=1,2,3)
		if (isset($_GET["professors"]) && is_string($_GET["professors"])) {
			$selectedIds = array_filter(array_map('intval', explode(",", $_GET["professors"])));
			$professorList = array_filter($professorList, function($professor) use ($selectedIds) {
				return in_array((int) $professor->id, $selectedIds, true);
			});
		}

		$output = fopen('php://output', 'w');
		fwrite($output, "\xEF\xBB\xBF");

		fputcsv($output, array('Professor','Atividade','Descrição','Código','Turma','Turno','Horários','Carga','Total'));

		foreach ($professorList as $professor) {

			$name = "$professor->name $professor->last_name";
			$credits = "$professor->credits_total";
			if (isset($professor->activity)) {
				foreach ($professor->activity as $activity) {
					fputcsv($output, array_map('csv_celula_segura', array($name,"$activity->activity","$activity->description","$activity->code","$activity->class","$activity->period","$activity->schedule","$activity->credits",$credits)));
					$name = " ";
					$credits = '';
				}
			} else {
				fputcsv($output, array_map('csv_celula_segura', array($name,'','','','','','','',$credits)));
			}
		}

		exit();
	}

	$vc->fillActivityList($professorList);
} else {
	$vc->setEmpty();
}


$vc->close();