"""Original explicitly illustrative raster test asset, not a picture of a real property."""
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont

out = Path(__file__).resolve().parents[1] / "yt-booking/assets/demo-accommodation.png"
im = Image.new("RGB", (640, 400), "#e5e8e5")
d = ImageDraw.Draw(im)
d.rectangle((0, 285, 640, 400), fill="#c3d1c3")
d.rounded_rectangle((174, 140, 466, 309), radius=7, fill="#f5f4ed", outline="#526459", width=4)
d.polygon([(145, 151), (320, 66), (495, 151)], fill="#677d6d", outline="#526459", width=4)
d.rectangle((291, 215, 349, 308), fill="#a4b3a1", outline="#526459", width=4)
for x in (203, 380):
    d.rectangle((x, 179, x + 58, 227), fill="#d1e0e4", outline="#526459", width=4)
    d.line((x + 29,179,x+29,227),fill="#526459",width=3)
    d.line((x,203,x+58,203),fill="#526459",width=3)
d.ellipse((62, 205, 140, 283), fill="#9cac9c")
d.rectangle((97, 251, 105, 307), fill="#526459")
d.ellipse((501, 217, 562, 285), fill="#9cac9c")
d.rectangle((528, 253, 535, 307), fill="#526459")
# A prominent label baked into the thumbnail prevents it being misread as a real listing.
font = ImageFont.load_default(size=28)
d.rounded_rectangle((234,327,406,376), radius=9, fill="#34463b")
d.text((320,351), "DEMO IMAGE", font=font, fill="white", anchor="mm")
im.save(out, optimize=True)
print(out)
