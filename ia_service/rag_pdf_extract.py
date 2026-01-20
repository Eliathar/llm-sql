from pathlib import Path
import re

import fitz  # pymupdf

def clean_boilerplate(text: str) -> str:
    # “Pagina 25 de 36”
    text = re.sub(r"(?im)^\s*Página\s+\d+\s+de\s+\d+\s*$", "", text)
    # limpia multiples saltos
    text = re.sub(r"\n{3,}", "\n\n", text)
    return text.strip()

def extract_pdf_pages(path: Path) -> list[dict]:
    """
    Devuelve lista de paginas: [{"page":1, "text":"..."}, ...]
    """
    doc = fitz.open(str(path))
    out = []
    for i in range(len(doc)):
        page = doc[i]
        text = page.get_text("text") or ""
        text = normalize_pdf_text(text)
        text = clean_boilerplate(text)
        if text.strip():
            out.append({"page": i + 1, "text": text})
    doc.close()
    return out

def normalize_text(t: str) -> str:
    # normalizacion basica
    t = t.replace("\r\n", "\n").replace("\r", "\n")
    t = re.sub(r"[ \t]+", " ", t)
    t = re.sub(r"\n{3,}", "\n\n", t)
    return t.strip()


def rehydrate_pdf_text(text: str) -> str:
    text = text.replace("\r\n", "\n").replace("\r", "\n")

    lines = [ln.strip() for ln in text.split("\n")]
    out = []
    buf = ""

    def flush():
        nonlocal buf
        if buf.strip():
            out.append(buf.strip())
        buf = ""

    bullet_re = re.compile(r"^(\-|\*|•|\d+\.)\s+")
    heading_re = re.compile(r"^[A-ZÁÉÍÓÚÜÑ0-9][A-ZÁÉÍÓÚÜÑ0-9\s\.\-]{6,}$")

    for ln in lines:
        if not ln:
            flush()
            out.append("")  # marca separacion de parrafo
            continue

        # Titulos en mayusculas / encabezados: fuerzan corte
        if heading_re.match(ln):
            flush()
            out.append(ln)
            out.append("")
            continue

        # Listas: cada item en linea separada (pero agrupable luego)
        if bullet_re.match(ln):
            flush()
            out.append(ln)
            continue

        if not buf:
            buf = ln
            continue

        # Si la linea anterior acaba con guion, es palabra partida: unir sin espacio
        if buf.endswith("-"):
            buf = buf[:-1] + ln
            continue

        # Heuristica de continuacion:
        # Si la linea anterior NO termina en puntuacion fuerte, y la nueva empieza en minuscula,
        # es muy probable que sea la misma frase.
        if (not re.search(r"[\.!\?:;]$", buf)) and (ln[:1].islower()):
            buf += " " + ln
        else:
            # tambien suele ser continuacion aunque empiece en mayuscula (nombres), asi que
            # si la linea es “corta” y la anterior no termina en punto, la unimos
            if (not re.search(r"[\.!\?:;]$", buf)) and len(ln) < 90:
                buf += " " + ln
            else:
                flush()
                buf = ln

    flush()

    # reconstruir texto: dobles saltos donde pusimos separadores
    text2 = "\n".join(out)
    text2 = re.sub(r"\n{3,}", "\n\n", text2)
    return text2.strip()

def normalize_pdf_text(t: str) -> str:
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