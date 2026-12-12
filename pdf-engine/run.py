#!/usr/bin/env python3
import argparse
import json
import sys
from pathlib import Path

import fitz  # PyMuPDF


def ok(out_path: str) -> None:
    print(json.dumps({"ok": True, "out": out_path}))


def fail(message: str) -> None:
    print(json.dumps({"ok": False, "error": message}))
    sys.exit(1)


def parse_hex_color(hex_color: str) -> tuple[float, float, float]:
    value = hex_color.lstrip("#")
    if len(value) != 6:
        return (0.07, 0.09, 0.15)
    return tuple(int(value[i : i + 2], 16) / 255.0 for i in (0, 2, 4))


def cmd_pdf_to_markdown(args: argparse.Namespace) -> None:
    import pymupdf4llm

    md_text = pymupdf4llm.to_markdown(args.in_path)
    Path(args.out_path).write_text(md_text, encoding="utf-8")
    ok(args.out_path)


def cmd_pdf_to_word(args: argparse.Namespace) -> None:
    from pdf2docx import Converter

    cv = Converter(args.in_path)
    try:
        cv.convert(args.out_path)
    finally:
        cv.close()
    ok(args.out_path)


def cmd_pdf_to_excel(args: argparse.Namespace) -> None:
    import pdfplumber
    from openpyxl import Workbook

    wb = Workbook()
    default_ws = wb.active
    has_sheets = False

    with pdfplumber.open(args.in_path) as pdf:
        for page_index, page in enumerate(pdf.pages, start=1):
            tables = page.extract_tables() or []
            if tables:
                for table_index, table in enumerate(tables, start=1):
                    ws = wb.create_sheet(title=f"Page{page_index}_T{table_index}"[:31])
                    has_sheets = True
                    for row in table:
                        ws.append([cell if cell is not None else "" for cell in row])
            else:
                text = (page.extract_text() or "").strip()
                if text:
                    ws = wb.create_sheet(title=f"Page{page_index}"[:31])
                    has_sheets = True
                    for line in text.splitlines():
                        ws.append([line])

    if has_sheets:
        wb.remove(default_ws)
    else:
        default_ws.title = "Empty"

    wb.save(args.out_path)
    ok(args.out_path)


def cmd_pdf_to_powerpoint(args: argparse.Namespace) -> None:
    from pptx import Presentation
    from pptx.util import Inches

    prs = Presentation()
    blank_layout = prs.slide_layouts[6]
    pdf = fitz.open(args.in_path)
    for idx, page in enumerate(pdf):
        slide = prs.slides.add_slide(blank_layout)
        pix = page.get_pixmap(dpi=150)
        img_bytes = pix.tobytes("png")
        from io import BytesIO

        slide.shapes.add_picture(BytesIO(img_bytes), Inches(0.5), Inches(0.5), width=Inches(9.0))
    prs.save(args.out_path)
    ok(args.out_path)


