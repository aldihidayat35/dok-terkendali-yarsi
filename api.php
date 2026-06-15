<?php
include "config.php";
header("Content-Type:application/json");

$q=mysqli_query($conn,"SELECT * FROM sop");
$data=[];
while($r=mysqli_fetch_assoc($q)){
$data[]=$r;
}
echo json_encode($data);
