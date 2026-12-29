/*
 * One play of a task: the card play and dice scene, the minigame with distraction pop-ups, and the results.
 * The browser only draws and reads input. The server rolls the dice, keeps the card grades secret until
 * you learn them, and decides every result.
 */
PQ.session = (function () {
  const h = PQ.h, icon = PQ.icon, T = PQ.T;
  const BANDS = ['slip', 'hard', 'normal', 'easy', 'flow'];
  const GAMES = { beat_click: () => PQ.BeatClick, focus_tuner: () => PQ.FocusTuner, memory_match: () => PQ.MemoryMatch };

  /** The list "card, grade, bonus" that shows what played cards taught the player. */
  function learnedList(list) {
    const causes = PQ.room.state.causes || [];
    const two = new Set(list.map((x) => x.cause_id)).size > 1;       // a complication: say which cause each grade is for
    const causeName = (id) => (causes.find((c) => c.id === id) || {}).name || '';
    return h('div', { class: 'learned' }, list.map((x) => h('div', { class: 'lrow' },
      PQ.cards.badge(x.grade), h('span', { class: 'lname' }, two ? x.name + ' / ' + causeName(x.cause_id) : x.name),
      h('b', { class: 'lmod ' + (x.modifier > 0 ? 'plus' : x.modifier < 0 ? 'minus' : '') }, (x.modifier > 0 ? '+' : '') + x.modifier),
      x.new ? h('span', { class: 'newtag' }, T.dice.newGrade) : null)));
  }

  /* ------------------------------------------------------------------ start and the dice scene */
  async function start(blockIndex) {
    const r = await PQ.api('/blocks/' + blockIndex + '/start', 'POST');
    if (!r.ok) { PQ.fail(r); return; }
    PQ.planner.close();
    PQ.room.hideRoomUI();
    PQ.room.go(512, 286, 1, 0.8);
    rollScene(r.data);
  }

  /** The second cause of this attempt, if the server drew one. */
  function complicationBox(c) {
    return c ? h('div', { class: 'complication pop' }, icon('causes/' + c.icon, 'cause', c.name),
      h('div', {}, h('b', {}, T.dice.complication + ' ' + c.name), PQ.say('hint', T.dice.complicationHint))) : null;
  }

  function rollScene(data) {
    const id = data.session_id, D = T.dice, S = PQ.room.state;
    const cause = S.causes.find((c) => c.id === data.cause_id);
    const oddsBox = h('div', { class: 'oddsbox' });
    const picked = new Set();                                   // user_card ids played so far

    /** (Re)draws the odds bar, the bonus line and the legend from a preview answer. */
    function drawOdds(preview) {
      const odds = preview.odds, total = preview.total_modifier;
      const bar = h('div', { class: 'oddsbar' }, BANDS.map((b) =>
        h('div', { class: 'seg ' + b, style: `flex:${Math.max(odds[b], 0.001)}`, title: T.band[b] + ' ' + odds[b] + '%' },
          odds[b] >= 12 ? icon('bands/band_' + b + '.png', 'band-s') : null, odds[b] > 0 ? h('b', {}, odds[b] + '%') : null)));
      const legend = h('div', { class: 'legend' }, BANDS.map((b) =>
        h('span', { class: 'leg ' + b }, h('i', {}), T.band[b] + (odds[b] > 0 ? ' ' + odds[b] + '%' : ' 0%'))));
      const mods = (preview.modifiers || []).filter((m) => m.value !== 0);
      oddsBox.replaceChildren(
        h('div', { class: 'mod' }, icon('dice/d20_tumble_1.png', 'ic-s'), h('span', { class: 'lbl' }, D.bonus), h('b', {}, (total >= 0 ? '+' : '') + total),
          mods.map((m) => h('span', { class: 'modchip' }, (T.mod[m.code] || m.code.toUpperCase()) + ' ' + (m.value > 0 ? '+' : '') + m.value))),
        PQ.say('sect', D.odds), bar, legend);
    }
    drawOdds(data.preview);

    /** Ask the server for new odds after the player picks or drops a card. Unlearned cards count as +1 and stay secret. */
    async function refreshOdds() {
      const r = await PQ.api('/sessions/' + id + '/odds', 'POST', { card_ids: [...picked] });
      if (r.ok) drawOdds(r.data); else PQ.fail(r);
    }

    /* the cards the player may play */
    let rolling = false;
    const tray = h('div', { class: 'tray' }, data.hand.map((c) => {
      const tile = PQ.cards.tile(c, { gem: c.known ? c.grade : null, cool: c.available ? 0 : c.cooldown_left, dim: !c.available });
      tile.addEventListener('click', async () => {
        if (rolling) return;
        if (!c.available) { PQ.toast('ui/icon_warn.png', T.error.card_cooling_down); return; }
        if (picked.has(c.user_card_id)) { picked.delete(c.user_card_id); tile.classList.remove('sel'); }
        else {
          if (picked.size >= data.max_play) { PQ.toast('ui/icon_warn.png', T.error.too_many_cards); return; }
          picked.add(c.user_card_id); tile.classList.add('sel');
        }
        await refreshOdds();
      });
      return h('div', { class: 'trayitem' }, tile,
        h('div', { class: 'cm' }, c.known ? (c.modifier >= 0 ? '+' : '') + c.modifier : '?'),
        h('div', { class: 'chint good' }, c.hint_strong), h('div', { class: 'chint bad' }, c.hint_weak));
    }));

    const die = icon('dice/d20_tumble_1.png', 'die');
    const bandBox = h('div', { class: 'bandbox' });
    const revealBox = h('div', { class: 'revealbox' });
    const hint = PQ.say('hint blink', D.tapToRoll);
    const root = h('div', { class: 'panel roll', id: 'roll' },
      h('div', { class: 'rollbar' },
        PQ.btn('ui/icon_back.png', D.back, async () => { await PQ.api('/sessions/' + id + '/abandon', 'POST'); await PQ.room.refresh(); root.remove(); PQ.room.showRoom(); }, 'quit'),
        h('span', { class: 'ptitle' }, D.title)),
      h('div', { class: 'whyrow' },
        cause ? h('span', { class: 'why' }, icon('causes/' + cause.icon, 'cause', cause.name), h('span', { class: 'lbl' }, D.cause), h('b', {}, cause.name)) : null,
        h('span', { class: 'mgtag' }, h('span', { class: 'lbl' }, D.game), h('b', {}, T.minigame[data.minigame] || ''))),
      complicationBox(S.causes.find((c) => c.id === data.complication_cause_id)),
      oddsBox,
      h('div', { class: 'sect' }, D.playCards),
      PQ.say('hint', data.hand.length ? D.cardsHint(data.max_play) : D.noCards),
      tray,
      h('div', { class: 'desk' }, icon('dice/dice_tray.png', 'tray'), h('button', { class: 'dieb', 'aria-label': D.tapToRoll, onclick: throwDie }, die)),
      hint,
      bandBox,
      revealBox
    );
    document.body.append(root);

    async function throwDie() {
      if (rolling) return;
      rolling = true;
      tray.classList.add('locked');
      die.classList.add('tumble');
      hint.textContent = D.rolling; hint.classList.remove('blink');
      const request = PQ.api('/sessions/' + id + '/roll', 'POST', { card_ids: [...picked] });
      let frame = 0;
      const timer = setInterval(() => {
        frame++;
        die.src = frame % 2 ? PQ.A('dice/d20_tumble_' + (frame % 8 + 1) + '.png') : PQ.A('dice/d20_face_' + String(1 + Math.floor(Math.random() * 20)).padStart(2, '0') + '.png');
      }, 90);
      const [res] = await Promise.all([request, PQ.sleep(1400)]);
      clearInterval(timer);
      die.classList.remove('tumble');
      if (!res.ok) { PQ.fail(res); root.remove(); PQ.room.showRoom(); return; }

      const roll = res.data.roll, outcome = res.data.outcome;
      die.src = PQ.A('dice/d20_face_' + String(roll.d20).padStart(2, '0') + '.png');
      await PQ.sleep(700);
      hint.textContent = '';
      bandBox.append(icon('bands/band_' + roll.band + '.png', 'band-big pop'),
        h('div', { class: 'bandinfo pop' },
          h('div', { class: 'bandname ' + roll.band }, T.band[roll.band]),
          h('div', { class: 'rolltotal' }, D.roll + ' ' + roll.d20 + ' + ' + D.bonus + ' ' + (roll.total - roll.d20) + ' = ' + roll.total),
          h('div', { class: 'bandtext' }, outcome.scene === 'friend_completed' ? T.result.friendText(outcome.summary.results.xp_info.friend) : T.bandText[roll.band])));

      // The real grades of the cards you played are shown only now, after the roll. The player must press CONTINUE to read them.
      if (outcome.reveal && outcome.reveal.length) {
        revealBox.append(PQ.say('sect', D.learned), learnedList(outcome.reveal));
        await new Promise((resolve) => revealBox.append(PQ.btn('ui/icon_check.png', T.result.cont, resolve, 'ok')));
      } else {
        await PQ.sleep(2600);                                  // time to read what the band means
      }

      root.remove();
      if (outcome.type === 'play') runGame(id, outcome.config, roll.band);
      else results(outcome.summary.results, outcome.scene);
    }
  }

  /* ------------------------------------------------------------------ the minigame */
  function runGame(id, cfg, band) {
    const G = T.game, kind = cfg.minigame;
    const focusFill = h('div', { class: 'fill focus' }), focusNum = h('b', {});
    const progFill = h('div', { class: 'fill prog' }), progNum = h('b', {}, '0%'), comboNum = h('b', {}, '0');
    const area = h('div', { class: 'bc-area ' + kind }, h('div', { class: 'bc-root' }));
    const tools = cfg.tools || {};
    let eraserLeft = tools.eraser || 0;
    const eraserCount = h('span', { class: 'lbl' }, T.tool.left(eraserLeft));
    const eraserBtn = tools.eraser ? PQ.btn('gear/gear_eraser.png', T.tool.eraser, useEraser, 'small') : null;
    const nextLbl = tools.planner ? h('span', { class: 'lbl nextd' }, '') : null;
    const toolRow = (eraserBtn || nextLbl) ? h('div', { class: 'hudrow tools' }, eraserBtn, eraserBtn ? eraserCount : null, h('span', { class: 'spacer' }), nextLbl) : null;
    const how = { beat_click: G.how, focus_tuner: G.howTuner, memory_match: G.howMemory }[kind] || G.how;
    const root = h('div', { class: 'panel game ' + kind, id: 'game' },
      h('div', { class: 'hudrow' },
        PQ.btn('ui/icon_back.png', G.quit, quit, 'quit'),
        h('span', { class: 'bandtag ' + band }, icon('bands/band_' + band + '.png', 'band-s'), T.band[band]),
        h('span', { class: 'mgtag' }, T.minigame[kind]),
        h('span', { class: 'spacer' }),
        kind === 'beat_click' ? [icon('ui/icon_combo.png', 'ic-s'), h('span', { class: 'lbl' }, G.combo), comboNum] : null),
      h('div', { class: 'hudrow' }, icon('ui/icon_focus.png', 'ic-s'), h('span', { class: 'lbl w' }, G.focus), h('div', { class: 'bar wide' }, focusFill), focusNum),
      h('div', { class: 'hudrow' }, icon('ui/icon_task.png', 'ic-s'), h('span', { class: 'lbl w' }, G.progress), h('div', { class: 'bar wide' }, progFill), progNum),
      toolRow,
      area,
      PQ.say('hint how', how)
    );
    document.body.append(root);

    let progress = 0, nextEvent = 0, popupOpen = false, ended = false, queue = Promise.resolve();
    const events = cfg.distractions.slice().sort((a, b) => a.at_progress - b.at_progress);

    function hud(s) {
      focusFill.style.width = Math.max(0, s.focus_current / s.focus_max * 100) + '%';
      focusFill.classList.toggle('low', s.focus_current / s.focus_max < 0.4);
      focusNum.textContent = s.focus_current;
      progress = Math.min(1, s.points / s.target);
      progFill.style.width = (progress * 100) + '%';
      progNum.textContent = Math.round(progress * 100) + '%';
      comboNum.textContent = s.combo;
    }
    hud({ focus_current: cfg.focus_current, focus_max: cfg.focus_max, points: 0, target: cfg.target_points, combo: 0 });

    function showNext() {
      if (!nextLbl) return;
      const ev = events[nextEvent];
      nextLbl.textContent = ev ? T.tool.next(ev.name) : '';
    }
    showNext();

    async function useEraser() {
      if (ended || eraserLeft < 1) { PQ.toast('ui/icon_warn.png', T.error.no_tool_charges); return; }
      const r = await PQ.api('/sessions/' + id + '/tool', 'POST', { tool: 'eraser' });
      if (!r.ok) { PQ.fail(r); return; }
      eraserLeft = (r.data.charges && r.data.charges.eraser) || 0;
      eraserCount.textContent = T.tool.left(eraserLeft);
      eraserBtn.classList.toggle('dis', eraserLeft < 1);
      hud(r.data.session);
      PQ.toast('ui/icon_check.png', T.tool.restored(r.data.restored));
    }

    const Game = GAMES[kind]();
    const game = new Game(PQ.$('.bc-root', area), cfg, {
      onFrame: () => {
        if (popupOpen || ended || PQ.upright()) return;
        // Focus Tuner and Memory Match also give a smoother estimate, so distractions can land in the middle of a stage
        const now = Math.max(progress, game.progressEstimate ? game.progressEstimate() : 0);
        const ev = events[nextEvent];
        if (ev && now >= ev.at_progress) { nextEvent++; showNext(); showPopup(ev); }
      },
      onRound: (result) => {
        // results are sent in order, one after the other
        queue = queue.then(async () => {
          if (ended) return;
          const r = await PQ.api('/sessions/' + id + '/round', 'POST', { result });
          if (!r.ok) return;
          hud(r.data);
          if (r.data.finished) finish(r.data);
        });
      },
    });
    game.start();
    // The game waits while a phone is upright (the "turn your phone" screen covers it).
    const turned = () => { if (ended || popupOpen) return; if (PQ.upright()) game.pause(); else game.resume(); };
    PQ.uprightQuery.addEventListener('change', turned);
    turned();

    function finish(summary) {
      ended = true;
      PQ.uprightQuery.removeEventListener('change', turned);
      game.destroy();
      PQ.$('#popup') && PQ.$('#popup').remove();
      root.remove();
      results(summary.results, summary.state);
    }

    async function quit() {
      ended = true;
      PQ.uprightQuery.removeEventListener('change', turned);
      game.destroy();
      PQ.$('#popup') && PQ.$('#popup').remove();
      root.remove();
      await PQ.api('/sessions/' + id + '/abandon', 'POST');
      await PQ.room.refresh();
      PQ.room.showRoom();
    }

    /* ---------------- distraction pop-up ---------------- */
    function showPopup(ev) {
      popupOpen = true;
      game.pause();
      const P = T.popup;
      const prompts = Array.from({ length: ev.prompt_count }, () => icon('distractions/prompt_' + ev.prompt + '.png', 'prompt'));
      const ring = h('div', { class: 'ring', style: `animation-duration:${ev.window_ms}ms` });
      const say = h('div', { class: 'ptext' }, P[ev.prompt] || P.tap);
      const steps = ev.prompt_count > 1 ? h('div', { class: 'psteps' }, P.step(0, ev.prompt_count)) : null;
      const popup = h('div', { id: 'popup', class: 'popup tier' + ev.tier },
        h('div', { class: 'card' }, ring, h('div', { class: 'alert' }, P.alert), h('div', { class: 'cname' }, ev.name),
          icon('distractions/' + ev.icon, 'creature', ev.name), h('div', { class: 'prompts' }, prompts), say, steps));
      popup._say = say; popup._steps = steps;
      root.append(popup);

      runPrompt(ev, popup, prompts, async (ok, elapsed) => {
        popup.classList.add(ok ? 'good' : 'bad');
        popup._say.textContent = ok ? T.popup.nice : T.popup.fail;
        const r = await PQ.api('/sessions/' + id + '/dismiss', 'POST', { event_id: ev.id, success: ok, elapsed_ms: Math.round(elapsed) });
        if (r.ok && r.data.damage) popup._say.textContent = T.popup.fail + ' ' + T.popup.damage(r.data.damage);
        if (r.ok && r.data.result === 'forgiven') popup._say.textContent = T.popup.forgiven;
        const fresh = r.ok && r.data.bestiary && r.data.bestiary.first_beat ? r.data.bestiary : null;
        if (fresh) popup._say.textContent = T.popup.nice + ' ' + T.popup.newEntry(fresh.name);
        await PQ.sleep(fresh || (r.ok && r.data.result === 'forgiven') ? 1600 : 650);
        if (fresh) PQ.toast('ui/icon_check.png', fresh.name + ': ' + fresh.tip);
        popup.remove();
        popupOpen = false;
        if (!r.ok) { turned(); return; }
        hud(r.data.session);
        if (r.data.result === 'failed' && !r.data.session.finished) PQ.effects.apply(r.data.effect, root, game);
        if (r.data.session.finished) { finish(r.data.session); return; }
        turned();
      });
    }
  }

  /**
   * Reads the reflex action: tap, hold (0.9 s), swipe (90 px) or triple-tap.
   * done(success, elapsedMs) is called once.
   */
  function runPrompt(ev, popup, promptIcons, done) {
    const began = performance.now();
    let steps = 0, finished = false, holdTimer = null, startX = 0, startY = 0, down = false, taps = 0;

    const timeout = setTimeout(() => end(false), ev.window_ms);
    function end(ok) {
      if (finished) return;
      finished = true;
      clearTimeout(timeout); clearTimeout(holdTimer);
      popup.removeEventListener('pointerdown', onDown);
      popup.removeEventListener('pointermove', onMove);
      popup.removeEventListener('pointerup', onUp);
      document.removeEventListener('keydown', onKeyDown);
      document.removeEventListener('keyup', onKeyUp);
      done(ok, performance.now() - began);
    }
    function step() {
      if (promptIcons[steps]) promptIcons[steps].classList.add('done');
      steps++;
      if (popup._steps) popup._steps.textContent = PQ.T.popup.step(Math.min(steps, ev.prompt_count), ev.prompt_count);
      taps = 0;
      if (steps >= ev.prompt_count) end(true);
    }
    function onDown(e) {
      down = true; startX = e.clientX; startY = e.clientY;
      if (ev.prompt === 'tap') step();
      else if (ev.prompt === 'triple_tap') { taps++; if (taps >= 3) step(); }
      else if (ev.prompt === 'hold') { clearTimeout(holdTimer); holdTimer = setTimeout(step, 900); popup.classList.add('holding'); }
    }
    function onMove(e) {
      if (down && ev.prompt === 'swipe' && Math.abs(e.clientX - startX) >= 90) { down = false; step(); }
    }
    function onUp() { down = false; clearTimeout(holdTimer); popup.classList.remove('holding'); }
    // Space bar works like a finger: tap, triple-tap, hold. For swipe the arrow keys work.
    function onKeyDown(e) {
      if (e.repeat) return;
      if (e.code === 'Space') { e.preventDefault(); onDown({ clientX: 0, clientY: 0 }); }
      if (ev.prompt === 'swipe' && (e.code === 'ArrowRight' || e.code === 'ArrowLeft')) step();
    }
    function onKeyUp(e) { if (e.code === 'Space') onUp(); }

    popup.addEventListener('pointerdown', onDown);
    popup.addEventListener('pointermove', onMove);
    popup.addEventListener('pointerup', onUp);
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('keyup', onKeyUp);
  }

  /* ------------------------------------------------------------------ results */
  function results(res, scene) {
    const R = T.result;
    const flowOrSlip = res.state === 'flow' || res.state === 'slip';
    // Flow and Slip have their own scene pictures. For cleared / failed the coloured title below is the banner
    // (the placeholder banner pictures had stars baked in, which disagreed with the real star count).
    const friend = res.outcome === 'friend_completed';
    const picture = flowOrSlip
      ? icon('scenes/scene_' + (res.state === 'slip' ? 'slip_generic' : friend ? 'friend_completed' : 'task_cancelled') + '.png', 'scene')
      : null;
    const key = ['cleared', 'failed', 'flow', 'slip'].includes(res.state) ? res.state : 'failed';

    // XP bar and level (Sprint 2): the bar shows the progress inside the current level
    const info = res.xp_info;
    const levelUp = info && info.levels_gained > 0;
    const xpBlock = info ? h('div', { class: 'xpblock' },
      h('div', { class: 'hudrow' }, icon('ui/icon_xp.png', 'ic-s'), h('span', { class: 'lbl w' }, R.level + ' ' + info.level_after),
        h('div', { class: 'bar wide' }, h('div', { class: 'fill prog', style: `width:${info.at_cap ? 100 : Math.round(info.xp_in_level / Math.max(1, info.xp_needed) * 100)}%` })),
        h('b', {}, info.at_cap ? R.maxLevel : R.nextLevel(info.xp_in_level, info.xp_needed)))) : null;
    const levelBox = levelUp ? h('div', { class: 'levelup pop' },
      h('div', { class: 'lutitle' }, R.levelUp),
      PQ.say('hint', R.levelUpText(info.level_after)),
      PQ.say('hint good', R.skillPoint(info.skill_points_gained)),
      info.unlocks.length ? h('div', { class: 'unlocks' }, h('span', { class: 'lbl' }, R.unlocked),
        info.unlocks.map((u) => h('span', { class: 'unl' }, (T.unlock[u.type] ? T.unlock[u.type](u.value) : u.type + ' ' + u.value)))) : null) : null;

    const root = h('div', { class: 'panel results', id: 'results' },
      h('div', { class: 'rtitle ' + key }, R[key]),
      picture,
      PQ.say('hint', friend ? R.friendText((res.xp_info && res.xp_info.friend) || '?') : R[key + 'Text']),
      flowOrSlip ? h('div', { class: 'lesson' }, PQ.say('sect', R.lessonTitle), PQ.say('hint', PQ.T.lucky[res.state])) : null,
      res.state === 'cleared' ? h('div', { class: 'rstars' }, h('span', { class: 'lbl' }, R.stars), PQ.stars(res.stars)) : null,
      h('div', { class: 'nums' },
        h('span', { class: 'num' }, icon('ui/icon_xp.png', 'ic-s'), h('span', { class: 'lbl' }, R.xp), h('b', {}, '+' + res.xp)),
        h('span', { class: 'num' }, icon('ui/icon_coin.png', 'ic-s'), h('span', { class: 'lbl' }, R.coins), h('b', {}, '+' + res.coins)),
        res.band ? h('span', { class: 'num' }, icon('bands/band_' + res.band + '.png', 'band-s'), h('span', { class: 'lbl' }, T.band[res.band] || res.band)) : null),
      xpBlock,
      levelBox,
      res.learned && res.learned.length ? h('div', { class: 'learnbox' }, PQ.say('sect', R.learned), learnedList(res.learned)) : null,
      PQ.btn('ui/icon_check.png', R.cont, async () => { root.remove(); await PQ.room.refresh(); PQ.room.showRoom(); }, 'ok')
    );
    document.body.append(root);
  }

  return { start };
})();
