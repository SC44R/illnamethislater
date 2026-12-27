"""
Placeholder pictures for Sprint 4 (pixel style). Run:  python tools/make_placeholders_sprint4.py   (needs: pip install pillow)
Replace any file with final art of the same name.
"""
import os
from PIL import Image, ImageDraw

OUT = os.path.join(os.path.dirname(__file__), '..', 'public', 'assets')
WHITE, DARK, GOLD = (255, 255, 255), (40, 36, 60), (255, 211, 107)


def icon(folder, name, draw, size=64):
    g = Image.new('RGBA', (32, 32), (0, 0, 0, 0))
    draw(ImageDraw.Draw(g))
    d = os.path.join(OUT, folder)
    os.makedirs(d, exist_ok=True)
    g.resize((size, size), Image.NEAREST).save(os.path.join(d, name))


def clock(d):
    d.rectangle([4, 2, 27, 29], fill=(230, 222, 200), outline=DARK)
    d.ellipse([7, 6, 24, 23], fill=WHITE, outline=DARK, width=2)
    d.line([16, 15, 16, 9], fill=DARK, width=2)
    d.line([16, 15, 21, 15], fill=DARK, width=2)
    d.rectangle([11, 25, 20, 27], fill=GOLD)


icon('ui', 'hotspot_tree.png', clock)


def house(d):
    d.polygon([(3, 15), (16, 3), (29, 15)], fill=GOLD, outline=DARK)
    d.rectangle([7, 15, 25, 28], fill=(230, 222, 200), outline=DARK)
    d.rectangle([13, 19, 19, 28], fill=(120, 80, 50))


def outline(d):
    for i in range(2, 30, 6):
        for box in ([i, 2, i + 3, 3], [i, 28, i + 3, 29], [2, i, 3, i + 3], [28, i, 29, i + 3]):
            d.rectangle(box, fill=GOLD)


icon('ui', 'hotspot_den.png', house)
icon('den', 'slot_outline.png', outline)


def layer(name, draw):
    """A full-size transparent room layer, so final art can be drawn straight over the base picture."""
    img = Image.new('RGBA', (1024, 682), (0, 0, 0, 0))
    draw(ImageDraw.Draw(img))
    img.save(os.path.join(OUT, 'room', f'layer_{name}.png'))


def shelf(d):
    d.rectangle([14, 300, 118, 308], fill=(110, 70, 45), outline=DARK)
    for i, c in enumerate([(180, 70, 70), (70, 130, 180), (90, 160, 100), GOLD, (150, 100, 180)]):
        d.rectangle([24 + i * 16, 272 + i % 2 * 6, 36 + i * 16, 299], fill=c, outline=DARK)


def rug(d):
    d.polygon([(330, 625), (640, 615), (700, 672), (300, 680)], fill=(120, 50, 90, 210), outline=GOLD)
    d.polygon([(370, 635), (615, 628), (650, 662), (355, 668)], outline=(230, 190, 120))


def posters(d):
    for x, c in ((536, (200, 90, 90)), (870, (80, 140, 190))):
        d.rectangle([x, 186, x + 34, 230], fill=(235, 228, 210), outline=DARK, width=3)
        d.rectangle([x + 7, 194, x + 27, 214], fill=c)


def plant(d):
    d.polygon([(560, 470), (590, 470), (584, 502), (566, 502)], fill=(170, 90, 60), outline=DARK)
    for x, y in ((552, 440), (570, 424), (588, 444), (566, 450), (580, 458)):
        d.ellipse([x, y, x + 20, y + 24], fill=(70, 140, 80), outline=DARK)


def curtain(d):
    d.polygon([(610, 190), (650, 190), (642, 300), (656, 430), (610, 430)], fill=(140, 90, 170, 220), outline=DARK)
    d.rectangle([606, 184, 900, 192], fill=(110, 70, 45))


for n, f in (('shelf', shelf), ('rug', rug), ('posters', posters), ('plant', plant), ('curtain', curtain)):
    layer(n, f)


def phone(d):
    d.rounded_rectangle([9, 2, 23, 29], 3, fill=(70, 70, 100), outline=DARK)
    d.rectangle([11, 6, 21, 23], fill=(130, 210, 230))
    d.rectangle([14, 26, 18, 27], fill=WHITE)