def cmd_edit_pdf(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    page_idx = max(0, min(len(pdf) - 1, args.page - 1))
    page = pdf[page_idx]
    page.insert_text(
        fitz.Point(args.x, args.y),
        args.text,
        fontsize=args.size,
        color=parse_hex_color(args.color),
    )
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_add_page_numbers(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    total = len(pdf)
    for idx, page in enumerate(pdf):
        num = idx + args.start
        if args.format == "Page 1":
            label = f"Page {num}"
        elif args.format == "1 of N":
            label = f"{num} of {total + args.start - 1}"
        else:
            label = str(num)

        rect = page.rect
        margin = 28
        x_map = {
            "left": margin,
            "center": rect.width / 2 - 20,
            "right": rect.width - margin - 40,
        }
        v_pos, h_pos = args.position.split("-", 1)
        x = x_map.get(h_pos, rect.width / 2 - 20)
        y = margin if v_pos == "top" else rect.height - margin
        page.insert_text(fitz.Point(x, y), label, fontsize=11, color=(0.2, 0.2, 0.2))
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_watermark(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    for page in pdf:
        rect = page.rect
        page.insert_textbox(
            rect,
            args.text,
            fontsize=42,
            color=(0.5, 0.5, 0.5),
            fill_opacity=max(0.05, min(1.0, args.opacity)),
            align=fitz.TEXT_ALIGN_CENTER,
            rotate=args.rotation if args.rotation in (0, 90, 180, 270) else 0,
        )
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_crop_pdf(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    for page in pdf:
        rect = page.rect
        new_rect = fitz.Rect(
            rect.x0 + args.left,
            rect.y0 + args.top,
            max(rect.x0 + args.left + 10, rect.x1 - args.right),
            max(rect.y0 + args.top + 10, rect.y1 - args.bottom),
        )
        page.set_cropbox(new_rect)
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_sign_pdf(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    page_idx = max(0, min(len(pdf) - 1, args.page - 1))
    page = pdf[page_idx]
    rect = fitz.Rect(args.x, args.y, args.x + args.width, args.y + (args.width * 0.45))
    page.insert_image(rect, filename=args.sig)
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_fill_forms(args: argparse.Namespace) -> None:
    fields = json.loads(args.fields or "{}")
    pdf = fitz.open(args.in_path)
    for page in pdf:
        for widget in page.widgets() or []:
            if widget.field_name in fields:
                widget.field_value = str(fields[widget.field_name])
                widget.update()
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_flatten(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    for page in pdf:
        page.apply_redactions()
    pdf.bake(annots=True, widgets=True)
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_edit_metadata(args: argparse.Namespace) -> None:
    pdf = fitz.open(args.in_path)
    meta = pdf.metadata or {}
    if args.title:
        meta["title"] = args.title
    if args.author:
        meta["author"] = args.author
    if args.subject:
        meta["subject"] = args.subject
    if args.keywords:
        meta["keywords"] = args.keywords
    pdf.set_metadata(meta)
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_redact(args: argparse.Namespace) -> None:
    terms = [t.strip() for t in (args.terms or "").split(",") if t.strip()]
    pdf = fitz.open(args.in_path)
    for page in pdf:
        for term in terms:
            for rect in page.search_for(term):
                page.add_redact_annot(rect, fill=(0, 0, 0))
        page.apply_redactions()
    pdf.save(args.out_path)
    ok(args.out_path)


def cmd_compare(args: argparse.Namespace) -> None:
    pdf1 = fitz.open(args.in1)
    pdf2 = fitz.open(args.in2)
    report = fitz.open()
    max_pages = max(len(pdf1), len(pdf2))

    for i in range(max_pages):
        t1 = pdf1[i].get_text("text") if i < len(pdf1) else ""
        t2 = pdf2[i].get_text("text") if i < len(pdf2) else ""
        page = report.new_page()
        status = "Identical" if t1 == t2 else "Differences detected"
        summary = f"Page {i + 1}: {status}\n\n--- Document 1 ({len(t1)} chars) ---\n{t1[:1200]}\n\n--- Document 2 ({len(t2)} chars) ---\n{t2[:1200]}"
        page.insert_textbox(fitz.Rect(36, 36, 559, 806), summary, fontsize=10)

    report.save(args.out_path)
    ok(args.out_path)


def main() -> None:
    parser = argparse.ArgumentParser(description="PDFTools Python worker")
    sub = parser.add_subparsers(dest="command", required=True)

    for name, fn in [
        ("pdf-to-markdown", cmd_pdf_to_markdown),
        ("pdf-to-word", cmd_pdf_to_word),
        ("pdf-to-excel", cmd_pdf_to_excel),
        ("pdf-to-powerpoint", cmd_pdf_to_powerpoint),
        ("flatten", cmd_flatten),
    ]:
        p = sub.add_parser(name)
        p.add_argument("--in", dest="in_path", required=True)
        p.add_argument("--out", dest="out_path", required=True)
        p.set_defaults(func=fn)

    p_edit = sub.add_parser("edit-pdf")
    p_edit.add_argument("--in", dest="in_path", required=True)
    p_edit.add_argument("--out", dest="out_path", required=True)
    p_edit.add_argument("--page", type=int, default=1)
    p_edit.add_argument("--x", type=float, default=72)
    p_edit.add_argument("--y", type=float, default=72)
    p_edit.add_argument("--text", required=True)
    p_edit.add_argument("--size", type=float, default=14)
    p_edit.add_argument("--color", default="#111827")
    p_edit.set_defaults(func=cmd_edit_pdf)

    p_num = sub.add_parser("add-page-numbers")
    p_num.add_argument("--in", dest="in_path", required=True)
    p_num.add_argument("--out", dest="out_path", required=True)
    p_num.add_argument("--position", default="bottom-center")
    p_num.add_argument("--start", type=int, default=1)
    p_num.add_argument("--format", default="1")
    p_num.set_defaults(func=cmd_add_page_numbers)

    p_wm = sub.add_parser("watermark")
    p_wm.add_argument("--in", dest="in_path", required=True)
    p_wm.add_argument("--out", dest="out_path", required=True)
    p_wm.add_argument("--text", required=True)
    p_wm.add_argument("--opacity", type=float, default=0.25)
    p_wm.add_argument("--position", default="center")
    p_wm.add_argument("--rotation", type=int, default=45)
    p_wm.set_defaults(func=cmd_watermark)

    p_crop = sub.add_parser("crop-pdf")
    p_crop.add_argument("--in", dest="in_path", required=True)
    p_crop.add_argument("--out", dest="out_path", required=True)
    p_crop.add_argument("--top", type=float, default=20)
    p_crop.add_argument("--right", type=float, default=20)
    p_crop.add_argument("--bottom", type=float, default=20)
    p_crop.add_argument("--left", type=float, default=20)
    p_crop.set_defaults(func=cmd_crop_pdf)

    p_sign = sub.add_parser("sign-pdf")
    p_sign.add_argument("--in", dest="in_path", required=True)
    p_sign.add_argument("--sig", required=True)
    p_sign.add_argument("--out", dest="out_path", required=True)
    p_sign.add_argument("--page", type=int, default=1)
    p_sign.add_argument("--x", type=float, default=72)
    p_sign.add_argument("--y", type=float, default=72)
    p_sign.add_argument("--width", type=float, default=150)
    p_sign.set_defaults(func=cmd_sign_pdf)

    p_fill = sub.add_parser("fill-forms")
    p_fill.add_argument("--in", dest="in_path", required=True)
    p_fill.add_argument("--out", dest="out_path", required=True)
    p_fill.add_argument("--fields", default="{}")
    p_fill.set_defaults(func=cmd_fill_forms)

    p_meta = sub.add_parser("edit-metadata")
    p_meta.add_argument("--in", dest="in_path", required=True)
    p_meta.add_argument("--out", dest="out_path", required=True)
    p_meta.add_argument("--title", default="")
    p_meta.add_argument("--author", default="")
    p_meta.add_argument("--subject", default="")
    p_meta.add_argument("--keywords", default="")
    p_meta.set_defaults(func=cmd_edit_metadata)

    p_red = sub.add_parser("redact")
    p_red.add_argument("--in", dest="in_path", required=True)
    p_red.add_argument("--out", dest="out_path", required=True)
    p_red.add_argument("--terms", default="")
    p_red.set_defaults(func=cmd_redact)

    p_cmp = sub.add_parser("compare")
    p_cmp.add_argument("--in1", required=True)
    p_cmp.add_argument("--in2", required=True)
    p_cmp.add_argument("--out", dest="out_path", required=True)
    p_cmp.add_argument("--mode", default="text")
    p_cmp.set_defaults(func=cmd_compare)

    args = parser.parse_args()
    try:
        args.func(args)
    except Exception as exc:  # noqa: BLE001
        fail(str(exc))


if __name__ == "__main__":
    main()
