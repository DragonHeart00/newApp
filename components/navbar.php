<?php
// Get current page for active state
$current_page = isset($_GET['page']) ? $_GET['page'] : 'index';

// Get user data
if($_SESSION['usertype'] == 1){
    //user (student)
    $course = isset($_SESSION['course']) && $_SESSION['course'] ? get_course($_SESSION['course']) : null;
    $lessons = isset($_SESSION['course']) && $_SESSION['course'] ? get_lessons($_SESSION['course']) : [];
}else{
    //admin/teacher - no course check
    $course = isset($_SESSION['course']) && $_SESSION['course'] ? get_course($_SESSION['course']) : null;
    $lessons = isset($_SESSION['course']) && $_SESSION['course'] ? get_lessons($_SESSION['course']) : [];
    $courses = get_courses_by_teacherid();
}
$organisation = get_organisation($_SESSION['organisation']);
$organisations = get_organisations();
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Body padding for fixed navbar */
body {
    padding-top: 0;
}

/* Modern Navigation Styles */
.nav-container {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    z-index: 1000;
    transition: all 0.3s ease;
}

.nav-content {
    max-width: 1400px;
    margin: 0 auto;
    padding: 1rem 2rem;
    display: flex;
    align-items: center;
    gap: 2rem;
}

.nav-brand {
    display: flex;
    align-items: center;
    gap: 1rem;
    text-decoration: none;
    color: inherit;
}

.nav-brand img {
    height: 40px;
    width: auto;
    transition: all 0.3s ease;
}

.nav-brand .company-name {
    font-family: 'Noto Sans Inscriptional Pahlavi', sans-serif;
    font-weight: bold;
    font-size: 1.2rem;
    color: var(--student-primary);
}

.teacher-theme .nav-brand .company-name {
    color: var(--teacher-primary);
}

/* Desktop Navigation Links */
.nav-desktop-links {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-left: 2rem;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    border-radius: 8px;
    color: var(--student-primary);
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.teacher-theme .nav-link {
    color: var(--teacher-primary);
}

.nav-link i {
    font-size: 1rem;
}

.nav-link:hover {
    background: rgba(40, 167, 69, 0.1);
    color: var(--student-primary);
}

.teacher-theme .nav-link:hover {
    background: rgba(0, 123, 255, 0.1);
    color: var(--teacher-primary);
}

.nav-link.active {
    background: var(--student-primary);
    color: white;
}

.teacher-theme .nav-link.active {
    background: var(--teacher-primary);
    color: white;
}

.nav-link.active:hover {
    background: var(--student-primary-dark);
}

.teacher-theme .nav-link.active:hover {
    background: var(--teacher-primary-dark);
}

/* Hide desktop links on mobile/tablet */
@media (max-width: 1200px) {
    .nav-desktop-links {
        display: none;
    }
}

.nav-menu {
    display: none; /* Hidden by default on desktop */
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    width: 100%;
    height: 100vh;
    background: var(--student-gradient-main);
}

.teacher-theme .nav-menu {
    background: var(--teacher-gradient-main);
    backdrop-filter: blur(10px);
    flex-direction: column;
    justify-content: space-between;
    padding: 2rem;
    transform: translateX(-100%);
    transition: transform 0.3s ease;
    z-index: 1040;
    overflow-y: auto;
}

.nav-menu.active {
    display: flex;
    transform: translateX(0);
}

.nav-menu-left {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 1rem;
    flex: 1;
}

.nav-menu-right {
    margin-left: auto;
}

.nav-menu-admin,
.nav-menu-selector {
    display: none; /* Hidden on desktop */
}

/* Mobile menu spacing - consistent for all sections */
.nav-menu-left .nav-item,
.nav-menu-admin .nav-item {
    margin-bottom: 0;
}

/* Grid layout for mobile menu items */
@media (max-width: 1200px) {
    .nav-menu-left {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
    }
    
    .nav-menu-admin {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
    }
    
    .nav-menu-section-title {
        grid-column: 1 / -1; /* Span across all columns */
    }
    
    .nav-menu-divider {
        grid-column: 1 / -1; /* Span across all columns */
    }
    
    .nav-selector-wrapper {
        grid-column: 1 / -1; /* Span across all columns */
    }
}

.nav-menu-divider {
    height: 1px;
    background: rgba(255, 255, 255, 0.2);
    margin: 0.75rem 0;
}

.nav-menu-section-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: rgba(255, 255, 255, 0.7);
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 0.3rem 0.75rem;
    margin-bottom: 0.3rem;
}

