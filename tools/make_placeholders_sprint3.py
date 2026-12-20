"""
Placeholder pictures for Sprint 3 (pixel style). Run:  python tools/make_placeholders_sprint3.py   (needs: pip install pillow)
Makes: 8 more distraction creatures, 10 gear icons, 8 den item icons, 3 area icons, 3 room hotspot icons.
Replace any file with final art of the same name. See public/assets/README_ASSETS.md.
"""
import os
from PIL import Image, ImageDraw, ImageFont

OUT = os.path.join(os.path.dirname(__file__), '..', 'public', 'assets')
WHITE, DARK, GOLD = (255, 255, 255), (40, 36, 60), (255, 211, 107)
RAR = {'common': (150, 155, 165), 'uncommon': (63, 178, 127), 'rare': (59, 130, 246)}

def font(size):
    for name in ('DejaVuSans-Bold.ttf', 'arialbd.ttf'):
        try:
            return ImageFont.truetype(name, size)
        except OSError:
            pass
    return ImageFont.load_default()

def path(folder, name):
    d = os.path.join(OUT, folder); os.makedirs(d, exist_ok=True); return os.path.join(d, name)

def px(d, x, y, c, w=1, h=1):
    d.rectangle([x, y, x + w - 1, y + h - 1], fill=c)

def save(g, folder, name, size=64):
    g.resize((size, size), Image.NEAREST).save(path(folder, name))

# ---------------------------------------------------------------- creatures (32 x 32 grid, shown at 128)
def eyes(d, x, y, sleepy=False):
    px(d, x, y, WHITE, 4, 4); px(d, x + 7, y, WHITE, 4, 4); px(d, x + 1, y + 1, DARK, 2, 2); px(d, x + 8, y + 1, DARK, 2, 2)
    if sleepy: px(d, x, y, (90, 80, 120), 4, 2); px(d, x + 7, y, (90, 80, 120), 4, 2)
def creature(name, drawer):
    g = Image.new('RGBA', (32, 32), (0, 0, 0, 0)); drawer(ImageDraw.Draw(g)); save(g, 'distractions', f'creature_{name}.png', 128)
def c_group_chat(d):
    d.rounded_rectangle([3, 5, 21, 17], 3, fill=(90, 170, 230)); d.polygon([(6, 17), (6, 23), (12, 17)], fill=(90, 170, 230)); eyes(d, 6, 8)
    d.rounded_rectangle([13, 15, 29, 26], 3, fill=(150, 210, 140)); d.polygon([(26, 26), (26, 30), (21, 26)], fill=(150, 210, 140)); [px(d, 16 + i * 4, 20, WHITE, 2, 2) for i in range(3)]
def c_doomscroll(d):
    d.rounded_rectangle([9, 2, 23, 29], 3, fill=(80, 80, 110)); px(d, 11, 5, (30, 30, 50), 10, 19); eyes(d, 11, 9)
    d.polygon([(16, 22), (12, 18), (20, 18)], fill=(235, 140, 80)); [px(d, 26, 6 + i * 6, GOLD, 3, 3) for i in range(4)]
def c_perfection_loop(d):
    d.arc([3, 3, 28, 28], 30, 330, fill=(220, 90, 90), width=4); d.polygon([(25, 3), (30, 12), (20, 11)], fill=(220, 90, 90)); eyes(d, 10, 11); px(d, 12, 20, WHITE, 8, 1)
def c_hungry_gremlin(d):
    d.ellipse([4, 6, 27, 29], fill=(110, 190, 90)); d.polygon([(5, 9), (2, 2), (11, 7)], fill=(110, 190, 90)); d.polygon([(26, 9), (29, 2), (20, 7)], fill=(110, 190, 90))
    eyes(d, 10, 12); d.ellipse([10, 21, 22, 28], fill=(60, 30, 40)); px(d, 12, 21, WHITE, 2, 2); px(d, 18, 21, WHITE, 2, 2)
def c_tidy_instead(d):
    px(d, 14, 2, (170, 120, 70), 4, 15); d.polygon([(7, 17), (25, 17), (28, 29), (4, 29)], fill=(230, 200, 90)); eyes(d, 10, 20); [px(d, 4 + i * 6, 29, (170, 140, 60), 2, 2) for i in range(5)]
def c_overwhelm_freeze(d):
    d.polygon([(16, 2), (28, 12), (24, 29), (8, 29), (4, 12)], fill=(150, 210, 240), outline=WHITE); eyes(d, 10, 12); px(d, 12, 22, DARK, 8, 2)
