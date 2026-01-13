import sqlite3
from datetime import datetime

from .rag_paths import META_DB_PATH


def get_connection() -> sqlite3.Connection:
    conn = sqlite3.connect(META_DB_PATH)
    conn.row_factory = sqlite3.Row
    return conn


def init_db() -> None:
    """Crea la tabla docs si no existe (idempotente)."""
    with get_connection() as conn:
        conn.execute("""
            CREATE TABLE IF NOT EXISTS docs (
                doc_key TEXT PRIMARY KEY,
                status TEXT NOT NULL,
                indexed_at TEXT,
                error TEXT
            )
        """)
        conn.commit()


def is_doc_done(doc_key: str) -> bool:
    with get_connection() as conn:
        row = conn.execute(
            "SELECT status FROM docs WHERE doc_key = ?",
            (doc_key,)
        ).fetchone()
        return row is not None and row["status"] == "done"


def mark_processing(doc_key: str) -> None:
    with get_connection() as conn:
        conn.execute("""
            INSERT INTO docs (doc_key, status)
            VALUES (?, 'processing')
            ON CONFLICT(doc_key) DO UPDATE SET status='processing', error=NULL
        """, (doc_key,))
        conn.commit()


def mark_done(doc_key: str) -> None:
    with get_connection() as conn:
        conn.execute("""
            INSERT INTO docs (doc_key, status, indexed_at, error)
            VALUES (?, 'done', ?, NULL)
            ON CONFLICT(doc_key) DO UPDATE SET
                status='done',
                indexed_at=excluded.indexed_at,
                error=NULL
        """, (doc_key, datetime.utcnow().isoformat()))
        conn.commit()


def mark_error(doc_key: str, error: str) -> None:
    with get_connection() as conn:
        conn.execute("""
            INSERT INTO docs (doc_key, status, indexed_at, error)
            VALUES (?, 'error', NULL, ?)
            ON CONFLICT(doc_key) DO UPDATE SET
                status='error',
                error=excluded.error
        """, (doc_key, error))
        conn.commit()


def purge_all() -> None:
    """Vacía la tabla docs (no borra el fichero)."""
    init_db()
    with get_connection() as conn:
        conn.execute("DELETE FROM docs")
        conn.commit()


def init_faiss_map() -> None:
    with get_conn() as conn:
        conn.execute("""
            CREATE TABLE IF NOT EXISTS faiss_map (
                faiss_id INTEGER PRIMARY KEY,
                chunk_id INTEGER NOT NULL
            )
        """)
        conn.commit()

def clear_faiss_map() -> None:
    with get_conn() as conn:
        conn.execute("DELETE FROM faiss_map")
        conn.commit()

def insert_faiss_map(faiss_id: int, chunk_id: int) -> None:
    with get_conn() as conn:
        conn.execute("INSERT INTO faiss_map (faiss_id, chunk_id) VALUES (?, ?)", (faiss_id, chunk_id))
        conn.commit()

def get_chunk_ids_for_faiss_ids(faiss_ids: list[int]) -> list[int]:
    if not faiss_ids:
        return []
    placeholders = ",".join(["?"] * len(faiss_ids))
    q = f"SELECT faiss_id, chunk_id FROM faiss_map WHERE faiss_id IN ({placeholders})"
    with get_conn() as conn:
        rows = conn.execute(q, faiss_ids).fetchall()
    by_f = {int(r["faiss_id"]): int(r["chunk_id"]) for r in rows}
    return [by_f[i] for i in faiss_ids if i in by_f]
