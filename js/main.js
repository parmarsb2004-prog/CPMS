// CPMS shared frontend helpers

(function initTheme() {
  const savedTheme = localStorage.getItem('theme') || 'light';
  document.documentElement.setAttribute('data-theme', savedTheme);
  document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('darkToggle');
    if (toggle) {
      toggle.textContent = savedTheme === 'dark' ? '☀️' : '🌙';
    }
  });
})();

function toggleDarkMode() {
  const html = document.documentElement;
  const isDark = html.getAttribute('data-theme') === 'dark';
  const nextTheme = isDark ? 'light' : 'dark';
  html.setAttribute('data-theme', nextTheme);
  localStorage.setItem('theme', nextTheme);

  const toggle = document.getElementById('darkToggle');
  if (toggle) {
    toggle.textContent = nextTheme === 'dark' ? '☀️' : '🌙';
  }
}

function hidePreloader() {
  const preloader = document.getElementById('preloader');
  if (!preloader) return;
  preloader.style.opacity = '0';
  preloader.style.transition = 'opacity 0.35s ease';
  setTimeout(() => {
    preloader.style.display = 'none';
  }, 350);
}

window.addEventListener('load', () => setTimeout(hidePreloader, 500));
setTimeout(hidePreloader, 2500);

function showToast(message, type = 'success') {
  let toast = document.getElementById('globalToast');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'globalToast';
    toast.className = 'toast';
    document.body.appendChild(toast);
  }

  toast.className = `toast ${type}`;
  toast.textContent = `${type === 'success' ? '✓' : '✕'} ${message}`;
  toast.classList.add('show');

  clearTimeout(window.__cpmsToastTimer);
  window.__cpmsToastTimer = setTimeout(() => {
    toast.classList.remove('show');
  }, 3200);
}

function openModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.add('open');
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) modal.classList.remove('open');
}

document.addEventListener('click', (event) => {
  const overlay = event.target.closest('.modal-overlay');
  if (overlay && event.target === overlay) {
    overlay.classList.remove('open');
  }
});

function startOTPTimer(seconds, displayId, resendId) {
  const display = document.getElementById(displayId);
  const resend = document.getElementById(resendId);
  if (!display) return;

  let remaining = seconds;
  if (resend) resend.style.display = 'none';

  clearInterval(window.__otpTimer);
  window.__otpTimer = setInterval(() => {
    const mins = Math.floor(remaining / 60);
    const secs = remaining % 60;
    display.textContent = `Resend OTP in ${mins}:${String(secs).padStart(2, '0')}`;

    if (remaining <= 0) {
      clearInterval(window.__otpTimer);
      display.textContent = '';
      if (resend) resend.style.display = 'block';
      return;
    }

    remaining -= 1;
  }, 1000);
}

function clearInlineErrors(form) {
  if (!form) return;
  form.querySelectorAll('.form-control.is-error').forEach((input) => {
    input.classList.remove('is-error');
    const group = input.closest('.form-group');
    if (group) group.classList.remove('has-error');
  });
  form.querySelectorAll('.field-error-message').forEach((message) => message.remove());
}

function showInlineError(input, message) {
  if (!input) return;
  const group = input.closest('.form-group');
  input.classList.add('is-error');
  if (group) {
    group.classList.add('has-error');
    let error = group.querySelector('.field-error-message');
    if (!error) {
      error = document.createElement('div');
      error.className = 'field-error-message';
      group.appendChild(error);
    }
    error.textContent = message;
  }
}

function bindInlineErrorClear(form) {
  if (!form || form.__cpmsInlineBound) return;
  form.__cpmsInlineBound = true;
  form.querySelectorAll('.form-control').forEach((input) => {
    input.addEventListener('input', () => {
      input.classList.remove('is-error');
      const group = input.closest('.form-group');
      if (group) {
        const error = group.querySelector('.field-error-message');
        if (error) error.remove();
        if (!group.querySelector('.field-error-message')) {
          group.classList.remove('has-error');
        }
      }
    });
  });
}