def c_sleepy_slump(d):
    d.ellipse([3, 8, 29, 29], fill=(170, 140, 220)); eyes(d, 9, 14, sleepy=True); px(d, 13, 23, WHITE, 6, 1)
    d.text((22, 0), 'Z', font=font(10), fill=WHITE); d.text((26, 0), 'z', font=font(8), fill=WHITE)
def c_daydream_drift(d):
    d.ellipse([2, 12, 14, 24], fill=WHITE); d.ellipse([9, 6, 24, 22], fill=WHITE); d.ellipse([18, 12, 30, 24], fill=WHITE); px(d, 4, 20, WHITE, 24, 6); eyes(d, 9, 14, sleepy=True)
for n, f in {'group_chat': c_group_chat, 'doomscroll': c_doomscroll, 'perfection_loop': c_perfection_loop, 'hungry_gremlin': c_hungry_gremlin,
             'tidy_instead': c_tidy_instead, 'overwhelm_freeze': c_overwhelm_freeze, 'sleepy_slump': c_sleepy_slump, 'daydream_drift': c_daydream_drift}.items():
    creature(n, f)

# ---------------------------------------------------------------- gear icons (32 x 32 grid, shown at 64)
def glyph(code, d):
    W = WHITE
    if code == 'sticky_note_pad': px(d, 6, 6, (250, 230, 110), 20, 20); px(d, 9, 11, (180, 160, 60), 14, 1); px(d, 9, 15, (180, 160, 60), 14, 1); px(d, 9, 19, (180, 160, 60), 9, 1)
    elif code == 'reading_lamp': d.polygon([(10, 4), (24, 4), (28, 14), (6, 14)], fill=GOLD); px(d, 15, 14, W, 2, 10); px(d, 9, 25, W, 14, 3)
    elif code == 'highlighter': d.polygon([(8, 22), (22, 6), (26, 10), (12, 26)], fill=(250, 230, 70)); px(d, 5, 24, (250, 230, 70), 8, 3)
    elif code == 'eraser': d.rounded_rectangle([5, 10, 27, 24], 3, fill=(240, 150, 170)); px(d, 5, 10, W, 9, 14)
    elif code in ('quiet_headphones', 'tempo_headphones'): d.arc([6, 4, 26, 24], 180, 360, fill=W, width=3); d.rounded_rectangle([4, 14, 10, 26], 2, fill=(110, 140, 230) if code == 'quiet_headphones' else (235, 140, 70)); d.rounded_rectangle([22, 14, 28, 26], 2, fill=(110, 140, 230) if code == 'quiet_headphones' else (235, 140, 70))
    elif code == 'canvas_satchel': d.rounded_rectangle([6, 10, 26, 28], 3, fill=(190, 160, 110)); d.arc([10, 3, 22, 16], 180, 360, fill=W, width=2); px(d, 14, 17, GOLD, 4, 4)
    elif code == 'planner': px(d, 6, 4, (200, 70, 70), 20, 24); px(d, 6, 4, (150, 40, 40), 3, 24); [px(d, 12, 9 + i * 5, W, 10, 1) for i in range(4)]
    elif code == 'silent_watch': d.ellipse([7, 7, 25, 25], fill=W); px(d, 15, 10, DARK, 2, 7); px(d, 15, 16, DARK, 6, 2); px(d, 12, 2, (150, 150, 160), 8, 4); px(d, 12, 26, (150, 150, 160), 8, 4)
    elif code == 'stopwatch': d.ellipse([6, 8, 26, 28], fill=W); px(d, 14, 3, W, 4, 4); px(d, 15, 12, DARK, 2, 8); px(d, 15, 19, DARK, 7, 2)
gear = [('sticky_note_pad', 'common'), ('reading_lamp', 'uncommon'), ('highlighter', 'uncommon'), ('eraser', 'rare'), ('quiet_headphones', 'uncommon'),
        ('tempo_headphones', 'uncommon'), ('canvas_satchel', 'uncommon'), ('planner', 'rare'), ('silent_watch', 'rare'), ('stopwatch', 'uncommon')]
