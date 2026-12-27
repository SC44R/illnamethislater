PQ.explore = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  let root = null, found = null, busy = false;

  function open() {
    close();
    found = null;
    root = h('div', { class: 'panel explore', id: 'explore' });
    document.body.append(root);
    render();
  }

  function close() {
    if (root) { root.remove(); root = null; }
  }

  async function go(area) {
    if (busy) return;
    busy = true;
    const r = await PQ.api('/explore', 'POST', { area });
    busy = false;
    if (!r.ok) { PQ.fail(r); return; }
    found = { area, items: r.data.items };
    await PQ.room.refresh();
    render();
  }

  function foundBox() {
    const E = T().explore;
    return h('div', { class: 'foundbox pop' },
      h('div', { class: 'sect' }, E.found + ' (' + E.area[found.area] + ')'),
      h('div', { class: 'founditems' }, found.items.map((it) =>
        h('div', { class: 'fitem ' + it.rarity },
          icon(it.icon, 'fpic', it.name),
          h('div', { class: 'fname' }, it.name),
          h('div', { class: 'fmeta' }, T().kind[it.kind] + ' / ' + T().rarity[it.rarity]),
          h('div', { class: 'ftag ' + (it.duplicate ? 'dup' : 'new') }, it.duplicate ? E.dup : E.copy)))));
  }

  function render() {
    if (!root) return;
    const E = T().explore, st = S(), ex = st.explore, free = ex.free_blocks;
    const cards = st.areas.map((a) => {
      const ok = a.unlocked && free > 0;
      return h('div', { class: 'acard' + (a.unlocked ? '' : ' locked') },
        icon('areas/area_' + a.code + '.png', 'apic', E.area[a.code]),
        h('div', { class: 'aname' }, E.area[a.code]),
        h('div', { class: 'ahint' }, E.areaHint[a.code]),
        a.unlocked
          ? PQ.btn('ui/icon_play.png', E.go, () => { if (ok) go(a.code); }, ok ? 'ok' : 'dis')
          : h('div', { class: 'alock' }, icon('ui/icon_lock.png', 'ic-s'), h('span', { class: 'lbl' }, E.locked(a.level))));
    });
    root.replaceChildren(...[
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', E.back, () => PQ.room.leavePanel()),
        h('span', { class: 'ptitle' }, E.title)),
      PQ.say('hint', E.hint),
      h('div', { class: 'exstats' },
        h('span', { class: 'num' }, h('b', {}, E.free(free))),
        h('span', { class: 'num' }, h('b', {}, E.pity(ex.pity, ex.pity_after)))),
      free === 0 ? PQ.say('hint warn', E.none) : null,
      h('div', { class: 'areas' }, cards),
      found ? foundBox() : null,
    ].filter(Boolean));
  }

  return { open, close, render };
})();
