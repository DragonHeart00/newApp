<?php
require_once('config.php');

// Check if user is logged in
if (!isset($_SESSION['userid'])) {
    header('Location: login.php');
    exit;
}

// Check if user is a student
if (is_admin()) {
    header('Location: index.php?page=index');
    exit;
}
?>

<style>
/* Include theme colors */
@import url('../assets/css/theme-colors.css');

/* Modern Container Styling - Student Theme */
.modern-container {
    background: var(--student-bg-main);
    min-height: 100vh;
    padding: 0;
}

/* Header Styling */
.modern-header {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    text-align: center;
}

/* Dashboard Grid */
.dashboard-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
    margin-bottom: 2rem;
}

/* Dashboard Cards */
.dashboard-card {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    text-align: center;
    position: relative;
    overflow: hidden;
    cursor: pointer;
    display: flex;
    flex-direction: column;
    align-items: center;
    color: inherit;
}

.dashboard-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: var(--student-bg-hover);
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 0;
}

.dashboard-card > * {
    position: relative;
    z-index: 1;
}

.dashboard-card:hover {
    transform: translateY(-6px) scale(1.02);
    box-shadow: var(--student-shadow-hover);
    border-color: rgba(40, 167, 69, 0.4);
}

.dashboard-card:hover::before {
    opacity: 1;
}

.dashboard-card:active {
    transform: translateY(-3px) scale(1.01);
    transition-duration: 0.1s;
}

.dashboard-card::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--student-gradient-main);
}

/* Card Icons */
.card-icon {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: var(--student-gradient-main);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1.5rem;
    font-size: 2rem;
    color: white;
    box-shadow: var(--student-shadow-card);
}

/* Card Content */
.card-title {
    font-size: 1.5rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 1rem;
}

.card-description {
    color: #6c757d;
    font-size: 1rem;
    margin-bottom: 1.5rem;
    line-height: 1.5;
}

/* Card Links */
.card-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: var(--student-gradient-main);
    color: white;
    text-decoration: none;
    padding: 0.75rem 1.5rem;
    border-radius: 25px;
    font-weight: 600;
    transition: all 0.3s ease;
    box-shadow: var(--student-shadow-card);
    width: 100%;
}

.card-link:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
    color: white;
    text-decoration: none;
}

.card-link i {
    margin-right: 0.5rem;
}

/* Stats Section */
.stats-section {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 20px;
    padding: 2rem;
    margin-bottom: 2rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    display: block;
    visibility: visible;
    opacity: 1;
    min-height: 100px;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
    visibility: visible;
    opacity: 1;
}

.stat-card {
    background: white;
    padding: 1.5rem;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
}

/* Notification styling */
.stat-card.has-notification {
    border: 2px solid #ff6b6b;
    box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3);
    animation: pulse 2s infinite;
}

.stat-icon {
    position: relative;
}

.notification-badge {
    position: absolute;
    top: -8px;
    right: -8px;
    background: linear-gradient(135deg, #ff6b6b, #ff5252);
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.8rem;
    font-weight: 700;
    box-shadow: 0 4px 15px rgba(255, 107, 107, 0.4);
    animation: bounce 1s infinite;
}

.new-feedback-text {
    color: #ff6b6b;
    font-weight: 700;
    font-size: 0.9rem;
}

@keyframes pulse {
    0% { box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3); }
    50% { box-shadow: 0 8px 25px rgba(255, 107, 107, 0.6); }
    100% { box-shadow: 0 8px 25px rgba(255, 107, 107, 0.3); }
}

@keyframes bounce {
    0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
    40% { transform: translateY(-3px); }
    60% { transform: translateY(-2px); }
}

/* Mini Stat Cards for Collapsible Section */
.mini-stat-card {
    background: rgba(255, 255, 255, 0.8);
    border-radius: 12px;
    transition: all 0.3s ease;
    border: 1px solid rgba(0, 0, 0, 0.05);
}

.mini-stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    border-color: var(--student-primary);
}

/* Mobile Navigation Boxes - Shown by default (mobile-first) */
.mobile-nav-boxes {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 0.75rem;
    margin-bottom: 1rem;
    align-items: stretch;
}

/* Desktop Afleveringer Section - Hidden by default (mobile-first) */
.desktop-afleveringer {
    display: none;
}

/* Mobile Statistics Section - Shown by default (mobile-first) */
.mobile-stats-section {
    display: block;
    visibility: visible;
    opacity: 1;
    min-height: 200px;
}

.mobile-nav-box {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 12px;
    padding: 0.75rem;
    margin-bottom: 0;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
    transition: all 0.3s ease;
    cursor: pointer;
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 140px;
    height: 100%;
}

.mobile-nav-box:active {
    transform: scale(0.98);
}

.mobile-nav-box:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    text-decoration: none;
    color: inherit;
}

/* Afleveringer nav link styling */
.afleveringer-nav-link:hover {
    transform: translateY(-5px);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
    text-decoration: none;
}

.mobile-nav-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 0.5rem;
    font-size: 1.2rem;
    color: white;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    position: relative;
}

