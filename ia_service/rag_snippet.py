import re

def make_snippet(text: str, query: str, window: int = 600) -> str:
    q = query.lower()

    # keywords simples (puedes mejorar luego)
    keywords = []
    for w in ["agua", "cascada", "fluido", "partículas", "voxel", "erosión"]:
        if w in q:
            keywords.append(w)
    if not keywords:
        # fallback: palabras largas del query
        keywords = [w for w in re.findall(r"\w+", q) if len(w) >= 6][:5]

    tl = text.lower()
    best_pos = None
    for kw in keywords:
        pos = tl.find(kw)
        if pos != -1:
            best_pos = pos
            break

    if best_pos is None:
        return text[: min(len(text), window)]  # inicio

    start = max(0, best_pos - window // 2)
    end = min(len(text), start + window)

    snippet = text[start:end].strip()
    if start > 0:
        snippet = "… " + snippet
    if end < len(text):
        snippet = snippet + " …"
    return snippet
