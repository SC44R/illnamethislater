PQ.gear = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  const SLOTS = ['desk', 'headphones', 'bag', 'watch'];

  const bonusText = (b) => Object.entries(b || {}).map(([k, v]) => String(k).toUpperCase() + (typeof v === 'number' && v > 1 ? ' +' + v : v === 1 ? ' +1' : '')).join(', ');

  function gearTile(g, extra) {
    const G = T().gear;
    return h('div', { class: 'gtile ' + g.rarity + (g.equipped ? ' on' : '') },
      icon('gear/' + g.icon, 'gpic', g.name),
      h('div', { class: 'gname' }, g.name + (g.upgrade_level ? ' ' + G.upgrade(g.upgrade_level) : '')),
      h('div', { class: 'gmeta' }, T().rarity[g.rarity] + (g.copies > 1 ? ' ' + G.copies(g.copies) : '')),
      extra || null);
  }

  async function act(path, id, rerender) {
    const r = await PQ.api(path, 'POST', { id });
    if (!r.ok) { PQ.fail(r); return; }
    await PQ.room.refresh();
    rerender();
  }

  function section(rerender) {
    const G = T().gear, st = S().gear;
    if (!st) return null;
    const slotRow = h('div', { class: 'gslots' }, SLOTS.map((slot) => {
      const unlocked = st.slots.includes(slot);
      const worn = st.owned.find((g) => g.slot === slot && g.equipped);
      return h('div', { class: 'gslot' + (unlocked ? '' : ' locked') },
        h('div', { class: 'gslotname' }, G.slot[slot]),
        !unlocked
          ? h('div', { class: 'gempty' }, icon('ui/icon_lock.png', 'ic-s'), h('span', { class: 'lbl' }, G.lockedSlot))
          : worn
            ? gearTile(worn, PQ.btn(null, G.unequip, () => act('/gear/unequip', worn.id, rerender), 'small'))
            : h('div', { class: 'gempty' }, h('span', { class: 'lbl' }, G.empty)));
    }));

    const spare = st.owned.filter((g) => !g.equipped);
    const bag = h('div', { class: 'gbag' }, spare.length
      ? spare.map((g) => {
        const locked = !st.slots.includes(g.slot);
        return h('div', { class: 'gcell' },
          gearTile(g, PQ.btn(null, locked ? G.lockedSlot : G.equip, () => { if (!locked) act('/gear/equip', g.id, rerender); }, 'small' + (locked ? ' dis' : ''))),
          h('div', { class: 'gdesc' }, g.description));
      })
      : PQ.say('hint', G.none));

    const sets = h('div', { class: 'gsets' }, st.sets.map((s) =>
      h('div', { class: 'gset' + (s.pieces ? ' on' : '') },
        h('b', {}, G.set(s.name, s.pieces)),
        s.bonus2 ? h('div', { class: 'gdesc' }, '2: ' + bonusText(s.bonus2)) : null,
        s.bonus4 ? h('div', { class: 'gdesc' }, '4: ' + bonusText(s.bonus4)) : null)));

    return h('div', { class: 'gearsec' },
      h('div', { class: 'sect' }, G.title),
      PQ.say('hint', G.hint),
      slotRow, bag, sets);
  }

  return { section, gearTile };
})();
