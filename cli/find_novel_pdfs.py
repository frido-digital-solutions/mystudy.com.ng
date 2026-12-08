#!/usr/bin/env python
"""
Hunts for the scanned PDF of a JAMB novel.

The books are the ones JAMB hands to candidates, so the copy that circulates
is a scan of the printed book. This script looks for it by asking a search
engine for the book, opening the pages that come back, and reading the
addresses of the PDF files on them.

It prints one line per PDF it finds:

    <slug> <url> <size> <pages>

and saves anything that looks like a book into the source folder.
"""

import os
import re
import subprocess
import sys
import urllib.parse

SRC = "C:/Users/USER/Downloads/novels_src"
UA = "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124 Safari/537.36"

BOOKS = {
    "sweet-sixteen": "Sweet Sixteen Bolaji Abdullahi JAMB novel",
    "in-dependence": "In Dependence Sarah Ladipo Manyika JAMB novel",
    "the-successors": "The Successors Tade Ipadeola JAMB novel",
    "the-potters-wheel": "The Potter's Wheel JAMB novel",
    "no-longer-at-ease": "No Longer at Ease Chinua Achebe JAMB novel",
    "the-last-days-at-forcados-high-school": "The Last Days at Forcados High School JAMB novel",
    "redemption-road": "Redemption Road JAMB novel",
    "so-the-path-does-not-die": "So the Path Does Not Die JAMB novel",
    "path-of-lucas": "Path of Lucas JAMB novel",
}


def fetch(url, timeout=25):
    try:
        out = subprocess.run(
            ["curl", "-sL", "-A", UA, "-m", str(timeout), url],
            capture_output=True, timeout=timeout + 10,
        )
        return out.stdout.decode("utf-8", "ignore")
    except Exception:
        return ""


def head(url, timeout=25):
    try:
        out = subprocess.run(
            ["curl", "-sIL", "-A", UA, "-m", str(timeout), url],
            capture_output=True, timeout=timeout + 10,
        )
        return out.stdout.decode("utf-8", "ignore")
    except Exception:
        return ""


def search_links(query):
    """The addresses a search engine gives back for a question."""
    url = "https://html.duckduckgo.com/html/?q=" + urllib.parse.quote(query)
    html = fetch(url)
    found = []
    for match in re.findall(r'href="(//duckduckgo\.com/l/\?uddg=[^"]+)"', html):
        match = html_unescape(match)
        if "uddg=" not in match:
            continue
        target = urllib.parse.unquote(match.split("uddg=", 1)[1].split("&", 1)[0])
        if target and target not in found:
            found.append(target)
    if not found:
        for match in re.findall(r'href="(https?://[^"]+)"', html):
            target = html_unescape(match)
            if "duckduckgo" in target or target in found:
                continue
            if target not in found:
                found.append(target)
    return found


def html_unescape(text):
    text = text.replace("&amp;", "&")
    return text.replace("&quot;", '"').replace("&#x27;", "'")


def pdf_links(url):
    html = fetch(url)
    links = []
    for match in re.findall(r'href="([^"]+\.pdf[^"]*)"', html, re.I):
        target = html_unescape(match)
        if target.startswith("//"):
            target = "https:" + target
        elif target.startswith("/"):
            base = re.match(r"(https?://[^/]+)", url)
            if base:
                target = base.group(1) + target
        if target not in links:
            links.append(target)
    return links


def main():
    only = sys.argv[1:] or list(BOOKS)
    for slug in only:
        if slug not in BOOKS:
            continue
        query = BOOKS[slug]
        print("==", slug, "-", query, flush=True)
        seen = set()
        for page in search_links(query + " pdf download"):
            if page in seen:
                continue
            seen.add(page)
            for link in pdf_links(page):
                if link in seen:
                    continue
                seen.add(link)
                info = head(link)
                size = 0
                match = re.search(r"[Cc]ontent-[Ll]ength:\s*(\d+)", info)
                if match:
                    size = int(match.group(1))
                kind = re.search(r"[Cc]ontent-[Tt]ype:\s*([\w/\-\.]+)", info)
                kind = kind.group(1) if kind else ""
                if size < 400000 or "pdf" not in kind.lower():
                    continue
                print("   ", link, size, kind, flush=True)
                out = os.path.join(SRC, slug + ".pdf")
                if os.path.isfile(out):
                    print("    (already have it)", flush=True)
                    continue
                subprocess.run(["curl", "-sL", "-A", UA, "-m", "300", "-o", out, link])
                if os.path.isfile(out) and os.path.getsize(out) > 400000:
                    print("    saved ->", out, os.path.getsize(out), flush=True)
                else:
                    print("    save failed", flush=True)


if __name__ == "__main__":
    main()
