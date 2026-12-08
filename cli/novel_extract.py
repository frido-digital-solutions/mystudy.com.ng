#!/usr/bin/env python
"""
Pulls a JAMB novel out of its PDF: the cover, the text of every chapter, and
the printed page numbers.

The PDF that JAMB and the publishers give candidates is a scan of the printed
book, so the words have to be read off the page. Every page is rendered as a
picture and read by an OCR engine, and the lines it finds are put back
together into paragraphs and chapters:

  · the running head at the top of the page carries the printed page number
    ("JOURNEY OF RECLAMATION AND RISE | 10"), so the real page of every
    chapter is known - the page ranges on the shelf are the printed ones;
  · a chapter begins where the page says it begins, in words;
  · a paragraph begins where the page indents it.

The cover is the first page of the scan, cropped to the picture of the book.

Usage:
    python cli/novel_extract.py <book.pdf> <slug> [--pages 1-66] [--out content/chapters]
"""

import argparse
import json
import os
import re
import sys

import pymupdf
from rapidocr_onnxruntime import RapidOCR

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.dirname(HERE)

OCR = None


def ocr_engine():
    global OCR
    if OCR is None:
        OCR = RapidOCR()
    return OCR


# The running head: the book title on the left, the printed page number on the
# right, separated by a bar or a run of spaces.
PAGE_NUM_PATTERNS = [
    re.compile(r"[|\u00b7\u2022]\s*(\d{1,3})\s*$"),
    re.compile(r"^(?:page\s+)?(\d{1,3})\s*$", re.I),
]

CHAPTER_PATTERNS = [
    re.compile(r"^\s*chapter\s+(one|two|three|four|five|six|seven|eight|nine|ten|"
               r"eleven|twelve|thirteen|fourteen|fifteen|sixteen|seventeen|eighteen|"
               r"nineteen|twenty|twenty[- ]one|twenty[- ]two|twenty[- ]three|"
               r"twenty[- ]four|twenty[- ]five|twenty[- ]six|twenty[- ]seven|"
               r"twenty[- ]eight|twenty[- ]nine|thirty|thirty[- ]one|thirty[- ]two|"
               r"thirty[- ]three|thirty[- ]four|thirty[- ]five|thirty[- ]six|"
               r"thirty[- ]seven|thirty[- ]eight|thirty[- ]nine|forty|"
               r"\d{1,2})\b\s*(.*)$", re.I),
]


def page_lines(png_path):
    """The lines of a page, each with its box, read by the OCR engine."""
    result, _ = ocr_engine()(png_path)
    if not result:
        return []
    rows = []
    for box, text, score in result:
        if not text.strip():
            continue
        xs = [p[0] for p in box]
        ys = [p[1] for p in box]
        rows.append({
            "text": text.strip(),
            "x0": min(xs), "x1": max(xs),
            "y0": min(ys), "y1": max(ys),
            "score": score,
        })
    rows.sort(key=lambda r: (r["y0"], r["x0"]))

    # The engine reads a line in pieces; pieces that sit on the same line are
    # put back together, left to right.
    lines = []
    for row in rows:
        if lines:
            last = lines[-1]
            overlap = min(last["y1"], row["y1"]) - max(last["y0"], row["y0"])
            height = max(1, min(last["y1"] - last["y0"], row["y1"] - row["y0"]))
            if overlap > height * 0.5:
                last["text"] = (last["text"] + " " + row["text"]).strip()
                last["x0"] = min(last["x0"], row["x0"])
                last["x1"] = max(last["x1"], row["x1"])
                last["y0"] = min(last["y0"], row["y0"])
                last["y1"] = max(last["y1"], row["y1"])
                continue
        lines.append(dict(row))
    return lines


def printed_page_number(lines, page_height):
    """The printed page number of a page, read from its running head or foot."""
    for line in lines[:3]:
        for pattern in PAGE_NUM_PATTERNS:
            m = pattern.search(line["text"])
            if m:
                value = int(m.group(1))
                if 1 <= value <= 2000:
                    return value, line["text"]
    for line in lines[-3:]:
        for pattern in PAGE_NUM_PATTERNS:
            m = pattern.search(line["text"])
            if m:
                value = int(m.group(1))
                if 1 <= value <= 2000:
                    return value, line["text"]
    return None, None


def is_chapter_heading(text):
    """Does this line say that a chapter begins here?"""
    stripped = text.strip()
    for pattern in CHAPTER_PATTERNS:
        m = pattern.match(stripped)
        if m:
            title = (m.group(2) or "").strip(" .:-")
            # A running head that happens to contain the word "chapter" is not
            # a heading: a heading stands alone on its line.
            if len(stripped) < 90 and not stripped.endswith("|") and "|" not in stripped:
                return m.group(1), title
    return None, None


