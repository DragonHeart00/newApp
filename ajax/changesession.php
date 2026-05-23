<?php require_once('../config.php');
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: ../index.php');
    exit;
}
if(isset($_POST['value'])){
    $_SESSION['course'] = $_POST['value'];
    echo "Session sat";
}
 var_dump($_POST);
?>