<?php
require_once('config.php');

// Debug: Check if fragment is being loaded
echo "<!-- Debug: lesson fragment loaded -->";

// Check if lesson ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo '<div class="container"><div class="alert alert-danger">Lektion ID mangler</div></div>';
    return;
}

$lesson_id = $_GET['id'];
$lesson = get_lesson($lesson_id);

// Check if lesson exists
if (!$lesson) {
    echo '<div class="container"><div class="alert alert-danger">Lektion ikke fundet</div></div>';
    return;
}

// Get course data for PDF filename
$course = get_course($_SESSION['course']);
?>

<script src="assets/js/pdf.min.js"></script>
<style>
    #pdf-viewer {
        width: 100%;
        min-height: 800px;
        border: none;
        border-radius: 20px;
        box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        overflow: visible;
        display: flex;
        justify-content: center;
        align-items: flex-start;
    }
    
    canvas {
        max-width: 100% !important;
        height: auto !important;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        background: white;
    }
    
    .st_btn {
        margin: 8px;
        border-radius: 25px;
        padding: 12px 24px;
        font-weight: 600;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border: none;
        color: white;
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        position: relative;
        overflow: hidden;
    }
    
    .st_btn:hover {
        transform: translateY(-3px) scale(1.05);
        box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    }
    
    .st_btn:active {
        transform: translateY(-1px) scale(1.02);
    }
    
    .st_btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
        transition: left 0.5s;
    }
    
    .st_btn:hover::before {
        left: 100%;
    }
    
    .pdf-controls {
        background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(248,249,250,0.9) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 20px;
        padding: 25px;
        margin-bottom: 30px;
        box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        position: relative;
        overflow: hidden;
    }
    
    .pdf-controls::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
        border-radius: 20px 20px 0 0;
    }
    
    .page-info {
        display: inline-flex;
        align-items: center;
        margin: 0 20px;
        font-weight: 700;
        color: #2c3e50;
        font-size: 1.1rem;
        text-shadow: 0 1px 2px rgba(0,0,0,0.1);
    }
    
    .page-input {
        width: 80px;
        margin: 0 8px;
        border-radius: 15px;
        border: 2px solid rgba(102, 126, 234, 0.3);
        padding: 10px 15px;
        text-align: center;
        font-weight: 600;
        background: rgba(255,255,255,0.8);
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .page-input:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2);
        background: white;
        transform: scale(1.05);
    }
    
    .top_title {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        color: white;
        padding: 3rem 0;
        margin-bottom: 3rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }
    
    .top_title::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.05)"/><circle cx="10" cy="60" r="0.5" fill="rgba(255,255,255,0.05)"/><circle cx="90" cy="40" r="0.5" fill="rgba(255,255,255,0.05)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
        opacity: 0.3;
    }
    
    .top_title h1 {
        color: white !important;
        font-weight: 800;
        font-size: 2.5rem;
        margin: 0;
        text-shadow: 0 4px 8px rgba(0,0,0,0.3);
        position: relative;
        z-index: 1;
    }
    
    .sub-title-header {
        font-weight: normal !important;
        font-size: 18px;
        opacity: 0.9;
    }
    
    .lesson-content {
        background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(248,249,250,0.95) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 25px;
        padding: 2.5rem;
        margin-bottom: 2.5rem;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        position: relative;
        overflow: hidden;
    }
    
    .lesson-content::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #f5576c);
        border-radius: 25px 25px 0 0;
    }
    
    .edit-button-container {
        position: absolute;
        top: 20px;
        right: 20px;
    }
    
    .edit_button_admin {
        border-radius: 25px;
        padding: 10px 20px;
        font-weight: 600;
        box-shadow: 0 4px 12px rgba(0,123,255,0.3);
    }
    
    .edit_button_admin:hover {
        transform: translateY(-3px) scale(1.05);
        box-shadow: 0 10px 25px rgba(0,123,255,0.4);
    }
    
    /* Fancy animations and effects */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    .lesson-content h3 {
        color: #2c3e50;
        font-weight: 700;
        margin-bottom: 1.5rem;
        position: relative;
        padding-left: 20px;
    }
    
    .lesson-content h3::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 30px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        border-radius: 2px;
    }
    
    .lesson-description {
        font-size: 1.1rem;
        line-height: 1.6;
        color: #555;
        animation: fadeInUp 0.6s ease-out;
    }
    
    .pdf-container {
        animation: fadeInUp 0.8s ease-out;
    }
    
    .pdf-container h3 {
        color: #2c3e50;
        font-weight: 700;
        margin-bottom: 1.5rem;
        position: relative;
        padding-left: 20px;
    }
    
    .pdf-container h3::before {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 30px;
        background: linear-gradient(135deg, #f093fb, #f5576c);
        border-radius: 2px;
    }
    
    /* Responsive design */
    @media (max-width: 768px) {
        .top_title h1 {
            font-size: 2rem;
        }
        
        .lesson-content {
            padding: 1.5rem;
        }
        
        .pdf-controls {
            padding: 20px;
        }
        
        .st_btn {
            padding: 10px 20px;
            margin: 5px;
        }
    }
    
    .no-pdf-alert {
        border-radius: 20px;
        border: none;
        box-shadow: 0 15px 35px rgba(255,193,7,0.3);
        background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
        border-left: 5px solid #f39c12;
        animation: pulse 2s infinite;
    }
    
    .pdf-container {
        background: linear-gradient(135deg, rgba(255,255,255,0.95) 0%, rgba(248,249,250,0.95) 100%);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 25px;
        padding: 2.5rem;
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        border: 1px solid rgba(255,255,255,0.2);
        position: relative;
        overflow: hidden;
    }
    
    .pdf-container::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #f093fb, #f5576c, #4facfe, #00f2fe);
        border-radius: 25px 25px 0 0;
    }
