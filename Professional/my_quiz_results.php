<?php
$title = "My Quiz Results - PathSeeker";
include '../config.php';
include 'Header.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['full_name'] ?? 'User';

$stmt = $pdo->prepare("
SELECT 
    qr.*,
    q.domain
FROM Quiz_Results qr
JOIN Quiz_Attempts qa 
    ON qa.user_id = qr.user_id
   AND qa.quiz_id IS NOT NULL
   AND qa.attempted_at BETWEEN qr.attempted_at - INTERVAL 1 SECOND 
                           AND qr.attempted_at + INTERVAL 1 SECOND
JOIN Quizzes q 
    ON q.quiz_id = qa.quiz_id
WHERE qr.user_id = ?
GROUP BY qr.quiz_session_id, q.domain
ORDER BY qr.attempted_at DESC;



");
$stmt->execute([$user_id]);
$results = $stmt->fetchAll();
?>

<div class="container py-5">
    
    <h2 class="mb-4"><i class="fas fa-trophy me-2"></i>My Quiz Results</h2>

    <?php if (!empty($results)): ?>
        <div class="row g-4">
            <?php foreach ($results as $res):

                $percentage = ($res['max_score'] > 0) ? round(($res['total_score'] / $res['max_score']) * 100) : 0;

                if ($percentage < 50) {
                    continue;
                }
                $badge_class = $percentage >= 80 ? 'bg-success' : ($percentage >= 50 ? 'bg-warning text-dark' : 'bg-danger');
            ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card shadow-sm border-0 h-100 hover-scale">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title mb-3">
                                <i class="fas fa-book-open text-primary me-2"></i>
                                <?= htmlspecialchars($res['domain']) ?> Quiz
                            </h5>


                            <div class="mb-3">
                                <span class="badge <?= $badge_class ?> px-3 py-2 fs-6">
                                    <?= $percentage ?>%
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="progress" style="height: 15px;">
                                    <div class="progress-bar <?= $badge_class ?>" role="progressbar" style="width: <?= $percentage ?>%;" aria-valuenow="<?= $percentage ?>" aria-valuemin="0" aria-valuemax="100">
                                        <?= $percentage ?>%
                                    </div>
                                </div>
                            </div>

                            <p class="mb-1"><i class="fas fa-check-circle me-1 text-success"></i><strong>Score:</strong> <?= $res['total_score'] ?> / <?= $res['max_score'] ?></p>
                            <p class="mb-3"><i class="fas fa-calendar-alt me-1 text-secondary"></i><strong>Date:</strong> <?= date('d M Y, H:i', strtotime($res['attempted_at'])) ?></p>

                            <div class="mt-auto">
                                <button class="btn btn-outline-primary w-100 generate-certificate"
                                    data-domain="<?= htmlspecialchars($res['domain'] ?? 'General') ?>"
                                    data-score="<?= $res['total_score'] ?>"
                                    data-max="<?= $res['max_score'] ?>"
                                    data-date="<?= date('d M Y', strtotime($res['attempted_at'])) ?>"
                                    data-percentage="<?= $percentage ?>">
                                    <i class="fas fa-certificate me-2"></i>Generate Certificate
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="text-center mt-5">
            <img src="https://cdn.dribbble.com/userupload/23883877/file/original-a0c22084deb68c372afe229976272d52.gif" alt="No Results" class="mb-3" style="width:200px;">
            <h5 class="text-muted">You have not attempted any quizzes yet.</h5>
            <a href="my_quizzes.php" class="btn btn-primary mt-2">Take Your First Quiz</a>
        </div>
    <?php endif; ?>
</div>

<!-- Loader Overlay -->
<div id="loaderOverlay" class="loader-overlay d-none">
    <div class="loader-content">
        <div class="spinner-border text-warning" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-3 text-dark fw-bold">Generating Certificate...</p>
    </div>
</div>
<div class="modal fade" id="certificateModal" tabindex="-1" aria-labelledby="certificateModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="certificateModalLabel">Your Certificate of Achievement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="margin-top: 0.75rem;margin-right: 13px;"></button>
            </div>
            <div class="modal-body p-0">
                <div id="certificate" class="certificate-container">
                    <div class="certificate-border">
                        <div class="watermark">PATHSEEKER</div>
                        <img src="https://cdn-icons-png.flaticon.com/512/3667/3667984.png" alt="Gold Seal" class="gold-seal">

                        <div class="certificate-content">
                            <div class="certificate-header">
                                <div class="certificate-subtitle">This is to certify that</div>
                                <h1>CERTIFICATE OF ACHIEVEMENT</h1>
                                <div class="certificate-subtitle">is proudly presented to</div>
                            </div>

                            <div class="certificate-body">
                                <h2 class="user-name"><?= htmlspecialchars($user_name) ?></h2>

                                <div class="achievement">
                                    for successfully completing the assessment in
                                </div>

                                <h3 class="quiz-name" id="certificate-domain">Quiz Name</h3>

                                <div class="score-details">
                                    <p>Score Achieved: <span class="score" id="certificate-score">0</span> out of <span class="max-score" id="certificate-max">0</span></p>
                                    <p>Performance Rating: <span class="percentage" id="certificate-percentage">0%</span></p>
                                </div>

                                <p class="completion-date">Assessment completed on <span id="certificate-date">Date</span></p>
                            </div>

                            <div class="certificate-footer">
                                <div class="signature">
                                    <div class="signature-line"></div>
                                    <p>Director of Education<br>PathSeeker Academy</p>
                                </div>
                                <div class="signature">
                                    <div class="signature-line"></div>
                                    <p>Head of Assessment<br>PathSeeker Academy</p>
                                </div>

                                <div class="certificate-stamp">
                                    <div class="stamp">
                                        <div class="stamp-inner">
                                            Certified<br>Result<br><?= date('Y') ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="certificate-id">
                                Certificate ID: PS-<?= strtoupper(uniqid()) ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-success" id="printCertificate">
                    <i class="fas fa-print me-2"></i>Print Certificate
                </button>
                <button type="button" class="btn btn-primary" id="downloadCertificate">
                    <i class="fas fa-download me-2"></i>Download PDF
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .hover-scale:hover {
        transform: translateY(-7px);
        transition: all 0.3s ease;
    }

    .badge {
        font-weight: 500;
    }

    .progress {
        border-radius: 8px;
        overflow: hidden;
    }

    .progress-bar {
        font-weight: 500;
        text-align: center;
        transition: width 1s ease-in-out;
    }

    /* Professional Certificate Styles - FIXED */
    /* Certificate Container - scroll hatao aur size chhota karo */
    .certificate-container {
        background: #f8f5e9;
        font-family: 'Georgia', 'Times New Roman', serif;
        position: relative;
        overflow: hidden;
        max-width: 100%;
        max-height: none;
        /* scroll disable */
        transform: scale(0.85);
        /* size chhota */
        transform-origin: top center;
        /* center se shrink hoga */
        padding: 20px;
    }

    .certificate-border {
        border: 20px solid #d4af37;
        padding: 30px;
        position: relative;
        background: #f8f5e9;
    }

    .certificate-content {
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .watermark {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-45deg);
        font-size: 60px;
        color: rgba(180, 160, 100, 0.12);
        z-index: 1;
        font-weight: bold;
        text-transform: uppercase;
        white-space: nowrap;
        pointer-events: none;
    }

    .certificate-header {
        margin-bottom: 25px;
    }

    .certificate-header h1 {
        color: #2c3e50;
        font-size: 28px;
        font-weight: bold;
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    .certificate-subtitle {
        color: #7d6608;
        font-size: 16px;
        font-weight: 500;
        margin-bottom: 5px;
        letter-spacing: 1px;
    }

    .certificate-body {
        margin: 25px 0;
    }

    .user-name {
        color: #2c3e50;
        font-size: 26px;
        font-weight: bold;
        margin: 15px 0;
        text-transform: uppercase;
        padding: 8px 0;
        border-top: 2px solid #d4af37;
        border-bottom: 2px solid #d4af37;
        display: inline-block;
    }

    .achievement {
        font-size: 16px;
        color: #555;
        margin: 15px 0;
        line-height: 1.5;
    }

    .quiz-name {
        color: #7d6608;
        font-size: 20px;
        font-weight: bold;
        margin: 12px 0;
        text-transform: uppercase;
    }

    .score-details {
        margin: 20px 0;
        background: rgba(212, 175, 55, 0.1);
        padding: 12px;
        border-radius: 5px;
        display: inline-block;
    }

    .score-details p {
        margin: 4px 0;
        font-size: 14px;
    }

    .score,
    .max-score,
    .percentage {
        font-weight: bold;
        color: #2c3e50;
    }

    .completion-date {
        font-size: 14px;
        color: #555;
        margin-top: 15px;
    }

    .certificate-footer {
        display: flex;
        justify-content: space-around;
        margin-top: 30px;
        position: relative;
    }

    .signature {
        text-align: center;
        flex: 1;
    }

    .signature-line {
        width: 140px;
        height: 1px;
        background-color: #2c3e50;
        margin: 0 auto 8px;
    }

    .signature p {
        font-size: 12px;
        color: #2c3e50;
        font-weight: 500;
        margin: 0;
    }

    .certificate-stamp {
        position: absolute;
        bottom: 49px;
        right: 109px;
    }

    .stamp {
        width: 90px;
        height: 90px;
        border: 2px solid #d4af37;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(255, 255, 255, 0.9);
        transform: rotate(15deg);
    }

    .stamp-inner {
        width: 75px;
        height: 75px;
        border: 1px solid #c0a86e;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: #7d6608;
        text-transform: uppercase;
        font-size: 11px;
        text-align: center;
        line-height: 1.2;
    }

    .certificate-id {
        position: absolute;
        bottom: -26px;
        left: -20px;
        font-size: 10px;
        color: #999;
    }

    .gold-seal {
        position: absolute;
        top: 20px;
        right: 20px;
        width: 60px;
        opacity: 0.9;
    }

    /* Modal adjustments */
    #certificateModal .modal-dialog {
        max-width: 800px;
    }

    #certificateModal .modal-content {
        overflow: hidden;
    }

    #certificateModal .modal-body {
        padding: 0;
        overflow: hidden;
        /* scroll hataya */
    }

    @media (max-width: 768px) {
        .certificate-border {
            padding: 20px;
            border-width: 15px;
        }

        .certificate-header h1 {
            font-size: 22px;
        }

        .user-name {
            font-size: 20px;
        }

        .certificate-footer {
            flex-direction: column;
            gap: 15px;
            margin-top: 20px;
        }

        .gold-seal {
            width: 50px;
            top: 15px;
            right: 15px;
        }

        .stamp {
            width: 70px;
            height: 70px;
        }

        .stamp-inner {
            width: 60px;
            height: 60px;
            font-size: 10px;
        }

        .watermark {
            font-size: 40px;
        }
    }

    @media (max-width: 576px) {
        .certificate-border {
            padding: 15px;
            border-width: 10px;
        }

        .certificate-header h1 {
            font-size: 18px;
        }

        .user-name {
            font-size: 18px;
        }

        .quiz-name {
            font-size: 16px;
        }

        .gold-seal {
            width: 40px;
        }

        #certificateModal .modal-dialog {
            margin: 10px;
        }
    }

    @media print {

        .modal-header,
        .modal-footer {
            display: none !important;
        }

        .modal-dialog {
            max-width: 100% !important;
            margin: 0 !important;
        }

        .modal-content {
            border: none !important;
            box-shadow: none !important;
            height: auto !important;
        }

        .certificate-container {
            background: white !important;
            max-height: none !important;
            overflow: visible !important;
        }

        .certificate-border {
            border: 25px solid #d4af37 !important;
            height: auto !important;
            page-break-inside: avoid;
        }
    }

