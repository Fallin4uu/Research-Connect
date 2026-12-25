const $ = (s, el = document) => el.querySelector(s);
const $$ = (s, el = document) => [...el.querySelectorAll(s)];
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Buttons: the fill starts where the pointer enters */
for (const type of ['pointerover', 'pointerout']) document.addEventListener(type, e => {
  const b = e.target.closest?.('.btn, .ways a');
  if (!b || b.contains(e.relatedTarget)) return;
  const r = b.getBoundingClientRect();
  b.style.setProperty('--x', `${e.clientX - r.left}px`);
  b.style.setProperty('--y', `${e.clientY - r.top}px`);
});

/* Top bar: a marker slides to the link under the pointer and rests on the current page */
{
  const top = $('.top'), menu = $('.menu'), burger = $('.burger');
  const to = a => {
    $$('a', menu).forEach(x => x.classList.toggle('lit', x === a));
    menu.style.setProperty('--nx', `${a ? a.offsetLeft : 0}px`);
    menu.style.setProperty('--nw', `${a ? a.offsetWidth : 0}px`);
  };
  if (menu) {
    const home = () => to($('[aria-current]', menu));
    $$('a', menu).forEach(a => { a.addEventListener('pointerenter', () => to(a)); a.addEventListener('focus', () => to(a)); });
    menu.addEventListener('pointerleave', home);
    menu.addEventListener('focusout', home);
    addEventListener('resize', home);
    document.fonts.ready.then(home);
  }
  burger?.addEventListener('click', () => burger.setAttribute('aria-expanded', top.classList.toggle('open')));
  document.addEventListener('click', e => $$('.who[open]').forEach(d => d.contains(e.target) || d.removeAttribute('open')));
  document.addEventListener('keydown', e => {
    if (e.key !== 'Escape') return;
    $$('.who[open]').forEach(d => d.removeAttribute('open'));
    if (top?.classList.contains('open')) { top.classList.remove('open'); burger.setAttribute('aria-expanded', false); burger.focus(); }
  });
}

/* Notices close by hand, and good news also closes by itself */
$$('.toast').forEach(t => {
  $('button', t).addEventListener('click', () => t.remove());
  if (!t.classList.contains('bad') && !t.dataset.stay) setTimeout(() => t.remove(), 7000);
});

/* Pop-ups: data-open="id" opens one, data-confirm on a form asks first */
document.addEventListener('click', e => {
  const open = e.target.closest('[data-open]');
  if (open) document.getElementById(open.dataset.open)?.showModal();
  if (e.target.closest('[data-close]')) e.target.closest('dialog').close();
  if (e.target.matches('dialog')) {
    const r = e.target.getBoundingClientRect();
    if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
  }
});
document.addEventListener('submit', e => {
  const f = e.target, btn = e.submitter, text = btn?.dataset.confirm || f.dataset.confirm;
  if (!text || f.sure) return;
  e.preventDefault();
  const d = document.createElement('dialog');
  d.innerHTML = '<h2>Are you sure?</h2><p></p><div class="row"><button type="button" class="btn act"></button><button type="button" class="btn line" data-close>Keep it</button></div>';
  $('p', d).textContent = text;
  $('.btn', d).textContent = btn?.textContent.trim() || 'Continue';
  $('.btn', d).onclick = () => { f.sure = true; f.requestSubmit(btn); };
  d.addEventListener('close', () => d.remove());
  document.body.append(d);
  d.showModal();
});

/* Tabs inside a page */
$$('[role=tablist]').forEach(list => {
  const tabs = $$('[role=tab]', list);
  const pick = t => tabs.forEach(x => {
    x.setAttribute('aria-selected', x === t);
    x.tabIndex = x === t ? 0 : -1;
    document.getElementById(x.getAttribute('aria-controls')).hidden = x !== t;
  });
  tabs.forEach((t, i) => {
    t.addEventListener('click', () => pick(t));
    t.addEventListener('keydown', e => {
      const n = { ArrowRight: i + 1, ArrowLeft: i - 1 }[e.key];
      if (n === undefined) return;
      const next = tabs[(n + tabs.length) % tabs.length];
      pick(next); next.focus();
    });
  });
});

