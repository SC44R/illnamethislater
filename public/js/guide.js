/* The help book: the first-login tutorial, the first-visit note for each place, and the (i) button.
   "Seen" notes are kept in this browser, separately for each account. All words are in text.js. */
PQ.guide = (function () {
  const h = PQ.h;
  let box = null, onDone = null, place = null, back = null;

  const key = () => { const u = PQ.room.state.user; return 'pq-seen-' + (u ? u.id : 'guest'); };
  function seen() { try { return JSON.parse(localStorage.getItem(key())) || {}; } catch (e) { return {}; } }
  function mark(name) { try { localStorage.setItem(key(), JSON.stringify({ ...seen(), [name]: 1 })); } catch (e) { /* storage blocked: the note shows again next time */ } }

  const info = h('button', { type: 'button', class: 'infobtn', 'aria-label': PQ.T.guide.open, title: PQ.T.guide.open,
    onclick: () => (place ? note(place) : book(0)) }, 'i');
  document.body.append(info);

  const body = (page) => [h('p', {}, page.intro), h('ul', {}, page.points.map((p) => h('li', {}, p)))];

  function close() {
    if (!box) return;
    box.remove(); box = null;
    document.removeEventListener('keydown', onKey);
    if (back && back.isConnected) back.focus();
    const done = onDone; onDone = null;
    if (done) done();
  }

  function onKey(e) {
    if (e.key === 'Escape') close();
  }

  function show(children) {
    if (box) box.remove(); else back = document.activeElement;
    box = h('div', { class: 'guide-shade' }, h('div', { class: 'panel guide', role: 'dialog', 'aria-modal': 'true' }, children));
    document.body.append(box);
    document.addEventListener('keydown', onKey);
    box.querySelector('.btn.ok').focus();
  }

  /** The full guide, one tab per topic. */
  function book(index) {
    const T = PQ.T.guide, pages = [...T.pages, { tab: T.placesTab, intro: T.placesIntro, points: Object.values(T.places).map((p) => p.title + ': ' + p.intro) }];
    const last = index === pages.length - 1;
    show([
      h('div', { class: 'ptitle' }, T.title),
      h('div', { class: 'guide-tabs', role: 'tablist' }, pages.map((p, i) => h('button', { type: 'button', role: 'tab', 'aria-selected': String(i === index), onclick: () => book(i) }, p.tab))),
      h('div', { class: 'guide-body', role: 'tabpanel' }, body(pages[index])),
      h('div', { class: 'guide-foot' },
        index > 0 ? PQ.btn(null, T.prev, () => book(index - 1)) : h('span'),
        h('div', { class: 'guide-end' }, last ? null : PQ.btn(null, T.skip, close), PQ.btn(null, last ? T.done : T.next, last ? close : () => book(index + 1), 'ok'))),
    ]);
  }

  /** The short note about one place. */
  function note(name) {
    const T = PQ.T.guide, page = T.places[name];
    show([
      h('div', { class: 'ptitle' }, page.title),
      h('div', { class: 'guide-body' }, body(page)),
      h('div', { class: 'guide-foot' }, PQ.btn(null, T.full, () => book(0)), PQ.btn(null, T.done, close, 'ok')),
    ]);
  }

  return {
    /** Remember where the player is, so (i) explains that place. */
    at(name) { place = name; },
    /** Shows a place's note the first time only. Returns true when it was shown. */
    visit(name) {
      place = name;
      if (seen()[name]) return false;
      mark(name); note(name);
      return true;
    },
    /** Shows the full tutorial on first login, then runs `then`. */
    welcome(then) {
      info.classList.add('on');
      if (seen().intro) { then(); return; }
      mark('intro'); onDone = then; book(0);
    },
  };
})();