function handleBackendRegistration(form) {
  bindInlineErrorClear(form);
  clearInlineErrors(form);
  const passwordInputs = form.querySelectorAll('input[type="password"]');
  if (passwordInputs.length >= 2 && passwordInputs[0].value !== passwordInputs[1].value) {
    showInlineError(passwordInputs[0], 'Passwords do not match.');
    showInlineError(passwordInputs[1], 'Passwords do not match.');
    return;
  }

  const button = form.querySelector('button[type="submit"]');
  const originalText = button ? button.textContent : '';
  if (button) {
    button.disabled = true;
    button.textContent = 'Processing...';
  }

  const formData = new FormData(form);
  fetch('php/register_process.php', {
    method: 'POST',
    body: formData,
  })
    .then((response) => response.json())
    .then((data) => {
      if (data.status === 'success') {
        showToast(data.message, 'success');
        setTimeout(() => {
          window.location.href = 'login.php';
        }, 1200);
        return;
      }

      const fieldErrors = data.field_errors || {};
      if (data.duplicate_field && !fieldErrors[data.duplicate_field]) {
        fieldErrors[data.duplicate_field] = data.message || 'This field is already registered.';
      }

      const fieldNames = Object.keys(fieldErrors);
      if (fieldNames.length) {
        fieldNames.forEach((field) => {
          const input = form.querySelector(`[name="${field}"]`);
          showInlineError(input, fieldErrors[field]);
        });
      } else {
        showToast(data.message || 'Registration failed.', 'error');
      }
      if (button) {
        button.disabled = false;
        button.textContent = originalText;
      }
    })
    .catch(() => {
      showToast('Registration request failed.', 'error');
      if (button) {
        button.disabled = false;
        button.textContent = originalText;
      }
    });
}

function initHamburger() {
  const hamburger = document.getElementById('hamburger');
  const mobileNav = document.getElementById('mobileNav');
  if (!hamburger || !mobileNav) return;

  hamburger.addEventListener('click', () => {
    hamburger.classList.toggle('open');
    mobileNav.classList.toggle('open');
  });
}

function initSidebarToggle() {
  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar = document.querySelector('.sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  if (!sidebarToggle || !sidebar) return;

  sidebarToggle.addEventListener('click', () => {
    sidebar.classList.toggle('open');
    if (overlay) overlay.classList.toggle('open');
  });

  if (overlay) {
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
    });
  }
}

function initTabs() {
  document.querySelectorAll('.tab-btn').forEach((button) => {
    button.addEventListener('click', () => {
      const group = button.closest('.tab-group');
      if (!group) return;

      group.querySelectorAll('.tab-btn').forEach((btn) => btn.classList.remove('active'));
      group.querySelectorAll('.tab-content').forEach((content) => content.classList.remove('active'));

      button.classList.add('active');
      const target = button.dataset.tab;
      const targetContent = group.querySelector(`#${target}`);
      if (targetContent) {
        targetContent.classList.add('active');
      }
    });
  });
}

function initResumeTemplateCards() {
  document.querySelectorAll('.resume-template-card').forEach((card) => {
    card.addEventListener('click', () => {
      document.querySelectorAll('.resume-template-card').forEach((c) => c.classList.remove('selected'));
      card.classList.add('selected');
    });
  });
}

function initModeToggle() {
  const online = document.getElementById('modeOnline');
  const offline = document.getElementById('modeOffline');
  const meetingField = document.getElementById('meetingLinkField');
  const venueField = document.getElementById('venueField');

  if (!online || !offline) return;

  const applyMode = (mode) => {
    online.classList.toggle('active', mode === 'online');
    offline.classList.toggle('active', mode === 'offline');
    if (meetingField) meetingField.style.display = mode === 'online' ? '' : 'none';
    if (venueField) venueField.style.display = mode === 'offline' ? '' : 'none';
  };

  online.addEventListener('click', () => applyMode('online'));
  offline.addEventListener('click', () => applyMode('offline'));
  applyMode('online');
}

function initSkillTags() {
  document.querySelectorAll('.skill-tag-input').forEach((input) => {
    const wrap = input.closest('.skill-tags-wrap');
    const display = wrap ? wrap.querySelector('.tags-display') : null;
    if (!display) return;

    input.addEventListener('keydown', (event) => {
      if ((event.key === 'Enter' || event.key === ',') && input.value.trim()) {
        event.preventDefault();
        const value = input.value.trim().replace(/,$/, '');
        if (!value) return;

        const chip = document.createElement('span');
        chip.className = 'chip';
        chip.innerHTML = `${value} <span style="cursor:pointer;margin-left:4px;">×</span>`;
        chip.querySelector('span').addEventListener('click', () => chip.remove());
        display.appendChild(chip);
        input.value = '';
      }
    });
  });
}

