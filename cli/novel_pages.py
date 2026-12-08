#!/usr/bin/env python
"""
Turns a scanned JAMB novel into what the reader shows: the pages themselves.

A JAMB novel is handed to candidates as a printed book, and the copy that
circulates as a PDF is a scan of that book. So the truest thing this website
can put on a screen is the scanned page itself - the same picture, the same
type, the same page - and there is no OCR in the reading experience, so no OCR
error can ever reach a student.

OCR is still used, but only for two short things that are easy to check:
  · the printed page number in the running head, which gives the real page
    range of every chapter;
  · the line that says a chapter begins here.

Both of those live in the top band of the page, so only that band is read.
That makes the scan of a whole book a matter of seconds rather than hours, and
it means the pictures themselves are never touched by any guessing.

Every page is written out as a small grey JPEG so a phone can fetch one page
without spending the whole book in data.

Usage:
    python cli/novel_pages.py <book.pdf> <slug>
"""

import argparse
import io
import json
import os
import re

import pymupdf
from PIL import Image
from rapidocr_onnxruntime import RapidOCR

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)

OCR = None


def ocr_engine(limit=480):
    global OCR
    if OCR is None:
        OCR = RapidOCR(det_limit_side_len=limit)
    return OCR


# The running head ends with the printed page number, usually after a bar.
FOLIO = re.compile(r"[|\u00b7\u2022]\s*(\d{1,3})\s*$")
# On the other side of the spread the number is printed first.
LEAD_FOLIO = re.compile(r"^\s*(\d{1,3})\s*[|\u00b7\u2022]")
BARE_FOLIO = re.compile(r"^(?:page\s+)?(\d{1,3})\s*$", re.I)

# "Chapter One", "Chapter 12", "CHAPTER SEVEN" and so on.
CHAPTER = re.compile(
    r"^\s*chapter\s+(one|two|three|four|five|six|seven|eight|nine|ten|eleven|twelve|"
    r"thirteen|fourteen|fifteen|sixteen|seventeen|eighteen|nineteen|twenty|"
    r"twenty[- ]one|twenty[- ]two|twenty[- ]three|twenty[- ]four|twenty[- ]five|"
    r"twenty[- ]six|twenty[- ]seven|twenty[- ]eight|twenty[- ]nine|thirty|"
    r"thirty[- ]one|thirty[- ]two|thirty[- ]three|thirty[- ]four|thirty[- ]five|"
    r"thirty[- ]six|thirty[- ]seven|thirty[- ]eight|thirty[- ]nine|forty|"
    r"\d{1,2})\b\s*(.*)$",
    re.I,
)

WORDS = {
    "one": 1, "two": 2, "three": 3, "four": 4, "five": 5, "six": 6, "seven": 7,
    "eight": 8, "nine": 9, "ten": 10, "eleven": 11, "twelve": 12, "thirteen": 13,
    "fourteen": 14, "fifteen": 15, "sixteen": 16, "seventeen": 17,
    "eighteen": 18, "nineteen": 19, "twenty": 20, "thirty": 30, "forty": 40,
}


def chapter_number(word):
    word = word.lower().strip()
    if word.isdigit():
        return int(word)
    if " " in word:
        word = word.replace(" ", "-")
    if "-" in word:
        head, tail = word.split("-", 1)
        base = WORDS.get(head)
        if base is None:
            return None
        return base + WORDS.get(tail, 0)
    return WORDS.get(word)


def chapter_heading(text):
    """
    The chapter a heading line is talking about, if it is a heading.

    A heading reads "Chapter One", but a scan often has the words run
    together - "CHAPTERONE:REALITYCHECK" - because the letters are close on
    the page. So the space after "chapter" is put back before the heading is
    read, and the two are then read the same way.
    """
    text = re.sub(r"^(\s*chapter)\s*", r"\1 ", text, flags=re.I)
    m = CHAPTER.match(text)
    if not m:
        return None
    number = chapter_number(m.group(1))
    if not number:
        return None
    title = (m.group(2) or "").strip(" .:-")
    return {"number": number, "title": title, "heading": text.strip()}


def bare_chapter(text):
    """
    The chapter number of a heading that is only the number.

    Some books print the heading as a single word on a line of its own - "One"
    - with the name of the chapter underneath it. The word is read here, and
    the name of the chapter is the line that follows it.
    """
    word = text.strip().strip(".·:;,")
    if not word or " " in word.strip():
        return None
    number = chapter_number(word)
    if not number or number > 40:
        return None
    return number


def head_numbers(lines):
    """
    The numbers written in the running head of the page.

    The running head carries the name of the book and the number of the page.
    A scan glues them together - "TheLekkiHeadmaster21" - so every number
    found in the head is offered, and the one that fits the page order is
    chosen later.
    """
    found = []
    for line in lines[:2]:
        # Only a short line can be the running head; a long line is the first
        # line of the story, and its numbers are not the number of the page.
        if len(line["text"]) > 60:
            continue
        for group in re.findall(r"\d{1,3}", line["text"]):
            value = int(group)
            if 0 < value < 1000:
                found.append(value)
    return found