.nav-selector-wrapper {
    padding: 0 1rem;
}

.nav-select {
    width: 100%;
    padding: 0.75rem 1rem;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    border-radius: 10px;
    color: white;
    font-size: 0.95rem;
    font-weight: 500;
    transition: all 0.3s ease;
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 12 12'%3E%3Cpath fill='white' d='M6 9L1 4h10z'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    padding-right: 2.5rem;
}

.nav-select:focus {
    outline: none;
    background: rgba(255, 255, 255, 0.15);
    border-color: rgba(255, 255, 255, 0.4);
}

.nav-select option {
    background: #2c5530;
    color: white;
    padding: 0.5rem;
}

.nav-item {
    position: relative;
    padding: 0.6rem 1rem;
    border-radius: 8px;
    color: white;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.15);
    text-decoration: none;
    transition: all 0.3s ease;
    font-weight: 500;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    white-space: nowrap;
}

.nav-item i {
    font-size: 0.9rem;
    width: 1.1rem;
    text-align: center;
    color: white;
}

.nav-item span {
    position: relative;
}

.nav-item:hover {
    background: rgba(255, 255, 255, 0.2);
    transform: translateX(5px);
    border-color: rgba(255, 255, 255, 0.3);
    text-decoration: none;
}

.nav-item.active {
    background: rgba(255, 255, 255, 0.25);
    color: white !important;
    border: 2px solid rgba(255, 255, 255, 0.4);
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
}

.nav-item.active:hover {
    background: rgba(255, 255, 255, 0.3);
}

.nav-item.active i {
    color: white !important;
}

.nav-item.elevliste {
    background: #2c5530;
    color: white;
    padding: 0.75rem 1.5rem;
}

.nav-item.elevliste:hover {
    background: #234226;
}

.nav-item.elevliste i {
    color: white;
}

.nav-user {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-left: auto;
}

.nav-user-info {
    text-align: right;
}

.nav-user-name {
    font-weight: 600;
    color: #2c5530;
}

.nav-user-role {
    font-size: 0.875rem;
    color: #6c757d;
}

.nav-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-left: 0.5rem;
}

.nav-button {
    padding: 0.75rem 1.25rem;
    border-radius: 8px;
    border: 1px solid #e9ecef;
    background: #f8f9fa;
    color: #2c5530;
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 1rem;
    font-weight: 500;
}

.nav-button:hover {
    background: #e9ecef;
}

.nav-button.primary {
    background: #2c5530;
    color: white;
}

.nav-button.primary:hover {
    background: #234226;
}

.course-selector {
    position: relative;
}

.course-selector select {
    padding: 0.75rem 2.5rem 0.75rem 1.25rem;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    background: white;
    color: #2c5530;
    font-size: 1rem;
    cursor: pointer;
    appearance: none;
    width: 220px;
    font-weight: 500;
}

.course-selector::after {
    content: '';
    position: absolute;
    right: 1rem;
    top: 50%;
    transform: translateY(-50%);
    border-left: 5px solid transparent;
    border-right: 5px solid transparent;
    border-top: 5px solid #2c5530;
    pointer-events: none;
}

/* Dropdown menu */
.nav-dropdown {
    position: absolute;
    top: 100%;
    left: 0;
    background: white;
    border-radius: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    min-width: 200px;
    z-index: 1000;
    display: none;
}

.nav-dropdown-item {
    display: block;
    padding: 0.75rem 1rem;
    color: #2c5530;
    text-decoration: none;
    transition: all 0.2s ease;
}

.nav-dropdown-item:hover {
    background: rgba(44, 85, 48, 0.1);
    color: #2c5530;
}

/* Mobile menu */
.nav-mobile-trigger {
    display: none;
    padding: 0.75rem;
    background: none;
    border: none;
    cursor: pointer;
}

.nav-mobile-trigger i {
    font-size: 1.5rem;
    color: #2c5530;
}

/* Show mobile trigger up to 1200px */
@media (max-width: 1200px) {
    .nav-mobile-trigger {
        display: block;
    }
}

/* Menu overlay backdrop - hidden since menu is full width */
.nav-overlay {
    display: none;
}

