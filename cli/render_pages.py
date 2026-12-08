#!/usr/bin/env python
"""
Writes the page pictures of a scanned book, and nothing else.

Reading a page is slow, but writing a page picture is quick. This script
writes the pictures of every page of the scan, so the pictures are all there
and only the reading is left to do.
"""
import os
import sys

import pymupdf
from PIL import Image

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)


def main():
    pdf, slug = sys.argv[1], sys.argv[2]
    dpi = int(sys.argv[3]) if len(sys.argv) > 3 else 140
    quality = int(sys.argv[4]) if len(sys.argv) > 4 else 72

    doc = pymupdf.open(pdf)
    out_dir = os.path.join(ROOT, "assets", "img", "novels", slug)
    os.makedirs(out_dir, exist_ok=True)

    cover = os.path.join(ROOT, "assets", "img", "novels", slug + ".jpg")
    if not os.path.isfile(cover):
        pix = doc[0].get_pixmap(dpi=170)
        Image.frombytes("L", (pix.width, pix.height), pix.samples).convert("RGB").save(cover, "JPEG", quality=85)

    for index in range(doc.page_count):
        jpg = os.path.join(out_dir, "p%03d.jpg" % (index + 1))
        if os.path.isfile(jpg):
            continue
        pix = doc[index].get_pixmap(dpi=dpi, colorspace=pymupdf.csGRAY)
        Image.frombytes("L", (pix.width, pix.height), pix.samples).save(jpg, "JPEG", quality=quality, optimize=True)
        print("wrote", jpg, flush=True)

    print("pages:", len(os.listdir(out_dir)), flush=True)


if __name__ == "__main__":
    main()