def band_lines(image):
    """The lines of text found in a picture of the top band of a page."""
    result, _ = ocr_engine()(image)
    if not result:
        return []
    rows = []
    for box, text, score in result:
        if not text.strip():
            continue
        xs = [p[0] for p in box]
        ys = [p[1] for p in box]
        rows.append({
            "text": text.strip(), "x0": min(xs), "x1": max(xs),
            "y0": min(ys), "y1": max(ys), "score": score,
        })
    rows.sort(key=lambda r: (r["y0"], r["x0"]))
    lines = []
    for row in rows:
        if lines:
            last = lines[-1]
            overlap = min(last["y1"], row["y1"]) - max(last["y0"], row["y0"])
            height = max(1, min(last["y1"] - last["y0"], row["y1"] - row["y0"]))
            if overlap > height * 0.5:
                last["text"] = (last["text"] + " " + row["text"]).strip()
                last["x1"] = max(last["x1"], row["x1"])
                last["y0"] = min(last["y0"], row["y0"])
                last["y1"] = max(last["y1"], row["y1"])
                continue
        lines.append(dict(row))
    return lines


def folio_of(lines):
    """The printed page number of the page, from its running head or foot."""
    for line in lines[:4]:
        m = FOLIO.search(line["text"])
        if m:
            return int(m.group(1))
        m = LEAD_FOLIO.match(line["text"])
        if m:
            return int(m.group(1))
        m = BARE_FOLIO.match(line["text"].strip())
        if m:
            return int(m.group(1))
    for line in lines[-4:]:
        m = FOLIO.search(line["text"])
        if m:
            return int(m.group(1))
        m = LEAD_FOLIO.match(line["text"])
        if m:
            return int(m.group(1))
        m = BARE_FOLIO.match(line["text"].strip())
        if m:
            return int(m.group(1))
    return None


def headings_of(lines, band_height):
    """
    The chapters that begin on this page.

    Only the first few lines of the band are looked at, because a chapter
    heading is printed at the top of the page it opens. A line further down is
    ordinary text, and a sentence that happens to begin with the word
    "chapter" is not a heading - so it is not treated as one.
    """
    found = []
    for index, line in enumerate(lines[:5]):
        text = line["text"].strip()
        if "|" in text and "chapter" not in text.lower():
            # The running head itself, which carries the number of the page.
            continue

        head = chapter_heading(text)
        if head:
            head["rank"] = index
            found.append(head)
            continue

        # A heading that is only the number of the chapter, with the name of
        # the chapter on the line below it.
        number = bare_chapter(text)
        if not number or index > 2:
            continue
        title = ""
        if index + 1 < len(lines):
            below = lines[index + 1]["text"].strip()
            if 0 < len(below) <= 70 and len(below.split()) <= 10:
                title = below
        found.append({
            "number": number,
            "title": title,
            "heading": text,
            "rank": index,
        })
    return found