.mobile-nav-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: linear-gradient(135deg, #ff6b6b, #ff5252);
    color: white;
    border-radius: 50%;
    width: 24px;
    height: 24px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.75rem;
    font-weight: 700;
    box-shadow: 0 2px 8px rgba(255, 107, 107, 0.4);
}

.mobile-nav-title {
    font-size: 0.9rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.3rem;
}

.mobile-nav-description {
    font-size: 0.7rem;
    color: #6c757d;
    line-height: 1.3;
}

/* Tabs styling */
.tab-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 15px rgba(40, 167, 69, 0.2);
}

.stat-icon {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: var(--student-gradient-main);
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    font-size: 1.5rem;
    color: white;
}

.stat-number {
    font-size: 2rem;
    font-weight: 700;
    color: #2c3e50;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6c757d;
    font-size: 0.9rem;
    font-weight: 500;
}

/* Recent Activity */
.recent-activity {
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(10px);
    border-radius: 15px;
    padding: 1rem;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.activity-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #f8f9fa;
}

.activity-title {
    font-size: 1.1rem;
    font-weight: 700;
    color: #2c3e50;
    margin: 0;
}

.activity-link {
    color: #007bff;
    text-decoration: none;
    font-weight: 600;
    display: flex;
    align-items: center;
    transition: all 0.3s ease;
    font-size: 0.85rem;
}

.activity-link:hover {
    color: #0056b3;
    text-decoration: none;
}

