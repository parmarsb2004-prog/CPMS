<?php
/**
 * MODERN RESUME TEMPLATE
 * Split layout with sidebar.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Inter', Arial, sans-serif; margin: 0; padding: 0; background: #fff; display: flex; min-height: 100vh; }
        .sidebar { width: 30%; background: #2d3e50; color: #fff; padding: 40px 20px; }
        .main { width: 70%; padding: 40px; color: #334455; }
        .photo-wrap { width: 150px; height: 150px; border-radius: 50%; border: 4px solid #455a64; margin: 0 auto 20px; overflow: hidden; background: #fff; }
        .photo-wrap img { width: 100%; height: 100%; object-fit: cover; }
        .section-side { margin-bottom: 30px; }
        .section-side-title { font-size: 16px; font-weight: bold; border-bottom: 1px solid #455a64; padding-bottom: 5px; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 1px; color: #90a4ae; }
        .contact-item { font-size: 13px; margin-bottom: 10px; word-break: break-all; }
        .name { font-size: 32px; font-weight: 800; color: #2d3e50; margin: 0 0 5px; }
        .title { font-size: 18px; color: #607d8b; margin-bottom: 30px; }
        .section-main { margin-bottom: 30px; }
        .section-main-title { font-size: 20px; font-weight: bold; color: #2d3e50; border-left: 5px solid #2d3e50; padding-left: 15px; margin-bottom: 20px; text-transform: uppercase; }
        .entry { margin-bottom: 20px; }
        .entry-title { font-weight: bold; font-size: 16px; color: #2d3e50; }
        .entry-sub { color: #607d8b; font-size: 14px; margin-bottom: 5px; }
        .skill-tag { display: inline-block; background: #455a64; color: #fff; padding: 4px 10px; border-radius: 4px; font-size: 12px; margin: 0 5px 5px 0; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="photo-wrap">
            <?php if (!empty($student['photo_base64'])): ?>
                <img src="<?= $student['photo_base64'] ?>" alt="Profile">
            <?php else: ?>
                <div style="width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#ccc;">No Photo</div>
            <?php endif; ?>
        </div>

        <div class="section-side">
            <div class="section-side-title">Contact</div>
            <div class="contact-item">📧 <?= htmlspecialchars($student['email'] ?? '') ?></div>
            <div class="contact-item">📞 <?= htmlspecialchars($student['phone'] ?? '') ?></div>
            <div class="contact-item">📍 <?= htmlspecialchars($student['city'] ?? '') ?></div>
            <?php if(!empty($student['linkedin_url'])): ?>
            <div class="contact-item">🔗 LinkedIn</div>
            <?php endif; ?>
        </div>

        <?php if (!empty($student['skills'])): ?>
        <div class="section-side">
            <div class="section-side-title">Skills</div>
            <?php foreach ($student['skills'] as $skill): ?>
                <span class="skill-tag"><?= htmlspecialchars($skill) ?></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="main">
        <h1 class="name"><?= htmlspecialchars($student['full_name'] ?? 'N/A') ?></h1>
        <div class="title"><?= htmlspecialchars($student['branch'] ?? 'Engineering Student') ?></div>

        <?php if (!empty($student['profile_summary'])): ?>
        <div class="section-main">
            <div class="section-main-title">About Me</div>
            <p style="line-height:1.6;"><?= nl2br(htmlspecialchars($student['profile_summary'])) ?></p>
        </div>
        <?php endif; ?>

        <div class="section-main">
            <div class="section-main-title">Education</div>
            <?php if (!empty($student['education'])): ?>
                <?php foreach ($student['education'] as $edu): ?>
                <div class="entry">
                    <div class="entry-title"><?= htmlspecialchars($edu['institution'] ?? '') ?></div>
                    <div class="entry-sub"><?= htmlspecialchars($edu['degree'] ?? '') ?> | <?= htmlspecialchars($edu['year'] ?? '') ?></div>
                    <div class="entry-sub">Grade: <?= htmlspecialchars($edu['score'] ?? '') ?></div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="entry">
                    <div class="entry-title"><?= htmlspecialchars($student['college'] ?? 'UVPCE') ?></div>
                    <div class="entry-sub">B.Tech in <?= htmlspecialchars($student['branch'] ?? '') ?> | CGPA: <?= htmlspecialchars((string)($student['cgpa'] ?? '0.0')) ?></div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($student['projects'])): ?>
        <div class="section-main">
            <div class="section-main-title">Projects</div>
            <?php foreach ($student['projects'] as $proj): ?>
            <div class="entry">
                <div class="entry-title"><?= htmlspecialchars($proj['title'] ?? '') ?></div>
                <p style="font-size:14px; margin-top:5px;"><?= htmlspecialchars($proj['description'] ?? '') ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>