def gray_image(pix):
    """A picture of a grey page, straight from the renderer's own samples."""
    return Image.frombytes("L", (pix.width, pix.height), pix.samples)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("pdf")
    ap.add_argument("slug")
    ap.add_argument("--dpi", type=int, default=140, help="the size of the page pictures")
    ap.add_argument("--quality", type=int, default=72)
    ap.add_argument("--ocr-dpi", type=int, default=95, help="the size the top band is read at")
    ap.add_argument("--band", type=float, default=0.16, help="how much of the page is read")
    ap.add_argument("--refill-band", type=float, default=0.09, help="the band read again for a page whose number was not found")
    ap.add_argument("--start", type=int, default=1)
    ap.add_argument("--end", type=int, default=0)
    ap.add_argument("--force", action="store_true", help="read every page again")
    ap.add_argument("--fresh", action="store_true", help="write every page picture again")
    args = ap.parse_args()

    doc = pymupdf.open(args.pdf)
    out_dir = os.path.join(ROOT, "assets", "img", "novels", args.slug)
    os.makedirs(out_dir, exist_ok=True)

    # A scan of a book is either one printed page on each sheet of the scan,
    # or two printed pages side by side - a spread. A spread is cut in two, so
    # that every page a student reads is a page on its own, exactly as it is
    # in the book.
    units = []
    for index in range(doc.page_count):
        rect = doc[index].rect
        if rect.width > rect.height * 1.15:
            half = rect.width / 2
            units.append((index, pymupdf.Rect(rect.x0, rect.y0, rect.x0 + half, rect.y1)))
            units.append((index, pymupdf.Rect(rect.x0 + half, rect.y0, rect.x1, rect.y1)))
        else:
            units.append((index, None))
    last = args.end or len(units)

    # The cover is the first page of the scan, kept as its own picture.
    cover = os.path.join(ROOT, "assets", "img", "novels", args.slug + ".jpg")
    if not os.path.isfile(cover):
        page = doc[units[0][0]]
        pix = page.get_pixmap(dpi=170, clip=units[0][1])
        gray_image(pix).convert("RGB").save(cover, "JPEG", quality=85)
        print("cover ->", cover, flush=True)

    # The reading of every page is kept, so a book is never read twice.
    cache_path = os.path.join(ROOT, "content", "chapters", args.slug + ".ocr.json")
    cache = {}
    if os.path.isfile(cache_path) and not args.force:
        try:
            with open(cache_path, "r", encoding="utf-8") as handle:
                cache = json.load(handle)
        except (OSError, ValueError):
            cache = {}

    pages = []
    for index in range(args.start - 1, min(last, len(units))):
        pdf_index, half = units[index]
        page = doc[pdf_index]
        number = index + 1

        jpg = os.path.join(out_dir, "p%03d.jpg" % number)
        if args.fresh or not os.path.isfile(jpg):
            pix = page.get_pixmap(dpi=args.dpi, colorspace=pymupdf.csGRAY, clip=half)
            gray_image(pix).save(jpg, "JPEG", quality=args.quality, optimize=True)

        found = cache.get(str(number))
        # A page is read again when its number was not found, or when it was
        # read by an older run whose rules have since been tightened.
        if found and found.get("checked") and (found.get("folio") is not None or found.get("done")):
            folio = found.get("folio")
            heads = found.get("headings", [])
            nums = found.get("nums", [])
        else:
            # Only the top band of the page is read: that is where the running
            # head and a chapter heading are printed.
            #
            # A page whose number was not found is read once more, a little
            # higher up, because the number is sometimes printed alone at the
            # top of the page rather than in the running head.
            band = args.band if found is None else args.refill_band
            rect = page.rect
            if half is not None:
                clip = pymupdf.Rect(half.x0, rect.y0, half.x1, rect.y0 + rect.height * band)
            else:
                clip = pymupdf.Rect(rect.x0, rect.y0, rect.x1, rect.y0 + rect.height * band)
            pix = page.get_pixmap(dpi=args.ocr_dpi, colorspace=pymupdf.csGRAY, clip=clip)
            image = gray_image(pix)
            lines = band_lines(image)
            folio = folio_of(lines)
            heads = headings_of(lines, image.height)
            nums = head_numbers(lines)
            if found:
                heads = found.get("headings", []) or heads
                nums = found.get("nums", []) or nums
                if folio is None:
                    folio = found.get("folio")
            cache[str(number)] = {
                "folio": folio, "headings": heads, "nums": nums,
                "done": True, "checked": True,
            }

            # The reading is kept as it is made, so a book that is interrupted
            # is never read twice.
            if number % 5 == 0:
                with open(cache_path, "w", encoding="utf-8") as handle:
                    json.dump(cache, handle, ensure_ascii=False, indent=1)

        pages.append({
            "index": number,
            "file": "assets/img/novels/%s/p%03d.jpg" % (args.slug, number),
            "folio": folio,
            "headings": heads,
            "nums": nums,
        })

        if number % 10 == 0:
            print("page", number, "folio", folio, flush=True)

    # The printed page numbers are put in order.
    #
    # A book numbers its pages one after another, so the number printed on a
    # page is that page's own place in the book plus a fixed number. A scan
    # often glues the number to the name of the book, so the numbers that were
    # read are counted up, and the one that fits the order of the book - the
    # one that most of the pages agree on - is the true one. The page numbers
    # of the whole book then follow from it, and a page whose number was
    # never read at all still knows where it is.
    offsets = {}
    for page in pages:
        for value in page.get("nums", []):
            offsets[value - page["index"]] = offsets.get(value - page["index"], 0) + 1
    best = None
    for offset, count in sorted(offsets.items(), key=lambda item: -item[1]):
        if count >= 3:
            best = offset
            break
    if best is not None:
        for page in pages:
            number = page["index"] + best
            if number > 0:
                page["folio"] = number
        print("page numbers follow the book by", best, flush=True)

    for page in pages:
        page.pop("nums", None)

    with open(cache_path, "w", encoding="utf-8") as handle:
        json.dump(cache, handle, ensure_ascii=False, indent=1)

    out_path = os.path.join(ROOT, "content", "chapters", args.slug + ".pages.json")
    with open(out_path, "w", encoding="utf-8") as handle:
        json.dump({"slug": args.slug, "pages": pages}, handle, ensure_ascii=False, indent=1)
    print("wrote", out_path, "pages:", len(pages), flush=True)

    heads = [(p["index"], h) for p in pages for h in p["headings"]]
    print("chapter headings found:", len(heads), flush=True)
    for index, head in heads:
        print("  page", index, "->", head["number"], head["title"][:60], flush=True)


if __name__ == "__main__":
    main()
