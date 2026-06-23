<?php 

include 'dbConfig.php'; 


$query = "SELECT * from tastytime()";
$result = $db->query($query);
if ($result) {
    $row = $result->fetch_row();
    echo "Currently connected to database: " . $row[0];
} else {
    echo "Error connecting to database: " . $db->error;
}
?>
