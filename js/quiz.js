const QUIZ_LEVELS = {
  1: { name: 'Level 1 — Easy', timePerQ: 30, xpMultiplier: 1 },
  2: { name: 'Level 2 — Medium', timePerQ: 45, xpMultiplier: 2 },
  3: { name: 'Level 3 — Hard', timePerQ: 60, xpMultiplier: 3 },
  4: { name: 'Level 4 — Very Hard', timePerQ: 75, xpMultiplier: 4 },
  5: { name: 'Level 5 — Extreme', timePerQ: 90, xpMultiplier: 5 },
};

let currentCategory = '';
let currentLevel = 1;
let currentQuestions = [];
let currentQuestionIndex = 0;
let currentScore = 0;
let currentTimer = null;
let currentTimeLeft = 60;
let questionLocked = false;
let answerLog = [];

function getQuestionsForLevel(category, level) {
  const bank = window.quizBank || {};
  const allQ = bank[category] || [];
  const start = (level - 1) * 10;
  const levelQ = allQ.slice(start, start + 10);
  return levelQ.sort(() => Math.random() - 0.5);
}

function startQuiz(category, level) {
  currentCategory = category;
  currentLevel = level || 1;
  currentQuestions = getQuestionsForLevel(category, currentLevel);
  currentQuestionIndex = 0;
  currentScore = 0;
  answerLog = [];

  const levelCfg = QUIZ_LEVELS[currentLevel];
  currentTimeLeft = levelCfg.timePerQ;

  resetQuizUI();
  openModal('quizModal');

  const title = document.getElementById('quizCategoryTitle');
  const catLabels = { quant: 'Quantitative', logical: 'Logical Reasoning', verbal: 'Verbal Ability' };
  if (title) title.textContent = (catLabels[category] || category) + ' — ' + levelCfg.name;

  showQuestion(0);
}

function updateTimerDisplay() {
  const timer = document.getElementById('quizTimer');
  if (!timer) return;
  timer.textContent = '⏱ ' + currentTimeLeft + 's';
  timer.classList.toggle('urgent', currentTimeLeft <= 10);
}

function resetQuizUI() {
  ['quizQuestion', 'quizOptions', 'quizTimer', 'quizCounter'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.style.display = '';
  });
  const result = document.getElementById('quizResult');
  if (result) {
    result.style.display = 'none';
    result.innerHTML = '';
  }
  const progress = document.getElementById('quizProgressFill');
  if (progress) progress.style.width = '0%';
}

function showQuestion(index) {
  if (index >= currentQuestions.length) {
    showResult();
    return;
  }
  questionLocked = false;
  currentQuestionIndex = index;
  const levelCfg = QUIZ_LEVELS[currentLevel];
  currentTimeLeft = levelCfg.timePerQ;
  updateTimerDisplay();

  const q = currentQuestions[index];
  const total = currentQuestions.length;

  document.getElementById('quizQuestion').textContent = q.q;
  document.getElementById('quizCounter').textContent = 'Q ' + (index + 1) + ' / ' + total + ' | Level ' + currentLevel;
  document.getElementById('quizProgressFill').style.width = ((index / total) * 100) + '%';

  const optionsWrap = document.getElementById('quizOptions');
  optionsWrap.innerHTML = '';
  q.opts.forEach((opt, oi) => {
    const btn = document.createElement('button');
    btn.className = 'quiz-option';
    const prefix = q.type === 'tf' ? (oi === 0 ? 'True: ' : 'False: ') : (String.fromCharCode(65 + oi) + ') ');
    btn.textContent = prefix + opt;
    btn.addEventListener('click', () => selectAnswer(oi, q.ans, q.q, opt));
    optionsWrap.appendChild(btn);
  });

  clearInterval(currentTimer);
  currentTimer = setInterval(() => {
    currentTimeLeft--;
    updateTimerDisplay();
    if (currentTimeLeft <= 0) {
      clearInterval(currentTimer);
      if (!questionLocked) {
        questionLocked = true;
        answerLog.push({ q: currentQuestions[index].q, correct: false, timesUp: true });
        highlightCorrect(currentQuestions[index].ans);
        setTimeout(() => showQuestion(currentQuestionIndex + 1), 1500);
      }
    }
  }, 1000);
}

function highlightCorrect(correctIndex) {
  const opts = document.querySelectorAll('.quiz-option');
  if (opts[correctIndex]) opts[correctIndex].classList.add('correct');
}