/* Large Tablet - 1024px and below */
@media (max-width: 1024px) {
    .nav-content {
        padding: 0.75rem 1.5rem;
    }
}

/* Desktop - hide nav-menu-right */
@media (min-width: 1201px) {
    .nav-menu-right {
display: none !important;
    }
}

/* Tablet - 1200px and below */
@media (max-width: 1200px) {
    body {
        padding-top: 0;
    }
    
    .nav-content {
        padding: 0.5rem 1rem;
        gap: 0.75rem;
    }
    
    .nav-brand img {
        height: 35px;
    }
    
    .nav-brand .company-name {
        font-size: 1rem;
    }
    
    .nav-user {
        display: flex;
        flex: 1;
        margin: 0 auto;
    }
    
    .nav-actions {
        display: none;
    }
    
    .nav-mobile-trigger {
        display: block;
        margin-left: auto;
    }

    .nav-menu {
        display: flex; /* Always flex on mobile */
        position: fixed;
        top: 60px;
        left: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        height: calc(100vh - 60px);
        height: calc(var(--vh, 1vh) * 100 - 60px);
        height: calc(100dvh - 60px);
        background: linear-gradient(135deg, rgba(44, 85, 48, 0.98) 0%, rgba(61, 107, 64, 0.98) 100%);
        backdrop-filter: blur(20px);
        padding: 0.85rem;
        padding-bottom: calc(0.85rem + env(safe-area-inset-bottom, 20px));
        flex-direction: column;
        align-items: stretch;
        justify-content: flex-start;
        gap: 0.35rem;
        transform: translateX(-100%);
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: none;
        overflow-y: auto;
        z-index: 999;
    }

    .nav-menu.active {
        transform: translateX(0);
    }

    .nav-menu-left,
    .nav-menu-right {
        width: 100%;
        margin: 0;
    }

    .nav-menu-left {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
        flex: 1;
        overflow-y: auto;
    }
    
    .nav-menu-right {
        margin-top: auto;
        padding-bottom: calc(15px + env(safe-area-inset-bottom, 30px));
        min-height: calc(50px + env(safe-area-inset-bottom, 30px));
        display: flex;
        align-items: center;
        justify-content: center;
        grid-column: 1 / -1; /* Span across all columns */
    }
    
    .nav-menu-admin,
    .nav-menu-selector {
        display: grid; /* Show admin menu and selector on mobile */
        grid-template-columns: 1fr 1fr;
        gap: 0.5rem;
        margin-top: 0.35rem;
    }
    
    .nav-menu-selector {
        display: block; /* Selector should be full width */
    }
    
    .nav-menu-selector .nav-selector-wrapper {
        grid-column: 1 / -1;
    }
    
    .nav-menu-section-title {
        font-size: 0.65rem;
        padding: 0.25rem 0.75rem;
        margin-bottom: 0.25rem;
    }
    
    .nav-menu-divider {
        margin: 0.5rem 0;
    }
    
    .nav-select {
        padding: 0.6rem 0.85rem;
        font-size: 0.85rem;
        border-radius: 8px;
        padding-right: 2.2rem;
        background-position: right 0.6rem center;
    }
    
    .nav-selector-wrapper {
        padding: 0 0.5rem;
    }
    
    .admin-dropdown-desktop {
        display: none !important; /* Hide desktop dropdown on mobile */
    }
    
    .nav-menu-right {
        flex-shrink: 0;
        padding-top: 0.75rem;
        border-top: 1px solid rgba(255, 255, 255, 0.2);
        margin-top: 0.5rem;
    }
    
    .nav-menu-right .nav-button {
        width: 100%;
        padding: 0.75rem;
        font-size: 0.85rem;
        background: rgba(255, 255, 255, 0.1);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.2);
        border-radius: 8px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        margin-bottom: 8px;
    }
    
    .nav-menu-right .nav-button:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: scale(1.02);
        border-color: rgba(255, 255, 255, 0.4);
    }

    .nav-item {
        padding: 0.55rem 0.75rem;
        width: 100%;
        justify-content: center;
        text-align: center;
        font-size: 0.8rem;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.1);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.2);
        color: white;
        transition: all 0.3s ease;
        flex-direction: column;
        gap: 0.3rem;
    }
    
    .nav-item i {
        font-size: 1rem;
        margin-right: 0;
    }
    
    .nav-item span {
        font-size: 0.75rem;
        line-height: 1.2;
    }
    
    .nav-item:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: scale(1.02);
    }
    
    .nav-item span {
        display: inline;
    }
    
    .nav-item.active {
        background: rgba(255, 255, 255, 0.25);
        border: 2px solid rgba(255, 255, 255, 0.4);
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
    }
    
    .nav-item i {
        font-size: 0.9rem;
        margin-right: 0.5rem;
    }
}

