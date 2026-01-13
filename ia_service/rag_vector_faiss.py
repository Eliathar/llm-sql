from __future__ import annotations

from pathlib import Path
import numpy as np
import faiss

from .rag_paths import FAISS_INDEX_PATH

def create_or_load_index(dim: int) -> faiss.Index:
    if FAISS_INDEX_PATH.exists():
        return faiss.read_index(str(FAISS_INDEX_PATH))

    # Índice simple y muy estable (coseno vía normalización + IP)
    index = faiss.IndexFlatIP(dim)
    return index

def save_index(index: faiss.Index) -> None:
    faiss.write_index(index, str(FAISS_INDEX_PATH))

def normalize(vectors: np.ndarray) -> np.ndarray:
    # para coseno: normaliza y usa Inner Product
    norms = np.linalg.norm(vectors, axis=1, keepdims=True) + 1e-12
    return vectors / norms

def add_vectors(index: faiss.Index, vectors: np.ndarray) -> int:
    """
    Añade N vectores. Devuelve faiss_id inicial (base) para mapear.
    """
    if vectors.dtype != np.float32:
        vectors = vectors.astype(np.float32)

    vectors = normalize(vectors)
    base_id = index.ntotal
    index.add(vectors)
    return int(base_id)

def search(index: faiss.Index, query_vec: np.ndarray, top_k: int = 8) -> tuple[list[int], list[float]]:
    if query_vec.dtype != np.float32:
        query_vec = query_vec.astype(np.float32)

    q = query_vec.reshape(1, -1)
    q = normalize(q)

    scores, ids = index.search(q, top_k)
    faiss_ids = [int(i) for i in ids[0] if i != -1]
    faiss_scores = [float(s) for s in scores[0][:len(faiss_ids)]]
    return faiss_ids, faiss_scores
