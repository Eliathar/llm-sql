from pathlib import Path

from .rag_pdf_extract import extract_pdf_pages
from .rag_chunker import chunk_by_paragraphs
from .rag_embeddings import embed_texts, get_embed_dim
from .rag_vector_faiss import create_or_load_index, add_vectors, save_index
from .rag_chunks_store import (
    init_chunks_db,
    init_faiss_map,
    delete_doc_chunks,
    insert_chunk,
    insert_faiss_map,
)

def ingest_pdf(doc_path: Path, doc_key: str) -> dict:
    init_chunks_db()
    init_faiss_map()

    dim = get_embed_dim()

    # 1) extraer páginas
    pages = extract_pdf_pages(doc_path)

    # 2) borrar chunks previos de ese doc (por si reingestas)
    delete_doc_chunks(doc_key)
    # OJO: por simplicidad NO reconstruimos el índice aquí.
    # En MVP: solo ingestas docs nuevos (según tu meta.sqlite). Reingestas = purge+refresh.

    # 3) preparar chunks
    chunk_records = []  # (page, chunk_index, text)
    for p in pages:
        page_num = p["page"]
        page_text = p["text"]
        chunks = chunk_by_paragraphs(page_text, max_chars=1800, overlap_paras=1)
        for i, ch in enumerate(chunks):
            chunk_records.append((page_num, i, ch))

    texts = [r[2] for r in chunk_records]
    if not texts:
        return {"status": "empty", "doc_key": doc_key, "chunks": 0}

    # 4) embeddings
    vectors = embed_texts(texts)  # (N, D)

    # 5) cargar índice + añadir
    index = create_or_load_index(dim)
    base_faiss_id = add_vectors(index, vectors)

    # 6) persistir chunks y mapping
    for local_i, (page_num, chunk_index, text) in enumerate(chunk_records):
        chunk_id = insert_chunk(doc_key, page_num, chunk_index, text)
        faiss_id = base_faiss_id + local_i
        insert_faiss_map(faiss_id, chunk_id)

    save_index(index)
    print(page_text[:800])
    print("DOBLES-SALTOS:", page_text.count("\n\n"))


    return {"status": "ok", "doc_key": doc_key, "chunks": len(texts)}