function selectAnswer(selectedIndex, correctIndex, questionText, selectedText) {
  if (questionLocked) return;
  questionLocked = true;
  clearInterval(currentTimer);

  const opts = document.querySelectorAll('.quiz-option');
  const isCorrect = selectedIndex === correctIndex;
  if (opts[selectedIndex]) opts[selectedIndex].classList.add(isCorrect ? 'correct' : 'wrong');
  if (!isCorrect && opts[correctIndex]) opts[correctIndex].classList.add('correct');
  if (isCorrect) currentScore++;

  answerLog.push({ q: questionText, selected: selectedText, correct: isCorrect });
  setTimeout(() => showQuestion(currentQuestionIndex + 1), 1200);
}

function showResult() {
  clearInterval(currentTimer);
  const total = currentQuestions.length;
  const pct = total > 0 ? Math.round((currentScore / total) * 100) : 0;
  const levelCfg = QUIZ_LEVELS[currentLevel];
  const xp = currentScore * 10 * levelCfg.xpMultiplier;
  const wrong = total - currentScore;

  ['quizQuestion', 'quizOptions', 'quizTimer', 'quizCounter'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.style.display = 'none';
  });
  document.getElementById('quizProgressFill').style.width = '100%';

  const result = document.getElementById('quizResult');
  result.style.display = 'block';

  const correctPct = Math.round((currentScore / total) * 100);
  const wrongPct = Math.round((wrong / total) * 100);
  const grade = pct >= 90 ? 'Excellent! 🏆' : pct >= 70 ? 'Good Job! ⭐' : pct >= 50 ? 'Keep Going! 💪' : 'Practice More! 📚';

  result.innerHTML = `
    <div style="text-align:center;margin-bottom:16px;">
      <div style="font-size:40px;font-weight:700;color:#1D9E75;">${pct}%</div>
      <div style="font-size:18px;font-weight:600;color:#1a1a1a;">${grade}</div>
      <div style="font-size:13px;color:#666;margin:4px 0;">Score: ${currentScore}/${total} | XP Earned: +${xp}</div>
    </div>
    <div style="background:#f5f5f5;border-radius:12px;padding:16px;margin-bottom:14px;">
      <div style="font-size:12px;color:#555;margin-bottom:8px;font-weight:600;">Performance Breakdown</div>
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
        <span style="font-size:12px;color:#1D9E75;width:60px;">Correct</span>
        <div style="flex:1;background:#e0e0e0;border-radius:10px;height:16px;overflow:hidden;">
          <div style="width:${correctPct}%;background:#1D9E75;height:100%;border-radius:10px;transition:width 1s;"></div>
        </div>
        <span style="font-size:12px;font-weight:600;color:#1D9E75;">${currentScore}</span>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="font-size:12px;color:#c00;width:60px;">Wrong</span>
        <div style="flex:1;background:#e0e0e0;border-radius:10px;height:16px;overflow:hidden;">
          <div style="width:${wrongPct}%;background:#e74c3c;height:100%;border-radius:10px;transition:width 1s;"></div>
        </div>
        <span style="font-size:12px;font-weight:600;color:#c00;">${wrong}</span>
      </div>
    </div>
    ${answerLog.length > 0 ? `
    <div style="font-size:12px;color:#555;font-weight:600;margin-bottom:6px;">Question Review</div>
    <div style="max-height:160px;overflow-y:auto;margin-bottom:12px;">
      ${answerLog.slice(0, 5).map((a) => `
        <div style="padding:6px 0;border-bottom:1px solid #eee;font-size:11px;">
          <span style="color:${a.correct ? '#1D9E75' : '#c00'};font-weight:600;">${a.correct ? '✓' : '✗'}</span>
          <span style="color:#333;margin-left:6px;">${a.q ? a.q.substring(0, 50) + '...' : 'Time up'}</span>
        </div>
      `).join('')}
    </div>
    ` : ''}
    <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
      <button class="btn btn-pink" onclick="retryQuiz()" style="font-size:12px;padding:8px 16px;">Retry</button>
      ${currentLevel < 5 ? `<button class="btn btn-outline-pink" onclick="startQuiz('${currentCategory}', ${currentLevel + 1})" style="font-size:12px;padding:8px 16px;">Level ${currentLevel + 1} →</button>` : ''}
      <button class="btn btn-secondary" onclick="closeModal('quizModal');resetQuizUI();" style="font-size:12px;padding:8px 16px;">Close</button>
    </div>
  `;

  const payload = new FormData();
  payload.append('category', currentCategory);
  payload.append('score', currentScore);
  payload.append('total', total);
  fetch('php/api_student.php?action=save_quiz', { method: 'POST', body: payload }).catch(() => {});
}

function retryQuiz() {
  startQuiz(currentCategory, currentLevel);
}

window.startQuiz = startQuiz;
window.retryQuiz = retryQuiz;
window.resetQuizUI = resetQuizUI;
