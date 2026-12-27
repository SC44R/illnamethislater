PQ.shop = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  let root = null, tab = 'shop', busy = false;

  function open(which) {
    close();
    tab = which || 'shop';
    root = h('div', { class: 'panel shop', id: 'shop' });
    document.body.append(root);
    render();
  }

  function close() {
    if (root) { root.remove(); root = null; }
  }

  async function call(path, body, okText) {
    if (busy) return null;
    busy = true;
    const r = await PQ.api(path, 'POST', body);
    busy = false;
    if (!r.ok) { PQ.fail(r); return null; }
    await PQ.room.refresh();
    if (okText) PQ.toast('ui/icon_check.png', okText(r.data));
    render();
    return r.data;
  }

  function shopTab() {
    const W = T().shop, st = S();
    const coins = st.user.coins;
    return h('div', { class: 'stock' }, st.shop.map((it) => {
      const poor = !it.bought && coins < it.price;
      return h('div', { class: 'sitem ' + it.rarity + (it.bought ? ' sold' : '') },
        icon(it.icon, 'spic', it.name),
        h('div', { class: 'sname' }, it.name),
        h('div', { class: 'smeta' }, T().kind[it.kind] + ' / ' + T().rarity[it.rarity]),
        h('div', { class: 'sprice' }, icon('ui/icon_coin.png', 'ic-s'), h('b', {}, it.price)),
        it.bought
          ? h('div', { class: 'soldtag' }, W.bought)
          : PQ.btn('ui/icon_new.png', W.buy, () => { if (!poor) call('/shop/buy', { id: it.id }, (d) => W.youGot + ' ' + d.item.name); else PQ.toast('ui/icon_warn.png', T().error.not_enough_coins); }, poor ? 'dis' : 'ok'));
    }));
  }

  function upgradeBlock() {
    const K = T().workshop, st = S(), c = st.craft;
    const rows = st.gear.owned.map((g) => {
      const maxed = g.upgrade_level >= c.upgrade_max, can = !maxed && g.copies >= c.upgrade_copies;
      return h('div', { class: 'wrow' },
        PQ.gear.gearTile(g),
        h('div', { class: 'wtext' }, h('div', { class: 'gdesc' }, g.description),
          maxed ? h('b', { class: 'maxtag' }, K.max)
            : PQ.btn('ui/icon_new.png', K.upgrade(c.upgrade_copies), () => { if (can) call('/workshop/upgrade', { id: g.id }, () => K.upgraded); }, can ? 'ok' : 'dis')));
    });
    return h('div', { class: 'wblock' }, rows.length ? rows : PQ.say('hint', T().gear.none));
  }

  function fuseBlock() {
    const K = T().workshop, st = S(), c = st.craft;
    return h('div', { class: 'wblock' }, ['common', 'uncommon'].map((rar) => {
      const spare = st.gear.owned.filter((g) => g.rarity === rar).reduce((a, g) => a + Math.max(0, g.copies - 1), 0);
      const cost = c.fuse_cost[rar], can = spare >= c.fuse_count && st.user.coins >= cost;
      return h('div', { class: 'wrow fuse' },
        h('div', { class: 'wtext' }, h('b', {}, T().rarity[rar]), h('div', { class: 'gdesc' }, K.spare(spare)),
          PQ.btn('ui/icon_new.png', K.fuse(rar, c.fuse_count, cost), () => { if (can) call('/workshop/fuse', { rarity: rar }, (d) => K.fused + ' ' + d.item.name); }, can ? 'ok' : 'dis')));
    }));
  }

  function shardBlock() {
    const K = T().workshop, st = S(), c = st.craft;
    const rows = st.cards.filter((x) => x.shards > 0).map((x) => {
      const can = x.shards >= c.shards_per_point;
      return h('div', { class: 'wrow' },
        PQ.cards.tile(x),
        h('div', { class: 'wtext' }, h('b', {}, K.shardsHave(x.shards)),
          PQ.btn('ui/icon_new.png', K.shards(c.shards_per_point), () => { if (can) call('/workshop/shards', { card_id: x.card_id }, () => K.skillPoint); }, can ? 'ok' : 'dis')));
    });
    return h('div', { class: 'wblock' }, rows.length ? rows : PQ.say('hint', K.shardsHave(0)));
  }

  function workshopTab() {
    const K = T().workshop;
    return h('div', { class: 'workshop' },
      PQ.say('hint', K.hint),
      h('div', { class: 'sect' }, K.upgrade(S().craft.upgrade_copies)), upgradeBlock(),
      h('div', { class: 'sect' }, K.fuseTitle), fuseBlock(),
      h('div', { class: 'sect' }, K.shards(S().craft.shards_per_point)), shardBlock());
  }

  function render() {
    if (!root) return;
    const W = T().shop, K = T().workshop, st = S();
    root.replaceChildren(...[
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', T().explore.back, () => PQ.room.leavePanel()),
        h('span', { class: 'ptitle' }, tab === 'shop' ? W.title : K.title),
        h('span', { class: 'stat-pair' }, icon('ui/icon_coin.png', 'ic-s'), h('span', { class: 'lbl' }, W.coins), h('b', {}, st.user.coins))),
      h('div', { class: 'tabs' },
        PQ.btn(null, W.title, () => { tab = 'shop'; render(); }, tab === 'shop' ? 'ok' : ''),
        PQ.btn(null, K.title, () => { tab = 'workshop'; render(); }, tab === 'workshop' ? 'ok' : '')),
      tab === 'shop' ? PQ.say('hint', W.hint) : null,
      tab === 'shop' ? shopTab() : workshopTab(),
    ].filter(Boolean));
  }

  return { open, close, render };
})();
