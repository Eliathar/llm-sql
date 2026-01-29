from typing import List, Dict, Any
from .rag_vector_faiss import create_or_load_index, search
from .rag_embeddings import embed_query, get_embed_dim
from .rag_chunks_store import init_chunks_db, init_faiss_map, get_chunk_ids_for_faiss_ids, get_chunks_by_ids
from .rag_snippet import make_snippet
from .rag_chunks_store import get_conn, init_faiss_map, init_chunks_db

# purgar si se ha modificado algo smoke = chunks, complete = salida phi3
'''
python -m ia_service.rag_admin_cli purge
python -m ia_service.rag_admin_cli refresh
python -m ia_service.rag_smoke_test
python3 -m ia_service.test_complete_rag
'''

def main():
    init_chunks_db()
    init_faiss_map()

    dim = get_embed_dim()
    index = create_or_load_index(dim)

    q = "que tdebo hacer para que el pelo crezca mas rapido?"
    qv = embed_query(q)

    faiss_ids, scores = search(index, qv, top_k=5)

    chunk_ids = get_chunk_ids_for_faiss_ids(faiss_ids)
    chunks = get_chunks_by_ids(chunk_ids)
    chunks_by_id = {c["chunk_id"]: c for c in chunks}

    for pos, fid in enumerate(faiss_ids):
        cid = chunk_ids[pos]
        ch = chunks_by_id.get(cid)

if __name__ == "__main__":
    main()