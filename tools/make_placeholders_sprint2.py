"""
Placeholder pictures for Sprint 2 (pixel style). Run:  python tools/make_placeholders_sprint2.py   (needs: pip install pillow)
Makes: card frames and back, 18 card pictures, 6 grade gems, the dresser hotspot icon, a lock icon, and the paper pile for the backlog.
Replace any file with final art of the same name. See public/assets/README_ASSETS.md.
"""
import os
from PIL import Image, ImageDraw, ImageFont

OUT = os.path.join(os.path.dirname(__file__), '..', 'public', 'assets')

def font(size):
    for name in ('DejaVuSans-Bold.ttf', 'arialbd.ttf'):
        try:
            return ImageFont.truetype(name, size)
        except OSError:
            pass
    return ImageFont.load_default()

def path(folder, name):
    d = os.path.join(OUT, folder)
    os.makedirs(d, exist_ok=True)
    return os.path.join(d, name)

def px(d, x, y, c, w=1, h=1):
    d.rectangle([x, y, x + w - 1, y + h - 1], fill=c)

WHITE, DARK, GOLD, GREY = (255, 255, 255), (40, 36, 60), (255, 211, 107), (150, 155, 165)
RAR = {'common': (150, 155, 165), 'uncommon': (63, 178, 127), 'rare': (59, 130, 246)}

