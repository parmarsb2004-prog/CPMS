<?php
declare(strict_types=1);

require_once __DIR__ . '/php/auth_check.php';
checkStudentAuth();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reasoning Practice | CPMS</title>
<link rel="stylesheet" href="css/style.css">
<style>
body{margin:0;background:#f7fafc;font-family:Arial,sans-serif;color:#1f2d3d;}
.wrap{max-width:900px;margin:0 auto;padding:28px 18px 60px;}
.header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px;}
.header h1{margin:0;font-size:28px;font-family:'Nunito',sans-serif;}
.q-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:14px;transition:all 0.2s;}
.q-num{font-size:11px;font-weight:700;color:#1D9E75;text-transform:uppercase;letter-spacing:0.05em;margin-bottom:6px;}
.q-text{font-weight:600;font-size:14px;color:#1a202c;margin-bottom:12px;line-height:1.6;}
.opts{display:flex;flex-direction:column;gap:7px;}
.opt-btn{padding:10px 14px;border:1px solid #e2e8f0;border-radius:10px;cursor:pointer;font-size:13px;text-align:left;background:#f8fafc;color:#1a202c;transition:all 0.2s;}
.opt-btn:hover:not(:disabled){border-color:#1D9E75;background:#e1f5ee;}
.opt-btn.correct{border-color:#1D9E75;background:#e1f5ee;color:#0F6E56;font-weight:600;}
.opt-btn.wrong{border-color:#e53e3e;background:#fff5f5;color:#c53030;}
.opt-btn:disabled{cursor:default;}
.explanation{margin-top:10px;padding:10px 12px;background:#f0fff4;border-radius:8px;border-left:3px solid #1D9E75;font-size:12px;color:#2d6a4f;display:none;}
.score-bar{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:18px;margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;}
.score-stat{text-align:center;}
.score-num{font-size:24px;font-weight:700;color:#1D9E75;}
.score-lbl{font-size:11px;color:#718096;}
.cat-tabs{display:flex;gap:8px;margin-bottom:18px;flex-wrap:wrap;}
.cat-btn{padding:8px 16px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.2s;color:#4a5568;}
.cat-btn.active{background:#1D9E75;color:#fff;border-color:#1D9E75;}
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <h1>Reasoning Practice</h1>
    <a class="btn btn-secondary" href="student-dashboard.php">← Dashboard</a>
  </div>

  <div class="score-bar">
    <div class="score-stat"><div class="score-num" id="scoreCorrect">0</div><div class="score-lbl">Correct</div></div>
    <div class="score-stat"><div class="score-num" id="scoreWrong" style="color:#e53e3e;">0</div><div class="score-lbl">Wrong</div></div>
    <div class="score-stat"><div class="score-num" id="scoreTotal">0</div><div class="score-lbl">Attempted</div></div>
    <div class="score-stat"><div class="score-num" id="scorePct">0%</div><div class="score-lbl">Accuracy</div></div>
    <button class="btn btn-outline-pink" onclick="resetPractice()" style="font-size:12px;">Reset</button>
  </div>

  <div class="cat-tabs">
    <button class="cat-btn active" onclick="filterCat('all',this)">All Topics</button>
    <button class="cat-btn" onclick="filterCat('analogy',this)">Analogies</button>
    <button class="cat-btn" onclick="filterCat('series',this)">Series</button>
    <button class="cat-btn" onclick="filterCat('syllogism',this)">Syllogisms</button>
    <button class="cat-btn" onclick="filterCat('direction',this)">Direction</button>
    <button class="cat-btn" onclick="filterCat('coding',this)">Coding-Decoding</button>
  </div>

  <div id="questionsContainer"></div>
</div>

<script>
const practiceQuestions = [
  { id:1, cat:'analogy', q:'Doctor : Hospital :: Teacher : ?', opts:['Office','School','Library','Park'], ans:1, exp:'Doctor works in Hospital, Teacher works in School.' },
  { id:2, cat:'series', q:'Find next: 2, 5, 10, 17, 26, ?', opts:['35','37','39','36'], ans:1, exp:'Pattern: +3,+5,+7,+9,+11 → 26+11=37' },
  { id:3, cat:'syllogism', q:'All flowers are trees. All trees are plants. Conclusion: All flowers are plants?', opts:['True','False','Uncertain','Partially true'], ans:0, exp:'By transitivity: flowers→trees→plants, so all flowers are plants.' },
  { id:4, cat:'direction', q:'A walks 5km North, turns right 3km, turns right 5km. Displacement from start?', opts:['3 km East','3 km West','5 km','8 km'], ans:0, exp:'Net movement: 5N,3E,5S = 3km East of start.' },
  { id:5, cat:'coding', q:'If CAT = 24 and DOG = 26, then RAT = ?', opts:['37','39','41','43'], ans:1, exp:'C+A+T=3+1+20=24. D+O+G=4+15+7=26. R+A+T=18+1+20=39.' },
  { id:6, cat:'analogy', q:'Pen : Write :: Brush : ?', opts:['Clean','Paint','Draw','Sketch'], ans:1, exp:'Pen is used to write, Brush is used to paint.' },
  { id:7, cat:'series', q:'Complete: AZ, BY, CX, DW, ?', opts:['EV','EU','FV','EW'], ans:0, exp:'Pattern: each letter moves forward, paired letter moves backward. E+V.' },
  { id:8, cat:'syllogism', q:'No birds are fish. All fish are animals. Conclusion: Some animals are not birds?', opts:['True','False','Indeterminate','Both A and C'], ans:0, exp:'Fish are animals but not birds, so some animals (fish) are not birds.' },
  { id:9, cat:'direction', q:'Sun rises in East. At 6AM you face the sun. Your shadow falls in which direction?', opts:['East','West','North','South'], ans:1, exp:'Facing East (toward sun), shadow falls behind you = West.' },
  { id:10, cat:'coding', q:'If FLOWER = GMPXFS, then PLANT = ?', opts:['QMBOU','QMBOV','RMBOU','QLBOU'], ans:0, exp:'Each letter shifted +1: P+1=Q, L+1=M, A+1=B, N+1=O, T+1=U = QMBOU.' },
  { id:11, cat:'analogy', q:'Chapter : Book :: Scene : ?', opts:['Story','Movie','Act','Theatre'], ans:1, exp:'Chapter is part of Book; Scene is part of Movie.' },
  { id:12, cat:'series', q:'Series: 1, 1, 2, 3, 5, 8, 13, ? (Fibonacci)', opts:['18','20','21','19'], ans:2, exp:'Fibonacci: each number = sum of previous two. 8+13=21.' },
  { id:13, cat:'direction', q:'After walking 10km North and 10km East, total distance from start (approx)?', opts:['14.1 km','20 km','10 km','15 km'], ans:0, exp:'Pythagoras: √(10²+10²)=√200≈14.14km.' },
  { id:14, cat:'coding', q:'DELHI coded as EFMIJ. MUMBAI coded as?', opts:['NVNCBJ','NVNCBK','NWNBCJ','NVMBCJ'], ans:0, exp:'Each letter +1: M+1=N, U+1=V, M+1=N, B+1=C, A+1=B, I+1=J = NVNCBJ.' },
  { id:15, cat:'syllogism', q:'All men are mortal. Socrates is a man. Conclusion?', opts:['Socrates is mortal','Socrates is not mortal','Cannot determine','Men are Socrates'], ans:0, exp:'Classic syllogism: All men mortal + Socrates is man = Socrates is mortal.' },
];

let scores = { correct:0, wrong:0, total:0 };
let currentCat = 'all';
let answeredIds = new Set();

function renderQuestions(cat) {
  const container = document.getElementById('questionsContainer');
  const filtered = cat === 'all' ? practiceQuestions : practiceQuestions.filter(q => q.cat === cat);
  container.innerHTML = filtered.map(q => `
    <div class="q-card" id="qcard-${q.id}">
      <div class="q-num">${q.cat.toUpperCase()} • Q${q.id}</div>
      <div class="q-text">${q.q}</div>
      <div class="opts" id="opts-${q.id}">
        ${q.opts.map((opt, i) => `
          <button class="opt-btn ${answeredIds.has(q.id) ? 'disabled' : ''}"
            id="opt-${q.id}-${i}"
            onclick="checkAnswer(${q.id}, ${i}, ${q.ans})"
            ${answeredIds.has(q.id) ? 'disabled' : ''}>
            ${String.fromCharCode(65+i)}. ${opt}
          </button>
        `).join('')}
      </div>
      <div class="explanation" id="exp-${q.id}">
        💡 <strong>Explanation:</strong> ${q.exp}
      </div>
    </div>
  `).join('');
}

function checkAnswer(qId, selectedIdx, correctIdx) {
  if (answeredIds.has(qId)) return;
  answeredIds.add(qId);

  const q = practiceQuestions.find(x => x.id === qId);
  const isCorrect = selectedIdx === correctIdx;

  q.opts.forEach((_, i) => {
    const btn = document.getElementById('opt-' + qId + '-' + i);
    if (btn) btn.disabled = true;
    if (i === correctIdx && btn) btn.classList.add('correct');
    if (i === selectedIdx && !isCorrect && btn) btn.classList.add('wrong');
  });

  const exp = document.getElementById('exp-' + qId);
  if (exp) exp.style.display = 'block';

  scores.total++;
  if (isCorrect) scores.correct++; else scores.wrong++;
  updateScoreBar();
}

function updateScoreBar() {
  document.getElementById('scoreCorrect').textContent = scores.correct;
  document.getElementById('scoreWrong').textContent = scores.wrong;
  document.getElementById('scoreTotal').textContent = scores.total;
  document.getElementById('scorePct').textContent =
    scores.total > 0 ? Math.round((scores.correct / scores.total) * 100) + '%' : '0%';
}

function filterCat(cat, btn) {
  currentCat = cat;
  document.querySelectorAll('.cat-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  renderQuestions(cat);
}

function resetPractice() {
  scores = { correct:0, wrong:0, total:0 };
  answeredIds.clear();
  updateScoreBar();
  renderQuestions(currentCat);
}

renderQuestions('all');
</script>
</body>
</html>
