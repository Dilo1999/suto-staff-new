<?php

if (isset($_GET['id'])) {

	$id = strip_tags($_GET['id']);
	try {
		$db = new PDO('mysql:host=localhost;dbname=litusgro_automobiles_haab;charset=utf8', 'litusgro_admin', 'Litusadmin@123$');
		//$db = new PDO('mysql:host=localhost;dbname=litus;charset=utf8', 'root', 'root');
		$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		$db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
	} catch (PDOException $ex) {
		echo "An Error Occured";
	}

	$sql = "SELECT * FROM people WHERE nid=:id LIMIT 1";
	$q = $db->prepare($sql);
	$q->execute(array(':id' => $id));
	$rows = $q->fetchAll(PDO::FETCH_OBJ);
	foreach ($rows as $obj) {

		$var[] = $obj;
	}

	echo '{"product":' . json_encode($var) . '}';
}
