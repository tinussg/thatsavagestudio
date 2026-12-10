from PIL import Image
src = Image.open("thatsavagestudio_profile_picture.jpg").convert("RGB")
L = src.convert("L").point(lambda v: max(0, min(255, int((v - 80) * 255 / 80))))
out = src.copy(); out.putalpha(L)
out = out.crop(L.getbbox())
out.save("assets/img/logo-mark.png", optimize=True)
print(out.size)
