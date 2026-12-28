/*
 * The skill tree (the clock poster in the room): three branches of cards, level them with skill points.
 * The server checks every rule; this file only draws.
 */
PQ.tree = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  let root = null, busy = false;

  function open() {
    close();
    root = h('div', { class: 'panel tree', id: 'tree' });
    document.body.append(root);
    render();
  }

  function close() {
    if (root) { root.remove(); root = null; }
  }

  async function levelUp(id) {
    if (busy) return;
    busy = true;
    const r = await PQ.api('/skills/level', 'POST', { id });
    if (!r.ok) PQ.fail(r);
    else { PQ.toast('ui/icon_check.png', T().tree.leveled); await PQ.room.refresh(); render(); }
    busy = false;
  }

  function node(c) {
    const K = T().tree, tree = S().tree;
    const maxed = c.level >= tree.max_level, can = !maxed && S().user.skill_points >= tree.cost;
    return h('div', { class: 'tnode' },
      PQ.cards.tile(c),
      PQ.pips(c.level, tree.max_level),
      maxed ? h('b', { class: 'maxtag' }, K.max)
        : PQ.btn('ui/icon_new.png', K.up, () => { if (can) levelUp(c.id); else PQ.toast('ui/icon_warn.png', T().error.no_skill_points); }, can ? 'ok' : 'dis'));
  }

  function branch(b) {
    const K = T().tree, tree = S().tree, perk = K.perk[b.branch];
    const cards = S().cards.filter((c) => c.branch === b.branch);
    return h('div', { class: 'tbranch ' + b.branch.toLowerCase() + (b.perk ? ' on' : '') },
      h('div', { class: 'sect' }, T().branch[b.branch]),
      h('div', { class: 'tperk' },
        h('b', {}, perk.name), h('div', {}, perk.text),
        h('div', { class: 'tbar' }, h('div', { class: 'fill prog', style: `width:${Math.min(100, b.points / tree.perk_at * 100)}%` })),
        h('span', { class: 'lbl' }, (b.perk ? K.on : K.off) + ' / ' + K.progress(Math.min(b.points, tree.perk_at), tree.perk_at))),
      h('div', { class: 'tnodes' }, cards.length ? cards.map(node) : PQ.say('hint', K.none)));
  }

  function render() {
    if (!root) return;
    const K = T().tree, st = S();
    const scroll = root.scrollTop;
    root.replaceChildren(
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', T().explore.back, () => PQ.room.leavePanel()),
        h('span', { class: 'ptitle' }, K.title),
        h('span', { class: 'stat-pair' }, h('span', { class: 'lbl' }, K.points), h('b', {}, st.user.skill_points))),
      PQ.say('hint', K.hint),
      PQ.say('hint good', K.chain),
      h('div', { class: 'tbranches' }, st.tree.branches.map(branch)));
    root.scrollTop = scroll;
  }

  return { open, close, render };
})();
