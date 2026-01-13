from .rag_vector_faiss import create_or_load_index, search
from .rag_embeddings import embed_query, get_embed_dim
from .rag_chunks_store import init_chunks_db, init_faiss_map, get_chunk_ids_for_faiss_ids, get_chunks_by_ids
from .rag_snippet import make_snippet

def main():
    init_chunks_db()
    init_faiss_map()

    dim = get_embed_dim()
    index = create_or_load_index(dim)

    q = "¿que opciones hay para simular agua?"
    qv = embed_query(q)

    faiss_ids, scores = search(index, qv, top_k=5)
    print("FAISS IDS:", faiss_ids)
    print("SCORES:", scores)

    chunk_ids = get_chunk_ids_for_faiss_ids(faiss_ids)
    rows = get_chunks_by_ids(chunk_ids)

    for i, r in enumerate(rows, 1):
        print("\n--- RESULT", i, "---")
        print("doc:", r["doc_key"], "page:", r["page"], "chunk:", r["chunk_index"])
        print(r["text"][:400])

    print(make_snippet(r["text"], q, window=900))

if __name__ == "__main__":
    main()
