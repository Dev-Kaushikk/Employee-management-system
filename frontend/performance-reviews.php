<?php
include "layout.php";
include "../backend/db.php";

if ($_SESSION['role'] !== 'admin') { header("Location: dashboard.php"); exit; }

// Fetch Employees for Rating
$employees = $conn->query("SELECT emp_id, emp_name, designation FROM employee ORDER BY emp_name ASC");

// Fetch Recent Reviews
$reviews = $conn->query("SELECT p.*, e.emp_name FROM performance_reviews p JOIN employee e ON p.emp_id = e.emp_id ORDER BY review_date DESC LIMIT 10");
?>

<div class="premium-wrapper u-inline-e04986cb">
    <!-- HERO -->
    <div class="activity-hero-full u-inline-38fc9152">
        <div class="hero-left">
            <h1 class="u-inline-ab353808">Performance Management</h1>
            <p class="u-inline-e9fd10b6">Review employee performance and add feedback.</p>
        </div>
        <div class="hero-right">
            <div class="u-inline-62dfc236">
                <i class="fas fa-star u-inline-953f8fcf"></i> QUALITY ASSURANCE
            </div>
        </div>
    </div>

    <div class="u-inline-7fca604f">
        
        <!-- LEFT: ADD REVIEW FORM -->
        <div class="u-inline-06959898">
            <h3 class="u-inline-9f4d0938"><i class="fas fa-pen-to-square u-inline-67e7b118"></i> Create New Evaluation</h3>
            <form action="../backend/add_review.php" method="POST">
                <?php csrf_input(); ?>
                <div class="u-inline-7002f9ca">
                    <label class="u-inline-67cbe724">Select Employee</label>
                    <select name="emp_id" required class="u-inline-f38bb182">
                        <?php while($e = $employees->fetch_assoc()): ?>
                            <option value="<?= (int) $e['emp_id'] ?>"><?= htmlspecialchars($e['emp_name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($e['designation'], ENT_QUOTES, 'UTF-8') ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="u-inline-7002f9ca">
                    <label class="u-inline-67cbe724">Performance Rating (1-5)</label>
                    <input type="number" name="rating" min="1" max="5" step="0.1" placeholder="e.g. 4.5" required class="u-inline-e4d6f1e8">
                </div>
                <div class="u-inline-7002f9ca">
                    <label class="u-inline-67cbe724">Manager Feedback</label>
                    <textarea name="comments" rows="3" placeholder="Provide detailed feedback..." required class="u-inline-e86682f3"></textarea>
                </div>
                <button type="submit" class="u-inline-6e3001b9">SUBMIT EVALUATION</button>
            </form>
        </div>

        <!-- RIGHT: RECENT REVIEWS FEED -->
        <div class="u-inline-494404f9">
            <h3 class="u-inline-9f4d0938"><i class="fas fa-ranking-stars u-inline-67e7b118"></i> Recent Evaluations</h3>
            <?php while($r = $reviews->fetch_assoc()): ?>
                <div class="u-inline-74a94043">
                    <div class="u-inline-c654e9ff">
                        <strong class="u-inline-36ad675d"><?= htmlspecialchars($r['emp_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                        <span class="u-inline-3120a8bd">★ <?= htmlspecialchars((string) $r['rating'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <p class="u-inline-01668dcc">"<?= htmlspecialchars($r['comments'], ENT_QUOTES, 'UTF-8') ?>"</p>
                    <div class="u-inline-7b9cf911">Evaluated on <?= date('d M, Y', strtotime($r['review_date'])) ?></div>
                </div>
            <?php endwhile; ?>
        </div>

    </div>
</div>

<?php include "footer.php"; ?>