icon('ui', 'hotspot_phone.png', phone)
icon('ui', 'icon_iou.png', lambda d: (d.ellipse([3, 3, 28, 28], fill=(200, 80, 80), outline=DARK), d.rectangle([14, 8, 17, 19], fill=WHITE), d.rectangle([14, 22, 17, 24], fill=WHITE)))
icon('ui', 'icon_encouraged.png', lambda d: d.polygon([(16, 2), (28, 15), (20, 15), (20, 29), (12, 29), (12, 15), (4, 15)], fill=(120, 210, 140), outline=DARK))
CHEERS = {
    'heart': lambda d: (d.ellipse([3, 5, 17, 19], fill=(230, 80, 110)), d.ellipse([14, 5, 28, 19], fill=(230, 80, 110)), d.polygon([(4, 15), (27, 15), (16, 28)], fill=(230, 80, 110))),
    'thumbs_up': lambda d: (d.rectangle([4, 14, 10, 27], fill=(80, 140, 220)), d.polygon([(11, 15), (17, 4), (21, 5), (19, 13), (28, 14), (25, 27), (11, 26)], fill=(245, 200, 150), outline=DARK)),
    'star': lambda d: d.polygon([(16, 2), (20, 12), (30, 12), (22, 18), (25, 29), (16, 22), (7, 29), (10, 18), (2, 12), (12, 12)], fill=GOLD, outline=DARK),
    'flame': lambda d: (d.polygon([(16, 2), (26, 17), (23, 28), (9, 28), (6, 17), (11, 11), (13, 16)], fill=(240, 130, 50)), d.polygon([(16, 14), (21, 23), (16, 28), (11, 23)], fill=GOLD)),
    'hand': lambda d: ([d.rectangle([7 + i * 5, 4 + (i in (0, 3)) * 3, 10 + i * 5, 18], fill=(245, 200, 150), outline=DARK) for i in range(4)], d.rectangle([7, 16, 25, 28], fill=(245, 200, 150))),
    'flag': lambda d: (d.rectangle([6, 3, 8, 29], fill=(200, 200, 210)), d.polygon([(9, 4), (28, 9), (9, 17)], fill=(110, 190, 120), outline=DARK)),
}
for n, f in CHEERS.items():
    icon('cheers', f'cheer_{n}.png', f)

scene = Image.new('RGBA', (64, 48), (50, 40, 90, 255))
d = ImageDraw.Draw(scene)
d.rounded_rectangle([6, 8, 26, 42], 3, fill=(70, 70, 100), outline=WHITE)
d.ellipse([11, 14, 21, 24], fill=(245, 200, 150))
d.rectangle([10, 25, 22, 34], fill=(110, 190, 120))
d.polygon([(36, 26), (44, 10), (48, 12), (46, 22), (58, 23), (54, 40), (36, 38)], fill=(245, 200, 150), outline=DARK)
scene.resize((256, 192), Image.NEAREST).save(os.path.join(OUT, 'scenes', 'scene_friend_completed.png'))


def medal(colour):
    return lambda d: (d.polygon([(8, 2), (14, 2), (18, 14), (12, 14)], fill=(200, 80, 80)), d.polygon([(18, 2), (24, 2), (20, 14), (14, 14)], fill=(80, 120, 200)),
                      d.ellipse([7, 11, 25, 29], fill=colour, outline=DARK, width=2), d.rectangle([14, 16, 17, 24], fill=WHITE))


for n, c in (('bronze', (190, 120, 70)), ('silver', (185, 195, 205)), ('gold', GOLD)):
    icon('ui', f'medal_{n}.png', medal(c))
icon('ui', 'hotspot_club.png', lambda d: (d.polygon([(16, 3), (20, 12), (29, 13), (22, 19), (24, 28), (16, 23), (8, 28), (10, 19), (3, 13), (12, 12)], fill=GOLD, outline=DARK), d.rectangle([14, 13, 18, 19], fill=DARK)))

room = Image.new('RGBA', (96, 48), (70, 55, 100, 255))
d = ImageDraw.Draw(room)
d.rectangle([0, 34, 95, 47], fill=(130, 90, 60))
for x, c in ((8, (220, 90, 90)), (38, (90, 160, 220)), (68, (110, 190, 120))):
    d.rectangle([x, 6, x + 20, 18], fill=(235, 228, 210), outline=DARK)
    d.ellipse([x + 7, 20, x + 14, 27], fill=(245, 200, 150))
    d.rectangle([x + 5, 27, x + 16, 37], fill=c)
os.makedirs(os.path.join(OUT, 'areas'), exist_ok=True)
room.resize((384, 192), Image.NEAREST).save(os.path.join(OUT, 'areas', 'scene_club.png'))
