<?php
/**
 * CLASSIC RESUME TEMPLATE
 * Traditional layout with centered header.
 */
// NOTE: $student variable is passed from include context
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Times New Roman', serif; line-height: 1.5; color: #333; margin: 0; padding: 40px; background: #fff; }
        .header { text-align: center; border-bottom: 2px solid #333; padding-bottom: 15px; margin-bottom: 20px; position: relative; }
        .photo-wrap { position: absolute; right: 0; top: 0; width: 100px; height: 100px; border: 1px solid #ccc; }
        .photo-wrap img { width: 100%; height: 100%; object-fit: cover; }
        .name { font-size: 28px; font-weight: bold; text-transform: uppercase; margin: 0; }
        .contact { font-size: 14px; margin-top: 5px; }
        .section-title { font-size: 18px; font-weight: bold; border-bottom: 1px solid #666; margin: 20px 0 10px; text-transform: uppercase; }
        .entry { margin-bottom: 15px; }
        .entry-header { display: flex; justify-content: space-between; font-weight: bold; }
        .entry-sub { display: flex; justify-content: space-between; font-style: italic; font-size: 14px; }
        .skills-list { display: flex; flex-wrap: wrap; gap: 8px; }
        .skill-tag { background: #f0f0f0; padding: 2px 8px; border-radius: 4px; font-size: 13px; border: 1px solid #ddd; }
        ul { margin: 5px 0; padding-left: 20px; }
        @media print { body { padding: 0; } }
    </style>
</head>
<body>

    <div class="header">
        <?php if (!empty($student['photo_base64'])): ?>
        <div class="photo-wrap">
            <img src="<?= $student['photo_base64'] ?>" alt="Profile">
        </div>
        <?php endif; ?>
        
        <h1 class="name"><?= htmlspecialchars($student['full_name'] ?? 'N/A') ?></h1>
        <div class="contact">
            <?= htmlspecialchars($student['email'] ?? '') ?> | 
            <?= htmlspecialchars($student['phone'] ?? '') ?> | 
            Roll: <?= htmlspecialchars($student['roll_number'] ?? '') ?><br>
            <?= htmlspecialchars($student['city'] ?? '') ?>, <?= htmlspecialchars($student['state'] ?? '') ?>
        </div>
    </div>

    <?php if (!empty($student['profile_summary'])): ?>
    <div class="section-title">Summary</div>
    <div class="entry"><?= nl2br(htmlspecialchars($student['profile_summary'])) ?></div>
    <?php endif; ?>

    <div class="section-title">Education</div>
    <?php if (!empty($student['education']) && is_array($student['education'])): ?>
        <?php foreach ($student['education'] as $edu): ?>
        <div class="entry">
            <div class="entry-header">
                <span><?= htmlspecialchars($edu['institution'] ?? 'Institution') ?></span>
                <span><?= htmlspecialchars($edu['year'] ?? '') ?></span>
            </div>
            <div class="entry-sub">
                <span><?= htmlspecialchars($edu['degree'] ?? '') ?></span>
                <span>Score: <?= htmlspecialchars($edu['score'] ?? '') ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="entry">
            <div class="entry-header">
                <span><?= htmlspecialchars($student['college'] ?? 'UVPCE') ?></span>
                <span>Pre-final/Final Year</span>
            </div>
            <div class="entry-sub">
                <span>B.Tech in <?= htmlspecialchars($student['branch'] ?? 'Engineering') ?></span>
                <span>CGPA: <?= htmlspecialchars((string)($student['cgpa'] ?? '0.0')) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($student['experience']) && is_array($student['experience'])): ?>
    <div class="section-title">Experience</div>
        <?php foreach ($student['experience'] as $exp): ?>
        <div class="entry">
            <div class="entry-header">
                <span><?= htmlspecialchars($exp['company'] ?? $exp['title'] ?? '') ?></span>
                <span><?= htmlspecialchars($exp['duration'] ?? '') ?></span>
            </div>
            <div class="entry-sub">
                <span><?= htmlspecialchars($exp['role'] ?? '') ?></span>
            </div>
            <?php if (!empty($exp['description'])): ?>
            <ul><li><?= htmlspecialchars($exp['description']) ?></li></ul>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($student['skills']) && is_array($student['skills'])): ?>
    <div class="section-title">Skills</div>
    <div class="skills-list">
        <?php foreach ($student['skills'] as $skill): ?>
            <span class="skill-tag"><?= htmlspecialchars($skill) ?></span>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($student['projects']) && is_array($student['projects'])): ?>
    <div class="section-title">Projects</div>
        <?php foreach ($student['projects'] as $proj): ?>
        <div class="entry">
            <div class="entry-header">
                <span><?= htmlspecialchars($proj['title'] ?? '') ?></span>
            </div>
            <p style="margin:2px 0; font-size:14px;"><?= htmlspecialchars($proj['description'] ?? '') ?></p>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

</body>
</html>
