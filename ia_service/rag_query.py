# rag_query.py
from typing import List, Dict, Any
import numpy as np

from .rag_embeddings import embed_texts, get_embed_dim
from .rag_vector_faiss import create_or_load_index
from .rag_chunks_store import (
    init_chunks_db, init_faiss_map,
    get_chunk_ids_for_faiss_ids, get_chunks_by_ids,
    get_faiss_to_chunk_map
)

def query_rag(user_query: str, top_k: int = 3) -> List[Dict[str, Any]]:
    """
    Busca los top-k chunks más relevantes para la consulta del usuario.

    Returns:
        Lista de dicts con: chunk_id, doc_key, page, text, score, distance
    """
    init_chunks_db()
    init_faiss_map()

    # Dimension embeddings
    dim = get_embed_dim()

    # Embedding consulta
    query_vec = embed_texts([user_query])[0]  # (D,)

    # Buscar en FAISS
    index = create_or_load_index(dim)
    if index is None or index.ntotal == 0:
        return []

    distances, indices = index.search(np.array([query_vec], dtype=np.float32), top_k)

    # Mapear en batch FAISS -> chunk_id
    faiss_ids = [int(x) for x in indices[0] if int(x) != -1]
    faiss_to_chunk = get_faiss_to_chunk_map(faiss_ids)

    chunk_ids = [faiss_to_chunk[fid] for fid in faiss_ids if fid in faiss_to_chunk]
    chunks = get_chunks_by_ids(chunk_ids)
    chunks_by_id = {c["chunk_id"]: c for c in chunks}
    
    print("DEBUG faiss_ids:", faiss_ids)
    print("DEBUG chunk_ids:", chunk_ids)


    results = []

    for pos, fid in enumerate(faiss_ids):
        chunk_id = faiss_to_chunk.get(fid)
        if not chunk_id:
            continue

        chunk_data = chunks_by_id.get(chunk_id)
        if not chunk_data:
            continue

        distance = float(distances[0][pos])
        score = 1.0 / (1.0 + distance)

        results.append({
            "chunk_id": chunk_id,
            "doc_key": chunk_data["doc_key"],
            "page": chunk_data.get("page"),
            "text": chunk_data["text"],
            "distance": distance,
            "score": score,
        })

    return results