.activity-list {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.activity-item {
    display: flex;
    align-items: center;
    padding: 0.6rem;
    background: #f8f9fa;
    border-radius: 10px;
    transition: all 0.3s ease;
    border-left: 3px solid #007bff;
}

.activity-item:hover {
    background: #e9ecef;
    transform: translateX(5px);
}

.activity-icon {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: linear-gradient(135deg, #007bff, #0056b3);
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 0.75rem;
    color: white;
    font-size: 0.8rem;
}

.activity-content {
    flex: 1;
}

.activity-title-text {
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 0.15rem;
    font-size: 0.85rem;
}

.activity-meta {
    color: #6c757d;
    font-size: 0.75rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .modern-container {
        padding: 1rem 0;
    }
    
    .modern-header,
    .dashboard-card,
    .stats-section {
        padding: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .recent-activity {
        padding: 0.75rem !important;
        margin-bottom: 0.75rem !important;
    }
    
    .activity-header {
        margin-bottom: 0.5rem !important;
        padding-bottom: 0.4rem !important;
    }
    
    .activity-title {
        font-size: 1rem !important;
    }
    
    .activity-link {
        font-size: 0.8rem !important;
    }
    
    .activity-list {
        gap: 0.4rem !important;
    }
    
    .activity-item {
        padding: 0.5rem !important;
    }
    
    .activity-icon {
        width: 28px !important;
        height: 28px !important;
        font-size: 0.75rem !important;
        margin-right: 0.6rem !important;
    }
    
    .activity-title-text {
        font-size: 0.8rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .activity-meta {
        font-size: 0.7rem !important;
    }
    
    .dashboard-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}

/* Animation Classes */
.fade-in {
    animation: fadeIn 0.6s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.slide-in-left {
    animation: slideInLeft 0.6s ease-out;
}

@keyframes slideInLeft {
    from {
        opacity: 0;
        transform: translateX(-30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

.slide-in-right {
    animation: slideInRight 0.6s ease-out;
}

@keyframes slideInRight {
    from {
        opacity: 0;
        transform: translateX(30px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Mobile Responsive Styles */
@media (max-width: 768px) {
    .modern-container {
        padding: 0;
        overflow: visible !important;
    }
    
    .container {
        padding: 0 0.75rem;
        overflow: visible !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    
    .modern-header {
        padding: 0.9rem 0.75rem;
        border-radius: 12px;
        margin-bottom: 0.75rem;
    }
    
    .modern-header h1 {
        font-size: 1.4rem !important;
        margin-bottom: 0.3rem;
    }
    
    .modern-header h1 i {
        display: block;
        margin-bottom: 0.4rem;
        margin-right: 0 !important;
        font-size: 1.3rem;
    }
    
    .modern-header p {
        font-size: 0.88rem !important;
    }
    
    /* Stats Section - Visible on mobile but in collapsible box */
    .stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 1rem !important;
        margin-bottom: 1rem !important;
    }
    
    .stats-section.fade-in {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.75rem !important;
    }
    
    /* Hide desktop afleveringer section on mobile */
    .desktop-afleveringer {
        display: none !important;
    }
    
    /* Show mobile navigation boxes on mobile */
    .mobile-nav-boxes {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.75rem !important;
        margin-bottom: 1rem !important;
        align-items: stretch !important;
    }
    
    .mobile-nav-box {
        padding: 0.75rem !important;
        margin-bottom: 0 !important;
        min-height: 140px !important;
        height: 100% !important;
    }
    
    .mobile-nav-icon {
        width: 40px !important;
        height: 40px !important;
        font-size: 1.2rem !important;
        margin-bottom: 0.5rem !important;
    }
    
    .mobile-nav-title {
        font-size: 0.9rem !important;
        margin-bottom: 0.3rem !important;
    }
    
    .mobile-nav-description {
        font-size: 0.7rem !important;
        line-height: 1.3 !important;
    }
    
    /* Show mobile stats section on mobile */
    .mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .mobile-stats-section .stats-detailed-grid {
        display: grid !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
}

/* Desktop styles - Show desktop afleveringer, KEEP mobile boxes visible */
@media (min-width: 769px) {
    .desktop-afleveringer {
        display: block !important;
    }
    
    /* Keep mobile-nav-boxes and mobile-stats-section visible on all screen sizes */
    .mobile-nav-boxes {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        max-width: 100%;
        margin: 0 auto 1.5rem;
    }
    
    .mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    /* On larger screens, use 4 columns for stats */
    .mobile-stats-section .stats-detailed-grid {
        display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 1rem !important;
    }
    
    /* Increase card size and spacing on desktop */
    .mobile-nav-box {
        padding: 2rem !important;
    }
    
    .mobile-nav-icon {
        width: 70px !important;
        height: 70px !important;
        font-size: 2rem !important;
    }
    
    .mobile-nav-icon i {
        font-size: 2rem !important;
    }
    
    .mobile-nav-text {
        font-size: 1.25rem !important;
    }
    
    .mobile-nav-description {
        font-size: 1rem !important;
    }
}

@media (max-width: 480px) {
    .container {
        padding: 0 0.6rem;
    }
    
    .modern-header {
        padding: 0.75rem 0.6rem;
        margin-bottom: 0.6rem;
    }
    
    .modern-header h1 {
        font-size: 1.15rem !important;
        margin-bottom: 0.25rem;
    }
    
    .modern-header h1 i {
        font-size: 1.1rem;
        margin-bottom: 0.3rem;
    }
    
    .modern-header p {
        font-size: 0.8rem !important;
    }
    
    /* Stats Section - ensure visible on small devices */
    .stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        padding: 0.9rem !important;
        margin-bottom: 0.9rem !important;
    }
    
    .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.65rem !important;
    }
    
    .stat-card {
        padding: 1rem !important;
    }
    
    /* Show mobile stats section */
    .mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .mobile-stats-section .stats-detailed-grid {
        padding: 0.75rem !important;
        gap: 0.6rem !important;
    }
    
    .mobile-stats-section .mini-stat-card {
        padding: 0.6rem !important;
    }
    
    .mobile-stats-section .mini-stat-card > div {
        padding: 0.6rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon {
        font-size: 1.3rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon i {
        font-size: 1.3rem !important;
    }
    
    .mobile-stats-section .mobile-stat-number {
        font-size: 1.3rem !important;
    }
    
    .mobile-stats-section .mobile-stat-label {
        font-size: 0.85rem !important;
    }
    
    .mobile-stats-section .stat-explanation {
        font-size: 0.7rem !important;
    }
    
    .dashboard-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.55rem;
    }
    
    .dashboard-card {
        padding: 0.8rem 0.55rem;
        border-radius: 11px;
    }
    
    .card-icon {
        width: 45px;
        height: 45px;
        font-size: 1.3rem;
        margin-bottom: 0.55rem;
    }
    
    .card-title {
        font-size: 1rem;
        margin-bottom: 0.3rem;
    }
    
    .card-description {
        font-size: 0.75rem;
        margin-bottom: 0.55rem;
        line-height: 1.3;
    }
    
    .card-link {
        padding: 0.5rem 0.8rem;
        font-size: 0.8rem;
    }
}

/* iPhone 15 Pro specific (393px) and similar devices */
@media (max-width: 393px) {
    .container {
        padding: 0 0.5rem !important;
        overflow: visible !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    
    /* Stats Section - ensure visible on iPhone 15 Pro - smaller and more compact */
    .stats-section,
    div.stats-section,
    .stats-section.fade-in,
    div.stats-section.fade-in {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 0.5rem !important;
        margin-bottom: 0.5rem !important;
        position: relative !important;
        z-index: 10 !important;
        transform: none !important;
    }
    
    .stats-grid,
    .stats-section .stats-grid,
    div.stats-grid {
        display: grid !important;
        visibility: visible !important;
        opacity: 1 !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.4rem !important;
        height: auto !important;
        min-height: auto !important;
    }
    
    .stat-card,
    .stats-grid .stat-card,
    .points-card,
    .streak-card {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        padding: 0.6rem 0.4rem !important;
        height: auto !important;
        min-height: 60px !important;
    }
    
    .points-card .stat-icon,
    .streak-card .stat-icon {
        width: 35px !important;
        height: 35px !important;
        font-size: 1.2rem !important;
        margin-bottom: 0.3rem !important;
    }
    
    .points-card .stat-number,
    .streak-card .stat-number {
        font-size: 1.4rem !important;
        margin-bottom: 0.2rem !important;
    }
    
    .points-card .stat-label,
    .streak-card .stat-label {
        font-size: 0.75rem !important;
    }
    
    /* Show mobile stats section */
    .mobile-stats-section,
    div.mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .mobile-stats-section .stats-detailed-grid,
    .stats-detailed-grid {
        display: grid !important;
        visibility: visible !important;
        opacity: 1 !important;
        grid-template-columns: repeat(4, 1fr) !important;
        padding: 0.3rem !important;
        gap: 0.2rem !important;
        height: auto !important;
        min-height: auto !important;
    }
    
    .mobile-stats-section .mini-stat-card,
    .mini-stat-card {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        padding: 0.2rem !important;
        height: 100% !important;
        min-height: auto !important;
    }
    
    .mobile-stats-section .mini-stat-card.points-card,
    .mobile-stats-section .mini-stat-card.streak-card {
        height: 100% !important;
        min-height: auto !important;
        padding: 0.2rem !important;
    }
    
    .mobile-stats-section .mini-stat-card > div {
        padding: 0.2rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon {
        font-size: 0.7rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon i {
        font-size: 0.7rem !important;
    }
    
    .mobile-stats-section .mobile-stat-number {
        font-size: 0.8rem !important;
        margin-bottom: 0.05rem !important;
    }
    
    .mobile-stats-section .mobile-stat-label {
        font-size: 0.55rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .mobile-stats-section .stat-explanation {
        font-size: 0.5rem !important;
        line-height: 1.2 !important;
        display: none !important;
    }
}

@media (max-width: 375px) {
    .container {
        padding: 0 0.5rem;
        overflow: visible !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    
    .modern-header {
        padding: 0.65rem 0.5rem;
        margin-bottom: 0.55rem;
        border-radius: 10px;
    }
    
    .modern-header h1 {
        font-size: 1.05rem !important;
        margin-bottom: 0.2rem;
    }
    
    .modern-header h1 i {
        font-size: 1rem;
        margin-bottom: 0.25rem;
    }
    
    .modern-header p {
        font-size: 0.75rem !important;
    }
    
    /* Stats Section - ensure visible on iPhone 15 Pro and smaller */
    .stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 0.75rem !important;
        margin-bottom: 0.75rem !important;
    }
    
    .stats-section.fade-in {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.55rem !important;
    }
    
    .stat-card {
        padding: 0.85rem !important;
    }
    
    .stat-icon {
        font-size: 1.2rem !important;
        margin-bottom: 0.4rem !important;
    }
    
    .stat-number {
        font-size: 1.3rem !important;
        margin-bottom: 0.3rem !important;
    }
    
    .stat-label {
        font-size: 0.8rem !important;
    }
    
    /* Mobile stats section - extra small devices (iPhone 15 Pro and smaller) */
    .mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        margin-bottom: 0.75rem !important;
    }
    
    .mobile-stats-section .stats-detailed-grid {
        display: grid !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .mobile-stats-section .stats-detailed-grid {
        padding: 0.6rem !important;
        gap: 0.5rem !important;
    }
    
    .mobile-stats-section .mini-stat-card {
        padding: 0.5rem !important;
    }
    
    .mobile-stats-section .mini-stat-card > div {
        padding: 0.5rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon {
        font-size: 1.2rem !important;
        margin-bottom: 0.3rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon i {
        font-size: 1.2rem !important;
    }
    
    .mobile-stats-section .mobile-stat-number {
        font-size: 1.2rem !important;
        margin-bottom: 0.2rem !important;
    }
    
    .mobile-stats-section .mobile-stat-label {
        font-size: 0.8rem !important;
        margin-bottom: 0.3rem !important;
    }
    
    .mobile-stats-section .stat-explanation {
        font-size: 0.65rem !important;
        line-height: 1.3 !important;
    }
    
    .dashboard-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 0.5rem;
    }
}

/* Extra small devices (iPhone SE, iPhone 12 mini, etc. - 320px and below) */
@media (max-width: 320px) {
    /* Stats Section - ensure visible on extra small devices */
    .stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 0.6rem !important;
        margin-bottom: 0.6rem !important;
    }
    
    .stats-section.fade-in {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .stats-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 0.5rem !important;
    }
    
    .stat-card {
        padding: 0.7rem !important;
    }
    
    .stat-icon {
        font-size: 1.1rem !important;
        margin-bottom: 0.35rem !important;
    }
    
    .stat-icon i {
        font-size: 1.1rem !important;
    }
    
    .stat-number {
        font-size: 1.2rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .stat-label {
        font-size: 0.75rem !important;
    }
    
    /* Show mobile stats section */
    .mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .mobile-stats-section .stats-detailed-grid {
        display: grid !important;
        visibility: visible !important;
        opacity: 1 !important;
        padding: 0.5rem !important;
        gap: 0.4rem !important;
    }
    
    .mobile-stats-section .mini-stat-card {
        padding: 0.4rem !important;
    }
    
    .mobile-stats-section .mini-stat-card > div {
        padding: 0.4rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon {
        font-size: 1.1rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon i {
        font-size: 1.1rem !important;
    }
    
    .mobile-stats-section .mobile-stat-number {
        font-size: 1.1rem !important;
        margin-bottom: 0.15rem !important;
    }
    
    .mobile-stats-section .mobile-stat-label {
        font-size: 0.75rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .mobile-stats-section .stat-explanation {
        font-size: 0.6rem !important;
        line-height: 1.25 !important;
    }
    
    .dashboard-card {
        padding: 0.75rem 0.5rem;
        border-radius: 10px;
    }
    
    .card-icon {
        width: 42px;
        height: 42px;
        font-size: 1.2rem;
        margin-bottom: 0.5rem;
    }
    
    .card-title {
        font-size: 0.95rem;
        margin-bottom: 0.25rem;
    }
    
    .card-description {
        font-size: 0.72rem;
        margin-bottom: 0.5rem;
        line-height: 1.25;
    }
    
    .card-link {
        padding: 0.48rem 0.75rem;
        font-size: 0.78rem;
    }
    
    .recent-activity {
        padding: 0.6rem !important;
        margin-bottom: 0.6rem !important;
    }
    
    .activity-header {
        margin-bottom: 0.4rem !important;
        padding-bottom: 0.35rem !important;
    }
    
    .activity-title {
        font-size: 0.95rem !important;
    }
    
    .activity-link {
        font-size: 0.75rem !important;
    }
    
    .activity-list {
        gap: 0.35rem !important;
    }
    
    .activity-item {
        padding: 0.45rem !important;
    }
    
    .activity-icon {
        width: 26px !important;
        height: 26px !important;
        font-size: 0.7rem !important;
        margin-right: 0.5rem !important;
    }
    
    .activity-title-text {
        font-size: 0.75rem !important;
        margin-bottom: 0.08rem !important;
    }
    
    .activity-meta {
        font-size: 0.65rem !important;
    }
}

/* Mobile-specific styles for points and streak */
@media (max-width: 768px) {
    /* Hide desktop-only stats on mobile */
    .desktop-only {
        display: none !important;
    }
    
    /* Make points and streak cards more compact on mobile */
    .points-card, .streak-card {
        min-height: 70px !important;
        padding: 0.75rem 0.5rem !important;
    }
    
    .points-card .stat-icon,
    .streak-card .stat-icon {
        width: 40px !important;
        height: 40px !important;
        font-size: 1.5rem !important;
        margin-bottom: 0.4rem !important;
    }
    
    .points-card .stat-number,
    .streak-card .stat-number {
        font-size: 1.6rem !important;
        font-weight: 700 !important;
        margin-bottom: 0.3rem !important;
    }
    
    .points-card .stat-label,
    .streak-card .stat-label {
        font-size: 0.85rem !important;
        font-weight: 600 !important;
    }
    
    /* Mobile tabs styling */
    .tabs-nav {
        flex-direction: column !important;
        gap: 0.75rem !important;
    }
    
    .tab-btn {
        max-width: 100% !important;
        width: 100% !important;
        font-size: 0.95rem !important;
        padding: 1rem 1.5rem !important;
    }
    
    /* Mobile afleveringer section */
    .afleveringer-section {
        padding: 1.5rem !important;
    }
    
    .afleveringer-section h2 {
        font-size: 1.5rem !important;
    }
    
    /* Adjust stats grid for mobile - only show 2 cards */
    .stats-grid {
        grid-template-columns: 1fr 1fr !important;
        gap: 1rem !important;
    }
    
    /* Make sure points and streak are prominent */
    .points-card {
        order: 1;
    }
    
    .streak-card {
        order: 2;
    }
}

/* Extra small mobile devices */
@media (max-width: 480px) {
    /* Stats Section - ensure visible on iPhone 15 Pro (393px) and similar devices - compact */
    .stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 0.5rem !important;
        margin-bottom: 0.5rem !important;
    }
    
    .stats-section.fade-in {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    
    .stats-grid {
        gap: 0.4rem !important;
    }
    
    /* Mobile stats section - ensure visible on iPhone 15 Pro - compact */
    .mobile-stats-section {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
        height: auto !important;
        min-height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        margin-bottom: 0.5rem !important;
    }
    
    .mobile-stats-section .stats-detailed-grid {
        display: grid !important;
        visibility: visible !important;
        opacity: 1 !important;
        grid-template-columns: repeat(4, 1fr) !important;
        padding: 0.3rem !important;
        gap: 0.2rem !important;
    }
    
    .mobile-stats-section .points-card, 
    .mobile-stats-section .streak-card {
        min-height: auto !important;
        padding: 0.2rem !important;
        height: 100% !important;
    }
    
    .mobile-stats-section .points-card .mobile-stat-icon,
    .mobile-stats-section .streak-card .mobile-stat-icon {
        font-size: 0.7rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .mobile-stats-section .points-card .mobile-stat-number,
    .mobile-stats-section .streak-card .mobile-stat-number {
        font-size: 0.8rem !important;
        margin-bottom: 0.05rem !important;
    }
    
    .mobile-stats-section .points-card .mobile-stat-label,
    .mobile-stats-section .streak-card .mobile-stat-label {
        font-size: 0.55rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .mobile-stats-section .mini-stat-card {
        padding: 0.2rem !important;
    }
    
    .mobile-stats-section .mini-stat-card > div {
        padding: 0.2rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon {
        font-size: 0.7rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .mobile-stats-section .mobile-stat-icon i {
        font-size: 0.7rem !important;
    }
    
    .mobile-stats-section .mobile-stat-number {
        font-size: 0.8rem !important;
        margin-bottom: 0.05rem !important;
    }
    
    .mobile-stats-section .mobile-stat-label {
        font-size: 0.55rem !important;
        margin-bottom: 0.1rem !important;
    }
    
    .mobile-stats-section .stat-explanation {
        font-size: 0.5rem !important;
        line-height: 1.2 !important;
        display: none !important;
    }
    
    /* Mobile nav boxes - smaller on very small screens */
    .mobile-nav-boxes {
        gap: 0.5rem !important;
        align-items: stretch !important;
    }
    
    .mobile-nav-box {
        padding: 0.6rem !important;
        min-height: 130px !important;
        height: 100% !important;
    }
    
    .mobile-nav-icon {
        width: 35px !important;
        height: 35px !important;
        font-size: 1rem !important;
        margin-bottom: 0.4rem !important;
    }
    
    .mobile-nav-title {
        font-size: 0.85rem !important;
        margin-bottom: 0.25rem !important;
    }
    
    .mobile-nav-description {
        font-size: 0.65rem !important;
        line-height: 1.25 !important;
    }
}
</style>

<div class="modern-container student-theme">
    <div class="container">
        <!-- Modern Header -->
        <div class="modern-header fade-in">
            <h1 style="font-weight: 700; color: #2c3e50; font-size: 2.5rem; margin-bottom: 1rem;">
                <i class="fas fa-graduation-cap me-3" style="color: #007bff;"></i>
                Velkommen <?php echo htmlspecialchars($_SESSION['first_name']); ?>!
            </h1>
            <p style="color: #6c757d; font-size: 1.1rem; margin: 0;">
                <i class="fas fa-book me-2"></i>
                Din personlige læringsplatform
            </p>
        </div>

        <!-- Mobile Statistics Section -->
        <?php
        // Get student statistics - handle missing course gracefully
        $student_id = $_SESSION['userid'];
        $total_homeworks = count(get_homeworks());
        $student_responses = get_student_responses();
        $completed_homeworks = count($student_responses);
        $pending_homeworks = $total_homeworks - $completed_homeworks;
        $completion_rate = $total_homeworks > 0 ? round(($completed_homeworks / $total_homeworks) * 100) : 0;
        
        // Get new feedback count
        $new_feedback_count = 0;
        $feedback = get_student_feedback($student_id);
        foreach ($feedback as $fb) {
            if ($fb['is_new']) {
                $new_feedback_count++;
            }
        }
        
        // Get points and streak
        $student_stats = get_student_stats($student_id);
        $total_points = $student_stats ? $student_stats['total_points'] : 0;
        $current_streak = $student_stats ? $student_stats['current_streak'] : 0;
        ?>
        <div class="mobile-stats-section" style="display: block !important; visibility: visible !important; opacity: 1 !important; height: auto !important; overflow: visible !important; margin-bottom: 0.5rem !important;">
            <div class="stats-detailed-grid" style="display: grid !important; visibility: visible !important; opacity: 1 !important; grid-template-columns: repeat(4, 1fr) !important; gap: 0.2rem; background: rgba(255, 255, 255, 0.95); padding: 0.3rem; border-radius: 8px; box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);">
                <!-- Afleveret -->
                <div class="mini-stat-card">
                    <div style="text-align: center; padding: 0.2rem;">
                        <div class="mobile-stat-icon" style="font-size: 0.7rem; margin-bottom: 0.1rem;">
                            <i class="fas fa-clipboard-check" style="color: var(--student-primary);"></i>
                        </div>
                        <div class="mobile-stat-number" style="font-size: 0.8rem; font-weight: 700; color: var(--student-primary); margin-bottom: 0.05rem;">
                            <?php echo $completed_homeworks; ?>
                        </div>
                        <div class="mobile-stat-label" style="font-weight: 600; color: var(--student-text-dark); margin-bottom: 0.1rem; font-size: 0.55rem;">
                            Afleveret
                        </div>
                    </div>
                </div>

                <!-- Afventer -->
                <div class="mini-stat-card">
                    <div style="text-align: center; padding: 0.2rem;">
                        <div class="mobile-stat-icon" style="font-size: 0.7rem; margin-bottom: 0.1rem;">
                            <i class="fas fa-clock" style="color: #ffc107;"></i>
                        </div>
                        <div class="mobile-stat-number" style="font-size: 0.8rem; font-weight: 700; color: #ffc107; margin-bottom: 0.05rem;">
                            <?php echo $pending_homeworks; ?>
                        </div>
                        <div class="mobile-stat-label" style="font-weight: 600; color: var(--student-text-dark); margin-bottom: 0.1rem; font-size: 0.55rem;">
                            Afventer
                        </div>
                    </div>
                </div>

                <!-- Fremgang -->
                <div class="mini-stat-card">
                    <div style="text-align: center; padding: 0.2rem;">
                        <div class="mobile-stat-icon" style="font-size: 0.7rem; margin-bottom: 0.1rem;">
                            <i class="fas fa-chart-line" style="color: #17a2b8;"></i>
                        </div>
                        <div class="mobile-stat-number" style="font-size: 0.8rem; font-weight: 700; color: #17a2b8; margin-bottom: 0.05rem;">
                            <?php echo $completion_rate; ?>%
                        </div>
                        <div class="mobile-stat-label" style="font-weight: 600; color: var(--student-text-dark); margin-bottom: 0.1rem; font-size: 0.55rem;">
                            Fremgang
                        </div>
                    </div>
                </div>

                <!-- Feedback -->
                <div class="mini-stat-card">
                    <div style="text-align: center; padding: 0.2rem; position: relative;">
                        <div class="mobile-stat-icon" style="font-size: 0.7rem; margin-bottom: 0.1rem;">
                            <i class="fas fa-star" style="color: #fd7e14;"></i>
                            <?php if ($new_feedback_count > 0): ?>
                                <span style="position: absolute; top: 0.05rem; right: 0.05rem; background: linear-gradient(135deg, #ff6b6b, #ff5252); color: white; border-radius: 50%; width: 12px; height: 12px; display: flex; align-items: center; justify-content: center; font-size: 0.5rem; font-weight: 700;">
                                    <?php echo $new_feedback_count; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="mobile-stat-number" style="font-size: 0.8rem; font-weight: 700; color: #fd7e14; margin-bottom: 0.05rem;">
                            <?php echo count($feedback); ?>
                        </div>
                        <div class="mobile-stat-label" style="font-weight: 600; color: var(--student-text-dark); margin-bottom: 0.1rem; font-size: 0.55rem;">
                            Feedback
                            <?php if ($new_feedback_count > 0): ?>
                                <span style="color: #ff6b6b; font-size: 0.5rem;">(<?php echo $new_feedback_count; ?> ny)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Points Card - Second row (spans 2 columns) -->
                <div class="mini-stat-card points-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; grid-column: span 2; height: 100%; min-height: auto;">
                    <div style="text-align: center; padding: 0.2rem;">
                        <div class="mobile-stat-icon" style="font-size: 0.7rem; margin-bottom: 0.1rem; color: #ffd700;">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div class="mobile-stat-number" style="font-size: 0.8rem; font-weight: 700; color: white; margin-bottom: 0.05rem;">
                            <?php echo $total_points; ?>
                        </div>
                        <div class="mobile-stat-label" style="font-weight: 600; color: rgba(255,255,255,0.9); margin-bottom: 0.1rem; font-size: 0.55rem;">
                            Total Point
                        </div>
                    </div>
                </div>

                <!-- Streak Card - Second row (spans 2 columns) -->
                <div class="mini-stat-card streak-card" style="<?php echo $current_streak > 0 ? 'background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;' : ''; ?> grid-column: span 2; height: 100%; min-height: auto;">
                    <div style="text-align: center; padding: 0.2rem;">
                        <div class="mobile-stat-icon" style="font-size: 0.7rem; margin-bottom: 0.1rem; <?php echo $current_streak > 0 ? 'color: #ffd700;' : ''; ?>">
                            <i class="fas fa-fire"></i>
                        </div>
                        <div class="mobile-stat-number" style="font-size: 0.8rem; font-weight: 700; <?php echo $current_streak > 0 ? 'color: white;' : ''; ?> margin-bottom: 0.05rem;">
                            <?php echo $current_streak; ?>/5
                        </div>
                        <div class="mobile-stat-label" style="font-weight: 600; <?php echo $current_streak > 0 ? 'color: rgba(255,255,255,0.9);' : ''; ?> margin-bottom: 0.1rem; font-size: 0.55rem;">
                            Streak
                            <?php if ($current_streak == 4): ?>
                                <br><small style="color: #ffd700; font-size: 0.5rem;">🎯 Næsten der!</small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Afleveringer Navigation Box (Desktop) -->
        <div class="afleveringer-nav-box desktop-afleveringer" style="margin-bottom: 2rem;">
            <a href="index.php?page=student_homework" class="afleveringer-nav-link" style="background: rgba(255, 255, 255, 0.95); padding: 2rem; border-radius: 20px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1); text-decoration: none; display: block; transition: all 0.3s ease; border: 1px solid rgba(255, 255, 255, 0.2);">
                <div style="text-align: center;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">
                        <i class="fas fa-clipboard-list" style="color: var(--student-primary);"></i>
                    </div>
                    <h2 style="margin: 0; color: var(--student-text-dark); font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">
                        Afleveringer
                    </h2>
                    <p style="color: var(--student-text-muted); margin: 0;">
                        Se status på dine afleveringer og følg din fremgang
                    </p>
                </div>
                    </a>
                </div>

        <!-- Mobile Navigation Boxes -->
        <div class="mobile-nav-boxes">
            <a href="index.php?page=student_homework" class="mobile-nav-box" style="text-decoration: none; color: inherit;">
                <div class="mobile-nav-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-clipboard-list"></i>
                </div>
                <div class="mobile-nav-title">Afleveringer</div>
                <div class="mobile-nav-description">Se status på dine afleveringer og følg din fremgang</div>
            </a>

            <a href="index.php?page=student_lessons" class="mobile-nav-box" style="text-decoration: none; color: inherit;">
                <div class="mobile-nav-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-book-reader"></i>
                </div>
                <div class="mobile-nav-title">Lektioner</div>
                <div class="mobile-nav-description">Se dine aktive lektier og arbejd med dem</div>
            </a>

            <a href="index.php?page=student_feedback" class="mobile-nav-box" style="text-decoration: none; color: inherit; grid-column: span 2;">
                <div class="mobile-nav-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-star"></i>
                    <?php if ($new_feedback_count > 0): ?>
                        <span class="mobile-nav-badge"><?php echo $new_feedback_count; ?></span>
                    <?php endif; ?>
                </div>
                <div class="mobile-nav-title">Feedback</div>
                <div class="mobile-nav-description">Se feedback fra dine lærere og forbedre dig</div>
            </a>

        </div>

        <!-- Recent Activity -->
        <div class="recent-activity slide-in-right">
            <div class="activity-header">
                <h2 class="activity-title">
                    <i class="fas fa-history me-2"></i>Seneste Aktivitet
                </h2>
                <a href="index.php?page=student_homework" class="activity-link">
                    Se alt <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="activity-list">
                <?php
                // Get recent homework submissions
                $recent_submissions = is_array($student_responses) ? array_slice($student_responses, 0, 5) : array();
                if (!empty($recent_submissions)) {
                    foreach ($recent_submissions as $submission) {
                        $homework = get_homework($submission['homework_id']);
                        $submission_date = date('d. M Y', strtotime($submission['created_at']));
                ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-paper-plane"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title-text"><?php echo htmlspecialchars($homework['homework_name']); ?></div>
                            <div class="activity-meta">Afleveret den <?php echo $submission_date; ?></div>
                        </div>
                    </div>
                <?php 
                    }
                } else {
                ?>
                    <div class="activity-item">
                        <div class="activity-icon">
                            <i class="fas fa-info-circle"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title-text">Ingen seneste aktivitet</div>
                            <div class="activity-meta">Du har endnu ikke afleveret nogen lektier</div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<script>
// Force visibility of stats sections on mobile devices
function ensureStatsVisible() {
    const statsSection = document.querySelector('.stats-section');
    const mobileStatsSection = document.querySelector('.mobile-stats-section');
    const statsGrid = document.querySelector('.stats-grid');
    
    // Check if we're on a mobile device (width <= 768px)
    const isMobile = window.innerWidth <= 768;
    
    if (isMobile) {
        // Force stats-section to be visible
        if (statsSection) {
            statsSection.style.display = 'block';
            statsSection.style.visibility = 'visible';
            statsSection.style.opacity = '1';
            statsSection.style.height = 'auto';
            statsSection.style.minHeight = '100px';
            statsSection.style.overflow = 'visible';
        }
        
        // Force stats-grid to be visible
        if (statsGrid) {
            statsGrid.style.display = 'grid';
            statsGrid.style.visibility = 'visible';
            statsGrid.style.opacity = '1';
        }
        
        // Force mobile-stats-section to be visible
        if (mobileStatsSection) {
            mobileStatsSection.style.display = 'block';
            mobileStatsSection.style.visibility = 'visible';
            mobileStatsSection.style.opacity = '1';
        }
        
        // Force all stat-cards to be visible
        const statCards = document.querySelectorAll('.stat-card, .points-card, .streak-card');
        statCards.forEach(card => {
            card.style.display = 'block';
            card.style.visibility = 'visible';
            card.style.opacity = '1';
        });
    }
}

// Add animation classes to cards when they come into view
document.addEventListener('DOMContentLoaded', function() {
    // Ensure stats are visible on mobile
    ensureStatsVisible();
    
    // Also run on window resize
    window.addEventListener('resize', ensureStatsVisible);
    
    // Run again after a short delay to ensure CSS has loaded
    setTimeout(ensureStatsVisible, 100);
    setTimeout(ensureStatsVisible, 500);
    
    const cards = document.querySelectorAll('.dashboard-card, .stat-card, .activity-item');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.animation = 'fadeIn 0.6s ease-in forwards';
            }
        });
    }, {
        threshold: 0.1
    });
    
    cards.forEach(card => {
        observer.observe(card);
    });
});


// Show tab function
function showTab(tabName) {
    // Hide all tab contents
    const tabContents = document.querySelectorAll('.tab-content');
    tabContents.forEach(content => {
        content.style.display = 'none';
    });
    
    // Remove active class from all tab buttons
    const tabBtns = document.querySelectorAll('.tab-btn');
    tabBtns.forEach(btn => {
        btn.classList.remove('active');
        btn.style.background = 'white';
        btn.style.color = 'var(--student-primary)';
    });
    
    // Show selected tab content
    document.getElementById('content-' + tabName).style.display = 'block';
    
    // Add active class to selected tab button
    const activeBtn = document.getElementById('tab-' + tabName);
    activeBtn.classList.add('active');
    activeBtn.style.background = 'var(--student-gradient-main)';
    activeBtn.style.color = 'white';
}

// Add hover effects to tab buttons
document.addEventListener('DOMContentLoaded', function() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            if (!this.classList.contains('active')) {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 4px 15px rgba(40, 167, 69, 0.2)';
            }
        });
        
        btn.addEventListener('mouseleave', function() {
            if (!this.classList.contains('active')) {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = 'none';
            }
        });
    });
});
</script>