/* Tables turn into cards on a phone, so each cell needs its column name */
$$('table').forEach(t => {
  const names = $$('thead th', t).map(th => th.textContent);
  $$('tbody tr', t).forEach(tr => [...tr.cells].forEach((c, i) => { if (names[i]) c.dataset.l = names[i]; }));
});

/* Photos chosen in a form are shown before they are sent */
$$('input[type=file][data-show]').forEach(input => input.addEventListener('change', () => {
  const box = document.getElementById(input.dataset.show);
  box.replaceChildren(...[...input.files].map(f => { const i = new Image(); i.src = URL.createObjectURL(f); i.alt = f.name; return i; }));
}));

/* Conversations open at the newest message; Enter sends, Shift+Enter starts a new line */
{
  const talk = $('.talk');
  if (talk) talk.scrollTop = talk.scrollHeight;
  $('.chat form textarea')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); if (e.target.value.trim()) e.target.form.requestSubmit(); }
  });
}

/* ---------- ResearchConnect ---------- */

/* The map: projects and people push each other apart, and lines pull together who works with whom */
{
  const box = $('[data-map]');
  if (box) {
    const data = JSON.parse($('#map-data').textContent);
    const small = box.clientWidth < 600; // a phone has no room for finished projects
    const projects = data.projects.filter(p => !small || p.state !== 'Completed');
    const people = data.people.map(p => ({ ...p, in: p.in.filter(id => projects.some(x => x.id === id)) })).filter(p => p.in.length);
    const svg = $('svg', box), peek = $('.peek', box), found = $('#found');
    const make = (tag, attrs = {}, parent = svg) => {
      const el = document.createElementNS('http://www.w3.org/2000/svg', tag);
      for (const k in attrs) el.setAttribute(k, attrs[k]);
      parent.append(el);
      return el;
    };
    const lines = make('g'), dots = make('g');
    const biggest = Math.max(1, ...projects.map(p => p.goal));
    const nodes = [{ kind: 'you', size: 40 }];
    const byId = {};
    for (const p of projects) nodes.push(byId[p.id] = { ...p, kind: 'project', size: 27 + 19 * Math.sqrt(p.goal / biggest) });
    const links = [];
    for (const p of people) {
      const node = { ...p, kind: 'person', size: 15 };
      nodes.push(node);
      p.in.forEach(id => links.push({ a: node, b: byId[id] }));
    }
    let W, H, scale, heat = 1, held = null, frame = 0, skill = '';

    /* Start on a spiral, so that the picture is the same on every visit */
    nodes.forEach((n, i) => { n.x = Math.cos(i * 2.4) * Math.sqrt(i) * .16; n.y = Math.sin(i * 2.4) * Math.sqrt(i) * .16; });
    const measure = () => {
      const old = W ? [W, H] : null;
      W = box.clientWidth; H = box.clientHeight;
      scale = Math.min(1.2, Math.max(.64, Math.sqrt(W * H / 460000)));
      nodes.forEach(n => {
        n.r = n.size * scale;
        n.x = old ? n.x / old[0] * W : W / 2 + n.x * W; n.y = old ? n.y / old[1] * H : H / 2 + n.y * H;
      });
    };

    const wrap = (text, max = 17) => {
      const out = [''];
      for (const word of text.split(' ')) (out.at(-1) + word).length > max && out.at(-1) ? out.push(word) : out[out.length - 1] += (out.at(-1) ? ' ' : '') + word;
      return out.length > 2 ? [out[0], out[1] + '…'] : out;
    };
    for (const n of nodes) {
      const project = n.kind === 'project';
      n.el = make(project ? 'a' : 'g', project ? { class: 'n', href: `project_details.php?id=${n.id}`, 'aria-label': `${n.title}, ${n.state}` } : { class: n.kind === 'you' ? 'n me' : 'n' }, dots);
      if (project) {
        n.core = make('circle', { class: 'core', fill: n.colour }, n.el);
        n.track = make('circle', { class: 'track' }, n.el);
        n.ring = make('circle', { class: 'ring', transform: 'rotate(-90)' }, n.el);
        make('text', { class: 'pc', y: 5 }, n.el).textContent = `${n.percent}%`;
        n.label = make('g', {}, n.el);
        const words = wrap(n.title);
        n.half = Math.max(...words.map(t => t.length)) * 4 + 6; // half the width of the name
        words.forEach((t, i) => make('text', { class: 'name', y: i * 17 }, n.label).textContent = t);
      } else {
        n.core = make('circle', { class: n.kind === 'you' ? '' : 'who-dot' }, n.el);
        make('text', { y: n.kind === 'you' ? 6 : 4 }, n.el).textContent = n.kind === 'you' ? 'You' : n.short || n.name[0];
      }
    }
    const dress = () => nodes.forEach(n => {
      if (n.kind !== 'project') return n.core.setAttribute('r', n.r);
      const r = n.r - 1, ring = n.r + 5, round = 2 * Math.PI * ring;
      n.core.setAttribute('r', r);
      n.track.setAttribute('r', ring);
      n.ring.setAttribute('r', ring);
      n.ring.setAttribute('stroke-dasharray', `${round * n.percent / 100} ${round}`);
      n.ring.style.display = n.percent ? '' : 'none';
      n.label.setAttribute('transform', `translate(0 ${ring + 19})`);
    });

    const all = () => skill ? [...links, ...projects.filter(p => p.needs.includes(skill)).map(p => byId[p.id].you ??= { a: nodes[0], b: byId[p.id], you: true })] : links;
    const step = () => {
      for (let i = 0; i < nodes.length; i++) for (let j = i + 1; j < nodes.length; j++) {
        const a = nodes[i], b = nodes[j];
        const dx = b.x - a.x || .1, dy = b.y - a.y || .1, d = Math.hypot(dx, dy);
        const room = a.r + b.r + (a.kind === 'person' && b.kind === 'person' ? 12 : 34) * scale;
        const push = d < room ? (room - d) * .32 : d < room * 2.4 ? (room * 2.4 - d) * .017 * heat : 0;
        if (push) { const x = dx / d * push, y = dy / d * push; a.x -= x; a.y -= y; b.x += x; b.y += y; }
      }
      for (const l of all()) {
        const dx = l.b.x - l.a.x, dy = l.b.y - l.a.y, d = Math.hypot(dx, dy) || 1;
        const pull = (d - (l.a.r + l.b.r + (l.you ? 58 : 26) * scale)) * (l.you ? .09 : .03) * heat;
        const x = dx / d * pull, y = dy / d * pull;
        l.a.x += x; l.a.y += y; l.b.x -= x; l.b.y -= y;
      }
      /* Names need room too, and nothing may stand between you and your projects */
      for (const n of nodes) if (n.named) {
        const cy = n.y + n.r + 32;
        for (const m of nodes) if (m !== n) {
          const dx = m.x - n.x, dy = m.y - cy, px = n.half + m.r + 6 - Math.abs(dx), py = 22 + m.r + 6 - Math.abs(dy);
          if (px > 0 && py > 0) {
            if (px < py) { const s = Math.sign(dx || 1) * px * .4; m.x += s; n.x -= s; }
            else { const s = Math.sign(dy || 1) * py * .4; m.y += s; n.y -= s; }
          }
          if (m.named) {
            const qx = n.half + m.half + 8 - Math.abs(dx), qy = 46 - Math.abs(m.y + m.r + 32 - cy);
            if (qx > 0 && qy > 0) { const s = Math.sign(dx || 1) * qx * .3; m.x += s; n.x -= s; }
          }
        }
        const u = nodes[0], lx = n.x - u.x, ly = n.y - u.y, long = Math.hypot(lx, ly) || 1;
        for (const m of nodes) if (m !== n && m !== u) {
          const along = ((m.x - u.x) * lx + (m.y - u.y) * ly) / long;
          if (along < 0 || along > long) continue;
          const off = ((m.x - u.x) * -ly + (m.y - u.y) * lx) / long, need = m.r + 14 - Math.abs(off);
          if (need > 0) { const s = (off < 0 ? -1 : 1) * need * .3 / long; m.x += -ly * s; m.y += lx * s; }
        }
      }
      for (const n of nodes) {
        const c = n.kind === 'you' ? .05 : .004;
        if (n !== held) { n.x += (W / 2 - n.x) * c * heat; n.y += (H * .47 - n.y) * c * heat * (W < H ? .6 : 1.1); }
        const edge = n.r + 10, foot = n.named ? 46 : 0, side = n.named ? Math.max(edge, n.half + 2) : edge;
        n.x = Math.min(W - side, Math.max(side, n.x));
        n.y = Math.min(H - edge - foot - 8, Math.max(edge, n.y));
      }
      if (held) { held.x = held.to[0]; held.y = held.to[1]; }
    };
    const draw = () => {
      for (const n of nodes) n.el.setAttribute('transform', `translate(${n.x.toFixed(1)} ${n.y.toFixed(1)})`);
      const now = all();
      now.forEach((l, i) => {
        const el = lines.children[i] || make('line', {}, lines);
        el.setAttribute('x1', l.a.x); el.setAttribute('y1', l.a.y); el.setAttribute('x2', l.b.x); el.setAttribute('y2', l.b.y);
        el.classList.toggle('you', !!l.you);
        el.classList.toggle('hot', !!hot && (l.a === hot || l.b === hot));
      });
      while (lines.children.length > now.length) lines.lastChild.remove();
    };
    const run = () => {
      step(); draw();
      heat *= .975;
      frame = heat > .02 || held ? requestAnimationFrame(run) : 0;
    };
    const warm = to => { heat = Math.max(heat, to); if (calm) { for (let i = 0; i < 200; i++) { step(); heat *= .98; } draw(); } else if (!frame) frame = requestAnimationFrame(run); };

    /* Looking at one dot dims everything that has nothing to do with it */
    let hot = null;
    const look = n => {
      if (n === hot) return;
      hot = n?.kind === 'you' && !skill ? null : n;
      const near = new Set(hot ? [hot, ...all().filter(l => l.a === hot || l.b === hot).flatMap(l => [l.a, l.b])] : []);
      box.classList.toggle('focus', !!hot);
      nodes.forEach(x => x.el.classList.toggle('hot', near.has(x)));
      if (hot) {
        const b = document.createElement('b');
        b.textContent = hot.title || hot.name || 'You';
        const role = { researcher: 'researcher', collaborator: 'collaborator' }[hot.role];
        const many = near.size - 1;
        peek.replaceChildren(b, hot.kind === 'project' ? `, ${hot.state}` : hot.kind === 'you' ? ` could help ${many} ${many === 1 ? 'project' : 'projects'}` : `, ${role} on ${many} ${many === 1 ? 'project' : 'projects'}`);
      }
      peek.classList.toggle('on', !!hot);
      draw();
    };
    nodes.forEach(n => {
      n.el.addEventListener('pointerenter', () => held || look(n));
      n.el.addEventListener('focus', () => look(n));
      n.el.addEventListener('blur', () => look(null));
      n.el.addEventListener('dragstart', e => e.preventDefault());
      n.el.addEventListener('pointerdown', e => {
        if (e.pointerType === 'mouse' && e.button) return;
        const r = box.getBoundingClientRect(), from = [e.clientX, e.clientY];
        let moved = false;
        look(n);
        const at = e => [e.clientX - r.left, e.clientY - r.top];
        const move = e => {
          if (!moved && Math.hypot(e.clientX - from[0], e.clientY - from[1]) < 6) return;
          if (!moved) { moved = true; held = n; }
          n.to = at(e); warm(.5);
        };
        const up = () => {
          held = null;
          removeEventListener('pointermove', move); removeEventListener('pointerup', up); removeEventListener('pointercancel', up);
          if (moved) n.el.addEventListener('click', e => e.preventDefault(), { once: true });
        };
        addEventListener('pointermove', move); addEventListener('pointerup', up); addEventListener('pointercancel', up);
      });
    });
    svg.addEventListener('pointerleave', () => held || look(null));
    svg.addEventListener('pointerover', e => e.target === svg && !held && look(null));

    /* Choosing a skill */
    const choose = (name, quick) => {
      skill = name;
      const fit = projects.filter(p => p.needs.includes(name));
      nodes.forEach(n => {
        n.named = n.kind === 'project' && fit.some(p => p.id === n.id);
        if (n.label) n.label.style.display = n.named ? '' : 'none';
      });
      if (fit.length) { found.firstChild.data = fit.length === 1 ? 'See the project' : `See the ${fit.length} projects`; found.href = `projects.php?q=${encodeURIComponent(name)}`; }
      if (quick) { for (let i = 0; i < 260; i++) { step(); heat *= .985; } draw(); }
      warm(quick ? .15 : .9);
    };
    measure(); dress();
    const radios = $$('[name=skill]');
    radios.forEach(r => r.addEventListener('change', () => { look(null); choose(r.value); }));
    choose(radios.find(r => r.checked)?.value || '', true);
    let wide = W;
    new ResizeObserver(() => { if (box.clientWidth === wide && Math.abs(box.clientHeight - H) < 2) return; wide = box.clientWidth; measure(); dress(); for (let i = 0; i < 60; i++) step(); warm(.6); }).observe(box);
  }
}

