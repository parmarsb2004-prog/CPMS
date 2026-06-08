<?php
/**
 * PROFESSIONAL AI RESUME BUILDER (V3)
 * Pure JavaScript Live Preview - No PHP GD dependencies.
 * Persistence & Print Optimized.
 */
declare(strict_types=1);

try {
    require_once 'php/config.php';
    require_once 'php/db_migration.php';

    require_auth('student', false);

    $conn = get_db_connection();
    $userId = (int) $_SESSION['user_id'];

    $stmt = $conn->prepare("SELECT s.*, u.email, u.phone, u.roll_number FROM students s JOIN users u ON u.id = s.user_id WHERE s.user_id = ? LIMIT 1");
    if (!$stmt) throw new Exception($conn->error);
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student) {
        header('Location: student-profile-setup.php');
        exit;
    }

} catch (Throwable $e) {
    die("Setup Required: " . htmlspecialchars($e->getMessage()));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Professional Resume Builder | CPMS</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    
    <style>
        :root { --primary:#ff6b9d; --primary-dark:#e05586; --accent:#2d3e50; --bg:#f5f7fa; --white:#ffffff; --text-main:#2d3e50; --text-muted:#6b778c; --radius:12px; --shadow:0 10px 30px rgba(0,0,0,0.05); }
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'DM Sans', sans-serif; background:var(--bg); color:var(--text-main); overflow-x:hidden; }
        .app { display:grid; grid-template-columns:450px 1fr; height:100vh; }

        .controls { background:var(--white); border-right:1px solid #e1e4e8; padding:30px; overflow-y:auto; position:relative; z-index:10; }
        .section-title { font-size:14px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:var(--text-muted); margin:25px 0 15px; display:flex; align-items:center; gap:10px; }
        .section-title span { flex:1; height:1px; background:#eee; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display:block; font-size:13px; font-weight:600; margin-bottom:8px; }
        .form-control { width:100%; padding:12px; border:1.5px solid #edf2f7; border-radius:8px; font-size:14px; transition:0.3s; font-family:inherit; }
        .form-control:focus { outline:none; border-color:var(--primary); box-shadow:0 0 0 3px rgba(255,107,157,0.1); }

        .photo-upload-wrap { text-align:center; margin-bottom:30px; }
        .photo-circle { width:100px; height:100px; border-radius:50%; border:3px dashed #ddd; margin:0 auto 10px; display:flex; align-items:center; justify-content:center; cursor:pointer; overflow:hidden; background:#fafafa; position:relative; }
        .photo-circle img { width:100%; height:100%; object-fit:cover; display:none; }
        .remove-photo-btn { position:absolute; bottom:0; right:0; background:#ff5c5c; color:white; border:none; width:25px; height:25px; border-radius:50%; cursor:pointer; display:none; }

        .dynamic-list { margin-bottom: 10px; }
        .dynamic-item { background:#f8fbff; border:1px solid #e1e9f0; border-radius:10px; padding:15px; margin-bottom:15px; position:relative; }
        .btn-remove { position:absolute; top:10px; right:10px; background:#ffebeb; color:#ff5c5c; border:none; width:22px; height:22px; border-radius:50%; font-size:12px; cursor:pointer; display:flex; align-items:center; justify-content:center; }
        .btn-add { background:#f0f7ff; color:#007bff; border:1.5px dashed #007bff; width:100%; padding:12px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; margin-top:10px; }

        .skills-wrap { display:flex; flex-wrap:wrap; gap:8px; margin-top:10px; }
        .skill-tag { background:var(--accent); color:white; padding:5px 12px; border-radius:20px; font-size:11px; display:flex; align-items:center; gap:8px; }
        .skill-tag button { background:none; border:none; color:#ff6b9d; cursor:pointer; font-weight:bold; }

        .preview-pane { padding:40px; display:flex; justify-content:center; overflow-y:auto; background:#e9ecf0; scroll-behavior:smooth; }
        .resume-paper { width:794px; min-height:1123px; background:white; padding:50px; box-shadow:0 20px 50px rgba(0,0,0,0.1); position:relative; }

        .resume-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:40px; border-bottom: 2px solid #2d3e50; padding-bottom: 20px; }
        .res-name-wrap h1 { font-family:'Playfair Display', serif; font-size:38px; color:var(--accent); }
        .res-name-wrap p { font-size:15px; color:var(--primary); font-weight:600; text-transform:uppercase; letter-spacing:1px; }
        .res-contact { font-size:12px; color:var(--text-muted); margin-top:10px; display:grid; grid-template-columns: 1fr 1fr; gap:5px; }
        .res-photo { width:110px; height:110px; border-radius:12px; object-fit:cover; display:none; }

        .res-section { margin-bottom:25px; }
        .res-sec-title { font-family:'Playfair Display', serif; font-size:17px; font-weight:700; color:var(--accent); border-bottom:1px solid #eee; padding-bottom:5px; margin-bottom:12px; text-transform:uppercase; }
        .res-entry { margin-bottom:12px; }
        .res-entry-head { display:flex; justify-content:space-between; font-weight:700; font-size:14px; }
        .res-entry-sub { display:flex; justify-content:space-between; font-style:italic; font-size:13px; color:var(--text-muted); }
        .res-entry-desc { font-size:13px; line-height:1.5; margin-top:5px; color:#444; }

        .floating-actions { position:fixed; bottom:30px; right:30px; display:flex; gap:15px; z-index:100; }
        .btn-fab { padding: 12px 25px; border-radius:30px; font-weight:700; cursor:pointer; border:none; transition:0.3s; }
        .btn-download { background:var(--primary); color:white; box-shadow:0 8px 15px rgba(255,107,157,0.3); }
        .btn-reset { background:#666; color:white; }

        @media print {
            .main-header, .main-sidebar, .content-header, nav, header, footer, .navbar, .sidebar, 
            .sidebar-header, .tabs, .sidebar-footer, .btn-download, .btn-reset, .preview-label,
            .floating-actions, .controls, .template-card, .main-sidebar, .left-side, 
            .wrapper > .content-wrapper > .row > .col-sm-3 {
                display: none !important;
            }
            body, html { background: white !important; margin: 0 !important; padding: 0 !important; }
            .preview-pane { padding: 0 !important; background: white !important; display: block !important; }
            .resume-paper { box-shadow: none !important; width: 100% !important; min-height: auto !important; transform: none !important; margin: 0 !important; padding: 1cm; }
            .app { display: block !important; height: auto !important; overflow: visible !important; }
            @page { size: A4; margin: 0; }
        }
    </style>
</head>
<body>

<div class="app">
    <div class="controls">
        <a href="dashboard.php" style="color:var(--text-muted); text-decoration:none; font-size:12px; font-weight:700;">← BACK TO DASHBOARD</a>
        <h2 style="margin-top:10px; font-family:'Playfair Display';">Resume Builder</h2>

        <div class="photo-upload-wrap">
            <div class="photo-circle" onclick="document.getElementById('photoInput').click()">
                <div id="uploadIcon" style="font-size:24px; color:#ccc;">📷</div>
                <img id="photoPreviewForm" src="">
                <button id="removePhotoBtn" class="remove-photo-btn" onclick="event.stopPropagation(); removePhoto()">×</button>
            </div>
            <input type="file" id="photoInput" style="display:none" accept="image/*" onchange="handlePhoto(this)">
        </div>

        <div class="section-title">Identity <span></span></div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
            <div class="form-group"><label>First Name</label><input type="text" id="firstName" class="form-control" placeholder="John" value="<?= explode(' ', $student['full_name'])[0] ?>"></div>
            <div class="form-group"><label>Last Name</label><input type="text" id="lastName" class="form-control" placeholder="Doe" value="<?= explode(' ', $student['full_name'])[1] ?? '' ?>"></div>
        </div>
        <div class="form-group"><label>Professional Role</label><input type="text" id="role" class="form-control" placeholder="Full Stack Developer" value="<?= $student['branch'] ?? '' ?>"></div>
        
        <div class="section-title">Contact <span></span></div>
        <div class="form-group"><label>Email</label><input type="email" id="email" class="form-control" value="<?= $student['email'] ?>"></div>
        <div class="form-group"><label>Phone</label><input type="text" id="phone" class="form-control" value="<?= $student['phone'] ?>"></div>
        <div class="form-group"><label>Location</label><input type="text" id="location" class="form-control" placeholder="Gujarat, India" value="<?= ($student['city']??'').', '.($student['state']??'') ?>"></div>
        <div class="form-group"><label>Roll Number</label><input type="text" id="rollNo" class="form-control" value="<?= $student['roll_number'] ?>"></div>

        <div class="section-title">Social & Web <span></span></div>
        <div class="form-group"><label>LinkedIn</label><input type="text" id="linkedin" class="form-control" value="<?= $student['linkedin_url'] ?? '' ?>"></div>
        <div class="form-group"><label>GitHub</label><input type="text" id="github" class="form-control" value="<?= $student['github_url'] ?? '' ?>"></div>
        <div class="form-group"><label>Portfolio/Website</label><input type="text" id="website" class="form-control" value="<?= $student['portfolio_url'] ?? '' ?>"></div>

        <div class="section-title">About Me <span></span></div>
        <div class="form-group"><label>Summary</label><textarea id="summary" class="form-control" rows="4"><?= $student['profile_summary'] ?? '' ?></textarea></div>

        <div class="section-title">Skills <span></span></div>
        <div class="form-group">
            <label>Technical Skills</label>
            <input type="text" class="form-control" id="techSkillInput" placeholder="Press Enter" onkeypress="handleSkill(event, 'tech')">
            <div class="skills-wrap" id="techSkillsList"></div>
        </div>
        <div class="form-group">
            <label>Soft Skills</label>
            <input type="text" class="form-control" id="softSkillInput" placeholder="Press Enter" onkeypress="handleSkill(event, 'soft')">
            <div class="skills-wrap" id="softSkillsList"></div>
        </div>

        <div class="section-title">Education <span></span></div>
        <div id="eduList" class="dynamic-list"></div>
        <button class="btn-add" onclick="addEntry('edu')">+ Add Education</button>

        <div class="section-title">Work Experience <span></span></div>
        <div id="expList" class="dynamic-list"></div>
        <button class="btn-add" onclick="addEntry('exp')">+ Add Experience</button>

        <div class="section-title">Projects <span></span></div>
        <div id="projList" class="dynamic-list"></div>
        <button class="btn-add" onclick="addEntry('proj')">+ Add Project</button>

        <div class="section-title">Certifications <span></span></div>
        <div id="certList" class="dynamic-list"></div>
        <button class="btn-add" onclick="addEntry('cert')">+ Add Certification</button>

        <div class="section-title">Achievements <span></span></div>
        <div id="achList" class="dynamic-list"></div>
        <button class="btn-add" onclick="addEntry('ach')">+ Add Achievement</button>

        <div style="height:100px;"></div>
    </div>

    <div class="preview-pane">
        <div class="resume-paper" id="resumePaper">
            <div class="resume-header">
                <div class="res-name-wrap">
                    <h1 id="res-fullName">John Doe</h1>
                    <p id="res-role">Role Title</p>
                    <div class="res-contact" id="res-mini-contact"></div>
                </div>
                <img id="res-photo" src="" class="res-photo">
            </div>

            <div class="res-section" id="res-sec-summary">
                <div class="res-sec-title">Executive Summary</div>
                <div class="res-entry-desc" id="res-summary"></div>
            </div>

            <div class="res-section" id="res-sec-edu">
                <div class="res-sec-title">Education</div>
                <div id="res-edu-list"></div>
            </div>

            <div class="res-section" id="res-sec-exp">
                <div class="res-sec-title">Experience</div>
                <div id="res-exp-list"></div>
            </div>

            <div class="res-section" id="res-sec-proj">
                <div class="res-sec-title">Key Projects</div>
                <div id="res-proj-list"></div>
            </div>

            <div class="res-section" id="res-sec-skills">
                <div class="res-sec-title">Skills & Competencies</div>
                <div class="resume-skills" id="res-skills-combined"></div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div class="res-section" id="res-sec-cert">
                    <div class="res-sec-title">Certifications</div>
                    <div id="res-cert-list" style="font-size:13px; color:#444;"></div>
                </div>
                <div class="res-section" id="res-sec-ach">
                    <div class="res-sec-title">Achievements</div>
                    <div id="res-ach-list" style="font-size:13px; color:#444;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="floating-actions">
    <button class="btn-fab btn-reset" onclick="if(confirm('Reset all data?')){localStorage.removeItem('cpms_resume_data');location.reload();}">Reset</button>
    <button class="btn-fab btn-download" onclick="downloadPDF()">Download PDF</button>
</div>

<script>
    const state = { techSkills:[], softSkills:[], langSkills:[], photo:'', edu:[], exp:[], proj:[], cert:[], ach:[] };
    const counters = { edu:0, exp:0, proj:0, cert:0, ach:0 };
    const v = (id) => document.getElementById(id)?.value || '';

    function handlePhoto(input) {
        const file = input.files[0];
        if(!file) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            state.photo = e.target.result;
            document.getElementById('photoPreviewForm').src = state.photo;
            document.getElementById('photoPreviewForm').style.display = 'block';
            document.getElementById('uploadIcon').style.display = 'none';
            document.getElementById('removePhotoBtn').style.display = 'block';
            update();
        };
        reader.readAsDataURL(file);
    }
    function removePhoto() {
        state.photo = '';
        document.getElementById('photoPreviewForm').src = '';
        document.getElementById('photoPreviewForm').style.display = 'none';
        document.getElementById('uploadIcon').style.display = 'block';
        document.getElementById('removePhotoBtn').style.display = 'none';
        update();
    }

    function handleSkill(e, type) {
        if(e.key === 'Enter' && e.target.value.trim()){
            state[type+'Skills'].push(e.target.value.trim());
            e.target.value = '';
            renderSkillTags(type);
            update();
        }
    }
    function renderSkillTags(type) {
        const list = document.getElementById(type+'SkillsList');
        list.innerHTML = '';
        state[type+'Skills'].forEach((s, i) => {
            list.innerHTML += `<div class="skill-tag">${s}<button onclick="state['${type}Skills'].splice(${i},1);renderSkillTags('${type}');update();">×</button></div>`;
        });
    }

    function addEntry(type) {
        const id = counters[type]++;
        state[type].push({id});
        renderEntry(type, id);
        update();
    }
    function renderEntry(type, id) {
        const container = document.getElementById(type+'List');
        const div = document.createElement('div');
        div.className = 'dynamic-item';
        div.id = `${type}-item-${id}`;
        
        let fields = '';
        if(type==='edu') fields = `<input type="text" id="edu-inst-${id}" class="form-control mb-1" placeholder="University" oninput="update()"> <input type="text" id="edu-deg-${id}" class="form-control mb-1" placeholder="Degree" oninput="update()"> <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:5px;"><input type="text" id="edu-from-${id}" class="form-control" placeholder="From" oninput="update()"><input type="text" id="edu-to-${id}" class="form-control" placeholder="To" oninput="update()"><input type="text" id="edu-grade-${id}" class="form-control" placeholder="Grade" oninput="update()"></div>`;
        if(type==='exp') fields = `<input type="text" id="exp-comp-${id}" class="form-control mb-1" placeholder="Company" oninput="update()"> <input type="text" id="exp-role-${id}" class="form-control mb-1" placeholder="Role" oninput="update()"> <div style="display:grid; grid-template-columns:1fr 1fr; gap:5px;"><input type="text" id="exp-dur-${id}" class="form-control" placeholder="Duration" oninput="update()"><input type="text" id="exp-loc-${id}" class="form-control" placeholder="Location" oninput="update()"></div><textarea id="exp-desc-${id}" class="form-control mt-1" rows="2" placeholder="Description" oninput="update()"></textarea>`;
        if(type==='proj') fields = `<input type="text" id="proj-name-${id}" class="form-control mb-1" placeholder="Project Name" oninput="update()"> <input type="text" id="proj-tech-${id}" class="form-control mb-1" placeholder="Tech Used" oninput="update()"> <input type="text" id="proj-link-${id}" class="form-control mb-1" placeholder="Link" oninput="update()"><textarea id="proj-desc-${id}" class="form-control" rows="2" placeholder="Brief" oninput="update()"></textarea>`;
        if(type==='cert') fields = `<input type="text" id="cert-name-${id}" class="form-control mb-1" placeholder="Certificate Name" oninput="update()"> <input type="text" id="cert-org-${id}" class="form-control mb-1" placeholder="Issuing Org" oninput="update()"> <input type="text" id="cert-year-${id}" class="form-control" placeholder="Year" oninput="update()">`;
        if(type==='ach') fields = `<input type="text" id="ach-title-${id}" class="form-control mb-1" placeholder="Title" oninput="update()"> <textarea id="ach-desc-${id}" class="form-control" rows="2" placeholder="Detail" oninput="update()"></textarea>`;

        div.innerHTML = `<button class="btn-remove" onclick="removeEntry('${type}', ${id})">×</button>${fields}`;
        container.appendChild(div);
    }
    function removeEntry(type, id) {
        state[type] = state[type].filter(x => x.id !== id);
        document.getElementById(`${type}-item-${id}`).remove();
        update();
    }

    function saveToStorage() {
        const data = {
            firstName: v('firstName'), lastName: v('lastName'), role: v('role'),
            email: v('email'), phone: v('phone'), location: v('location'),
            rollNo: v('rollNo'), linkedin: v('linkedin'), github: v('github'),
            website: v('website'), summary: v('summary'),
            techSkills: state.techSkills, softSkills: state.softSkills, langSkills: state.langSkills,
            photo: state.photo,
            edu: state.edu.map(e => ({ id:e.id, inst:v(`edu-inst-${e.id}`), deg:v(`edu-deg-${e.id}`), from:v(`edu-from-${e.id}`), to:v(`edu-to-${e.id}`), grade:v(`edu-grade-${e.id}`) })),
            exp: state.exp.map(e => ({ id:e.id, comp:v(`exp-comp-${e.id}`), role:v(`exp-role-${e.id}`), dur:v(`exp-dur-${e.id}`), loc:v(`exp-loc-${e.id}`), desc:v(`exp-desc-${e.id}`) })),
            proj: state.proj.map(e => ({ id:e.id, name:v(`proj-name-${e.id}`), tech:v(`proj-tech-${e.id}`), link:v(`proj-link-${e.id}`), desc:v(`proj-desc-${e.id}`) })),
            cert: state.cert.map(e => ({ id:e.id, name:v(`cert-name-${e.id}`), org:v(`cert-org-${e.id}`), year:v(`cert-year-${e.id}`) })),
            ach: state.ach.map(e => ({ id:e.id, title:v(`ach-title-${e.id}`), desc:v(`ach-desc-${e.id}`) }))
        };
        localStorage.setItem('cpms_resume_data', JSON.stringify(data));
    }

    function loadFromStorage() {
        const raw = localStorage.getItem('cpms_resume_data');
        if (!raw) return;
        try {
            const d = JSON.parse(raw);
            const setVal = (id, val) => { const el = document.getElementById(id); if(el && val) el.value = val; };
            setVal('firstName', d.firstName); setVal('lastName', d.lastName);
            setVal('role', d.role); setVal('email', d.email); setVal('phone', d.phone);
            setVal('location', d.location); setVal('rollNo', d.rollNo);
            setVal('linkedin', d.linkedin); setVal('github', d.github);
            setVal('website', d.website); setVal('summary', d.summary);
            state.techSkills = d.techSkills || [];
            state.softSkills = d.softSkills || [];
            state.langSkills = d.langSkills || [];
            ['tech','soft','lang'].forEach(t => renderSkillTags(t));
            if (d.photo) {
                state.photo = d.photo;
                document.getElementById('photoPreviewForm').src = d.photo;
                document.getElementById('photoPreviewForm').style.display = 'block';
                document.getElementById('uploadIcon').style.display = 'none';
                document.getElementById('removePhotoBtn').style.display = 'block';
            }
            const restoreEntries = (type, arr) => {
                if (!arr || !arr.length) return;
                state[type] = [];
                document.getElementById(type+'List').innerHTML = '';
                arr.forEach(item => {
                    const id = item.id;
                    state[type].push({id});
                    counters[type] = Math.max(counters[type], id + 1);
                    renderEntry(type, id);
                    Object.keys(item).forEach(key => {
                        if(key==='id') return;
                        const el = document.getElementById(`${type}-${key}-${id}`);
                        if(el && item[key]) el.value = item[key];
                    });
                });
            };
            restoreEntries('edu', d.edu);
            restoreEntries('exp', d.exp);
            restoreEntries('proj', d.proj);
            restoreEntries('cert', d.cert);
            restoreEntries('ach', d.ach);
            update();
        } catch(e) { console.error('Resume load error:', e); }
    }

    function update() {
        // Header
        document.getElementById('res-fullName').innerText = (v('firstName') + ' ' + v('lastName')).trim() || 'Your Name';
        document.getElementById('res-role').innerText = v('role') || 'Creative Professional';
        const contactArr = [];
        if(v('email')) contactArr.push(`📧 ${v('email')}`);
        if(v('phone')) contactArr.push(`📞 ${v('phone')}`);
        if(v('location')) contactArr.push(`📍 ${v('location')}`);
        if(v('github')) contactArr.push(`🐙 GitHub`);
        document.getElementById('res-mini-contact').innerHTML = contactArr.map(x => `<span>${x}</span>`).join('');
        
        if(state.photo) {
            document.getElementById('res-photo').src = state.photo;
            document.getElementById('res-photo').style.display = 'block';
        } else {
            document.getElementById('res-photo').style.display = 'none';
        }

        // Summary
        document.getElementById('res-summary').innerText = v('summary');
        document.getElementById('res-sec-summary').style.display = v('summary') ? 'block' : 'none';

        // Skills
        const combined = [...state.techSkills, ...state.softSkills];
        document.getElementById('res-skills-combined').innerHTML = combined.map(s => `<div class="resume-skill-item">${s}</div>`).join('');
        document.getElementById('res-sec-skills').style.display = combined.length ? 'block' : 'none';

        // Lists
        const renderListPreview = (type, targetId, secId) => {
            const list = document.getElementById(targetId);
            list.innerHTML = '';
            let count = 0;
            state[type].forEach(item => {
                const id = item.id;
                let html = '';
                if(type==='edu' && v('edu-inst-'+id)) {
                    html = `<div class="res-entry"><div class="res-entry-head"><span>${v('edu-inst-'+id)}</span><span>${v('edu-from-'+id)} - ${v('edu-to-'+id)}</span></div><div class="res-entry-sub"><span>${v('edu-deg-'+id)}</span><span>${v('edu-grade-'+id)}</span></div></div>`;
                }
                if(type==='exp' && v('exp-comp-'+id)) {
                    html = `<div class="res-entry"><div class="res-entry-head"><span>${v('exp-comp-'+id)}</span><span>${v('exp-dur-'+id)}</span></div><div class="res-entry-sub"><span>${v('exp-role-'+id)}</span><span>${v('exp-loc-'+id)}</span></div><div class="res-entry-desc">${v('exp-desc-'+id)}</div></div>`;
                }
                if(type==='proj' && v('proj-name-'+id)) {
                    html = `<div class="res-entry"><div class="res-entry-head"><span>${v('proj-name-'+id)}</span></div><div class="res-entry-sub">${v('proj-tech-'+id)} | ${v('proj-link-'+id)}</div><div class="res-entry-desc">${v('proj-desc-'+id)}</div></div>`;
                }
                if(type==='cert' && v('cert-name-'+id)) {
                    html = `<div style="margin-bottom:5px;"><strong>${v('cert-name-'+id)}</strong> - ${v('cert-org-'+id)} (${v('cert-year-'+id)})</div>`;
                }
                if(type==='ach' && v('ach-title-'+id)) {
                    html = `<div style="margin-bottom:8px;"><strong>${v('ach-title-'+id)}</strong>: ${v('ach-desc-'+id)}</div>`;
                }
                if(html) { list.innerHTML += html; count++; }
            });
            document.getElementById(secId).style.display = count ? 'block' : 'none';
        };

        renderListPreview('edu', 'res-edu-list', 'res-sec-edu');
        renderListPreview('exp', 'res-exp-list', 'res-sec-exp');
        renderListPreview('proj', 'res-proj-list', 'res-sec-proj');
        renderListPreview('cert', 'res-cert-list', 'res-sec-cert');
        renderListPreview('ach', 'res-ach-list', 'res-sec-ach');

        saveToStorage();
    }

    function downloadPDF() {
        const btn = document.querySelector('.btn-download');
        const original = btn.innerHTML;
        btn.innerHTML = '⏳ Preparing...';
        btn.disabled = true;
        
        // Hide AdminLTE sidebars/headers etc
        const toHide = document.querySelectorAll('.main-sidebar, .main-header, .content-header, nav, .navbar-static-top');
        toHide.forEach(el => el.dataset.printHide = el.style.display);
        
        setTimeout(() => {
            window.print();
            btn.innerHTML = original;
            btn.disabled = false;
        }, 500);
    }

    // INIT
    document.querySelectorAll('.form-control').forEach(el => el.addEventListener('input', update));
    loadFromStorage();
    if (!localStorage.getItem('cpms_resume_data')) {
        addEntry('edu');
        update();
    }
</script>

</body>
</html>
