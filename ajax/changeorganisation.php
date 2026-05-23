<?php require_once('../config.php');
if(!is_superadmin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: ../index.php');
    exit;
}
if(isset($_POST['value'])){
    $_SESSION['organisation'] = $_POST['value'];
    
    // Automatically set the first course in the selected organisation as default (if available)
    $courses = get_courses_by_organisation($_POST['value']);
    if (!empty($courses)) {
        $_SESSION['course'] = $courses[0]['id'];
        error_log("Organisation changed to {$_POST['value']}, automatically set course to {$courses[0]['id']}");
    } else {
        // If no courses found, set course to null (allow operation without course)
        $_SESSION['course'] = null;
        error_log("Organisation changed to {$_POST['value']}, but no courses found - set course to null");
    }
    

    echo "organisation sat og første hold valgt (hvis tilgængeligt)";
}
?>