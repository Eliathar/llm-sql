from pathlib import Path
from typing import Dict, Any, List

from .rag_meta_store import init_db, purge_all, is_doc_done, mark_processing, mark_done, mark_error
from .rag_paths import CHUNKS_DB_PATH, FAISS_INDEX_PATH
from .rag_ingest import ingest_doc


def refresh_docs(docs_dir: Path) -> Dict[str, Any]:
    init_db()

    if not docs_dir.exists():
        return {"status": "error", "message": f"No existe el directorio Docs: {docs_dir}"}

    new_docs: List[str] = []
    skipped = 0

    for p in sorted(docs_dir.iterdir()):
        if not p.is_file():
            continue

        doc_key = p.name
        if is_doc_done(doc_key):
            skipped += 1
            continue

        new_docs.append(doc_key)

    processed = 0
    errors = 0
    error_items: List[dict] = []

    for doc_key in new_docs:
        doc_path = docs_dir / doc_key

        try:
            mark_processing(doc_key)

            ext = doc_path.suffix.lower()
            if ext in [".pdf", ".txt", ".md"]:
                ingest_doc(doc_path, doc_key)
            else:
                raise RuntimeError(f"Formato no soportado aún: {ext}")

            mark_done(doc_key)
            processed += 1

        except Exception as e:
            errors += 1
            mark_error(doc_key, str(e))
            error_items.append({"doc": doc_key, "error": str(e)})

    return {
        "status": "ok" if errors == 0 else "partial",
        "docs_dir": str(docs_dir),
        "skipped_already_done": skipped,
        "new_detected": len(new_docs),
        "processed": processed,
        "errors": errors,
        "error_items": error_items,
        "new_docs": new_docs,
    }


def purge_rag() -> Dict[str, Any]:
    init_db()
    purge_all()  # limpia meta.sqlite (tabla docs)

    # borrar persistencias del RAG (si existen)
    if CHUNKS_DB_PATH.exists():
        CHUNKS_DB_PATH.unlink()

    if FAISS_INDEX_PATH.exists():
        FAISS_INDEX_PATH.unlink()

    return {"status": "ok", "message": "RAG purgado: meta + chunks + faiss"}
