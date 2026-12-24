PQ.bestiary = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  let root = null;

  function open() {
    close();
    root = h('div', { class: 'panel bestiary', id: 'bestiary' });
    document.body.append(root);
    render();
  }

  function close() {
    if (root) { root.remove(); root = null; }
  }

  function entry(e) {
    const B = T().bestiary;
    if (e.status === 'unknown') {
      return h('div', { class: 'bentry unknown' },
        h('div', { class: 'bq' }, B.unknown),
        h('div', { class: 'bname' }, B.unknown));
    }
    if (e.status === 'seen') {
      return h('div', { class: 'bentry seen' },
        icon('distractions/' + e.icon, 'bpic shadow'),
        h('div', { class: 'bname' }, B.unknown),
        h('div', { class: 'bstate' }, B.seen),
        h('div', { class: 'bmeta' }, B.met(e.encounters)));
    }
    return h('div', { class: 'bentry beaten' },
      icon('distractions/' + e.icon, 'bpic', e.name),
      h('div', { class: 'bname' }, e.name),
      h('div', { class: 'bmeta' }, B.tag + ' ' + String(e.tag || '').toUpperCase() + ' / ' + B.tier + ' ' + e.tier),
      h('div', { class: 'bmeta' }, B.met(e.encounters)),
      h('div', { class: 'btip' }, h('span', { class: 'lbl' }, B.tip), h('div', {}, e.tip)));
  }

  function render() {
    if (!root) return;
    const B = T().bestiary, list = S().bestiary || [];
    const beaten = list.filter((e) => e.status === 'beaten').length;
    root.replaceChildren(
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', T().explore.back, () => PQ.room.leavePanel()),
        h('span', { class: 'ptitle' }, B.title),
        h('span', { class: 'stat-pair' }, h('b', {}, B.collected(beaten, list.length)))),
      PQ.say('hint', B.hint),
      h('div', { class: 'bgrid' }, list.map(entry)));
  }

  return { open, close, render };
})();
