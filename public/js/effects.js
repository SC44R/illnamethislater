/*
 * Lingering effects: what a FAILED distraction does to the minigame (Section 3.4.0 of the design document).
 * The effect code is the distraction tag. Four effects are built: PHONE, SCREEN, URGE, SPACE.
 * Shared pictures and words are here. What each minigame does with an effect is in its own effect(code) method.
 * Add a new effect by adding one function here and one case in each minigame's effect().
 */
PQ.effects = {
  /** root = the game panel element, game = the minigame object (has .kind and .effect(code)) */
  apply(code, root, game) {
    const key = this[code] ? code : 'PHONE';
    // Say in words what just happened to the player (the text lives in text.js).
    const words = (PQ.T.effectBy[game.kind] && PQ.T.effectBy[game.kind][key]) || PQ.T.effect[key] || PQ.T.effect.PHONE;
    PQ.toast('ui/icon_warn.png', words, 3200);
    this[key].call(this, root, game);
  },

  shake(root) {
    root.classList.add('shake');
    setTimeout(() => root.classList.remove('shake'), 600);
  },

  /** Junk sprites over $target for $ms milliseconds. */
  clutter(target, ms) {
    if (!target) return;
    const clutter = PQ.h('div', { class: 'clutter' });
    for (let i = 0; i < 6; i++) {
      clutter.append(PQ.h('i', { style: `left:${8 + Math.random() * 84}%;top:${Math.random() * 70}%;transform:rotate(${Math.random() * 60 - 30}deg)` }));
    }
    target.append(clutter);
    setTimeout(() => clutter.remove(), ms);
  },

  // Phone: screen shake, then the minigame reacts (Beat Click: smaller zone, Focus Tuner: shakier needle, Memory Match: two cards swap)
  PHONE(root, game) {
    this.shake(root);
    game.effect('PHONE');
  },

  // Social would be similar (chat bubbles). It is not built yet, so it uses the phone effect.
  SOCIAL(root, game) { this.PHONE(root, game); },

  // Screen: the play area dims and a video overlay must be tapped 3 times to close (the same in every minigame)
  SCREEN(root, game) {
    const area = PQ.$('.bc-area', root);
    if (!area || PQ.$('.dim-overlay', area)) return;
    let clicks = 0;
    const overlay = PQ.h('div', { class: 'dim-overlay' }, PQ.icon('distractions/prompt_tap.png', 'big'), PQ.h('b', {}, '3'), PQ.h('div', { class: 'dim-text' }, PQ.T.tapToClose));
    overlay.addEventListener('pointerdown', (e) => {
      e.stopPropagation();
      clicks++;
      overlay.children[1].textContent = String(3 - clicks);
      if (clicks >= 3) overlay.remove();
    });
    area.append(overlay);
  },

  // Urge ("later"): grey tint, then the minigame reacts (Beat Click: next hit must be Perfect, Focus Tuner: longer hold, Memory Match: two locked cards)
  URGE(root, game) {
    game.effect('URGE');
    root.classList.add('grey-tint');
    setTimeout(() => root.classList.remove('grey-tint'), 4000);
  },

  // Space (noise and clutter): junk covers part of the play area for 8 seconds (each minigame picks the place)
  SPACE(root, game) {
    game.effect('SPACE');
  },
};
