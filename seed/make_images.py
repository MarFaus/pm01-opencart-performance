"""Рисует картинки товаров 800×800 (силуэт по категории на цветном фоне). Запуск: python seed/make_images.py"""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont
from catalog import CATEGORIES, PRODUCTS

out = Path(__file__).parent / "images"
out.mkdir(exist_ok=True)

def shape(d, kind, c):
    if kind == "tshirt":
        d.polygon([(250, 200), (330, 170), (470, 170), (550, 200), (650, 300), (580, 360), (540, 330), (540, 640), (260, 640), (260, 330), (220, 360), (150, 300)], fill=c)
    elif kind == "suit":
        d.polygon([(270, 160), (530, 160), (600, 260), (560, 300), (540, 280), (540, 420), (260, 420), (260, 280), (240, 300), (200, 260)], fill=c)
        d.polygon([(280, 430), (520, 430), (500, 690), (420, 690), (400, 500), (380, 690), (300, 690)], fill=c)
    elif kind == "shoe":
        d.polygon([(150, 520), (170, 380), (300, 360), (380, 420), (560, 450), (660, 500), (660, 560), (150, 560)], fill=c)
        d.rectangle([140, 560, 670, 600], fill=(245, 245, 245))
    else:
        d.rounded_rectangle([260, 240, 540, 650], radius=50, fill=c)
        d.arc([320, 150, 480, 320], 180, 360, fill=c, width=26)

font = ImageFont.truetype("arial.ttf", 34)
for i, (cat, name, model, price, color, _) in enumerate(PRODUCTS, start=1):
    img = Image.new("RGB", (800, 800), (244, 246, 248))
    d = ImageDraw.Draw(img)
    d.ellipse([110, 110, 690, 690], fill=(228, 233, 238))
    shape(d, CATEGORIES[cat][1], color)
    d.text((400, 740), model, font=font, fill=(90, 100, 110), anchor="mm")
    img.save(out / f"p{i:02d}.jpg", quality=90)
print("картинок:", len(PRODUCTS))
