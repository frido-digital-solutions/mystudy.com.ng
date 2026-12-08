#!/usr/bin/env bash
# Runs the page pipeline for every book whose PDF we have, one process per
# book, each writing its own log so the work can be watched.
cd "C:/Users/USER/Downloads/mystudybase.com.ng-main" || exit 1
SRC="C:/Users/USER/Downloads/novels_src"
LOG="$SRC/logs"
mkdir -p "$LOG"

run() {
  python cli/novel_pages.py "$SRC/$1.pdf" "$2" --force --fresh > "$LOG/$2.log" 2>&1 &
}

run wounds-to-wings wounds-to-wings
run the-lekki-headmaster the-lekki-headmaster
run life-changer the-life-changer

wait
echo "all books done"
