<?php
/**
 * MINIMAL RESUME TEMPLATE
 * Clean, minimal, one-column layout.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; line-height: 1.6; color: #444; margin: 0; padding: 50px; background: #fff; }
        .header { display: flex; justify-content: space-between; align-items: top; margin-bottom: 40px; border-bottom: 1px solid #eee; padding-bottom: 20px; }
        .header-content { flex: 1; }
        .name { font-size: 36px; font-weight: 300; margin: 0; color: #111; letter-spacing: -1px; }
        .contact { font-size: 14px; color: #888; margin-top: 5px; }
        .photo-circle { width: 80px; height: 80px; border-radius: 40px; overflow: hidden; background: #f9f9f9; border: 1px solid #eee; }
        .photo-circle img { width: 100%; height: 100%; object-fit: cover; }
        .section-title { font-size: 13px; font-weight: bold; color: #ff6b9d; text-transform: uppercase; letter-spacing: 2px; margin: 30px 0 15px; }
        .entry { margin-bottom: 20px; }
        .entry h3 { font-size: 16px; margin: 0; color: #222; }
        .entry span { font-size: 13px; color: #999; }
        .entry p { margin: 5px 0 0; font-size: 14px; }
        .skills-list { display: flex; flex-wrap: wrap; gap: 10px; }
        .skill { border: 1px solid #eee; padding: 4px 12px; border-radius: 20px; font-size: 13px; color: #666; }
    </style>
</head>
<body>

    <div class="header">
        <div class="header-content">
            <h1 class="name"><?= htmlspecialchars($student['full_name'] ?? 'N/A') ?></h1>
            <div class="contact">
                <?= htmlspecialchars($student['email'] ?? '') ?> · <?= htmlspecialchars($student['phone'] ?? '') ?> · <?= htmlspecialchars($student['city'] ?? '') ?>
            </div>
        </div>
        <?php if (!empty($student['photo_base64'])): ?>
        <div class="photo-circle">
            <img src="<?= $student['photo_base64'] ?>" alt="Profile">
        </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($student['profile_summary'])): ?>
    <div class="section-title">Overview</div>
    <p style="margin-top:0;"><?= nl2br(htmlspecialchars($student['profile_summary'])) ?></p>
    <?php endif; ?>

    <div class="section-title">Education</div>
    <?php foreach ($student['education'] ?? [] as $edu): ?>
    <div class="entry">
        <div style="display:flex; justify-content:space-between;">
            <h3><?= htmlspecialchars($edu['institution'] ?? '') ?></h3>
            <span><?= htmlspecialchars($edu['year'] ?? '') ?></span>
        </div>
        <div style="font-size:14px; color:#555;"><?= htmlspecialchars($edu['degree'] ?? '') ?> · Grade: <?= htmlspecialchars($edu['score'] ?? '') ?></div>
    </div>
    <?php endforeach; ?>
    <?php if(empty($student['education'])): ?>
        <div class="entry">
            <h3><?= htmlspecialchars($student['college'] ?? 'UVPCE') ?></h3>
            <div style="font-size:14px; color:#555;">B.Tech in <?= htmlspecialchars($student['branch'] ?? '') ?> · CGPA: <?= htmlspecialchars((string)($student['cgpa'] ?? '')) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($student['experience'])): ?>
    <div class="section-title">Experience</div>
        <?php foreach ($student['experience'] as $exp): ?>
        <div class="entry">
            <div style="display:flex; justify-content:space-between;">
                <h3><?= htmlspecialchars($exp['company'] ?? $exp['title'] ?? '') ?></h3>
                <span><?= htmlspecialchars($exp['duration'] ?? '') ?></span>
            </div>
            <p><?= htmlspecialchars($exp['description'] ?? '') ?></p>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if (!empty($student['skills'])): ?>
    <div class="section-title">Core Skills</div>
    <div class="skills-list">
        <?php foreach ($student['skills'] as $skill): ?>
            <div class="skill"><?= htmlspecialchars($skill) ?></div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

</body>
</html>