/* Filters show their results at once */
{
  const form = $('#find'), results = $('#results');
  if (form) {
    let timer, last = 0;
    const load = async url => {
      const mine = ++last;
      results.classList.add('busy');
      try {
        const page = new DOMParser().parseFromString(await (await fetch(url)).text(), 'text/html');
        if (mine !== last) return;
        results.replaceChildren(...$('#results', page).childNodes);
        history.replaceState(null, '', url);
      } catch { location.href = url; }
      results.classList.remove('busy');
    };
    const go = () => load(`${location.pathname}?${new URLSearchParams([...new FormData(form)].filter(([, v]) => v))}`);
    form.addEventListener('input', e => { clearTimeout(timer); timer = setTimeout(go, e.target.matches('[type=search], [name=institution]') ? 300 : 0); });
    form.addEventListener('submit', e => { e.preventDefault(); go(); });
  }
}

/* Hearts */
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-save]');
  if (!b) return;
  const answer = await fetch('api/save.php', { method: 'POST', body: new URLSearchParams({ id: b.dataset.save, csrf: $('[name=csrf][content]').content }) });
  if (answer.status === 401) return location.href = `login.php?next=${encodeURIComponent(location.pathname.split('/').pop() + location.search)}`;
  if (answer.ok) { const { saved } = await answer.json(); $$(`[data-save="${b.dataset.save}"]`).forEach(x => x.setAttribute('aria-pressed', saved)); }
});

/* The ring shows what a pledge would change while it is typed */
{
  const fund = $('.fund'), amount = fund && $('[name=amount]', fund);
  if (amount) {
    const ring = $('.ring', fund), text = $('.dot text', fund), more = ring.cloneNode();
    more.setAttribute('class', 'more');
    ring.before(more);
    const show = () => {
      const goal = +fund.dataset.goal || 1, part = Math.min(1, (+fund.dataset.raised + Math.max(0, +amount.value || 0)) / goal);
      more.setAttribute('stroke-dasharray', `${2 * Math.PI * 44 * part} 400`);
      text.textContent = `${Math.floor(part * 100)}%`;
    };
    amount.addEventListener('input', show);
    $$('[data-amount]', fund).forEach(b => b.addEventListener('click', () => { amount.value = b.dataset.amount; show(); }));
    show();
  }
}
