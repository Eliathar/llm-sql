from pathlib import Path

from .rag_text_extract import extract_pages
from .rag_chunker import chunk_by_faq_markers, chunk_by_paragraphs, has_faq_markers
from .rag_embeddings import embed_texts, get_embed_dim
from .rag_vector_faiss import create_or_load_index, add_vectors, save_index
from .rag_chunks_store import (
    init_chunks_db,
    init_faiss_map,
    delete_doc_chunks,
    insert_chunk,
    insert_faiss_map,
)

def ingest_doc(doc_path: Path, doc_key: str) -> dict:
    init_chunks_db()
    init_faiss_map()

    dim = get_embed_dim()

    # 1) extraer paginas
    pages = extract_pages(doc_path)

    # 2) borrar chunks previos de ese doc (por si se reingesta)
    delete_doc_chunks(doc_key)

    # 3) preparar chunks con estrategia inteligente
    # Unir todo para detectar si es FAQ (solo una vez)
    full_text = "\n\n".join([p["text"] for p in pages])
    is_faq = has_faq_markers(full_text)
    
    chunk_records = []  # (page, chunk_index, text)
    
    if is_faq:
        # Estrategia FAQ: procesar todo el documento junto
        chunks = chunk_by_faq_markers(full_text, max_chars=1800)
        # Para FAQs usamos page_num=None (no aplica la página)
        for i, ch in enumerate(chunks):
            chunk_records.append((None, i, ch))
    else:
        # Estrategia normal: procesar página por página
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

    # 5) cargar indice + añadir
    index = create_or_load_index(dim)
    base_faiss_id = add_vectors(index, vectors)

    # 6) persistir chunks y mapping
    for local_i, (page_num, chunk_index, text) in enumerate(chunk_records):
        chunk_id = insert_chunk(doc_key, page_num, chunk_index, text)
        faiss_id = base_faiss_id + local_i
        insert_faiss_map(faiss_id, chunk_id)
        if local_i < 3:
            print("DEBUG ingest:", {
                "local_i": local_i,
                "faiss_id": faiss_id,
                "chunk_id_returned": chunk_id,
                "doc_key": doc_key,
                "chunk_index": chunk_index,
            })
        from .rag_chunks_store import get_conn
        with get_conn() as conn:
            row = conn.execute("SELECT chunk_id, chunk_index FROM chunks ORDER BY chunk_id DESC LIMIT 1").fetchone()
        print("DEBUG last row:", dict(row))



    save_index(index)

    return {
        "status": "ok", 
        "doc_key": doc_key, 
        "chunks": len(texts),
        "strategy": "faq" if is_faq else "paragraphs"
    }