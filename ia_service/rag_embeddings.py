from __future__ import annotations

import os
import requests
import numpy as np

# Configurable por env
OLLAMA_HOST = os.getenv("OLLAMA_HOST", "http://localhost:11434")
EMBED_MODEL = os.getenv("RAG_EMBED_MODEL", "nomic-embed-text")

# Lo rellenamos dinámicamente al primer request
_EMBED_DIM: int | None = None


def _ollama_embed(text: str) -> list[float]:
    url = f"{OLLAMA_HOST}/api/embeddings"
    payload = {"model": EMBED_MODEL, "prompt": text}
    r = requests.post(url, json=payload, timeout=120)
    r.raise_for_status()
    data = r.json()
    return data["embedding"]


def embed_texts(texts: list[str]) -> np.ndarray:
    global _EMBED_DIM
    vectors = []
    for t in texts:
        emb = _ollama_embed(t)
        if _EMBED_DIM is None:
            _EMBED_DIM = len(emb)
        vectors.append(emb)
    return np.array(vectors, dtype=np.float32)


def embed_query(text: str) -> np.ndarray:
    return embed_texts([text])[0]


def get_embed_dim() -> int:
    """
    Devuelve la dimensión real del modelo de embeddings.
    Llama una vez al modelo si hace falta.
    """
    global _EMBED_DIM
    if _EMBED_DIM is None:
        _EMBED_DIM = len(_ollama_embed("dim test"))
    return _EMBED_DIM
