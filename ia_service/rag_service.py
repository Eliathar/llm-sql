# rag_service.py
from typing import Any, Dict, List
from pathlib import Path

from .rag_query import query_rag
from .rag_llm import generate_answer

# opcional: usa tu ruta real al prompt txt
DEFAULT_RAG_PROMPT_PATH = (
    Path(__file__).resolve().parent.parent / "app" / "storage" / "prompts" / "rag_prompt.txt"
)

def answer_help(question: str, top_k: int = 3) -> Dict[str, Any]:
    chunks = query_rag(question, top_k=top_k)
    print("DEBUG type(chunks):", type(chunks))
    print("DEBUG type(first):", type(next(iter(chunks))) if chunks else None)

    print("DEBUG chunks:", [
        (c.get("chunk_id"), c.get("distance"), c.get("score"), c.get("doc_key"))
        for c in chunks
    ])


    # generate_answer ya puede leer el prompt desde txt (si lo implementaste así)
    result = generate_answer(question, chunks, prompt_path=DEFAULT_RAG_PROMPT_PATH)

    # estandariza el payload de salida para el worker
    return {
        "status": "ok",
        "type": "help",
        "answer": result.get("answer", ""),
        "sources": result.get("sources", []),
        "chunks_used": result.get("chunks_used", 0),
        "model_used": result.get("model_used", "phi3"),
        # opcional debug:
        # "debug_chunks": chunks
    }