/* Small Tablet / Large Phone - 640px and below */
@media (max-width: 640px) {
    .nav-content {
        padding: 0.45rem 0.85rem;
    }
    
    .nav-brand img {
        height: 32px;
    }
    
    .nav-brand .company-name {
        font-size: 0.95rem;
    }
    
    .nav-menu {
        padding: 1rem;
    }
    
    .nav-item {
        font-size: 0.8rem;
        padding: 0.5rem 0.7rem;
    }
    
    .nav-item i {
        font-size: 0.95rem;
        margin-right: 0;
    }
    
    .nav-item span {
        font-size: 0.7rem;
    }
}

/* Mobile - 480px and below */
@media (max-width: 480px) {
    body {
        padding-top: 0;
    }
    
    .nav-brand .company-name {
        display: none;
    }
    
    .nav-brand img {
        height: 28px;
    }
    
    .nav-content {
        padding: 0.35rem 0.65rem;
        gap: 0.5rem;
    }
    
    .nav-user-name {
        font-size: 0.85rem;
    }
    
    .nav-user-role {
        font-size: 0.75rem;
    }
    
    .nav-button {
        padding: 0.45rem 0.65rem;
        font-size: 0.85rem;
    }
    
    .nav-menu {
        top: 50px;
        height: calc(100vh - 50px);
        width: 100%;
        padding: 1rem;
    }

    
    .nav-item {
        font-size: 0.75rem;
        padding: 0.5rem 0.65rem;
    }
    
    .nav-item i {
        font-size: 0.9rem;
        margin-right: 0;
    }
    
    .nav-item span {
        font-size: 0.65rem;
    }
}

/* Extra Small Mobile - 375px and below */
@media (max-width: 375px) {
    .nav-content {
        padding: 0.3rem 0.5rem;
        gap: 0.4rem;
    }
    
    .nav-brand img {
        height: 26px;
    }
    
    .nav-user-name {
        font-size: 0.8rem;
    }
    
    .nav-user-role {
        font-size: 0.7rem;
    }
    
    .nav-button {
        padding: 0.4rem 0.55rem;
        font-size: 0.8rem;
    }
    
    .nav-menu {
        padding: 0.85rem;
        top: 48px;
        height: calc(100vh - 48px);
    }
    
    .nav-item {
        font-size: 0.7rem;
        padding: 0.45rem 0.6rem;
        border-radius: 8px;
    }
    
    .nav-item i {
        font-size: 0.85rem;
        margin-right: 0;
    }
    
    .nav-item span {
        font-size: 0.6rem;
    }
}
</style>

