/*
 * Every word the player sees lives in this one file.
 * To change a label, fix a typo or translate the game, edit it here. No other file has display text.
 * Labels are UPPERCASE (short, pixel-font friendly). Sentences use normal case so they are easier to read.
 */
window.PQ = window.PQ || {};

PQ.T = {
  rotate: { title: 'TURN YOUR PHONE SIDEWAYS', hint: 'If nothing happens, switch off rotation lock.', button: 'GO LANDSCAPE' },
  /* login on the laptop screen */
  title1: 'ILLNAME',
  title2: 'THISLATER',
  login: {
    name: 'Your name', email: 'Email', password: 'Password (6+ letters)',
    logIn: 'LOG IN', signUp: 'SIGN UP',
    toRegister: 'NEW PLAYER?', toLogin: 'BACK TO LOG IN',
    welcome: 'WELCOME!',
  },

  /* the room */
  spot: { planner: 'PLANNER', bed: 'END DAY', cards: 'CARDS', bestiary: 'BESTIARY', explore: 'GO EXPLORING', shop: 'SHOP AND WORKSHOP', tree: 'SKILL TREE', den: 'DECORATE', phone: 'PHONE', club: 'CLUBS' },
  sleeping: 'SLEEPING...',
  hud: { focus: 'FOCUS', willpower: 'WILL', calm: 'CALM', drive: 'DRIVE', backlog: 'BACKLOG', xp: 'XP', coins: 'COINS', date: 'DAY', level: 'LV' },
  hudTip: {
    focus: 'Focus: your health bar during a task. At 0 you lose the task.',
    willpower: 'Willpower', calm: 'Calm', drive: 'Drive: adds to your dice roll.',
    backlog: 'Backlog: unfinished tasks. Makes dice rolls worse and adds distractions.', xp: 'Experience points: fill the bar to level up.', coins: 'Coins', date: 'Days you have played. Due dates follow the real calendar.',
  },
  endDay: { pending: (n) => n + (n === 1 ? ' TASK' : ' TASKS') + ' MOVED TO BACKLOG', overdue: (n) => n + ' OVERDUE', newDay: (d) => 'DAY ' + d },
  recovered: 'UNFINISHED TASK CLOSED',

  /* character choice */
  chooseType: 'CHOOSE YOUR TYPE',
  chooseHint: 'Pick the kind of procrastinator you are. It sets your starting stats.',
  stats: { focus: 'FOCUS', willpower: 'WILL', calm: 'CALM', drive: 'DRIVE' },

  /* planner */
  planner: {
    forecast: "TOMORROW'S FORECAST", forecastHint: 'Distractions you are most likely to meet. Beat one to learn its name.', unknownOne: '???',
    title: 'PLANNER', back: 'BACK', today: 'TODAY', backlog: 'BACKLOG',
    hint: 'Put a task in a block, then press START.',
    block: 'BLOCK', kindTask: 'TASK', kindFree: 'FREE', kindTip: 'Press to switch between TASK and FREE time',
    pick: 'PICK TASK', start: 'START', used: 'DONE', pickTitle: 'PICK A TASK FOR THIS BLOCK', cancel: 'CANCEL',
    noFree: 'No free tasks. Add one below.',
    tasks: 'ALL TASKS', noTasks: 'No tasks yet. Press NEW TASK.', newTask: 'NEW TASK',
    due: 'DUE', size: 'SIZE', difficulty: 'DIFFICULTY',
    backlogNone: 'No backlog. Nice work!',
    backlogEffects: (e) => 'Backlog hurts your next task: ' + e.extra_distractions + ' more distractions, ' + e.focus_penalty + ' less Focus, roll -' + e.roll_penalty + '. Finish a task to shrink it.',
  },
  form: {
    heading: 'NEW TASK', title: 'What do you need to do?', type: 'TYPE', size: 'SIZE', difficulty: 'HOW HARD', due: 'DUE DATE',
    cause: 'WHY DO YOU PUT IT OFF?', save: 'SAVE TASK', cancel: 'CANCEL',
    needTitle: 'ADD A TITLE', needCause: 'PICK A REASON', needDate: 'PICK A DUE DATE', saved: 'TASK SAVED',
    game: 'GAME', gameAuto: 'AUTO (BY TYPE)',
  },
  taskType: { practice: 'PRACTICE', deep: 'DEEP WORK', memorize: 'MEMORIZE' },
  size: { small: 'SMALL', medium: 'MEDIUM', large: 'LARGE' },
  diff: { 1: 'EASY', 2: 'MEDIUM', 3: 'HARD' },
  status: { open: '', pending: 'IN BACKLOG', overdue: 'OVERDUE', done: 'DONE', cancelled: 'CANCELLED' },

  /* dice scene */
  dice: {
    title: 'FATE ROLL', tapToRoll: 'TAP THE DIE TO ROLL', bonus: 'BONUS', roll: 'ROLL', total: 'TOTAL', odds: 'YOUR ODDS', back: 'BACK', rolling: 'ROLLING...',
    playCards: 'PLAY CARDS (OPTIONAL)',
    cardsHint: (n) => 'Pick up to ' + n + ' cards to improve your odds. Picking them in the order STARTING, SUSTAINING, RECOVERING gives a chain bonus. "?" means you have not tested that card on this kind of task yet. A played card rests for 2 rolls.',
    noCards: 'You have no cards in your hand. Open CARDS in the room to choose some.',
    cause: 'WHY YOU PUT IT OFF', complication: 'COMPLICATION:', complicationHint: 'A second reason today! Each card now counts the average of how it does against both.', learned: 'WHAT YOU LEARNED',
    reveal: (g) => g,
    newGrade: 'NEW!', game: 'GAME',
  },
  mod: { drive: 'DRIVE', cards: 'CARDS', gear: 'GEAR', chain: 'CHAIN', perk: 'PERK', buff: 'BUFF', pity: 'LUCKY BREAK', backlog: 'BACKLOG', iou: 'IOU' },
  band: { slip: 'SLIP', hard: 'HARD', normal: 'NORMAL', easy: 'EASY', flow: 'FLOW' },
  bandText: {
    slip: 'You slipped. No game this time. Small XP. The task stays in your backlog.',
    hard: 'Tough start. Harder game, more distractions and less Focus.',
    normal: 'A normal run. Clear the task to win!',
    easy: 'Smooth start. An easier game, fewer distractions and more Focus.',
    flow: 'You are in the flow! The task is cancelled for you. Half XP, no stars.',
  },

  /* minigame */
  game: {
    quit: 'QUIT', focus: 'FOCUS', combo: 'COMBO', progress: 'PROGRESS',
    how: 'Press SPACE or click when the marker is in the GREEN zone. Gold = PERFECT. Red = trap!',
    perfect: 'PERFECT!', good: 'GOOD', miss: 'MISS',
    howTuner: 'Turn the dial (mouse drag or arrow keys) to find the hidden signal. Keep the needle in the signal until the ring fills. Hold SPACE to steady your hand, it uses stamina.',
    howMemory: 'Flip two cards at a time and find the matching pairs. Wrong tries lower your stars.',
    stage: (a, b) => 'STAGE ' + a + '/' + b, signal: 'SIGNAL', cold: 'COLD', warm: 'WARM', hot: 'HOT', stamina: 'STEADY', lockIn: 'LOCK-IN',
    tunedIn: 'TUNED IN!', slipped: 'HAND SLIPPED!', needRelease: 'RELEASE SPACE',
    pairs: 'PAIRS', tries: 'TRIES', match: 'MATCH!', noMatch: 'NO MATCH', lockedCard: 'LOCKED. CLICK AGAIN',
  },
  popup: {
    forgiven: 'FORGIVEN! Your Library set covered that slip.', newEntry: (n) => 'NEW BESTIARY ENTRY: ' + n,
    alert: 'DISTRACTION!',
    tap: 'TAP IT!', hold: 'HOLD IT DOWN!', swipe: 'SWIPE SIDEWAYS!', triple_tap: 'TAP 3 TIMES!',
    nice: 'NICE! DISMISSED', fail: 'TOO SLOW!', damage: (n) => '-' + n + ' FOCUS', step: (a, b) => a + '/' + b,
  },
  effect: {
    PHONE: 'PHONE BUZZ! The green zone shrinks.',
    SOCIAL: 'CHAT PING! The green zone shrinks.',
    SCREEN: 'SCREEN TRAP! Tap it 3 times to close.',
    URGE: 'URGE! Your next hit must be PERFECT.',
    SPACE: 'CLUTTER! Junk covers the track.',
  },
  effectBy: {
    focus_tuner: {
      PHONE: 'PHONE BUZZ! Your needle shakes twice as much.', SOCIAL: 'CHAT PING! Your needle shakes twice as much.',
      SCREEN: 'SCREEN TRAP! Tap it 3 times to close.', URGE: 'URGE! The next stage needs a longer hold.', SPACE: 'CLUTTER! Junk hides the signal meter.',
    },
    memory_match: {
      PHONE: 'PHONE BUZZ! Two cards swapped places.', SOCIAL: 'CHAT PING! Two cards swapped places.',
      SCREEN: 'SCREEN TRAP! Tap it 3 times to close.', URGE: 'URGE! Two cards are locked.', SPACE: 'CLUTTER! Junk covers some cards.',
    },
  },
  tapToClose: 'TAP TO CLOSE',

  /* results */
  result: {
    lessonTitle: 'REAL-LIFE LESSON',
    cleared: 'TASK CLEARED!', failed: 'TASK FAILED', flow: 'IN THE FLOW!', slip: 'YOU SLIPPED',
    clearedText: 'Great work! Your task is done.',
    failedText: 'You ran out of Focus. The task goes to your backlog.',
    flowText: 'The task is cancelled for you. Half XP, no stars.',
    friendText: (n) => n + ' completed it for you! Half XP, no stars. You owe ' + n + ' one: send a cheer back.',
    slipText: 'No game this time. The task stays in your backlog.',
    xp: 'XP', coins: 'COINS', stars: 'STARS', band: 'ROLL', cont: 'CONTINUE',
    level: 'LEVEL', nextLevel: (a, b) => a + ' / ' + b + ' XP TO NEXT LEVEL', maxLevel: 'MAX LEVEL',
    levelUp: 'LEVEL UP!', levelUpText: (n) => 'You reached level ' + n + '!', skillPoint: (n) => '+' + n + ' SKILL ' + (n === 1 ? 'POINT' : 'POINTS'),
    unlocked: 'UNLOCKED', learned: 'WHAT YOUR CARDS TAUGHT YOU',
  },
  unlock: {
    hand_slots: (v) => 'HAND SLOTS: ' + v + ' CARDS', gear_slot: (v) => 'GEAR SLOT: ' + String(v).toUpperCase(),
    den_slot: (v) => 'DEN SLOTS: ' + v, area: (v) => 'PLACE: ' + String(v).replace('_', ' ').toUpperCase(),
  },

  /* messages: server error codes -> words (see GameRuleException and the controllers) */
  error: {
    credentials: 'WRONG EMAIL OR PASSWORD',
    already_rolled: 'ALREADY ROLLED',
    bad_result: 'SOMETHING WENT WRONG',
    block_has_no_task: 'THAT BLOCK HAS NO TASK',
    block_not_found: 'BLOCK NOT FOUND',
    block_used: 'BLOCK ALREADY USED',
    event_not_available: 'SOMETHING WENT WRONG',
    session_already_active: 'FINISH YOUR CURRENT TASK FIRST',
    session_not_playing: 'THIS TASK IS NOT RUNNING',
    task_already_in_a_block: 'TASK IS ALREADY IN A BLOCK',
    task_not_available: 'TASK NOT AVAILABLE',
    type_already_chosen: 'TYPE ALREADY CHOSEN',
    bad_area: 'UNKNOWN PLACE', area_locked: 'THAT PLACE IS STILL LOCKED', no_free_block: 'NO FREE TIME LEFT TODAY', no_items: 'NOTHING TO FIND HERE',
    gear_not_owned: 'YOU DO NOT HAVE THAT GEAR', slot_locked: 'THAT SLOT IS STILL LOCKED', not_enough_copies: 'YOU NEED 3 COPIES',
    max_upgrade: 'ALREADY AT MAX UPGRADE', not_enough_coins: 'NOT ENOUGH COINS', not_enough_extras: 'NOT ENOUGH SPARE COPIES',
    cannot_fuse_rare: 'RARE CANNOT BE FUSED', not_enough_shards: 'NOT ENOUGH SHARDS', not_in_stock: 'NOT IN THE SHOP TODAY',
    already_bought: 'ALREADY BOUGHT', no_tool_charges: 'NO TOOL USES LEFT', nothing_to_undo: 'NOTHING TO UNDO YET',
    bad_club: 'UNKNOWN CLUB', practice_cap: 'NO MORE PRACTICE TODAY', practice_not_running: 'THAT RUN IS OVER', practice_expired: 'THAT RUN TOOK TOO LONG',
    player_not_found: 'NO PLAYER WITH THAT EMAIL', cannot_befriend_self: 'THAT IS YOU', already_friends: 'ALREADY BUDDIES',
    already_requested: 'ALREADY ASKED', request_not_found: 'REQUEST NOT FOUND', not_friends: 'ONLY BUDDIES CAN CHEER', already_cheered: 'ALREADY CHEERED TODAY', bad_icon: 'UNKNOWN CHEER',
    den_not_owned: 'YOU DO NOT HAVE THAT ITEM', slot_taken: 'THAT SLOT IS TAKEN',
    card_cannot_level: 'THAT CARD CANNOT LEVEL UP', card_max_level: 'ALREADY AT MAX LEVEL', no_skill_points: 'NO SKILL POINTS',
    too_many_cards: 'TOO MANY CARDS', card_not_in_hand: 'THAT CARD IS NOT IN YOUR HAND', card_cooling_down: 'THAT CARD IS RESTING',
    card_not_owned: 'YOU DO NOT HAVE THAT CARD', duplicate_card: 'THE SAME CARD TWICE', hand_full: 'YOUR HAND IS FULL', deck_full: 'YOUR PAIR LIST IS FULL',
    text_a: 'ENTER BOTH SIDES', text_b: 'ENTER TWO DIFFERENT SIDES',
    name: 'ENTER A NAME',
    email: 'ENTER A VALID EMAIL',
    emailTaken: 'EMAIL ALREADY USED',
    password: 'PASSWORD: 6+ LETTERS',
    generic: 'SOMETHING WENT WRONG',
    network: 'NO CONNECTION',
  },

  /* Sprint 2: cards, grades, minigames */
  grade: { 'Extremely Effective': 'GREAT FIT', 'Effective': 'GOOD FIT', 'Neutral': 'OKAY', 'Not effective': 'POOR FIT', 'No effect': 'NO EFFECT' },
  gradeKey: { 'Extremely Effective': 'extremely', 'Effective': 'effective', 'Neutral': 'neutral', 'Not effective': 'not_effective', 'No effect': 'no_effect' },
  rarity: { common: 'COMMON', uncommon: 'UNCOMMON', rare: 'RARE' },
  branch: { Starting: 'STARTING', Sustaining: 'SUSTAINING', Recovering: 'RECOVERING', Starter: 'STARTER' },
  minigame: { beat_click: 'BEAT CLICK', focus_tuner: 'FOCUS TUNER', memory_match: 'MEMORY MATCH' },
  cards: {
    title: 'CARDS', back: 'BACK', hand: 'YOUR HAND', slots: (a, b) => a + ' / ' + b + ' SLOTS',
    handHint: 'Cards in your hand can be played before a dice roll. Each card is a real technique. Play one to learn how well it fits a task.',
    all: 'ALL YOUR CARDS', inHand: 'IN HAND', add: 'ADD TO HAND', remove: 'REMOVE', full: 'HAND IS FULL', handSaved: 'HAND SAVED',
    cooling: (n) => 'RESTING ' + n + (n === 1 ? ' ROLL' : ' ROLLS'), ready: 'READY', level: 'LV',
    shines: 'SHINES AGAINST', falters: 'FALTERS AGAINST',
    album: 'WHAT YOU LEARNED', albumHint: 'A card shows its real grade for a reason only after you play it on a task with that reason.',
    unknown: 'NOT TESTED YET', noCards: 'No cards yet.',
    deck: 'MY MEMORY PAIRS', deckHint: 'Add your own pairs, for example a word and its meaning. Memory Match uses your pairs first.',
    sideA: 'Side A (a word)', sideB: 'Side B (its match)', addPair: 'ADD PAIR', noPairs: 'No pairs yet.', pairAdded: 'PAIR ADDED', remove2: 'DELETE',
  },
  /* Sprint 4: clubs */
  club: {
    title: 'CLUB ROOM', hint: 'A practice run lasts 30 seconds and uses one free-time block. A medal gives skill points. No XP, no Focus, no distractions.',
    left: (n) => n + (n === 1 ? ' RUN LEFT TODAY' : ' RUNS LEFT TODAY'), locked: (n) => 'THE CLUB ROOM OPENS AT LEVEL ' + n,
    name: { beat_click: 'RHYTHM CLUB', focus_tuner: 'RADIO CLUB', memory_match: 'MEMORY CLUB' },
    unit: { beat_click: 'POINTS', focus_tuner: 'STAGES', memory_match: 'PAIRS' },
    start: 'PRACTICE', best: (n) => 'BEST: ' + n, time: (n) => 'TIME ' + n, done: 'TIME IS UP!', score: (n, u) => 'SCORE: ' + n + ' ' + u,
    medal: { bronze: 'BRONZE', silver: 'SILVER', gold: 'GOLD', none: 'NO MEDAL THIS TIME' }, gained: (n) => '+' + n + ' SKILL ' + (n === 1 ? 'POINT' : 'POINTS'), ok: 'CONTINUE',
  },
  /* Sprint 4: phone */
  buddy: {
    title: 'PHONE', hint: 'Buddies send each other picture cheers. A cheer gives +2 on one dice roll. You can send one per task per day.',
    add: 'ADD BUDDY', email: "Your friend's email", sent: 'REQUEST SENT', now: 'YOU ARE NOW BUDDIES', requests: 'REQUESTS', accept: 'ACCEPT', decline: 'NO THANKS',
    friends: 'BUDDIES', none: 'No buddies yet. Add one by email.', inbox: 'CHEERS WAITING FOR YOUR NEXT ROLL', noCheers: 'No cheers waiting.',
    anyTask: 'next roll', forYou: 'JUST SAYING HI', block: (n) => 'BLOCK ' + n, cheered: 'CHEERED', cheerSent: 'CHEER SENT', iouCleared: 'IOU PAID BACK!',
    owe: 'YOU OWE THEM. Send any cheer to pay it back.', oweRoll: 'You have an IOU: -2 on dice rolls until you cheer back.', pick: 'PICK A CHEER, THEN PRESS A BUTTON',
    icon: { heart: 'HEART', thumbs_up: 'THUMBS UP', star: 'STAR', flame: 'FLAME', hand: 'HIGH FIVE', flag: 'FLAG' },
  },
  /* Sprint 4: den */
  den: {
    title: 'DECORATE', done: 'DONE', hint: 'Press a slot in the room, then pick an item. Only placed items give their bonus.',
    slot: (n) => 'SLOT ' + n, pick: (n) => 'PICK AN ITEM FOR SLOT ' + n, remove: 'TAKE AWAY', placed: (n) => 'IN SLOT ' + n,
    none: 'No den items yet. Explore the cafe or visit the shop.', slots: (n) => n + ' SLOTS. More open as you level up.', choose: 'Press a slot first.',
  },
  /* Sprint 4: skill tree */
  tree: {
    title: 'SKILL TREE', points: 'SKILL POINTS', hint: 'Spend a skill point to level up a card. Level 3 and level 5 make a well-fitting card stronger. Skill points come from levelling up.',
    chain: 'CHAIN: pick cards in the order STARTING, SUSTAINING, RECOVERING for a bonus on the dice roll.',
    up: 'LEVEL UP', max: 'MAX LEVEL', leveled: 'CARD LEVELLED UP', none: 'No cards in this branch yet.',
    progress: (a, b) => a + ' / ' + b + ' POINTS', on: 'PERK ACTIVE', off: 'PERK LOCKED',
    perk: {
      Starting: { name: 'WARM START', text: '+1 to the dice roll when you play a Starting card.' },
      Sustaining: { name: 'SECOND WIND', text: '+10 maximum Focus in every task.' },
      Recovering: { name: 'SOFT LANDING', text: 'The Lucky Break bonus arrives after 1 Slip instead of 2.' },
    },
  },
  /* Sprint 3: Bestiary, exploring, gear, shop, workshop */
  logout: 'LOG OUT',
  /* help: tutorial, first-visit notes and the (i) button */
  guide: {
    open: 'Help', title: 'HOW TO PLAY', prev: 'BACK', next: 'NEXT', skip: 'SKIP', done: 'GOT IT', full: 'FULL GUIDE',
    placesTab: 'PLACES', placesIntro: 'Everything you can press in the room.',
    pages: [
      { tab: 'WHY', intro: 'Putting things off usually has a reason: the task feels too big, boring or scary, or something more fun is nearby. This game helps you practise noticing that reason and answering it.',
        points: ['Small blocks turn a vague pile of work into one next step.', 'Naming why you delay helps you choose a technique that fits.', 'Cards are real study techniques you can use away from the game.', 'Dismissing distractions is practice at returning to your task.', 'Winning marks a task done in the game only. The real work is still yours, so go and start it.'] },
      { tab: 'A DAY', intro: 'One game day goes like this.',
        points: ['Open the PLANNER and add the things you need to do.', 'Put a task in a time block and press START.', 'Roll the die, then play the minigame.', 'Use free blocks to explore or practise.', 'Press the bed to END DAY. Tasks you did not finish move to the backlog.'] },
      { tab: 'PLAYING', intro: 'Each task is a die roll and then a short game.',
        points: ['The roll decides how hard the start is, from a slip to being in the flow.', 'Play cards before rolling to improve your odds.', 'Focus is your health. At 0 the task fails.', 'When a distraction pops up, follow its instruction quickly to keep your Focus.'] },
      { tab: 'GROWING', intro: 'Finishing tasks makes your character stronger.',
        points: ['XP raises your level and gives skill points for the SKILL TREE.', 'Coins buy things in the SHOP.', 'A big backlog worsens your rolls, so clear old tasks early.', 'A bad roll or a bad day is normal. Try again tomorrow.'] },
    ],
    places: {
      planner: { title: 'PLANNER', intro: 'Plan your day and start tasks.', points: ['NEW TASK: give it a title, size, difficulty, due date and why you put it off.', 'Switch a block between TASK and FREE.', 'Pick a task for a block, then press START.'] },
      cards: { title: 'CARDS', intro: 'Your study techniques.', points: ['Put cards in your hand to play them before a roll.', 'You learn how well a card fits a reason by playing it.', 'Add your own memory pairs for Memory Match.'] },
      bestiary: { title: 'BESTIARY', intro: 'A record of the distractions you have met.', points: ['Beat a distraction once to unlock its entry.', 'Each entry has a tip for real life.'] },
      explore: { title: 'GO EXPLORING', intro: 'Spend a free block to look for rewards.', points: ['Pick a place to find cards, gear or room items.', 'More places open as you level up.'] },
      shop: { title: 'SHOP AND WORKSHOP', intro: 'Buy and improve your things.', points: ['The shop changes every game day.', 'Equip gear for bonuses.', 'Use spare copies in the workshop.'] },
      tree: { title: 'SKILL TREE', intro: 'Make your cards stronger.', points: ['Spend skill points to level up cards.', 'Play Starting, Sustaining and Recovering cards in that order for a chain bonus.'] },
      den: { title: 'DECORATE', intro: 'Arrange your room.', points: ['Press a slot, then pick an item.', 'Only placed items give their bonus.'] },
      phone: { title: 'PHONE', intro: 'Study buddies.', points: ['Add a friend by email.', 'Send a cheer to give them +2 on one roll.'] },
      club: { title: 'CLUBS', intro: 'Short practice runs of the minigames.', points: ['A run uses one free block.', 'Medals give skill points. The room unlocks as you level up.'] },
      bed: { title: 'END DAY', intro: 'Sleep to start the next game day.', points: ['Unfinished tasks move to the backlog.', 'Due dates follow the real calendar, so ending a day does not change them.', 'Press the bed again when you are ready to sleep.'] },
    },
  },
  kind: { card: 'CARD', gear: 'GEAR', den: 'DEN ITEM' },
  lucky: {
    flow: 'LUCKY BREAK: tasks get cancelled and friends help out sometimes, but luck is not a plan. Start early next time.',
    slip: 'BAD DAY: one bad roll does not make you a bad student. Try again, and play a card to improve your odds.',
  },
  tool: { eraser: 'ERASER', eraserHint: 'Undo your last Focus loss', restored: (n) => 'RESTORED ' + n + ' FOCUS', next: (n) => 'NEXT DISTRACTION: ' + n, left: (n) => n + ' LEFT' },
  bestiary: {
    title: 'DISTRACTION BESTIARY', collected: (a, b) => a + ' / ' + b + ' BEATEN',
    hint: 'Beat a kind of distraction for the first time to unlock its entry and a real-life tip. If you only meet it, it stays a shadow.',
    unknown: '???', seen: 'SEEN, NOT BEATEN YET', beaten: 'BEATEN', met: (n) => 'MET ' + n + ' TIMES', tip: 'REAL-LIFE TIP', tier: 'TIER', tag: 'TYPE',
  },
  explore: {
    title: 'FREE TIME: GO EXPLORING', hint: 'A free-time block lets you explore one place. You find 1 or 2 things: cards, gear or den items.',
    free: (n) => n + (n === 1 ? ' FREE BLOCK LEFT TODAY' : ' FREE BLOCKS LEFT TODAY'), none: 'No free blocks left today. In the planner, switch a block to FREE, or end the day for new blocks.',
    pity: (a, b) => 'LUCK METER: ' + a + ' / ' + b + '. At ' + b + ' without a rare find, your next find is a RARE.',
    go: 'EXPLORE', locked: (n) => 'UNLOCKS AT LEVEL ' + n, found: 'YOU FOUND', dup: 'DUPLICATE', copy: 'NEW', back: 'BACK',
    area: { library: 'LIBRARY', cafe: 'CAFE', park: 'PARK' },
    areaHint: { library: 'Mostly gear.', cafe: 'Mostly den items.', park: 'Mostly cards.' },
  },
  gear: {
    title: 'GEAR', hint: 'Gear gives bonuses to your stats and your dice rolls. One piece per slot. Matching pieces make a set.',
    slot: { desk: 'DESK', headphones: 'HEADPHONES', bag: 'BAG', watch: 'WATCH' }, lockedSlot: 'LOCKED', empty: 'EMPTY',
    equip: 'EQUIP', unequip: 'TAKE OFF', copies: (n) => 'x' + n, upgrade: (n) => '+' + n, none: 'No gear yet. Explore, shop or craft.',
    set: (name, n) => name + ': ' + n + ' PIECES', equipped: 'EQUIPPED',
  },
  shop: {
    title: 'SHOP', hint: 'The shop has 6 things each day. Coins come from finishing tasks.', price: 'COINS', buy: 'BUY', bought: 'BOUGHT', coins: 'YOUR COINS',
    sold: 'SOLD', youGot: 'YOU BOUGHT',
  },
  workshop: {
    title: 'WORKSHOP', fuseTitle: 'FUSE', hint: 'Make use of spare copies so nothing is wasted.',
    upgrade: (n) => 'UPGRADE: ' + n + ' COPIES, +1 LEVEL', upgraded: 'UPGRADED!', max: 'MAX',
    fuse: (r, n, c) => 'FUSE ' + n + ' SPARE ' + r.toUpperCase() + ' GEAR + ' + c + ' COINS', fused: 'FUSED! YOU GOT', spare: (n) => 'SPARE COPIES: ' + n,
    shards: (n) => 'TURN ' + n + ' SHARDS INTO 1 SKILL POINT', shardsHave: (n) => 'SHARDS: ' + n, skillPoint: 'SKILL POINT GAINED',
  },
};

/** Words for a failed server answer r = { ok, status, data }. */
PQ.errorText = function (r) {
  const E = PQ.T.error, d = r && r.data;
  if (!r || r.status === 0) return E.network;
  if (d && d.error && E[d.error]) return E[d.error];
  if (d && d.errors) {                                   // Laravel validation answer
    const field = Object.keys(d.errors)[0];
    if (field === 'email' && /taken|already/i.test(String(d.errors.email[0]))) return E.emailTaken;
    if (E[field]) return E[field];
  }
  if (r.status === 419) return 'PAGE EXPIRED. RELOAD';
  return E.generic;
};
