import sqlite3
from typing import Any, Dict, List
from .rag_paths import CHUNKS_DB_PATH

def get_conn() -> sqlite3.Connection:
    conn = sqlite3.connect(CHUNKS_DB_PATH)
    conn.row_factory = sqlite3.Row
    return conn

def init_chunks_db() -> None:
    with get_conn() as conn:
        conn.execute("""
            CREATE TABLE IF NOT EXISTS chunks (
                chunk_id INTEGER PRIMARY KEY AUTOINCREMENT,
                doc_key TEXT NOT NULL,
                page INTEGER,
                chunk_index INTEGER NOT NULL,
                text TEXT NOT NULL
            )
        """)
        conn.execute("CREATE INDEX IF NOT EXISTS idx_chunks_doc ON chunks(doc_key)")
        conn.commit()

# --------------------------
# FAISS ID -> chunk_id mapping
# --------------------------

def init_faiss_map() -> None:
    with get_conn() as conn:
        conn.execute("""
            CREATE TABLE IF NOT EXISTS faiss_map (
                faiss_id INTEGER PRIMARY KEY,
                chunk_id INTEGER NOT NULL
            )
        """)
        conn.execute("CREATE INDEX IF NOT EXISTS idx_faiss_map_chunk ON faiss_map(chunk_id)")
        conn.commit()

def insert_chunk(doc_key: str, page: int | None, chunk_index: int, text: str) -> int:
    with get_conn() as conn:
        cur = conn.execute(
            "INSERT INTO chunks (doc_key, page, chunk_index, text) VALUES (?, ?, ?, ?)",
            (doc_key, page, chunk_index, text)
        )
        conn.commit()
        return int(cur.lastrowid)

def insert_faiss_map(faiss_id: int, chunk_id: int) -> None:
    with get_conn() as conn:
        conn.execute(
            "INSERT INTO faiss_map (faiss_id, chunk_id) VALUES (?, ?)",
            (faiss_id, chunk_id)
        )
        conn.commit()


def get_chunk_ids_for_faiss_ids(faiss_ids: List[int]) -> List[int]:
    if not faiss_ids:
        return []

    placeholders = ",".join(["?"] * len(faiss_ids))
    q = f"SELECT faiss_id, chunk_id FROM faiss_map WHERE faiss_id IN ({placeholders})"

    with get_conn() as conn:
        rows = conn.execute(q, faiss_ids).fetchall()

    by_faiss = {int(r["faiss_id"]): int(r["chunk_id"]) for r in rows}
    return [by_faiss[fid] for fid in faiss_ids if fid in by_faiss]



def get_chunks_by_ids(chunk_ids: List[int]) -> List[Dict[str, Any]]:
    if not chunk_ids:
        return []

    placeholders = ",".join(["?"] * len(chunk_ids))
    q = f"SELECT chunk_id, doc_key, page, chunk_index, text FROM chunks WHERE chunk_id IN ({placeholders})"

    with get_conn() as conn:
        rows = conn.execute(q, chunk_ids).fetchall()

    by_id = {int(r["chunk_id"]): dict(r) for r in rows}
    return [by_id[i] for i in chunk_ids if i in by_id]


def purge_chunks_db() -> None:
    """Vacía tablas chunks y faiss_map (no borra el fichero)."""
    init_chunks_db()
    init_faiss_map()
    with get_conn() as conn:
        conn.execute("DELETE FROM faiss_map")
        conn.execute("DELETE FROM chunks")
        conn.commit()

def delete_doc_chunks(doc_key: str) -> None:
    with get_conn() as conn:
        conn.execute("""
            DELETE FROM faiss_map
            WHERE chunk_id IN (SELECT chunk_id FROM chunks WHERE doc_key = ?)
        """, (doc_key,))
        conn.execute("DELETE FROM chunks WHERE doc_key = ?", (doc_key,))
        conn.commit()


def get_faiss_to_chunk_map(faiss_ids: list[int]) -> dict[int, int]:
    if not faiss_ids:
        return {}

    placeholders = ",".join("?" for _ in faiss_ids)
    sql = f"""
        SELECT faiss_id, chunk_id
        FROM faiss_map
        WHERE faiss_id IN ({placeholders})
    """

    with get_conn() as conn:
        rows = conn.execute(sql, faiss_ids).fetchall()

    return {int(r["faiss_id"]): int(r["chunk_id"]) for r in rows}