<div class="nav-container <?php echo ($_SESSION['usertype'] == 1) ? 'student-theme' : 'teacher-theme'; ?>">
    <div class="nav-content">
        <a href="index.php?page=dashboard" class="nav-brand">
            <img src="assets/img/logo-koranrejsen.png" alt="<?php echo $organisation['name']; ?>">
            <span class="company-name"><?php echo $organisation['name']; ?></span>
        </a>

        <!-- Desktop Navigation -->
        <nav class="nav-desktop-links">
            <?php if(is_student()){ ?>
                <a href="index.php" class="nav-link <?php echo $current_page === 'index' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Hjem</span>
                </a>
                <a href="index.php?page=student_homework" class="nav-link <?php echo $current_page === 'student_homework' ? 'active' : ''; ?>">
                    <i class="fas fa-tasks"></i>
                    <span>Afleveringer</span>
                </a>
                <a href="index.php?page=student_lessons" class="nav-link <?php echo $current_page === 'student_lessons' ? 'active' : ''; ?>">
                    <i class="fas fa-book"></i>
                    <span>Lektioner</span>
                </a>
            <?php } else { ?>
                <a href="index.php" class="nav-link <?php echo $current_page === 'index' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i>
                    <span>Hjem</span>
                </a>
                <a href="index.php?page=homework" class="nav-link <?php echo $current_page === 'homework' ? 'active' : ''; ?>">
                    <i class="fas fa-tasks"></i>
                    <span>Afleveringer</span>
                </a>
                <a href="index.php?page=create_homework" class="nav-link <?php echo $current_page === 'create_homework' ? 'active' : ''; ?>">
                    <i class="fas fa-plus"></i>
                    <span>Opret Aflevering</span>
                </a>
                <a href="index.php?page=lessons" class="nav-link <?php echo $current_page === 'lessons' ? 'active' : ''; ?>">
                    <i class="fas fa-book"></i>
                    <span>Lektioner</span>
                </a>
                <a href="index.php?page=word_library" class="nav-link <?php echo in_array($current_page, ['word_library', 'word_library_category'], true) ? 'active' : ''; ?>">
                    <i class="fas fa-book-open"></i>
                    <span>Ord-bibliotek</span>
                </a>
            <?php } ?>
        </nav>

        <div class="nav-user">
            <div class="nav-user-info">
                <div class="nav-user-name"><?php echo $_SESSION['first_name']; ?></div>
                <div class="nav-user-role">
                    <?php echo is_student() ? (!empty($course['name']) ? $course['name'] : 'Intet hold') : 
                        'Administrator ' . (!empty($course['name']) ? $course['name'] : ': Intet hold tildelt'); ?>
                </div>                            
            </div>
        </div>

        <button class="nav-mobile-trigger">
            <i class="fas fa-bars"></i>
        </button>

        <div class="nav-actions">
            <?php if(is_admin()){ ?>
                <div class="course-selector">
                    <select id="teamSelect" onchange="changeTeam(this.value)">
                        <?php foreach ($courses as $courseids) {
                            $courselist = get_course($courseids['id']);
                            echo '<option value="'.$courselist['id'].'" '.($courselist['id'] == $_SESSION['course'] ? 'selected' : '').'>'.$courselist['name'].'</option>';
                        } ?>
                    </select>
                </div>
            <?php } ?>

            <?php if(is_superadmin()){ ?>
                <button class="nav-button" id="toggleAdminMenu">
                    <i class="fas fa-cog"></i>
                    Admin
                </button>
            <?php } ?>

            <button class="nav-button" onclick="window.location.href='logout.php';">
                <i class="fas fa-sign-out-alt"></i>
            </button>
        </div>

        <div class="nav-overlay"></div>

        <nav class="nav-menu">
            <?php if(is_student()){ ?>
                <!-- Student menu -->
                <div class="nav-menu-left">
                    <a href="index.php" class="nav-item <?php echo $current_page === 'index' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Hjem</span>
                    </a>
                    <a href="index.php?page=student_homework" class="nav-item <?php echo $current_page === 'student_homework' ? 'active' : ''; ?>">
                        <i class="fas fa-tasks"></i>
                        <span>Afleveringer</span>
                    </a>
                    <a href="index.php?page=student_lessons" class="nav-item <?php echo $current_page === 'student_lessons' ? 'active' : ''; ?>">
                        <i class="fas fa-book"></i>
                        <span>Lektioner</span>
                    </a>
                </div>
                
                <!-- Student menu footer -->
                <div class="nav-menu-right">
                    
            <button class="nav-button" onclick="window.location.href='logout.php';">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </div>
            <?php } else { ?>
                <!-- Teacher menu - left side -->
                <div class="nav-menu-left">
                    <a href="index.php" class="nav-item <?php echo $current_page === 'index' ? 'active' : ''; ?>">
                        <i class="fas fa-home"></i>
                        <span>Hjem</span>
                    </a>

                    <a href="index.php?page=homework" class="nav-item <?php echo $current_page === 'homework' ? 'active' : ''; ?>">
                        <i class="fas fa-list-ul"></i>
                        <span>Afleveringer</span>
                    </a>

                    <a href="index.php?page=create_homework" class="nav-item <?php echo $current_page === 'create_homework' ? 'active' : ''; ?>">
                        <i class="fas fa-plus"></i>
                        <span>Opret Aflevering</span>
                    </a>

                    <a href="index.php?page=lessons" class="nav-item <?php echo $current_page === 'lessons' ? 'active' : ''; ?>">
                        <i class="fas fa-book"></i>
                        <span>Lektioner</span>
                    </a>

                    <a href="index.php?page=word_library" class="nav-item <?php echo in_array($current_page, ['word_library', 'word_library_category'], true) ? 'active' : ''; ?>">
                        <i class="fas fa-book-open"></i>
                        <span>Ord-bibliotek</span>
                    </a>
                </div>

                <!-- Admin Menu Section (Mobile Only) -->
                <?php if(is_superadmin()){ ?>
                <div class="nav-menu-admin">
                    <div class="nav-menu-divider"></div>
                    <div class="nav-menu-section-title">
                        <i class="fas fa-cog"></i>
                        <span>Admin</span>
                    </div>
                    
                    <a href="index.php?page=admin_users" class="nav-item">
                        <i class="fas fa-users-cog"></i>
                        <span>Administrer Lærere</span>
                    </a>
                    <a href="index.php?page=admin_students" class="nav-item">
                        <i class="fas fa-user-graduate"></i>
                        <span>Administrer Studerende</span>
                    </a>
                    <a href="index.php?page=admin_teachers_courses" class="nav-item">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <span>Administrer kursus tilknytning</span>
                    </a>
                    <a href="index.php?page=admin_organisations" class="nav-item">
                        <i class="fas fa-building"></i>
                        <span>Administrer organisationer</span>
                    </a>
                    <a href="index.php?page=admin_courses" class="nav-item">
                        <i class="fas fa-graduation-cap"></i>
                        <span>Administrer hold</span>
                    </a>
                </div>
                <?php } ?>

                <!-- Course/Team Selector (Mobile Only) - Shown for all admins -->
                <?php if(is_admin()){ ?>
                <div class="nav-menu-selector">
                    <div class="nav-menu-divider"></div>
                    <div class="nav-menu-section-title">
                        <i class="fas fa-users"></i>
                        <span>Skift Hold</span>
                    </div>
                    <div class="nav-selector-wrapper">
                        <select id="teamSelectMobile" class="nav-select" onchange="changeTeam(this.value)">
                            <?php foreach ($courses as $courseids) {
                                $courselist = get_course($courseids['id']);
                                echo '<option value="'.$courselist['id'].'" '.($courselist['id'] == $_SESSION['course'] ? 'selected' : '').'>'.$courselist['name'].'</option>';
                            } ?>
                        </select>
                    </div>
                </div>
                <?php } ?>
                
                <!-- Organization Selector for Super Admin (Mobile Only) -->
                <?php if(is_superadmin()){ ?>
                <div class="nav-menu-selector">
                    <div class="nav-menu-divider"></div>
                    <div class="nav-menu-section-title">
                        <i class="fas fa-building"></i>
                        <span>Skift Organisation</span>
                    </div>
                    <div class="nav-selector-wrapper">
                        <select id="organisationSelectMobile" class="nav-select" onchange="changeOrganisation(this.value)">
                            <option value="">Vælg organisation</option>
                            <?php foreach ($organisations as $org) {
                                echo '<option value="'.$org['id'].'" '.($org['id'] == $_SESSION['organisation'] ? 'selected' : '').'>'.$org['name'].'</option>';
                            } ?>
                        </select>
                    </div>
                </div>
                <?php } ?>

                <!-- Teacher menu footer -->
                <div class="nav-menu-right">
                    <button class="nav-button" onclick="window.location.href='logout.php';">
                        <i class="fas fa-sign-out-alt"></i>
                    </button>
                </div>
            <?php } ?>
        </nav>
    </div>

    <?php if(is_superadmin()){ ?>
        <div id="adminMenu" class="admin-dropdown-desktop" style="display: none; position: absolute; right: 1rem; top: 100%; background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 1rem; min-width: 250px; z-index: 1000;">
            <a href="index.php?page=admin_users" class="nav-dropdown-item">
                <i class="fas fa-users-cog"></i> Administrer Lærere
            </a>
            <a href="index.php?page=admin_students" class="nav-dropdown-item">
                <i class="fas fa-user-graduate"></i> Administrer Studerende
            </a>
            <a href="index.php?page=admin_teachers_courses" class="nav-dropdown-item">
                <i class="fas fa-chalkboard-teacher"></i> Administrer kursus tilknytning
            </a>
            <a href="index.php?page=admin_organisations" class="nav-dropdown-item">
                <i class="fas fa-building"></i> Administrer organisationer
            </a>
            <a href="index.php?page=admin_courses" class="nav-dropdown-item">
                <i class="fas fa-graduation-cap"></i> Administrer hold
            </a>

            <div class="course-selector" style="margin-top: 1rem;">
                <select id="organisationSelect" style="width: 100%;">
                    <option value="">Vælg organisation</option>
                    <?php foreach ($organisations as $org) {
                        echo '<option value="'.$org['id'].'" '.($org['id'] == $_SESSION['organisation'] ? 'selected' : '').'>'.$org['name'].'</option>';
                    } ?>
                </select>
            </div>
        </div>
    <?php } ?>