function initNotificationDropdown() {
  const bell = document.getElementById('notifBell');
  const dropdown = document.getElementById('notifDropdown');
  if (!bell || !dropdown) return;

  bell.addEventListener('click', (event) => {
    event.stopPropagation();
    dropdown.classList.toggle('open');
  });

  document.addEventListener('click', (event) => {
    if (!dropdown.contains(event.target) && event.target !== bell) {
      dropdown.classList.remove('open');
    }
  });
}

function updateNotificationList(data, unread, listId = 'notifDropdownList', badgeId = 'notifBadge') {
  const list = document.getElementById(listId);
  const badge = document.getElementById(badgeId) || document.querySelector('.notif-count');

  if (badge) {
    badge.textContent = unread;
    badge.style.display = unread > 0 ? '' : 'none';
  }

  if (!list) return;

  if (!Array.isArray(data) || data.length === 0) {
    list.innerHTML = '<div class="p-3 text-center text-muted">No notifications yet.</div>';
    return;
  }

  list.innerHTML = data.map((item) => `
    <div class="notif-item ${item.is_read == 0 ? 'unread' : ''}">
      <div class="notif-dot"></div>
      <div>
        <div class="notif-text">${escapeHtml(item.title || 'Notification')} - ${escapeHtml(item.message || '')}</div>
        <div class="notif-time">${new Date(item.created_at).toLocaleString('en-IN')}</div>
      </div>
    </div>
  `).join('');
}

function loadPanelNotifications() {
  let endpoint = null;

  if (document.getElementById('studentJobsTableBody')) {
    endpoint = 'php/api_student.php?action=get_notifications';
  } else if (document.getElementById('recruiterStudentTableBody')) {
    endpoint = 'php/api_recruiter.php?action=get_notifications';
  } else if (document.getElementById('adminStudentTableBody')) {
    endpoint = 'php/admin_api.php?action=get_notifications';
  }

  if (!endpoint) return;

  fetch(endpoint)
    .then((response) => response.json())
    .then((data) => {
      if (data.status === 'success') {
        updateNotificationList(data.data || [], data.unread || 0);
      }
    })
    .catch(() => {});
}