def body_lines(lines, page_height):
    """The lines of a page that are text, not a running head or a folio."""
    out = []
    for line in lines:
        y = line["y0"]
        text = line["text"]
        # The running head sits in the top tenth of the page; a folio alone in
        # the bottom tenth.
        if y < page_height * 0.075:
            continue
        if y > page_height * 0.945 and len(text) < 12:
            continue
        if "|" in text and text.count("|") == 1 and len(text) < 110 and y < page_height * 0.12:
            continue
        out.append(line)
    return out


def build_paragraphs(lines):
    """The paragraphs of a page, from the indent of the first line."""
    if not lines:
        return []
    left = min(l["x0"] for l in lines)
    indents = sorted(l["x0"] for l in lines)
    median = indents[len(indents) // 2]
    # The indent of a first line is bigger than the margin by a clear step.
    threshold = median + max(14, (max(indents) - median) * 0.45)

    paragraphs = []
    current = []
    for i, line in enumerate(lines):
        text = line["text"].strip()
        if not text:
            continue
        starts_paragraph = (not current) or line["x0"] >= threshold
        if starts_paragraph and current:
            paragraphs.append(" ".join(current))
            current = []
        current.append(text)
    if current:
        paragraphs.append(" ".join(current))
    return [re.sub(r"\s+", " ", p).strip() for p in paragraphs if p.strip()]


def tidy(text):
    """The small repairs an OCR engine needs on a page of a book."""
    text = re.sub(r"\s+", " ", text).strip()
    # A space that belongs after a mark of punctuation.
    text = re.sub(r"([,.;:!?])([A-Za-z])", r"\1 \2", text)
    text = re.sub(r"([,.;:!?])\s+([,.;:!?])", r"\1", text)
    text = re.sub(r"\s+([,.;:!?])", r"\1", text)
    # An apostrophe that opened a word and never closed.
    text = re.sub(r"(\w)'(\w)", r"\1'\2", text)
    text = re.sub(r"(\w)'\s+(\w)", r"\1' \2", text)
    # A hyphen that broke a word across the end of a line.
    text = re.sub(r"(\w)-\s+(\w)", r"\1\2", text)
    return text


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("pdf")
    ap.add_argument("slug")
    ap.add_argument("--out", default=os.path.join(ROOT, "content", "chapters"))
    ap.add_argument("--cover-dir", default=os.path.join(ROOT, "assets", "img", "novels"))
    ap.add_argument("--pages", default="")
    ap.add_argument("--cover-only", action="store_true")
    args = ap.parse_args()

    doc = pymupdf.open(args.pdf)
    first, last = 1, doc.page_count
    if args.pages:
        a, b = args.pages.split("-")
        first, last = int(a), int(b)

    os.makedirs(args.cover_dir, exist_ok=True)
    cover_path = os.path.join(args.cover_dir, args.slug + ".png")
    if not os.path.isfile(cover_path):
        pix = doc[0].get_pixmap(dpi=150)
        pix.save(cover_path)
        print("cover ->", cover_path)

    if args.cover_only:
        return

    chapters = []
    current = None
    seen_headings = set()

    for index in range(first - 1, min(last, doc.page_count)):
        page = doc[index]
        height = page.rect.height
        png = os.path.join(os.path.dirname(args.pdf), "_page.png")
        pix = page.get_pixmap(dpi=200)
        pix.save(png)

        lines = page_lines(png)
        folio, head_text = printed_page_number(lines, height)
        body = body_lines(lines, height)

        # A chapter begins here.
        for i, line in enumerate(body):
            number, title = is_chapter_heading(line["text"])
            if not number:
                continue
            key = (index, line["text"][:40])
            if key in seen_headings:
                continue
            seen_headings.add(key)
            # The heading is not part of the running text.
            body = body[:i] + body[i + 1:]
            current = {
                "heading": line["text"].strip(),
                "title": tidy(title),
                "start_page": folio,
                "paragraphs": [],
                "end_page": folio,
            }
            chapters.append(current)
            break

        if current is None:
            # Before the first chapter there is only the front matter - the
            # title page, the contents, the preface. It belongs to no chapter.
            continue

        for paragraph in build_paragraphs(body):
            current["paragraphs"].append(tidy(paragraph))
            current["end_page"] = folio if folio else current["end_page"]

        if index % 5 == 0:
            print("page", index + 1, "chapters so far", len(chapters), flush=True)

    try:
        os.remove(os.path.join(os.path.dirname(args.pdf), "_page.png"))
    except OSError:
        pass

    out = {
        "slug": args.slug,
        "chapters": [
            {
                "heading": c["heading"],
                "title": c["title"],
                "page_start": c["start_page"],
                "page_end": c["end_page"],
                "paragraphs": c["paragraphs"],
            }
            for c in chapters
        ],
    }
    json_path = os.path.join(ROOT, "content", "chapters", args.slug + ".json")
    with open(json_path, "w", encoding="utf-8") as handle:
        json.dump(out, handle, ensure_ascii=False, indent=1)
    print("wrote", json_path, "chapters:", len(chapters))


if __name__ == "__main__":
    main()
