import re

def split_paragraphs(text: str) -> list[str]:
    # separa por líneas en blanco (típico tras normalización)
    parts = re.split(r"\n\s*\n+", text)
    out = []
    for p in parts:
        p = p.strip()
        # descarta “párrafos” demasiado pequeños (ruido)
        if len(p) >= 80:
            out.append(p)
    return out

def chunk_by_paragraphs(text: str, max_chars: int = 1800, overlap_paras: int = 1) -> list[str]:
    paras = [p.strip() for p in re.split(r"\n\s*\n+", text) if p.strip()]
    chunks = []
    cur = []
    cur_len = 0

    for p in paras:
        if cur_len + len(p) + 2 > max_chars and cur:
            chunks.append("\n\n".join(cur))

            # overlap: conserva últimos N párrafos
            if overlap_paras > 0:
                cur = cur[-overlap_paras:]
                cur_len = sum(len(x) for x in cur) + 2 * (len(cur) - 1)
            else:
                cur = []
                cur_len = 0

        cur.append(p)
        cur_len += len(p) + 2

    if cur:
        chunks.append("\n\n".join(cur))

    return chunks
