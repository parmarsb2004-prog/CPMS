<?php
/**
 * EXECUTIVE RESUME TEMPLATE
 * Professional, dark header, strong branding.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: 'Garamond', serif; color: #1a1a2e; margin: 0; padding: 0; background: #fff; line-height: 1.4; }
        .top-bar { background: #1a1a2e; color: #fff; padding: 40px; display: flex; align-items: center; justify-content: space-between; border-bottom: 5px solid #f0a500; }
        .header-text h1 { font-size: 42px; margin: 0; letter-spacing: 2px; text-transform: uppercase; }
        .header-text p { font-size: 18px; color: #f0a500; margin: 5px 0 0; font-weight: bold; }
        .photo-box { width: 120px; height: 140px; border: 3px solid #fff; box-shadow: 0 5px 15px rgba(0,0,0,0.3); overflow: hidden; }
        .photo-box img { width: 100%; height: 100%; object-fit: cover; }
        .content { padding: 40px; display: grid; grid-template-columns: 1fr 2fr; gap: 40px; }
        .section-title { font-size: 16px; font-weight: bold; color: #1a1a2e; border-bottom: 2px solid #1a1a2e; padding-bottom: 3px; margin: 25px 0 10px; text-transform: uppercase; }
        .sidebar { background: #f4f4f4; padding: 20px; border-radius: 8px; }
        .contact-info { font-size: 14px; margin-bottom: 20px; }
        .edu-item { margin-bottom: 15px; font-size: 14px; }
        .main-col h2 { font-size: 16px; margin: 20px 0 10px; color: #1a1a2e; background: #eaedf0; padding: 5px 10px; }
        .job { margin-bottom: 20px; }
        .job-title { font-weight: bold; font-size: 16px; display: flex; justify-content: space-between; }
        .job-company { color: #f0a500; font-weight: bold; font-size: 14px; }
        .job-desc { font-size: 14px; color: #444; margin-top: 5px; }
        .skill-list { list-style: none; padding: 0; margin: 0; font-size: 14px; }
        .skill-list li { margin-bottom: 5px; padding-left: 15px; position: relative; }
        .skill-list li::before { content: '▪'; position: absolute; left: 0; color: #f0a500; }
    </style>
</head>
<body>

    <div class="top-bar">
        <div class="header-text">
            <h1><?= htmlspecialchars($student['full_name'] ?? 'N/A') ?></h1>
            <p><?= htmlspecialchars($student['branch'] ?? 'Engineering Graduate') ?></p>
        </div>
        <?php if (!empty($student['photo_base64'])): ?>
        <div class="photo-box">
            <img src="<?= $student['photo_base64'] ?>" alt="Profile">
        </div>
        <?php endif; ?>
    </div>

    <div class="content">
        <div class="sidebar">
            <div class="section-title">Contact Details</div>
            <div class="contact-info">
                📧 <?= htmlspecialchars($student['email'] ?? '') ?><br>
                📞 <?= htmlspecialchars($student['phone'] ?? '') ?><br>
                📍 <?= htmlspecialchars($student['city'] ?? '') ?>, <?= htmlspecialchars($student['state'] ?? '') ?><br>
                🆔 Roll: <?= htmlspecialchars($student['roll_number'] ?? '') ?>
            </div>

            <div class="section-title">Education</div>
            <?php foreach ($student['education'] ?? [] as $edu): ?>
            <div class="edu-item">
                <strong><?= htmlspecialchars($edu['institution'] ?? '') ?></strong><br>
                <?= htmlspecialchars($edu['degree'] ?? '') ?><br>
                Year: <?= htmlspecialchars($edu['year'] ?? '') ?> | Grade: <?= htmlspecialchars($edu['score'] ?? '') ?>
            </div>
            <?php endforeach; ?>
            <?php if(empty($student['education'])): ?>
                <div class="edu-item">
                    <strong><?= htmlspecialchars($student['college'] ?? 'UVPCE') ?></strong><br>
                    B.Tech <?= htmlspecialchars($student['branch'] ?? '') ?><br>
                    CGPA: <?= htmlspecialchars((string)($student['cgpa'] ?? '')) ?>
                </div>
            <?php endif; ?>

            <?php if(!empty($student['skills'])): ?>
            <div class="section-title">Technical Skills</div>
            <ul class="skill-list">
                <?php foreach ($student['skills'] as $skill): ?>
                    <li><?= htmlspecialchars($skill) ?></li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <div class="main-col">
            <?php if(!empty($student['profile_summary'])): ?>
            <div class="section-title">Professional Profile</div>
            <p style="font-size:15px; color:#333; text-align:justify;"><?= nl2br(htmlspecialchars($student['profile_summary'])) ?></p>
            <?php endif; ?>

            <?php if(!empty($student['experience'])): ?>
            <div class="section-title">Work & Internships</div>
                <?php foreach ($student['experience'] as $exp): ?>
                <div class="job">
                    <div class="job-title">
                        <span><?= htmlspecialchars($exp['role'] ?? '') ?></span>
                        <span style="font-size:12px; color:#888;"><?= htmlspecialchars($exp['duration'] ?? '') ?></span>
                    </div>
                    <div class="job-company"><?= htmlspecialchars($exp['company'] ?? $exp['title'] ?? '') ?></div>
                    <div class="job-desc"><?= htmlspecialchars($exp['description'] ?? '') ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if(!empty($student['projects'])): ?>
            <div class="section-title">Key Projects</div>
                <?php foreach ($student['projects'] as $proj): ?>
                <div class="job">
                    <div class="job-title"><?= htmlspecialchars($proj['title'] ?? '') ?></div>
                    <p style="font-size:14px; margin:5px 0;"><?= htmlspecialchars($proj['description'] ?? '') ?></p>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</body>
</html>
