/*
 * Focus Tuner minigame (View only: it draws and reads input).
 * Find the hidden "signal" by turning a dial, then keep the needle inside the signal until the ring fills.
 * Hold SPACE to steady your hand (the needle wobbles less) but it uses stamina. Out of stamina = the hand slips.
 * The server made the stages (hidden angles) from the seed and decides rewards. This class reports 'STAGE'.
 */
PQ.FocusTuner = class {
  constructor(root, cfg, callbacks) {
    this.kind = 'focus_tuner';
    this.cfg = cfg;
    this.cb = callbacks;                      // { onRound(result), onFrame() }
    this.root = root;
    this.stages = cfg.stages;
    this.stageIndex = 0;
    this.cleared = 0;
    this.t = 0;                               // active time in seconds (paused time does not count)
    this.hold = 0;                            // ms the needle has been inside the signal
    this.stamina = 100;
    this.steady = false;
    this.steadyLocked = false;                // after a slip you must release SPACE before steadying again
    this.running = false;
    this.finished = false;
    this.keys = { left: false, right: false };
    this.jitterUntil = 0; this.holdMult = 1; this.gaugeHiddenUntil = 0;
    this.angle = (this.stages[0].sweet + 180) % 360;     // start far away from the first sweet spot
    this.eff = this.angle;
    this.dragging = false;
    this.build();

    this.onKeyDown = (e) => {
      if (!this.running) return;
      if (e.code === 'ArrowLeft' || e.code === 'KeyA') { this.keys.left = true; e.preventDefault(); }
      if (e.code === 'ArrowRight' || e.code === 'KeyD') { this.keys.right = true; e.preventDefault(); }
      if (e.code === 'Space' && !e.repeat) {
        e.preventDefault();
        if (this.steadyLocked) this.say(PQ.T.game.needRelease, 'bad');
        else if (this.stamina > 0) this.steady = true;
      }
    };
    this.onKeyUp = (e) => {
      if (e.code === 'ArrowLeft' || e.code === 'KeyA') this.keys.left = false;
      if (e.code === 'ArrowRight' || e.code === 'KeyD') this.keys.right = false;
      if (e.code === 'Space') { this.steady = false; this.steadyLocked = false; }
    };
    this.onDown = (e) => { if (!this.running) return; this.dragging = true; this.pointTo(e); };
    this.onMove = (e) => { if (this.dragging && this.running) this.pointTo(e); };
    this.onUp = () => { this.dragging = false; };
    document.addEventListener('keydown', this.onKeyDown);
    document.addEventListener('keyup', this.onKeyUp);
    this.svg.addEventListener('pointerdown', this.onDown);
    document.addEventListener('pointermove', this.onMove);
    document.addEventListener('pointerup', this.onUp);
  }

  static angleDist(a, b) {
    const d = Math.abs(a - b) % 360;
    return d > 180 ? 360 - d : d;
  }

  /** 0 (cold) to 1 (hot): how close the needle is to the sweet spot (or to a weaker decoy). */
  static signal(angle, stage) {
    let s = Math.max(0, 1 - PQ.FocusTuner.angleDist(angle, stage.sweet) / stage.falloff);
    for (const decoy of stage.decoys || []) {
      s = Math.max(s, 0.6 * Math.max(0, 1 - PQ.FocusTuner.angleDist(angle, decoy) / (stage.falloff / 2)));
    }
    return s;
  }

  build() {
    const h = PQ.h, G = PQ.T.game;
    const NS = 'http://www.w3.org/2000/svg';
    const el = (tag, attrs) => { const e = document.createElementNS(NS, tag); for (const k in attrs) e.setAttribute(k, attrs[k]); return e; };

    this.svg = el('svg', { viewBox: '0 0 240 240', class: 'ft-dial', role: 'img', 'aria-label': G.signal });
    this.rim = el('circle', { cx: 120, cy: 120, r: 108, fill: '#0f0b22', stroke: '#7d6bd6', 'stroke-width': 5 });
    this.svg.append(this.rim);
    for (let a = 0; a < 360; a += 10) {                                  // tick marks
      const big = a % 30 === 0, r1 = big ? 90 : 96, r2 = 103, rad = a * Math.PI / 180;
      this.svg.append(el('line', { x1: 120 + r1 * Math.sin(rad), y1: 120 - r1 * Math.cos(rad), x2: 120 + r2 * Math.sin(rad), y2: 120 - r2 * Math.cos(rad), stroke: big ? '#ffd36b' : '#6a5fa8', 'stroke-width': big ? 3 : 1.5 }));
    }
    this.circ = 2 * Math.PI * 78;
    this.ring = el('circle', { cx: 120, cy: 120, r: 78, fill: 'none', stroke: '#8ee0a8', 'stroke-width': 7, transform: 'rotate(-90 120 120)', 'stroke-dasharray': this.circ, 'stroke-dashoffset': this.circ, 'stroke-linecap': 'round' });
    this.svg.append(this.ring);
    this.needle = el('g', {});
    this.needle.append(el('line', { x1: 120, y1: 130, x2: 120, y2: 34, stroke: '#fff', 'stroke-width': 5, 'stroke-linecap': 'round' }));
    this.svg.append(this.needle, el('circle', { cx: 120, cy: 120, r: 9, fill: '#ffd36b', stroke: '#fff', 'stroke-width': 2 }));

    this.stageLabel = h('div', { class: 'ft-stage' });
    this.msg = h('div', { class: 'ft-msg' });
    this.gaugeFill = h('div', { class: 'fill sig' });
    this.gaugeText = h('b', { class: 'ft-gtext' });
    this.gaugeBox = h('div', { class: 'ft-gauge' }, h('span', { class: 'lbl w' }, G.signal), h('div', { class: 'bar wide' }, this.gaugeFill), this.gaugeText);
    this.staminaFill = h('div', { class: 'fill stam' });
    this.staminaBox = h('div', { class: 'ft-gauge' }, h('span', { class: 'lbl w' }, G.stamina), h('div', { class: 'bar wide' }, this.staminaFill));
    this.root.replaceChildren(h('div', { class: 'ft' }, this.stageLabel, this.svg, this.msg, this.gaugeBox, this.staminaBox));
    this.render();
  }

  say(text, cls) {
    this.msg.textContent = text;
    this.msg.className = 'ft-msg show ' + (cls || '');
    clearTimeout(this._mt);
    this._mt = setTimeout(() => { this.msg.className = 'ft-msg'; this.msg.textContent = ''; }, 900);
  }

  /** Point the needle at the mouse or finger. 0 degrees = straight up, going clockwise. */
  pointTo(e) {
    const box = this.svg.getBoundingClientRect();
    if (!box.width) return;
    const dx = e.clientX - (box.left + box.width / 2), dy = e.clientY - (box.top + box.height / 2);
    if (Number.isNaN(dx) || Number.isNaN(dy)) return;
    let deg = Math.atan2(dx, -dy) * 180 / Math.PI;
    if (deg < 0) deg += 360;
    this.angle = deg;
  }

  start() { this.running = true; this.last = performance.now(); requestAnimationFrame((n) => this.loop(n)); }
  pause() { this.running = false; this.keys.left = this.keys.right = false; this.steady = false; this.dragging = false; }
  resume() { if (!this.running) { this.running = true; this.last = performance.now(); requestAnimationFrame((n) => this.loop(n)); } }
  destroy() {
    this.running = false;
    document.removeEventListener('keydown', this.onKeyDown);
    document.removeEventListener('keyup', this.onKeyUp);
    document.removeEventListener('pointermove', this.onMove);
    document.removeEventListener('pointerup', this.onUp);
    this.svg.removeEventListener('pointerdown', this.onDown);
  }

  loop(now) {
    if (!this.running) return;
    const dt = Math.min(0.05, (now - this.last) / 1000);
    this.last = now;
    this.t += dt;
    this.step(dt);
    this.render();
    if (this.cb.onFrame) this.cb.onFrame();
    requestAnimationFrame((n) => this.loop(n));
  }

  step(dt) {
    const st = this.stages[this.stageIndex];
    if (!st || this.finished) return;
    const turn = (this.keys.right ? 1 : 0) - (this.keys.left ? 1 : 0);
    if (turn) this.angle = (this.angle + turn * 110 * dt + 360) % 360;

    if (this.steady) {                                               // steadying uses stamina
      this.stamina -= this.cfg.steady_drain * dt;
      if (this.stamina <= 0) {
        this.stamina = 0; this.steady = false; this.steadyLocked = true;
        this.hold *= 0.5;                                            // the hand slipped: half the progress is lost
        this.say(PQ.T.game.slipped, 'bad');
      }
    } else {
      this.stamina = Math.min(100, this.stamina + this.cfg.steady_regen * dt);
    }

    const amp = st.wobble * (this.steady ? 0.15 : 1) * (this.t < this.jitterUntil ? 2 : 1);
    this.eff = (this.angle + Math.sin(this.t * 18) * amp + 360) % 360;
    this.sig = PQ.FocusTuner.signal(this.eff, st);
    this.inWindow = PQ.FocusTuner.angleDist(this.eff, st.sweet) <= st.window / 2;

    const need = st.holdMs * this.holdMult;
    this.hold = this.inWindow ? Math.min(need, this.hold + dt * 1000) : Math.max(0, this.hold - dt * 1000 * this.cfg.miss_decay);
    if (this.hold >= need) this.stageDone();
  }

  stageDone() {
    this.cleared++;
    this.stageIndex++;
    this.hold = 0; this.holdMult = 1; this.stamina = 100;
    this.say(PQ.T.game.tunedIn, 'good');
    if (this.stageIndex >= this.stages.length) this.finished = true;
    this.cb.onRound('STAGE');
  }

  /** A smooth 0..1 estimate (the server only counts whole stages). Used to time the distractions. */
  progressEstimate() {
    const st = this.stages[Math.min(this.stageIndex, this.stages.length - 1)];
    const part = this.finished ? 0 : this.hold / Math.max(1, st.holdMs * this.holdMult);
    return Math.min(1, (this.cleared + part) / this.stages.length);
  }

  render() {
    const G = PQ.T.game;
    this.stageLabel.textContent = G.stage(Math.min(this.stageIndex + 1, this.stages.length), this.stages.length);
    this.needle.setAttribute('transform', `rotate(${this.eff.toFixed(1)} 120 120)`);
    const st = this.stages[Math.min(this.stageIndex, this.stages.length - 1)];
    const need = st.holdMs * this.holdMult;
    this.ring.setAttribute('stroke-dashoffset', (this.circ * (1 - Math.min(1, this.hold / need))).toFixed(1));
    const s = this.sig || 0, hidden = this.t < this.gaugeHiddenUntil;
    this.gaugeFill.style.width = hidden ? '0%' : (s * 100) + '%';
    this.gaugeText.textContent = hidden ? '?' : (this.inWindow ? G.hot : s > 0.45 ? G.warm : G.cold);
    this.rim.setAttribute('stroke', this.inWindow ? '#8ee0a8' : '#7d6bd6');
    this.staminaFill.style.width = this.stamina + '%';
    this.staminaFill.classList.toggle('low', this.stamina < 25);
  }

  /** Lingering effects from failed distractions (see effects.js). */
  effect(code) {
    if (code === 'PHONE' || code === 'SOCIAL') this.jitterUntil = this.t + 8;       // the needle shakes twice as much for 8 s
    if (code === 'URGE') this.holdMult = 1.5;                                        // a longer hold is needed for this stage
    if (code === 'SPACE') {                                                          // junk hides the signal meter
      this.gaugeHiddenUntil = this.t + 8;
      PQ.effects.clutter(this.gaugeBox, 8000);
    }
  }
  addEffect() { /* not used by this minigame */ }
};
