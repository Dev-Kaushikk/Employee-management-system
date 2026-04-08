<?php
include "../backend/db.php";
if (($_SESSION['role'] ?? '') !== 'admin') { header("Location: dashboard.php"); exit; }

// Handle delete before rendering layout to avoid partial/blank pages on redirect.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['delete_notice'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        header("Location: manage-notices.php?error=invalid_token");
        exit;
    }

    $id = intval($_POST['delete_notice']);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM notices WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                logActivity($conn, $_SESSION['user'], "Deleted Notice ID: $id", "notices");
                $stmt->close();
                header("Location: manage-notices.php?success=deleted");
                exit;
            }
            $stmt->close();
        }
    }

    header("Location: manage-notices.php?error=delete_failed");
    exit;
}

include "layout.php";

$noticeFeedback = '';
$noticeFeedbackClass = '';
if (isset($_GET['success']) && $_GET['success'] === '1') {
    $noticeFeedback = 'Notice published successfully.';
    $noticeFeedbackClass = 'alert alert-success';
} elseif (isset($_GET['success']) && $_GET['success'] === 'deleted') {
    $noticeFeedback = 'Notice deleted successfully.';
    $noticeFeedbackClass = 'alert alert-success';
} elseif (isset($_GET['error'])) {
    if ($_GET['error'] === 'missing_fields') {
        $noticeFeedback = 'Please fill in title and message before publishing.';
    } elseif ($_GET['error'] === 'save_failed') {
        $noticeFeedback = 'Could not publish notice. Please try again.';
    } elseif ($_GET['error'] === 'invalid_token') {
        $noticeFeedback = 'Session expired. Please refresh and try again.';
    } elseif ($_GET['error'] === 'delete_failed') {
        $noticeFeedback = 'Could not delete notice. Please try again.';
    } else {
        $noticeFeedback = 'Something went wrong while processing notice action.';
    }
    $noticeFeedbackClass = 'alert alert-error';
}

$notices = $conn->query("SELECT * FROM notices ORDER BY created_at DESC");
?>

<div class="premium-wrapper u-inline-01d17e87">
    <div class="activity-hero-full u-inline-38fc9152">
        <div class="hero-left">
            <h1 class="u-inline-ab353808">Notice Board Admin</h1>
            <p class="u-inline-e9fd10b6">Broadcast important updates and news to the whole organization.</p>
        </div>
    </div>

    <?php if ($noticeFeedback !== ''): ?>
        <div class="<?= $noticeFeedbackClass ?>" role="status">
            <i class="fas <?= strpos($noticeFeedbackClass, 'success') !== false ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
            <?= htmlspecialchars($noticeFeedback, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- POST NOTICE FORM -->
    <div class="u-inline-55b0b4f1">
        <h3 class="u-inline-3633a8af">Post New Announcement</h3>
        <form action="../backend/post_notice.php" method="POST">
            <?php csrf_input(); ?>
            <input type="text" class="u-inline-7110abb2" name="title" placeholder="Notice Title" required>
            <textarea name="content" placeholder="Type your message here..." rows="3" required class="u-inline-9fa77641"></textarea>
            <button type="submit" class="u-inline-44eef7c4">PUBLISH NOTICE</button>
        </form>
    </div>

    <!-- LIST OF NOTICES -->
    <div class="stream-container u-inline-4c239de3">
        <?php if ($notices && $notices->num_rows > 0): ?>
            <?php while($n = $notices->fetch_assoc()): ?>
            <div class="stream-row u-inline-01872aef">
                <div class="notice-item-body">
                    <div class="u-inline-accd82c8"><?= htmlspecialchars($n['title'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="notice-item-content"><?= nl2br(htmlspecialchars((string) ($n['content'] ?? ''), ENT_QUOTES, 'UTF-8')) ?></div>
                </div>
                <div class="notice-item-meta">
                    <div class="notice-meta-details">
                        <div class="notice-meta-line"><span>Posted by:</span> <?= htmlspecialchars((string) ($n['posted_by'] ?? 'admin'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="notice-meta-line"><span>Posted on:</span> <?= date('d M, Y', strtotime((string) ($n['created_at'] ?? 'now'))) ?></div>
                    </div>
                    <form method="POST" class="u-inline-46dcee64 notice-delete-wrap">
                        <?php csrf_input(); ?>
                        <button type="submit" name="delete_notice" value="<?= (int) $n['id'] ?>" class="u-inline-e86ec941"><i class="fas fa-trash-alt"></i></button>
                    </form>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="stream-row u-inline-37cde133">
                <div class="u-inline-7e4b6fd3">No notices published yet. Use the form above to publish the first notice.</div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include "footer.php"; ?>