function escapeHtml(value) {
  return String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function initTestimonials() {
  const cards = document.querySelectorAll('#testiSlider .testi-card');
  if (!cards.length) return;

  let current = 0;
  setInterval(() => {
    cards[current].classList.remove('active');
    current = (current + 1) % cards.length;
    cards[current].classList.add('active');
  }, 4500);
}

function refreshResumePreview(profile) {
  if (!profile) return;

  const summary = profile.profile_summary
    || `${profile.full_name || 'Student'} is a ${profile.branch || ''} student with CGPA ${profile.cgpa || 'N/A'} looking for placement opportunities.`;
  const skills = Array.isArray(profile.skills) ? profile.skills : [];
  const projects = Array.isArray(profile.projects) ? profile.projects : [];

  const setText = (id, value) => {
    const el = document.getElementById(id);
    if (el) el.textContent = value || '';
  };

  setText('resumePreviewName', profile.full_name || 'Student');
  setText('resumePreviewPhone', profile.phone || '');
  setText('resumePreviewBranch', profile.branch || '');
  setText('resumePreviewCgpa', profile.cgpa || '');
  setText('resumePreviewSummary', summary);
  setText('resumePreviewScores', `12th: ${profile.twelfth_percent || 'N/A'}% | 10th: ${profile.tenth_percent || 'N/A'}%`);

  const emailEl = document.getElementById('resumePreviewEmail');
  if (emailEl) {
    emailEl.textContent = profile.email || '';
    emailEl.href = profile.email ? `mailto:${profile.email}` : '#';
  }

  const idEl = document.getElementById('resumePreviewId');
  if (idEl) {
    idEl.textContent = profile.linkedin_url || profile.github_url || 'N/A';
  }

  const skillWrap = document.querySelector('#resumePreviewModal [style*="flex-wrap:wrap"]');
  if (skillWrap && skills.length) {
    skillWrap.innerHTML = skills.map((skill, index) => {
      const colors = ['var(--pink)', 'var(--deep-sky)', 'var(--orange)', 'var(--success)'];
      const bg = ['#FFF0F6', '#E1F5FE', '#FFE8D6', '#F0FFF4'][index % 4];
      return `<span style="background:${bg};color:${colors[index % 4]};padding:3px 10px;border-radius:50px;font-size:12px;font-weight:600;">${escapeHtml(skill)}</span>`;
    }).join('');
  }

  const projectSection = document.querySelector('#resumePreviewModal div:last-child');
  if (projectSection && projects.length) {
    projectSection.innerHTML = `<h4 style="font-family:'Nunito',sans-serif;font-weight:800;color:var(--pink);margin-bottom:8px;font-size:14px;text-transform:uppercase;letter-spacing:1px;">Projects</h4>`
      + projects.slice(0, 3).map((project) => {
        const title = escapeHtml(project.title || 'Project');
        const desc = escapeHtml(project.description || '');
        return `<p style="font-size:13px;color:#2D3748;margin-top:6px;"><strong>${title}</strong>${desc ? ` - ${desc}` : ''}</p>`;
      }).join('');
  }
}

function generateAIResume() {
  if (!window.StudentProfile) {
    showToast('Load your profile first.', 'error');
    return;
  }

  fetch('php/api_student.php?action=build_resume')
    .then((response) => response.json())
    .then((data) => {
      if (data.status !== 'success') {
        showToast(data.message || 'Failed to generate resume data.', 'error');
        return;
      }

      window.StudentProfile = {
        ...window.StudentProfile,
        ...data.data,
      };
      refreshResumePreview(window.StudentProfile);
      showToast('Resume generated from your profile data.', 'success');
      openModal('resumePreviewModal');
    })
    .catch(() => showToast('Resume generation failed.', 'error'));
}

function initChatWidget() {
  const button = document.getElementById('chatbotBtn');
  const windowEl = document.getElementById('chatWindow');
  const closeBtn = document.getElementById('chatClose');
  const sendBtn = document.getElementById('chatSend');
  const input = document.getElementById('chatInput');
  const messages = document.getElementById('chatMessages');

  if (!button || !windowEl || !messages) return;

  const appendMessage = (role, text) => {
    const item = document.createElement('div');
    item.className = `chat-msg ${role}`;
    item.textContent = text;
    messages.appendChild(item);
    messages.scrollTop = messages.scrollHeight;
  };

  const toggle = () => {
    windowEl.classList.toggle('open');
    button.classList.toggle('open');
  };

  const send = () => {
    const message = input ? input.value.trim() : '';
    if (!message) return;

    appendMessage('user', message);
    if (input) input.value = '';

    fetch('php/ai_chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message }),
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.status === 'success') {
          appendMessage('bot', data.reply || 'No response received.');
        } else {
          appendMessage('bot', data.message || 'AI assistant is unavailable right now.');
        }
      })
      .catch(() => {
        appendMessage('bot', 'AI assistant request failed. Check API key in php/config.php if you need live responses.');
      });
  };

  button.addEventListener('click', toggle);
  closeBtn?.addEventListener('click', toggle);
  sendBtn?.addEventListener('click', send);
  input?.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') send();
  });
}

document.addEventListener('DOMContentLoaded', () => {
  initHamburger();
  initSidebarToggle();
  initTabs();
  initResumeTemplateCards();
  initModeToggle();
  initSkillTags();
  initNotificationDropdown();
  initTestimonials();
  initChatWidget();
  loadPanelNotifications();

  const resumeButton = document.getElementById('generateResumeBtn')
    || Array.from(document.querySelectorAll('button')).find((button) => button.textContent.includes('Generate Resume'));
  if (resumeButton) {
    resumeButton.addEventListener('click', (event) => {
      event.preventDefault();
      generateAIResume();
    });
  }

  let profileWatchCount = 0;
  const profileWatcher = setInterval(() => {
    profileWatchCount += 1;
    if (window.StudentProfile) {
      refreshResumePreview(window.StudentProfile);
      clearInterval(profileWatcher);
    }
    if (profileWatchCount > 20) {
      clearInterval(profileWatcher);
    }
  }, 500);

  setInterval(loadPanelNotifications, 30000);
});
