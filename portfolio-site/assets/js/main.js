// =============================================
// MAIN.JS — Portfolio interactivity
// =============================================

document.addEventListener('DOMContentLoaded', () => {
  renderTagCloud();
  renderProjects();
  renderCaseStudies();
  renderSkills();
  renderRoles();
  renderArchDiagram();
  initScrollAnimations();
  initSkillBars();
});

// --- Tag Cloud ---
function renderTagCloud() {
  const el = document.getElementById('tagCloud');
  if (!el) return;
  TAGS.forEach(tag => {
    const span = document.createElement('span');
    span.className = 'tag';
    span.textContent = tag;
    el.appendChild(span);
  });
}

// --- Projects Grid ---
function renderProjects() {
  const el = document.getElementById('projectsGrid');
  if (!el) return;
  PROJECTS.forEach((p, i) => {
    const card = document.createElement('div');
    card.className = 'project-card fade-up';
    card.style.animationDelay = `${i * 0.1}s`;
    card.innerHTML = `
      <div class="project-card__header">
        <div class="project-card__icon" style="background:${p.iconBg}">${p.icon}</div>
        <div class="project-card__badges">
          ${p.badges.map(([label, type]) => `<span class="badge${type ? ' badge--'+type : ''}">${label}</span>`).join('')}
        </div>
      </div>
      <div class="project-card__title">${p.title}</div>
      <div class="project-card__desc">${p.desc}</div>
      <ul class="project-card__features">
        ${p.features.map(f => `<li>${f}</li>`).join('')}
      </ul>
      <div class="project-card__footer">
        ${p.links.map(l => `<a href="${l.href}" class="btn btn--outline" style="font-size:.8rem;padding:7px 16px">${l.label}</a>`).join('')}
      </div>
    `;
    el.appendChild(card);
  });
}

// --- Case Studies ---
function renderCaseStudies() {
  const el = document.getElementById('caseStudiesList');
  if (!el) return;
  CASE_STUDIES.forEach((cs, i) => {
    const item = document.createElement('div');
    item.className = 'case-study fade-up';
    item.style.animationDelay = `${i * 0.08}s`;
    item.innerHTML = `
      <div class="case-study__number">${cs.num}</div>
      <div>
        <div class="case-study__title">${cs.title}</div>
        <div class="case-study__summary">${cs.summary}</div>
      </div>
      <div class="case-study__meta">
        <span class="badge badge--green">${cs.impact}</span>
        ${cs.tags.map(t => `<span class="badge">${t}</span>`).join('')}
      </div>
    `;
    el.appendChild(item);
  });
}

// --- Skills ---
function renderSkills() {
  const el = document.getElementById('skillsGrid');
  if (!el) return;
  SKILLS.forEach(group => {
    const div = document.createElement('div');
    div.className = 'skill-group';
    div.innerHTML = `
      <div class="skill-group__title">${group.group}</div>
      ${group.items.map(item => `
        <div class="skill-item">
          <span class="skill-item__name">${item.name}</span>
          <div class="skill-bar">
            <div class="skill-bar__fill" data-level="${item.level}" style="width:0%"></div>
          </div>
        </div>
      `).join('')}
    `;
    el.appendChild(div);
  });
}

// --- Roles ---
function renderRoles() {
  const el = document.getElementById('rolesGrid');
  if (!el) return;
  ROLES.forEach((role, i) => {
    const card = document.createElement('div');
    card.className = 'role-card fade-up';
    card.style.animationDelay = `${i * 0.15}s`;
    card.innerHTML = `
      <div class="role-card__icon">${role.icon}</div>
      <div class="role-card__title">${role.title}</div>
      <div class="role-card__desc">${role.desc}</div>
      <ul class="role-card__bullets">
        ${role.bullets.map(b => `<li>${b}</li>`).join('')}
      </ul>
    `;
    el.appendChild(card);
  });
}

// --- Skill bar animations ---
function initSkillBars() {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.querySelectorAll('.skill-bar__fill').forEach(bar => {
          bar.style.width = bar.dataset.level + '%';
        });
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.3 });

  document.querySelectorAll('.skill-group').forEach(g => observer.observe(g));
}

// --- Scroll animations ---
function initScrollAnimations() {
  const observer = new IntersectionObserver(entries => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.opacity = '1';
        entry.target.style.transform = 'translateY(0)';
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.project-card, .case-study, .role-card, .skill-group').forEach(el => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(20px)';
    el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
    observer.observe(el);
  });
}

// --- Architecture Diagram (Canvas-drawn) ---
function renderArchDiagram() {
  const container = document.getElementById('archDiagram');
  if (!container) return;

  const canvas = document.createElement('canvas');
  canvas.width = 500;
  canvas.height = 400;
  canvas.style.width = '100%';
  canvas.style.height = '100%';
  container.appendChild(canvas);

  const ctx = canvas.getContext('2d');
  const accent = '#4f7aff';
  const accent2 = '#a78bfa';
  const green = '#34d399';
  const border = '#252936';
  const text = '#e2e8f0';
  const muted = '#8892a4';

  ctx.clearRect(0, 0, 500, 400);

  // Draw architecture boxes
  const boxes = [
    { x: 190, y: 20, w: 120, h: 40, label: 'Client / SPA', color: accent },
    { x: 190, y: 100, w: 120, h: 40, label: 'API Gateway', color: accent2 },
    { x: 20, y: 190, w: 120, h: 40, label: 'Orders Service', color: green },
    { x: 190, y: 190, w: 120, h: 40, label: 'Payment Engine', color: accent },
    { x: 360, y: 190, w: 120, h: 40, label: 'Identity/SSO', color: accent2 },
    { x: 20, y: 300, w: 120, h: 40, label: 'MySQL / Redis', color: '#fb923c' },
    { x: 190, y: 300, w: 120, h: 40, label: 'Kafka Queue', color: '#fb923c' },
    { x: 360, y: 300, w: 120, h: 40, label: 'File Storage', color: '#fb923c' },
  ];

  // Lines
  ctx.strokeStyle = border;
  ctx.lineWidth = 1.5;
  ctx.setLineDash([4, 4]);

  const connectors = [
    [250, 60, 250, 100],
    [250, 140, 250, 190],
    [190, 120, 80, 190],
    [310, 120, 420, 190],
    [80, 230, 80, 300],
    [250, 230, 250, 300],
    [420, 230, 420, 300],
  ];
  connectors.forEach(([x1, y1, x2, y2]) => {
    ctx.beginPath();
    ctx.moveTo(x1, y1);
    ctx.lineTo(x2, y2);
    ctx.stroke();
  });

  ctx.setLineDash([]);

  // Draw boxes
  boxes.forEach(box => {
    // Box bg
    ctx.fillStyle = 'rgba(26,30,42,0.85)';
    ctx.beginPath();
    ctx.roundRect(box.x, box.y, box.w, box.h, 8);
    ctx.fill();

    // Box border
    ctx.strokeStyle = box.color + '55';
    ctx.lineWidth = 1.5;
    ctx.beginPath();
    ctx.roundRect(box.x, box.y, box.w, box.h, 8);
    ctx.stroke();

    // Label
    ctx.fillStyle = text;
    ctx.font = '11px Inter, sans-serif';
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(box.label, box.x + box.w / 2, box.y + box.h / 2);
  });

  // Title
  ctx.fillStyle = muted;
  ctx.font = '10px Inter, sans-serif';
  ctx.textAlign = 'left';
  ctx.fillText('System Architecture Overview', 16, 390);
}
