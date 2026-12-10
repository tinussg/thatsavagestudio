#!/usr/bin/env bash
# Build web-ready images for That Savage Studio.
# Idempotent: skips outputs that already exist. Requires cwebp + sips + python3.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/assets/img"
WORK="$OUT/work"
mkdir -p "$WORK"

CWEBP=/opt/homebrew/bin/cwebp
Q=82

manifest_entries=()

resize_to_width() { # $1 src, $2 dest, $3 width, $4 fmt(jpeg)
  sips --resampleWidth "$3" "$1" --out "$2" >/dev/null
}

for src in "$ROOT"/thatsavagestudio_*.jpg; do
  base="$(basename "$src" .jpg)"
  [ "$base" = "thatsavagestudio_profile_picture" ] && continue
  id="${base##*_}"

  w=$(sips -g pixelWidth "$src" | awk '/pixelWidth/{print $2}')
  h=$(sips -g pixelHeight "$src" | awk '/pixelHeight/{print $2}')

  w800=$w; [ "$w" -gt 800 ] && w800=800
  w1600=$w; [ "$w" -gt 1600 ] && w1600=1600

  tmp800="/tmp/tss-$$-800.png"
  tmp1600="/tmp/tss-$$-1600.png"
  sips --resampleWidth "$w800" "$src" --out "$tmp800" >/dev/null
  sips --resampleWidth "$w1600" "$src" --out "$tmp1600" >/dev/null

  [ -f "$WORK/$id-800.webp" ] || "$CWEBP" -quiet -q $Q "$tmp800" -o "$WORK/$id-800.webp"
  [ -f "$WORK/$id-1600.webp" ] || "$CWEBP" -quiet -q $Q "$tmp1600" -o "$WORK/$id-1600.webp"
  [ -f "$WORK/$id-1600.jpg" ] || sips -s format jpeg -s formatOptions 82 "$tmp1600" --out "$WORK/$id-1600.jpg" >/dev/null

  # dominant color: shrink to 1x1, read pixel
  tiny="/tmp/tss-$$-tiny.png"
  sips -z 1 1 "$src" --out "$tiny" >/dev/null
  color=$(python3 - "$tiny" <<'PY'
import sys, zlib, struct
# use sips-friendly path: read via PIL if present else parse PNG
try:
    from PIL import Image
    im = Image.open(sys.argv[1]).convert('RGB')
    r,g,b = im.getpixel((0,0))[:3]
    print('#%02x%02x%02x' % (r,g,b))
except Exception:
    # minimal PNG decode for 1x1 RGB/RGBA
    data = open(sys.argv[1],'rb').read()
    pos = 8; idat = b''; ctype = 2; bpp = 3
    while pos < len(data):
        ln, = struct.unpack('>I', data[pos:pos+4]); typ = data[pos+4:pos+8]
        chunk = data[pos+8:pos+8+ln]
        if typ == b'IHDR':
            wd,ht,bd,ctype = struct.unpack('>IIBB', chunk[:10])
            bpp = {0:1,2:3,3:1,4:2,6:4}[ctype]
        elif typ == b'IDAT': idat += chunk
        pos += 12+ln
    raw = zlib.decompress(idat)
    px = raw[1:1+bpp]
    if ctype == 0: r=g=b=px[0]
    else: r,g,b = px[0],px[1],px[2]
    print('#%02x%02x%02x' % (r,g,b))
PY
)

  rm -f "$tmp800" "$tmp1600" "$tiny"
  manifest_entries+=("{\"id\":\"$id\",\"w\":$w,\"h\":$h,\"color\":\"$color\"}")
  echo "done $id (${w}x${h}) $color"
done

# logo
logo="$ROOT/thatsavagestudio_profile_picture.jpg"
[ -f "$OUT/logo-1080.webp" ] || "$CWEBP" -quiet -q $Q "$logo" -o "$OUT/logo-1080.webp"
[ -f "$OUT/logo-1080.jpg" ] || cp "$logo" "$OUT/logo-1080.jpg"
[ -f "$OUT/favicon-32.png" ] || sips -Z 32 "$logo" --out "$OUT/favicon-32.png" >/dev/null
[ -f "$OUT/favicon-180.png" ] || sips -Z 180 "$logo" --out "$OUT/favicon-180.png" >/dev/null

# merge hand-written tags (assets/img/work/tags.json) if present
if [ -f "$WORK/tags.json" ]; then
  printf '%s\n' "${manifest_entries[@]}" > /tmp/tss-$$-entries.jsonl
  python3 - "$WORK/tags.json" /tmp/tss-$$-entries.jsonl "$WORK/manifest.js" <<'PY2'
import json, sys
tags = json.load(open(sys.argv[1]))
entries = [json.loads(l) for l in open(sys.argv[2])]
for e in entries:
    e["tags"] = tags.get(e["id"], [])
open(sys.argv[3], "w").write("window.WORK_IMAGES=" + json.dumps(entries, separators=(",", ":")) + ";\n")
PY2
  rm -f /tmp/tss-$$-entries.jsonl
else
  printf 'window.WORK_IMAGES=[%s];\n' "$(IFS=,; echo "${manifest_entries[*]}")" > "$WORK/manifest.js"
fi
echo "manifest written: ${#manifest_entries[@]} images"
python3 scripts/build-logo.py && cwebp -quiet -q 90 -alpha_q 100 assets/img/logo-mark.png -o assets/img/logo-mark.webp
