/*
 * Club practice: pick a club, play its minigame for 30 seconds, get a medal. The server works out the score.
 */
PQ.club = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  const GAMES = { beat_click: () => PQ.BeatClick, focus_tuner: () => PQ.FocusTuner, memory_match: () => PQ.MemoryMatch };
  let root = null, game = null, timer = null, busy = false;

  function open() {
    close();
    root = h('div', { class: 'panel club', id: 'club' });
    document.body.append(root);
    lobby();
  }

  function stop() {
    clearInterval(timer);
    if (game) { game.destroy(); game = null; }
  }

  function close() {
    stop();
    if (root) { root.remove(); root = null; }
  }

  function lobby() {
    if (!root) return;
    stop();
    const C = T().club, p = S().practice, free = S().explore.free_blocks;
    root.className = 'panel club';
    root.replaceChildren(
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', T().explore.back, () => PQ.room.leavePanel()),
        h('span', { class: 'ptitle' }, C.title),
        h('span', { class: 'stat-pair' }, h('b', {}, C.left(p.runs_left)))),
      icon('areas/scene_club.png', 'clubpic'),
      PQ.say('hint', C.hint),
      !p.unlocked ? PQ.say('hint warn', C.locked(p.min_level)) : PQ.say('hint', T().explore.free(free)),
      h('div', { class: 'areas' }, p.clubs.map((c) => {
        const ok = p.unlocked && p.runs_left > 0 && free > 0;
        return h('div', { class: 'acard' },
          h('div', { class: 'aname' }, C.name[c.minigame]),
          h('div', { class: 'ahint' }, T().minigame[c.minigame]),
          h('div', { class: 'medals' }, ['bronze', 'silver', 'gold'].map((m) => h('span', { title: C.medal[m] },
            icon('ui/medal_' + m + '.png', 'ic-s' + (c.best >= c.thresholds[m] ? '' : ' faded'), C.medal[m]), h('b', {}, c.thresholds[m])))),
          h('div', { class: 'ahint' }, C.unit[c.minigame] + ' / ' + C.best(c.best)),
          PQ.btn('ui/icon_play.png', C.start, () => { if (ok) start(c.minigame); else PQ.toast('ui/icon_warn.png', !p.unlocked ? C.locked(p.min_level) : p.runs_left < 1 ? T().error.practice_cap : T().error.no_free_block); }, ok ? 'ok' : 'dis'));
      })));
  }

  async function start(kind) {
    if (busy) return;
    busy = true;
    const r = await PQ.api('/practice/start', 'POST', { minigame: kind });
    busy = false;
    if (!r.ok) { PQ.fail(r); return; }
    run(kind, r.data);
  }

  function run(kind, data) {
    const C = T().club, G = T().game, results = [];
    let left = data.seconds, over = false;
    const clock = h('b', { class: 'clock' }, C.time(left)), score = h('b', {}, '0');
    const area = h('div', { class: 'bc-area ' + kind }, h('div', { class: 'bc-root' }));
    root.className = 'panel game club ' + kind;
    root.replaceChildren(
      h('div', { class: 'hudrow' }, h('span', { class: 'mgtag' }, C.name[kind]), h('span', { class: 'spacer' }), clock, h('span', { class: 'lbl' }, C.unit[kind]), score),
      area,
      PQ.say('hint how', { beat_click: G.how, focus_tuner: G.howTuner, memory_match: G.howMemory }[kind]));

    const Game = GAMES[kind]();
    game = new Game(PQ.$('.bc-root', area), data.config, {
      onRound: (result) => {
        if (over) return;
        results.push(result);
        const count = (w) => results.filter((x) => x === w).length;
        score.textContent = kind === 'beat_click' ? count('PERFECT') * 10 + count('GOOD') * 6 : count(kind === 'focus_tuner' ? 'STAGE' : 'MATCH');
        // everything solved before the time is up
        if ((kind === 'focus_tuner' && count('STAGE') >= data.config.stages.length) || (kind === 'memory_match' && count('MATCH') >= data.config.pairs)) end();
      },
    });
    game.start();

    const began = performance.now();
    timer = setInterval(() => {
      left = Math.max(0, data.seconds - Math.floor((performance.now() - began) / 1000));
      clock.textContent = C.time(left);
      if (left <= 0) end();
    }, 200);

    async function end() {
      if (over) return;
      over = true;
      stop();
      const r = await PQ.api('/practice/' + data.run_id + '/finish', 'POST', { results });
      await PQ.room.refresh();
      if (!root) return;
      if (!r.ok) { PQ.fail(r); lobby(); return; }
      const d = r.data;
      root.className = 'panel club';
      root.replaceChildren(...[
        h('div', { class: 'rtitle cleared' }, C.done),
        d.medal ? icon('ui/medal_' + d.medal + '.png', 'medal-big pop', C.medal[d.medal]) : null,
        h('div', { class: 'sect' }, C.medal[d.medal || 'none']),
        PQ.say('hint', C.score(d.score, C.unit[kind])),
        d.skill_points ? PQ.say('hint good', C.gained(d.skill_points)) : '',
        PQ.btn('ui/icon_check.png', C.ok, lobby, 'ok'),
      ].filter(Boolean));
    }
  }

  return { open, close };
})();