# ---------------------------------------------------------------- card frames and back (96 x 128)
for name, col in RAR.items():
    im = Image.new('RGBA', (96, 128), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.rounded_rectangle([0, 0, 95, 127], 8, fill=(30, 25, 55), outline=col, width=5)
    d.rounded_rectangle([8, 8, 87, 87], 4, outline=col, width=2)
    im.save(path('cards', f'card_frame_{name}.png'))
back = Image.new('RGBA', (96, 128), (0, 0, 0, 0)); d = ImageDraw.Draw(back)
d.rounded_rectangle([0, 0, 95, 127], 8, fill=(60, 40, 120), outline=GOLD, width=4)
for i in range(6):
    d.line([(10, 20 + i * 18), (86, 20 + i * 18)], fill=(90, 70, 160), width=2)
d.ellipse([34, 46, 62, 74], outline=GOLD, width=3); d.text((43, 51), '?', font=font(18), fill=GOLD)
back.save(path('cards', 'card_back.png'))

# ---------------------------------------------------------------- card pictures (64 x 64) with a simple symbol each
def glyph(code, d):
    W = WHITE
    if code == 'if_then_plan':   d.line([(6, 16), (16, 16), (24, 8)], fill=W, width=2); d.line([(16, 16), (24, 24)], fill=W, width=2); d.polygon([(23, 5), (28, 9), (21, 11)], fill=W); d.polygon([(23, 21), (28, 25), (21, 27)], fill=W)
    elif code == 'five_minute_start': d.ellipse([4, 4, 27, 27], fill=W); px(d, 15, 8, DARK, 2, 8); px(d, 15, 15, DARK, 6, 2)
    elif code == 'chunker':      [px(d, 4 + (i % 3) * 8, 6 + (i // 3) * 9, W, 7, 7) for i in range(6)]
    elif code == 'phone_lockbox': d.rounded_rectangle([5, 12, 26, 28], 2, fill=W); px(d, 12, 16, DARK, 8, 8); d.arc([10, 3, 21, 16], 180, 360, fill=W, width=2)
    elif code == 'site_blocker': d.polygon([(16, 3), (28, 8), (26, 22), (16, 29), (6, 22), (4, 8)], fill=W); d.line([(10, 12), (22, 22)], fill=(200, 60, 60), width=3); d.line([(22, 12), (10, 22)], fill=(200, 60, 60), width=3)
    elif code == 'timer_sprint': d.ellipse([5, 7, 27, 29], fill=W); px(d, 13, 3, W, 6, 3); px(d, 15, 11, DARK, 2, 8); px(d, 15, 18, DARK, 6, 2)
    elif code == 'urge_surfer':  d.arc([2, 8, 18, 28], 180, 360, fill=W, width=3); d.arc([14, 8, 30, 28], 180, 360, fill=W, width=3); px(d, 2, 26, W, 28, 2)
    elif code == 'kind_reset':   d.ellipse([4, 6, 16, 18], fill=W); d.ellipse([14, 6, 26, 18], fill=W); d.polygon([(4, 14), (26, 14), (15, 28)], fill=W)
    elif code == 'good_enough_draft': px(d, 7, 3, W, 18, 24); [px(d, 10, 8 + i * 5, DARK, 12, 2) for i in range(4)]; d.polygon([(20, 22), (28, 14), (30, 16), (22, 26)], fill=GOLD)
    elif code == 'early_deadline': px(d, 4, 6, W, 24, 22); px(d, 4, 6, (200, 60, 60), 24, 6); px(d, 20, 14, DARK, 2, 10); d.polygon([(20, 14), (28, 17), (20, 20)], fill=(200, 60, 60))
    elif code == 'treat_jar':    px(d, 8, 10, W, 16, 18); px(d, 6, 6, GOLD, 20, 4); [d.ellipse([10 + (i % 2) * 6, 14 + (i // 2) * 6, 14 + (i % 2) * 6, 18 + (i // 2) * 6], fill=(230, 120, 170)) for i in range(4)]
    elif code == 'study_buddy':  d.ellipse([3, 6, 14, 17], fill=W); d.ellipse([17, 6, 28, 17], fill=W); d.rounded_rectangle([2, 19, 15, 29], 3, fill=W); d.rounded_rectangle([16, 19, 29, 29], 3, fill=W)
    elif code == 'woop_compass': d.ellipse([3, 3, 29, 29], fill=W); d.polygon([(16, 6), (20, 16), (16, 26), (12, 16)], fill=(200, 60, 60)); d.ellipse([14, 14, 18, 18], fill=DARK)
    elif code == 'quiet_corner': px(d, 6, 4, W, 3, 24); px(d, 6, 16, W, 18, 3); d.polygon([(14, 4), (26, 4), (30, 12), (10, 12)], fill=GOLD); px(d, 17, 12, W, 2, 5)
    elif code == 'fuel_up':      d.ellipse([6, 8, 26, 28], fill=(210, 70, 70)); px(d, 15, 2, (80, 160, 90), 3, 8); d.polygon([(18, 4), (26, 3), (22, 10)], fill=(80, 160, 90))
    elif code == 'parking_lot':  d.rounded_rectangle([4, 4, 28, 28], 4, fill=(60, 120, 220)); d.text((10, 6), 'P', font=font(20), fill=W)
    elif code == 'thought_check': d.rounded_rectangle([3, 4, 29, 21], 5, fill=W); d.polygon([(8, 20), (6, 28), (15, 21)], fill=W); d.text((12, 3), '?', font=font(18), fill=DARK)
    elif code == 'sheer_willpower': d.rounded_rectangle([7, 8, 25, 26], 4, fill=W); [px(d, 8 + i * 4, 4, W, 3, 6) for i in range(4)]; px(d, 4, 14, W, 4, 8)
codes = [('if_then_plan', 'rare'), ('five_minute_start', 'common'), ('chunker', 'uncommon'), ('phone_lockbox', 'uncommon'), ('site_blocker', 'common'),
         ('timer_sprint', 'common'), ('urge_surfer', 'uncommon'), ('kind_reset', 'uncommon'), ('good_enough_draft', 'common'), ('early_deadline', 'uncommon'),
         ('treat_jar', 'common'), ('study_buddy', 'uncommon'), ('woop_compass', 'rare'), ('quiet_corner', 'common'), ('fuel_up', 'common'),
         ('parking_lot', 'common'), ('thought_check', 'rare'), ('sheer_willpower', 'common')]
for code, rarity in codes:
    g = Image.new('RGBA', (32, 32), (0, 0, 0, 0)); d = ImageDraw.Draw(g)
    base = RAR[rarity]; d.rounded_rectangle([0, 0, 31, 31], 4, fill=(base[0] // 3 + 20, base[1] // 3 + 20, base[2] // 3 + 30))
    glyph(code, d)
    g.resize((64, 64), Image.NEAREST).save(path('cards', f'card_{code}.png'))

# ---------------------------------------------------------------- grade gems (48 x 48)
gems = {'unknown': ((90, 85, 120), '?'), 'extremely': ((46, 125, 91), '++'), 'effective': ((120, 200, 140), '+'),
        'neutral': ((235, 215, 110), '='), 'not_effective': ((235, 140, 80), '-'), 'no_effect': ((170, 170, 180), '0')}
for name, (col, sym) in gems.items():
    im = Image.new('RGBA', (48, 48), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    d.polygon([(24, 2), (45, 24), (24, 46), (3, 24)], fill=col, outline=WHITE)
    box = d.textbbox((0, 0), sym, font=font(18)); d.text((24 - (box[2] - box[0]) / 2 - box[0], 24 - (box[3] - box[1]) / 2 - box[1]), sym, font=font(18), fill=DARK if name in ('effective', 'neutral', 'no_effect') else WHITE)
    im.save(path('cards', f'gem_{name}.png'))

# ---------------------------------------------------------------- small icons
def icon(name, drawer, folder='ui'):
    g = Image.new('RGBA', (16, 16), (0, 0, 0, 0)); drawer(ImageDraw.Draw(g)); g.resize((64, 64), Image.NEAREST).save(path(folder, name))
def drawers(d):    # the dresser hotspot
    px(d, 2, 2, (140, 90, 50), 12, 12); [px(d, 3, 3 + i * 4, (170, 120, 70), 10, 3) for i in range(3)]; [px(d, 7, 4 + i * 4, GOLD, 2, 1) for i in range(3)]
def lock(d):
    d.rounded_rectangle([3, 7, 12, 14], 1, fill=GOLD); d.arc([4, 1, 11, 10], 180, 360, fill=GOLD, width=2)
def cooldown(d):
    d.ellipse([2, 2, 13, 13], outline=(150, 155, 200), width=2); px(d, 7, 4, (150, 155, 200), 2, 4); px(d, 7, 7, (150, 155, 200), 4, 2)
def hand(d):
    [px(d, 3 + i * 3, 3, WHITE, 2, 7) for i in range(4)]; px(d, 3, 9, WHITE, 11, 5)
icon('hotspot_cards.png', drawers); icon('icon_lock.png', lock); icon('icon_cooldown.png', cooldown); icon('icon_hand.png', hand)

# memory card back (64 x 64)
m = Image.new('RGBA', (32, 32), (0, 0, 0, 0)); d = ImageDraw.Draw(m)
d.rounded_rectangle([0, 0, 31, 31], 4, fill=(60, 40, 120), outline=GOLD, width=2); d.ellipse([9, 9, 22, 22], outline=GOLD, width=2); d.text((12, 8), '?', font=font(12), fill=GOLD)
m.resize((64, 64), Image.NEAREST).save(path('cards', 'memory_back.png'))

# ---------------------------------------------------------------- the backlog paper pile on the desk (5 stages)
for n in range(1, 6):
    im = Image.new('RGBA', (96, 72), (0, 0, 0, 0)); d = ImageDraw.Draw(im)
    for k in range(n * 2):
        x = 8 + (k * 13) % 40; y = 58 - k * 5
        d.rectangle([x, y, x + 44, y + 9], fill=(238, 232, 212), outline=(150, 140, 120))
        d.line([(x + 4, y + 4), (x + 30, y + 4)], fill=(170, 165, 150), width=1)
    d.polygon([(4 + n * 6, 10), (24 + n * 6, 4), (28 + n * 6, 18), (8 + n * 6, 22)], fill=(255, 245, 190), outline=(180, 160, 90)) if n >= 3 else None
    im.save(path('room', f'pile_{n}.png'))
print('sprint 2 placeholders done')