for code, rar in gear:
    g = Image.new('RGBA', (32, 32), (0, 0, 0, 0)); d = ImageDraw.Draw(g); c = RAR[rar]
    d.rounded_rectangle([0, 0, 31, 31], 4, fill=(c[0] // 3 + 20, c[1] // 3 + 20, c[2] // 3 + 30), outline=c, width=2); glyph(code, d)
    save(g, 'gear', f'gear_{code}.png')

# ---------------------------------------------------------------- den item icons
def dglyph(code, d):
    W = WHITE
    if code == 'tidy_desk': px(d, 4, 10, (190, 140, 90), 24, 5); px(d, 6, 15, (150, 105, 65), 3, 12); px(d, 23, 15, (150, 105, 65), 3, 12)
    elif code == 'comfy_chair': px(d, 8, 5, (130, 100, 190), 16, 14); px(d, 6, 18, (130, 100, 190), 20, 6); px(d, 8, 24, (90, 70, 140), 3, 5); px(d, 21, 24, (90, 70, 140), 3, 5)
    elif code == 'lamp': d.polygon([(10, 4), (22, 4), (26, 14), (6, 14)], fill=GOLD); px(d, 15, 14, W, 2, 10); px(d, 10, 25, W, 12, 3)
    elif code == 'plant': d.ellipse([8, 4, 24, 18], fill=(80, 170, 100)); px(d, 10, 17, (190, 110, 70), 12, 10)
    elif code == 'bookshelf': px(d, 5, 3, (150, 105, 65), 22, 26); [px(d, 7, 6 + i * 8, (200, 70, 70) if i % 2 else (70, 130, 210), 18, 6) for i in range(3)]
    elif code == 'motivation_poster': px(d, 6, 4, (240, 235, 215), 20, 24); d.polygon([(16, 8), (19, 15), (26, 15), (20, 19), (22, 26), (16, 22), (10, 26), (12, 19), (6, 15), (13, 15)], fill=(220, 90, 90))
    elif code == 'whiteboard': px(d, 3, 6, (180, 180, 190), 26, 18); px(d, 5, 8, W, 22, 14); px(d, 8, 11, (70, 130, 210), 12, 1); px(d, 8, 15, (200, 70, 70), 16, 1)
    elif code == 'rug': d.ellipse([3, 10, 29, 24], fill=(200, 80, 80)); d.ellipse([8, 13, 24, 21], outline=GOLD, width=1)
den = [('tidy_desk', 'uncommon'), ('comfy_chair', 'uncommon'), ('lamp', 'common'), ('plant', 'common'), ('bookshelf', 'rare'), ('motivation_poster', 'common'), ('whiteboard', 'rare'), ('rug', 'common')]
for code, rar in den:
    g = Image.new('RGBA', (32, 32), (0, 0, 0, 0)); d = ImageDraw.Draw(g); c = RAR[rar]
    d.rounded_rectangle([0, 0, 31, 31], 4, fill=(c[0] // 3 + 20, c[1] // 3 + 20, c[2] // 3 + 30), outline=c, width=2); dglyph(code, d)
    save(g, 'den', f'den_{code}.png')

# ---------------------------------------------------------------- hotspot and area icons (16 x 16 grid, shown at 64)
def icon(name, drawer, folder='ui'):
    g = Image.new('RGBA', (16, 16), (0, 0, 0, 0)); drawer(ImageDraw.Draw(g)); save(g, folder, name)
def h_bestiary(d): d.rounded_rectangle([2, 1, 13, 14], 1, fill=(110, 70, 160)); px(d, 5, 5, WHITE, 2, 2); px(d, 9, 5, WHITE, 2, 2); px(d, 5, 10, WHITE, 6, 1)
def h_explore(d): d.ellipse([1, 1, 14, 14], fill=(235, 220, 170)); d.polygon([(8, 3), (10, 8), (8, 13), (6, 8)], fill=(200, 60, 60))
def h_shop(d): px(d, 2, 6, (190, 140, 90), 12, 8); d.arc([4, 1, 11, 9], 180, 360, fill=(190, 140, 90), width=1); d.ellipse([6, 8, 10, 12], fill=GOLD)
def a_library(d): px(d, 2, 3, (70, 130, 210), 5, 11); px(d, 7, 3, (200, 70, 70), 4, 11); px(d, 11, 5, (80, 170, 100), 3, 9)
def a_cafe(d): px(d, 3, 6, WHITE, 8, 7); px(d, 11, 7, WHITE, 3, 3); px(d, 4, 3, (200, 200, 220), 1, 2); px(d, 7, 2, (200, 200, 220), 1, 3)
def a_park(d): px(d, 7, 9, (150, 105, 65), 2, 6); d.ellipse([3, 1, 12, 10], fill=(80, 170, 100))
icon('hotspot_bestiary.png', h_bestiary); icon('hotspot_explore.png', h_explore); icon('hotspot_shop.png', h_shop)
icon('area_library.png', a_library, 'areas'); icon('area_cafe.png', a_cafe, 'areas'); icon('area_park.png', a_park, 'areas')
print('sprint 3 placeholders done')
