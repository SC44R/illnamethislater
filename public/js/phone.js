/*
 * The phone: buddy requests, picture cheers and IOUs. The server checks every rule; this file only draws.
 */
PQ.phone = (function () {
  const h = PQ.h, icon = PQ.icon;
  const T = () => PQ.T, S = () => PQ.room.state;
  let root = null, chosen = 'heart', email = '', busy = false;

  async function open() {
    close();
    root = h('div', { class: 'panel phone', id: 'phone' });
    document.body.append(root);
    render();
    await PQ.room.refresh();      // cheers and requests can arrive at any time
    render();
  }

  function close() {
    if (root) { root.remove(); root = null; }
  }

  async function call(path, body, done) {
    if (busy) return;
    busy = true;
    const r = await PQ.api(path, 'POST', body);
    if (!r.ok) PQ.fail(r);
    else { done(r.data); await PQ.room.refresh(); }
    busy = false;
    render();
  }

  const say = (text) => PQ.toast('ui/icon_check.png', text);
  const cheer = (f, taskId) => call('/buddy/cheer', { friend_id: f.id, icon: chosen, task_id: taskId }, (d) => {
    say(T().buddy.cheerSent);
    if (d.iou_cleared) say(T().buddy.iouCleared);
  });

  function friendCard(f) {
    const B = T().buddy;
    const button = (label, done, taskId) => done
      ? h('span', { class: 'soldtag' }, label + ' / ' + B.cheered)
      : PQ.btn('cheers/cheer_' + chosen + '.png', label, () => cheer(f, taskId), 'ok');
    return h('div', { class: 'friend' + (f.you_owe ? ' owe' : '') },
      icon('types/avatar_' + (f.type || 'avoider') + '_idle.png', 'favatar'),
      h('div', { class: 'wtext' },
        h('b', {}, f.name + ' / ' + T().hud.level + ' ' + f.level),
        f.you_owe ? h('div', { class: 'owetag' }, icon('ui/icon_iou.png', 'ic-s'), B.owe) : null,
        h('div', { class: 'cheerrow' },
          f.tasks.map((t) => button(B.block(t.block) + ' ' + T().taskType[t.type], t.cheered, t.id)),
          button(B.forYou, f.cheered && !f.you_owe, null))));
  }

  function render() {
    if (!root) return;
    const B = T().buddy, b = S().buddy;
    const input = h('input', { type: 'email', maxlength: 255, placeholder: B.email, value: email, 'aria-label': B.email, oninput: (e) => { email = e.target.value; } });
    const add = h('form', { class: 'addfriend', onsubmit: (e) => {
      e.preventDefault();
      call('/buddy/request', { email }, (d) => { email = ''; say(d.status === 'accepted' ? B.now : B.sent); });
    } }, input, h('button', { type: 'submit', class: 'btn ok' }, h('span', { class: 'lbl' }, B.add)));

    root.replaceChildren(...[
      h('div', { class: 'bar' },
        PQ.btn('ui/icon_back.png', T().explore.back, () => PQ.room.leavePanel()),
        h('span', { class: 'ptitle' }, B.title)),
      PQ.say('hint', B.hint),
      b.owes ? PQ.say('hint warn', B.oweRoll) : null,
      add,
      b.requests.length ? h('div', { class: 'sect' }, B.requests) : null,
      b.requests.map((r) => h('div', { class: 'wrow' }, h('b', { class: 'wtext' }, r.name),
        PQ.btn('ui/icon_check.png', B.accept, () => call('/buddy/respond', { id: r.id, accept: true }, () => say(B.now)), 'ok'),
        PQ.btn('ui/icon_back.png', B.decline, () => call('/buddy/respond', { id: r.id, accept: false }, () => {})))),
      h('div', { class: 'sect' }, B.inbox),
      b.cheers.length
        ? h('div', { class: 'cheerrow' }, b.cheers.map((c) => h('span', { class: 'gotcheer' }, icon('cheers/cheer_' + c.icon + '.png', 'cheer', B.icon[c.icon]), c.from + ': ' + (c.task || B.anyTask))))
        : PQ.say('hint', B.noCheers),
      h('div', { class: 'sect' }, B.friends),
      b.friends.length ? PQ.say('hint', B.pick) : null,
      b.friends.length ? h('div', { class: 'cheerrow picks' }, b.icons.map((i) => h('button', { type: 'button', class: 'pickcheer' + (i === chosen ? ' on' : ''), title: B.icon[i], 'aria-label': B.icon[i],
        onclick: () => { chosen = i; render(); } }, icon('cheers/cheer_' + i + '.png', 'cheer')))) : null,
      b.friends.length ? b.friends.map(friendCard) : PQ.say('hint', B.none),
    ].flat().filter(Boolean));
  }

  return { open, close, render };
})();