</div>

<script>
// Mobile menu toggle
const navMenu = document.querySelector('.nav-menu');
const navOverlay = document.querySelector('.nav-overlay');
const navTrigger = document.querySelector('.nav-mobile-trigger');

navTrigger.addEventListener('click', function() {
    navMenu.classList.toggle('active');
    navOverlay.classList.toggle('active');
});

// Close menu when clicking overlay
navOverlay.addEventListener('click', function() {
    navMenu.classList.remove('active');
    navOverlay.classList.remove('active');
});

// Lektioner dropdown removed - now direct link

<?php if(is_superadmin()){ ?>
// Admin menu toggle
document.getElementById('toggleAdminMenu').addEventListener('click', function() {
    var menu = document.getElementById('adminMenu');
    menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
});

// Close admin menu when clicking outside
document.addEventListener('click', function(event) {
    var menu = document.getElementById('adminMenu');
    var button = document.getElementById('toggleAdminMenu');
    if (!menu.contains(event.target) && !button.contains(event.target)) {
        menu.style.display = 'none';
    }
});

// Organization change handler for desktop
document.getElementById('organisationSelect').addEventListener('change', function() {
    changeOrganisation(this.value);
});

// Organization change handler for mobile
if (document.getElementById('organisationSelectMobile')) {
    document.getElementById('organisationSelectMobile').addEventListener('change', function() {
        changeOrganisation(this.value);
    });
}

// Function to change organisation
function changeOrganisation(value) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'ajax/changeorganisation.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (this.status >= 200 && this.status < 300) {
            window.location.reload();
        }
    };
    xhr.send('value=' + encodeURIComponent(value));
}
<?php } ?>