/* Loader Overlay */
.loader-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.9);
    z-index: 2000;
    display: flex;
    align-items: center;   /* vertical center */
    justify-content: center; /* horizontal center */
}

.loader-content {
    text-align: center;
    transform: translate(0, -10%); /* thoda upar shift, optional */
}


</style>

<script>
    document.addEventListener("DOMContentLoaded", () => {
        // Animate progress bars
        const bars = document.querySelectorAll('.progress-bar');
        bars.forEach(bar => {
            const width = bar.getAttribute('aria-valuenow');
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.width = width + '%';
            }, 200);
        });

        // Certificate generation
        // Certificate generation
        const certificateModal = new bootstrap.Modal(document.getElementById('certificateModal'));
        const generateButtons = document.querySelectorAll('.generate-certificate');
        const loaderOverlay = document.getElementById('loaderOverlay');

        generateButtons.forEach(button => {
            button.addEventListener('click', function() {
                const domain = this.getAttribute('data-domain');
                const score = this.getAttribute('data-score');
                const max = this.getAttribute('data-max');
                const date = this.getAttribute('data-date');
                const percentage = this.getAttribute('data-percentage');

                // Show loader
                loaderOverlay.classList.remove('d-none');

                // Simulate processing delay (2.5 seconds)
                setTimeout(() => {
                    document.getElementById('certificate-domain').textContent = domain;
                    document.getElementById('certificate-score').textContent = score;
                    document.getElementById('certificate-max').textContent = max;
                    document.getElementById('certificate-date').textContent = date;

                    // Performance rating
                    let performanceRating = '';
                    if (percentage >= 90) performanceRating = 'Exceptional';
                    else if (percentage >= 80) performanceRating = 'Excellent';
                    else if (percentage >= 70) performanceRating = 'Very Good';
                    else if (percentage >= 60) performanceRating = 'Good';
                    else if (percentage >= 50) performanceRating = 'Satisfactory';
                    else performanceRating = 'Needs Improvement';

                    document.getElementById('certificate-percentage').textContent = `${percentage}% (${performanceRating})`;

                    // Hide loader & show modal
                    loaderOverlay.classList.add('d-none');
                    certificateModal.show();
                }, 2500); // 2.5 sec delay
            });
        });

        // Print certificate
        document.getElementById('printCertificate').addEventListener('click', function() {
            window.print();
        });

        // Download as PDF
        document.getElementById('downloadCertificate').addEventListener('click', function() {
            if (typeof html2pdf !== 'undefined') {
                const element = document.getElementById('certificate');
                const opt = {
                    margin: 10,
                    filename: 'PathSeeker_Certificate.pdf',
                    image: {
                        type: 'jpeg',
                        quality: 0.98
                    },
                    html2canvas: {
                        scale: 2
                    },
                    jsPDF: {
                        unit: 'mm',
                        format: 'a4',
                        orientation: 'landscape'
                    }
                };

                html2pdf().set(opt).from(element).save();
            } else {
                alert('PDF download feature requires html2pdf library. Please include it in your project.');
            }
        });
    });
</script>

<!-- Include html2pdf library for PDF download -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<?php include 'Footer.php'; ?>