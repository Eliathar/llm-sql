from pathlib import Path
import re

import fitz  # pymupdf

def extract_pages(path: Path) -> list[dict]:
    """
    Devuelve lista de paginas: [{"page":1, "text":"..."}, ...]
    Soporta PDF, TXT y MD
    """
    ext = path.suffix.lower()
    
    if ext == ".pdf":
        return _extract_pdf_pages(path)
    elif ext in [".txt", ".md"]:
        return _extract_text_file(path)
    else:
        raise ValueError(f"Formato no soportado: {ext}")

def _extract_pdf_pages(path: Path) -> list[dict]:
    """Extrae páginas de PDF"""
    doc = fitz.open(str(path))
    out = []
    for i in range(len(doc)):
        page = doc[i]
        text = page.get_text("text") or ""
        text = normalize_text(text)
        text = clean_boilerplate(text)
        if text.strip():
            out.append({"page": i + 1, "text": text})
    doc.close()
    return out

def _extract_text_file(path: Path) -> list[dict]:
    """Extrae contenido de TXT/MD como una única 'página'"""
    text = path.read_text(encoding="utf-8")
    text = normalize_text(text)
    
    if text.strip():
        return [{"page": 1, "text": text}]
    else:
        return []

def clean_boilerplate(text: str) -> str:
    # “Pagina 25 de 36”
    text = re.sub(r"(?im)^\s*Página\s+\d+\s+de\s+\d+\s*$", "", text)
    # limpia multiples saltos
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()

def normalize_text(t: str) -> str:
    t = t.replace("\r\n", "\n").replace("\r", "\n")

    # quita espacios raros
    t = re.sub(r"[ \t]+", " ", t)

    lines = [ln.strip() for ln in t.split("\n") if ln.strip()]

    # si el PDF viene con saltos de linea por cada linea visual,
    # esto los reagrupa en parrafos.
    paras = []
    cur = ""

    def flush():
        nonlocal cur
        if cur.strip():
            paras.append(cur.strip())
        cur = ""

    bullet = re.compile(r"^(\-|\*|•|\d+\.)\s+")

    for ln in lines:
        # listas: cada item se considera “parrafo”
        if bullet.match(ln):
            flush()
            paras.append(ln)
            continue

        if not cur:
            cur = ln
            continue

        # unir palabra partida por guion al final
        if cur.endswith("-"):
            cur = cur[:-1] + ln
            continue

        # si la linea anterior termina en puntuacion fuerte, empezamos parrafo nuevo
        if re.search(r"[\.!\?:;]$", cur):
            flush()
            cur = ln
            continue

        # si la linea nueva parece continuacion, unir
        cur += " " + ln

    flush()

    # aqui si generamos dobles saltos entre “parrafos reconstruidos”
    out = "\n\n".join(paras)
    out = re.sub(r"\n{3,}", "\n\n", out)
    return out.strip()