<?php



declare(strict_types=1);



require_once dirname(__DIR__) . '/includes/init.php';



$id = isset($_GET['club']) ? (int) $_GET['club'] : 0;

if ($id > 0) {

    redirect('pages/clubes.php?club=' . $id);

}



redirect('pages/clubes.php');

