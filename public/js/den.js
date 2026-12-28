/*
 * The den: the items you placed and the level upgrades drawn on the room, and placement mode.
 * The server checks the slots; this file only draws.
 */
PQ.den = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  // where each slot sits inside the 1024 x 682 room picture (the middle of the bottom edge of the item)
  const SPOTS = [[110, 640], [350, 610], [470, 600], [560, 655], [690, 660], [770, 610], [260, 668], [965, 668]];
  // room upgrade layers that appear as you level up (full-size transparent pictures)
  const LAYERS = [[2, 'shelf'], [4, 'rug'], [6, 'posters'], [8, 'plant'], [10, 'curtain']];
  let bar = null, slot = null, busy = false;

  const layer = () => {
    let el = PQ.$('#den');
    if (!el) { el = h('div', { id: 'den' }); PQ.$('#cam').insertBefore(el, PQ.$('#spots')); }
    return el;
  };

  /** Redraws the room: upgrade layers, placed items and (in placement mode) the slots. */
  function draw() {
    const el = layer(), st = S();
    if (!st.auth || !st.den) { el.replaceChildren(); return; }
    const kids = LAYERS.filter(([lv]) => st.user.level >= lv).map(([, name]) => icon('room/layer_' + name + '.png', 'den-layer'));
    SPOTS.slice(0, st.den.slots).forEach(([x, y], i) => {
      const item = st.den.items.find((d) => d.slot === i);
      const pos = `left:${x}px;top:${y}px`;
      if (bar) {
        kids.push(h('button', { class: 'dslot' + (slot === i ? ' on' : ''), style: pos, 'aria-label': T().den.slot(i + 1), onclick: () => { slot = i; render(); } },
          item ? icon(item.icon, 'dpic', item.name) : icon('den/slot_outline.png', 'dpic'), h('span', {}, i + 1)));
      } else if (item) {
        const img = icon(item.icon, 'den-item', item.name);
        img.style.cssText = pos;
        kids.push(img);
      }
    });
    el.replaceChildren(...kids);
  }

  function open() {
    close();
    slot = null;
    bar = h('div', { class: 'panel denbar', id: 'denbar' });
    document.body.append(bar);
    render();
  }

  function close() {
    if (bar) { bar.remove(); bar = null; draw(); }
  }

  async function call(path, body) {
    if (busy) return;
    busy = true;
    const r = await PQ.api(path, 'POST', body);
    if (!r.ok) PQ.fail(r); else await PQ.room.refresh();
    busy = false;
    render();
  }

  function render() {
    if (!bar) return;
    const D = T().den, st = S(), here = slot === null ? null : st.den.items.find((d) => d.slot === slot);
    const choose = (d) => {
      if (slot === null) { PQ.toast('ui/icon_warn.png', D.choose); return; }
      if (here && here.id !== d.id) { PQ.toast('ui/icon_warn.png', T().error.slot_taken); return; }
      call('/den/place', { id: d.id, slot });
    };
    bar.replaceChildren(
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_check.png', D.done, () => PQ.room.leavePanel(), 'ok'),
        h('span', { class: 'ptitle' }, slot === null ? D.title : D.pick(slot + 1)),
        here ? PQ.btn('ui/icon_back.png', D.remove, () => call('/den/remove', { id: here.id })) : null),
      PQ.say('hint', D.hint + ' ' + D.slots(st.den.slots)),
      st.den.items.length
        ? h('div', { class: 'ditems' }, st.den.items.map((d) => h('button', { class: 'ditem ' + d.rarity + (d.slot === slot && slot !== null ? ' on' : ''), onclick: () => choose(d) },
          icon(d.icon, 'dpic', d.name), h('b', {}, d.name), h('span', {}, d.description),
          d.slot === null ? null : h('em', {}, D.placed(d.slot + 1)))))
        : PQ.say('hint warn', D.none));
    draw();
  }

  return { open, close, draw };
})();