<?php if(is_admin()){ ?>
// Team change handler
function changeTeam(value) {
    var xhr = new XMLHttpRequest();
    xhr.open('POST', 'ajax/changesession.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        if (this.status >= 200 && this.status < 300) {
            window.location.href = 'index.php?page=dashboard';
        }
    };
    xhr.send('value=' + encodeURIComponent(value));
}

// Handle mobile browser UI height changes (URL bar hiding/showing)
let viewportUpdateTimeout;
function handleMobileViewportHeight() {
    const vh = window.innerHeight * 0.01;
    document.documentElement.style.setProperty('--vh', `${vh}px`);
    
    // Also update nav menu height dynamically
    const navMenu = document.querySelector('.nav-menu');
    if (navMenu && window.innerWidth <= 1200) {
        const topOffset = 60; // navbar height
        const availableHeight = window.innerHeight - topOffset;
        navMenu.style.height = `${availableHeight}px`;
    }
}

// Debounced version for scroll events
function debounceViewportUpdate() {
    clearTimeout(viewportUpdateTimeout);
    viewportUpdateTimeout = setTimeout(handleMobileViewportHeight, 100);
}

// Call immediately to set initial values
handleMobileViewportHeight();

// Call on load and resize
document.addEventListener('DOMContentLoaded', function() {
    // Call multiple times to catch viewport changes as browser UI adjusts
    handleMobileViewportHeight();
    setTimeout(handleMobileViewportHeight, 100);
    setTimeout(handleMobileViewportHeight, 300);
    setTimeout(handleMobileViewportHeight, 500);
    
    window.addEventListener('resize', handleMobileViewportHeight);
    window.addEventListener('scroll', debounceViewportUpdate, { passive: true });
    window.addEventListener('orientationchange', () => {
        setTimeout(handleMobileViewportHeight, 100);
        setTimeout(handleMobileViewportHeight, 300);
    });
});

// Also call on window load to ensure everything is ready
window.addEventListener('load', function() {
    handleMobileViewportHeight();
    setTimeout(handleMobileViewportHeight, 100);
    setTimeout(handleMobileViewportHeight, 300);
});

<?php } ?>
</script>
