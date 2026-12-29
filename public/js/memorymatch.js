/*
 * Memory Match minigame (View only: it draws and reads input).
 * Flip two cards at a time and find the matching pairs. The server made the card list (and the player's own
 * pairs come first). This class reports 'MATCH' or 'MISMATCH' and the server decides rewards.
 */
PQ.MemoryMatch = class {
  constructor(root, cfg, callbacks) {
    this.kind = 'memory_match';
    this.cfg = cfg;
    this.cb = callbacks;                      // { onRound(result), onFrame() }
    this.root = root;
    this.cards = cfg.cards;                   // [{ id, pair, text }]
    this.pairs = cfg.pairs;
    this.flipBackMs = cfg.params.flipBackMs;
    this.locked = new Set(cfg.locked || []);  // cards that need two clicks (difficulty 3)
    this.matched = new Set();
    this.up = new Set();                      // cards face up right now
    this.first = null;                        // the first card of a try
    this.busy = false;                        // true while a wrong pair is still showing
    this.matches = 0;
    this.tries = 0;
    this.running = false;
    this.build();
    this.onClick = (e) => {
      const b = e.target.closest('.mm-card');
      if (b) this.flip(Number(b.dataset.id));
    };
    this.root.addEventListener('click', this.onClick);
  }

  build() {
    const h = PQ.h;
    this.els = {};
    const cols = this.cfg.cols, rows = Math.ceil(this.cards.length / cols);
    const grid = h('div', { class: 'mm-grid', style: `--cols:${cols};--rows:${rows}` });
    // An odd board (3x3, 5x5) has one tile more than it has cards: the middle one stays free.
    const middle = this.cards.length < cols * rows ? Math.floor(cols * rows / 2) : -1;
    if (middle >= 0) grid.append(h('div', { class: 'mm-free', style: `order:${middle}`, 'aria-hidden': 'true' }));
    this.cards.forEach((c, i) => {
      const long = c.text.length > 14 ? ' long' : '';
      const el = h('button', { type: 'button', class: 'mm-card' + (this.locked.has(c.id) ? ' locked' : ''), 'data-id': c.id, style: `order:${middle >= 0 && i >= middle ? i + 1 : i}`, 'aria-label': '#' + (i + 1) },
        h('span', { class: 'mm-back' }, PQ.icon('cards/memory_back.png', 'mmb'), PQ.icon('ui/icon_lock.png', 'mm-lock')),
        h('span', { class: 'mm-face' + long }, c.text));
      this.els[c.id] = el;
      grid.append(el);
    });
    this.grid = grid;
    this.statPairs = h('b', {}), this.statTries = h('b', {});
    this.msg = h('div', { class: 'mm-msg' });
    const G = PQ.T.game;
    this.root.replaceChildren(h('div', { class: 'mm' },
      h('div', { class: 'mm-stats' }, h('span', { class: 'lbl' }, G.pairs), this.statPairs, h('span', { class: 'lbl' }, G.tries), this.statTries, this.msg),
      grid));
    this.updateStats();
  }

  updateStats() {
    this.statPairs.textContent = this.matches + '/' + this.pairs;
    this.statTries.textContent = this.tries;
  }

  say(text, cls) {
    this.msg.textContent = text;
    this.msg.className = 'mm-msg show ' + (cls || '');
    clearTimeout(this._mt);
    this._mt = setTimeout(() => { this.msg.className = 'mm-msg'; this.msg.textContent = ''; }, 900);
  }

  flip(id) {
    if (!this.running || this.busy) return;
    if (this.matched.has(id) || this.up.has(id)) return;
    const el = this.els[id];

    if (this.locked.has(id)) {                // the first click only opens the lock
      this.locked.delete(id);
      el.classList.remove('locked');
      el.classList.add('unlocking');
      setTimeout(() => el.classList.remove('unlocking'), 300);
      this.say(PQ.T.game.lockedCard, 'bad');
      return;
    }

    this.up.add(id);
    el.classList.add('up');
    if (this.first === null) { this.first = id; return; }

    const a = this.first, b = id;
    this.first = null;
    this.tries++;
    if (this.cards[a].pair === this.cards[b].pair) {
      this.matched.add(a); this.matched.add(b);
      this.els[a].classList.add('matched'); this.els[b].classList.add('matched');
      this.matches++;
      this.updateStats();
      this.say(PQ.T.game.match, 'good');
      this.cb.onRound('MATCH');
    } else {
      this.busy = true;
      this.updateStats();
      this.say(PQ.T.game.noMatch, 'bad');
      this.cb.onRound('MISMATCH');
      setTimeout(() => {
        for (const x of [a, b]) { this.up.delete(x); this.els[x].classList.remove('up'); }
        this.busy = false;
      }, this.flipBackMs);
    }
  }

  start() {
    this.running = true;
    // There is no animation loop here, so a small timer tells the session when to check for a distraction.
    this._tick = setInterval(() => { if (this.running && this.cb.onFrame) this.cb.onFrame(); }, 250);
  }
  pause() { this.running = false; }
  resume() { this.running = true; }
  destroy() { this.running = false; clearInterval(this._tick); this.root.removeEventListener('click', this.onClick); }

  progressEstimate() { return this.matches / this.pairs; }

  /** Cards that are face down, not matched and not the one you just opened. */
  hidden() {
    return this.cards.map((c) => c.id).filter((id) => !this.matched.has(id) && !this.up.has(id));
  }

  /** Lingering effects from failed distractions (see effects.js). */
  effect(code) {
    const pool = this.hidden().sort(() => Math.random() - 0.5);
    if (code === 'PHONE' || code === 'SOCIAL') {                       // two face-down cards swap places
      if (pool.length >= 2) {
        const [a, b] = pool, ea = this.els[a], eb = this.els[b];
        const oa = ea.style.order; ea.style.order = eb.style.order; eb.style.order = oa;
        ea.classList.add('swapped'); eb.classList.add('swapped');
        setTimeout(() => { ea.classList.remove('swapped'); eb.classList.remove('swapped'); }, 700);
      }
    }
    if (code === 'URGE') {                                             // two random cards get a lock
      pool.filter((id) => !this.locked.has(id)).slice(0, 2).forEach((id) => { this.locked.add(id); this.els[id].classList.add('locked'); });
    }
    if (code === 'SPACE') PQ.effects.clutter(this.grid, 8000);          // junk covers some cards for 8 s
  }
  addEffect() { /* not used by this minigame */ }
};
