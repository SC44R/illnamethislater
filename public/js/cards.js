/*
 * Cards: the pictures and words for a card, and the dresser window (click the drawers in the room).
 * In the dresser you choose your HAND, read what you have learned about each card, and add your own Memory Match pairs.
 *
 * Rule: this file only ever shows a grade the SERVER sent, and the server only sends grades you have learned.
 */
PQ.cards = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  let root = null, handIds = [], draft = { a: '', b: '' };

  /* ------------------------------------------------------------------ small pieces other files also use */
  const gemKey = (grade) => (grade ? T().gradeKey[grade] : 'unknown');

  /** The diamond for a grade (or the grey "?" when it has not been tested yet). */
  function gem(grade, cls) {
    return icon('cards/gem_' + gemKey(grade) + '.png', ('gem ' + (cls || '')).trim(), grade ? T().grade[grade] : T().cards.unknown);
  }

  /** A gem and its words: GREAT FIT, GOOD FIT, OKAY, POOR FIT, NO EFFECT, or ? */
  function badge(grade) {
    return h('span', { class: 'gbadge g-' + gemKey(grade) }, gem(grade, 'gem-s'), h('span', { class: 'lbl' }, grade ? T().grade[grade] : '?'));
  }

  /**
   * A card. c needs: name, rarity, icon, level, flavor. Options:
   *  gem: undefined (no gem), null (unknown) or a grade   cool: rolls left to rest   sel / dim: looks   onclick: click handler
   */
  function tile(c, o = {}) {
    const C = T().cards;
    return h('div', { class: 'ctile ' + c.rarity + (o.sel ? ' sel' : '') + (o.dim ? ' dim' : '') + (o.onclick ? ' clickable' : ''), onclick: o.onclick, title: c.name + ': ' + c.flavor },
      h('div', { class: 'cframe' },
        icon('cards/card_frame_' + c.rarity + '.png', 'frame'),
        icon('cards/' + c.icon, 'art', c.name),
        o.gem !== undefined ? h('span', { class: 'cgem' }, gem(o.gem)) : null,
        o.cool ? h('span', { class: 'ccool' }, icon('ui/icon_cooldown.png', 'ic-s'), h('b', {}, C.cooling(o.cool))) : null),
      h('div', { class: 'cname' }, c.name),
      h('div', { class: 'cmeta' }, T().rarity[c.rarity] + ' / ' + C.level + ' ' + c.level));
  }

  /* ------------------------------------------------------------------ the dresser window */
  function open() {
    close();
    handIds = fromState();
    root = h('div', { class: 'panel dresser', id: 'dresser' });
    document.body.append(root);
    render();
  }

  function close() {
    if (root) { root.remove(); root = null; }
  }

  const fromState = () => S().cards.filter((c) => c.in_hand).sort((a, b) => a.slot - b.slot).map((c) => c.id);

  function render() {
    if (!root) return;
    const st = S(), C = T().cards, slots = st.hand_slots;
    const byId = (id) => st.cards.find((c) => c.id === id);

    const handRow = h('div', { class: 'hand' }, Array.from({ length: slots }, (_, i) => {
      const c = handIds[i] ? byId(handIds[i]) : null;
      return c
        ? h('div', { class: 'hslot filled' }, tile(c, { cool: c.cooldown_left, onclick: () => removeFromHand(c.id) }), PQ.say('hint tiny', C.remove))
        : h('div', { class: 'hslot empty' }, h('span', { class: 'lbl' }, C.inHand + ' ' + (i + 1)));
    }));

    root.replaceChildren(...[
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', C.back, () => PQ.room.leaveCards()),
        h('span', { class: 'ptitle' }, C.title),
        h('span', { class: 'stat-pair' }, icon('cards/icon_hand.png', 'ic-s'), h('span', { class: 'lbl' }, C.hand), h('b', {}, C.slots(handIds.length, slots)))),
      PQ.say('hint', C.handHint),
      handRow,
      h('div', { class: 'sect' }, C.all),
      h('div', { class: 'allcards' }, st.cards.length ? st.cards.map((c) => cardBlock(c, slots)) : PQ.say('hint', C.noCards)),
      h('div', { class: 'sect' }, C.album),
      PQ.say('hint', C.albumHint),
      album(),
      PQ.gear.section(render),
      deckSection(),
    ].filter(Boolean));
  }

  /** One owned card: picture, words, hints and the add / remove button. */
  function cardBlock(c, slots) {
    const C = T().cards, inHand = handIds.includes(c.id);
    return h('div', { class: 'cblock' + (inHand ? ' inhand' : '') },
      tile(c, { sel: inHand, cool: c.cooldown_left }),
      h('div', { class: 'ctext' },
        h('div', { class: 'cflavor' }, c.flavor),
        h('div', { class: 'cbranch' }, T().branch[c.branch] + ' / ' + c.technique),
        h('div', { class: 'chint good' }, h('span', { class: 'lbl' }, C.shines), ' ', c.hint_strong),
        h('div', { class: 'chint bad' }, h('span', { class: 'lbl' }, C.falters), ' ', c.hint_weak),
        inHand
          ? PQ.btn('ui/icon_back.png', C.remove, () => removeFromHand(c.id))
          : PQ.btn('ui/icon_new.png', handIds.length >= slots ? C.full : C.add, () => addToHand(c.id), handIds.length >= slots ? 'dis' : '')));
  }

  /** What you have learned: for every card and every reason, the real grade or a "?". */
  function album() {
    const st = S();
    return h('div', { class: 'album' }, st.cards.map((c) =>
      h('div', { class: 'arow' },
        h('span', { class: 'aname' }, c.name),
        h('span', { class: 'agems' }, st.causes.map((cause) => {
          const k = st.knowledge.find((x) => x.card_id === c.card_id && x.cause_id === cause.id);
          return h('span', { class: 'agem', title: cause.name + ': ' + (k ? T().grade[k.grade] : T().cards.unknown) },
            icon('causes/' + cause.icon, 'acause', cause.name), gem(k ? k.grade : null, 'gem-s'));
        })))));
  }

  /** The player's own Memory Match pairs. */
  function deckSection() {
    const st = S(), C = T().cards;
    return h('div', { class: 'deck' },
      h('div', { class: 'sect' }, C.deck),
      PQ.say('hint', C.deckHint),
      h('div', { class: 'deckform' },
        h('input', { type: 'text', maxlength: 40, class: 'title-in', placeholder: C.sideA, 'aria-label': C.sideA, value: draft.a, oninput: (e) => { draft.a = e.target.value; } }),
        h('input', { type: 'text', maxlength: 40, class: 'title-in', placeholder: C.sideB, 'aria-label': C.sideB, value: draft.b, oninput: (e) => { draft.b = e.target.value; } }),
        PQ.btn('ui/icon_new.png', C.addPair, addPair, 'ok')),
      h('div', { class: 'pairs' }, st.deck.length
        ? st.deck.map((p) => h('div', { class: 'pair' }, h('b', {}, p.text_a), h('span', { class: 'lbl' }, ' = '), h('b', {}, p.text_b),
          PQ.btn(null, C.remove2, () => removePair(p.id), 'small')))
        : PQ.say('hint', C.noPairs)));
  }

  /* ------------------------------------------------------------------ actions */
  async function saveHand() {
    const r = await PQ.api('/hand', 'POST', { card_ids: handIds });
    if (!r.ok) PQ.fail(r); else PQ.toast('ui/icon_check.png', T().cards.handSaved);
    await PQ.room.refresh();
    handIds = fromState();
    render();
  }
  function addToHand(id) {
    if (handIds.length >= S().hand_slots) { PQ.toast('ui/icon_warn.png', T().cards.full); return; }
    handIds = handIds.concat(id);
    saveHand();
  }
  function removeFromHand(id) {
    handIds = handIds.filter((x) => x !== id);
    saveHand();
  }

  async function addPair() {
    const r = await PQ.api('/deck/pairs', 'POST', { text_a: draft.a, text_b: draft.b });
    if (!r.ok) { PQ.fail(r); return; }
    draft = { a: '', b: '' };
    await PQ.room.refresh();
    render();
    PQ.toast('ui/icon_check.png', T().cards.pairAdded);
  }
  async function removePair(id) {
    await PQ.api('/deck/pairs/' + id, 'DELETE');
    await PQ.room.refresh();
    render();
  }

  return { open, close, render, gem, badge, tile };
})();