</style>

<div class="top_title">
    <div class="container">
        <div class="row">
            <?php if(is_admin()): ?>
                <div class="edit-button-container">
                    <button class="btn btn-primary edit_button_admin" type="button" onclick="window.location.href='edit_lesson.php?id=<?php echo $lesson_id; ?>';">
                        <i class="fas fa-edit me-2"></i>Rediger
                    </button>
                </div>
            <?php endif; ?>
            
            <div class="col-md-12">
                <h1 class="text-center">
                    Lektion <?php echo htmlspecialchars($lesson['display_id']); ?>
                    <br>
                    <small class="sub-title-header">
                        <span style="font-weight: normal !important;">
                            <?php echo htmlspecialchars($lesson['lesson_name']); ?>&nbsp;
                        </span>
                    </small>
                    <br><br>
                </h1>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <!-- Lesson Description -->
            <div class="lesson-content">
                <h3 class="mb-3">
                    <i class="fas fa-info-circle me-2"></i>Beskrivelse
                </h3>
                <div class="lesson-description">
                    <?php if (!empty($lesson['short_desc'])): ?>
                        <?php echo $lesson['short_desc']; ?>
                    <?php else: ?>
                        <p class="text-muted">Ingen beskrivelse tilgængelig for denne lektion.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PDF Viewer Section -->
            <?php if(empty($lesson['lesson_pdf'])): ?>
                <div class="alert alert-warning no-pdf-alert" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Ingen PDF!</strong> Ingen PDF-fil tilknyttet denne lektion.
                </div>
            <?php else: ?>
                <div class="pdf-container">
                    <h3 class="mb-3">
                        <i class="fas fa-file-pdf me-2"></i>PDF Dokument
                    </h3>
                    
                    <!-- PDF Controls -->
                    <div class="pdf-controls text-center">
                        <button id="prev" class="btn btn-primary st_btn">
                            <i class="fas fa-chevron-left me-1"></i>Forrige
                        </button>
                        <button id="next" class="btn btn-primary st_btn">
                            Næste<i class="fas fa-chevron-right ms-1"></i>
                        </button>
                        
                        <div class="page-info">
                            Side: <span id="page_num"></span> / <span id="page_count"></span>
                        </div>
                        
                        <input type="number" id="page_number_input" class="page-input" min="1" placeholder="Side">
                        <button id="go_to_page" class="btn btn-primary st_btn">
                            <i class="fas fa-search me-1"></i>Slå op
                        </button>
                        <button id="download_pdf" class="btn btn-success st_btn">
                            <i class="fas fa-download me-1"></i>Download PDF
                        </button>
                    </div>
                    
                    <!-- PDF Viewer -->
                    <div id="pdf-viewer"></div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    console.log('Lesson page loaded');
    
    <?php if(!empty($lesson['lesson_pdf'])): ?>
    // PDF Viewer functionality
    var url = "<?php echo "uploads/". $_SESSION['organisation']."/". $_SESSION['course'] . "/". $lesson_id ."/". $lesson['lesson_pdf']; ?>";
    console.log('PDF URL:', url);

    var pdfjsLib = window['pdfjs-dist/build/pdf'];
    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.10.377/pdf.worker.min.js';

    var pdfDoc = null,
        pageNum = 1,
        pageRendering = false,
        pageNumPending = null,
        scale = 1.2, // Initial scale factor - adjusted for better fit
        canvas = document.createElement('canvas'),
        ctx = canvas.getContext('2d');

    document.getElementById('pdf-viewer').appendChild(canvas);

    function calculateOptimalScale(page) {
        var containerWidth = document.getElementById('pdf-viewer').clientWidth - 40; // 40px padding
        var viewport = page.getViewport({ scale: 1.0 });
        var optimalScale = containerWidth / viewport.width;
        return Math.min(optimalScale, 2.0); // Max scale of 2.0
    }

    function renderPage(num) {
        pageRendering = true;
        pdfDoc.getPage(num).then(function(page) {
            // Auto-adjust scale for better fit
            var optimalScale = calculateOptimalScale(page);
            scale = Math.max(optimalScale, 0.8); // Min scale of 0.8
            
            var viewport = page.getViewport({ scale: scale });
            var outputScale = window.devicePixelRatio || 1;

            canvas.width = Math.floor(viewport.width * outputScale);
            canvas.height = Math.floor(viewport.height * outputScale);
            canvas.style.width = Math.floor(viewport.width) + 'px';
            canvas.style.height = Math.floor(viewport.height) + 'px';

            var transform = outputScale !== 1
                ? [outputScale, 0, 0, outputScale, 0, 0]
                : null;

            var renderContext = {
                canvasContext: ctx,
                transform: transform,
                viewport: viewport
            };
            var renderTask = page.render(renderContext);

            renderTask.promise.then(function() {
                pageRendering = false;
                if (pageNumPending !== null) {
                    renderPage(pageNumPending);
                    pageNumPending = null;
                }
            });
        });

        document.getElementById('page_num').textContent = num;
    }

    function queueRenderPage(num) {
        if (pageRendering) {
            pageNumPending = num;
        } else {
            renderPage(num);
        }
    }

    function onPrevPage() {
        if (pageNum <= 1) {
            return;
        }
        pageNum--;
        queueRenderPage(pageNum);
    }

    function onNextPage() {
        if (pageNum >= pdfDoc.numPages) {
            return;
        }
        pageNum++;
        queueRenderPage(pageNum);
    }

    function onGoToPage() {
        var inputPageNum = parseInt(document.getElementById('page_number_input').value);
        if (inputPageNum >= 1 && inputPageNum <= pdfDoc.numPages) {
            pageNum = inputPageNum;
            queueRenderPage(pageNum);
        } else {
            alert('Ugyldigt sidetal. Indtast et tal mellem 1 og ' + pdfDoc.numPages);
        }
    }

    // Event listeners
    document.getElementById('prev').addEventListener('click', onPrevPage);
    document.getElementById('next').addEventListener('click', onNextPage);
    document.getElementById('go_to_page').addEventListener('click', onGoToPage);

    // Load PDF
    pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) {
        pdfDoc = pdfDoc_;
        document.getElementById('page_count').textContent = pdfDoc.numPages;
        renderPage(pageNum);
        console.log('PDF loaded successfully:', pdfDoc.numPages, 'pages');
    }).catch(function(error) {
        console.error('Error loading PDF:', error);
        document.getElementById('pdf-viewer').innerHTML = '<div class="alert alert-danger">Fejl ved indlæsning af PDF: ' + error.message + '</div>';
    });

    // Download PDF functionality
    document.getElementById('download_pdf').addEventListener('click', function() {
        var link = document.createElement('a');
        link.href = url;
        link.download = '<?php echo htmlspecialchars($course['pdf_file'] ?? $lesson['lesson_pdf']); ?>';
        link.click();
        console.log('PDF download initiated');
    });

    // Keyboard navigation
    document.addEventListener('keydown', function(event) {
        if (event.key === 'ArrowLeft') {
            onPrevPage();
        } else if (event.key === 'ArrowRight') {
            onNextPage();
        }
    });

    // Page input enter key
    document.getElementById('page_number_input').addEventListener('keypress', function(event) {
        if (event.key === 'Enter') {
            onGoToPage();
        }
    });

    // Resize event listener for responsive PDF scaling
    window.addEventListener('resize', function() {
        if (pdfDoc) {
            renderPage(pageNum);
        }
    });
    <?php endif; ?>
});
</script>
