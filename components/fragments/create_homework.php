<?php
// Check admin access
if(!is_admin()){
    echo "Du har ikke adgang til denne side";    
    header('Location: index.php');
    exit;
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

.assignment-card {
    background: white;
    border: 2px solid #e9ecef;
    border-radius: 15px;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.assignment-card:hover {
    transform: translateY(-8px);
    border-color: var(--teacher-primary);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15);
}

.icon-wrapper {
    padding: 15px;
    border-radius: 50%;
    background: rgba(0, 123, 255, 0.1);
    display: inline-block;
    transition: all 0.3s ease;
}

.assignment-card:hover .icon-wrapper {
    background: rgba(0, 123, 255, 0.2);
    transform: scale(1.1);
}

.assignment-card:hover .fa-file-alt {
    color: var(--teacher-primary) !important;
}

.assignment-card:hover .fa-sync-alt {
    color: #28a745 !important;
}

/* Card body animation */
.assignment-card .card-body {
    transition: all 0.3s ease;
}

.assignment-card:hover .card-body {
    padding-top: 2rem !important;
}

.create-homework-container {
    min-height: 80vh;
    background: var(--teacher-bg-main);
    padding: 2rem 0;
}
</style>

<div class="create-homework-container teacher-theme">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-6">
                <div class="card shadow-lg border-0" style="border-radius: 20px; backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.95);">
                    <div class="card-body p-5">

                        <h2 class="text-center mb-4" style="color: #333; font-weight: 600;">Vælg type af opgave</h2>
                        
                        <!-- Assignment Type Selection -->
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="assignment-card h-100" onclick="window.location.href='index.php?page=create_single_homework'">
                                    <div class="card-body text-center p-4">
                                        <div class="icon-wrapper mb-3">
                                            <i class="fas fa-file-alt fa-3x text-primary"></i>
                                        </div>
                                        <h5 class="card-title mb-3" style="color: #333; font-weight: 600;">Enkelt Lektie</h5>
                                        <p class="card-text text-muted mb-2">
                                            Opret en enkelt lektie med start dato og deadline.
                                        </p>
                                        <small class="text-muted fst-italic">Indhold tilføjes manuelt efter oprettelse.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="assignment-card h-100" onclick="window.location.href='index.php?page=create_repeating_homework'">
                                    <div class="card-body text-center p-4">
                                        <div class="icon-wrapper mb-3">
                                            <i class="fas fa-sync-alt fa-3x text-success"></i>
                                        </div>
                                        <h5 class="card-title mb-3" style="color: #333; font-weight: 600;">Gentagende Lektier</h5>
                                        <p class="card-text text-muted mb-2">
                                            Opret flere lektier baseret på ayahs eller sider.
                                        </p>
                                        <small class="text-muted fst-italic">Automatisk generering og planlægning.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Info Section -->
                        <div class="alert alert-info border-0" style="background: rgba(54, 162, 235, 0.1); border-radius: 15px;">
                            <h6 class="mb-3" style="color: #333; font-weight: 600;"><i class="fas fa-info-circle me-2"></i>Forskellen mellem de to typer:</h6>
                            <ul class="mb-0" style="color: #555;">
                                <li class="mb-2"><strong>Enkelt Lektie:</strong> Én lektie med specifik start dato og deadline. Du tilføjer indhold manuelt.</li>
                                <li><strong>Gentagende Lektier:</strong> Flere lektier baseret på Koran ayahs eller sider. Systemet genererer automatisk indhold og hjælper med planlægning.</li>
                            </ul>
                        </div>

                        <!-- Back Button -->
                        <div class="text-center mt-4">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Tilbage til hjem
                            </a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
